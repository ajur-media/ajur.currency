<?php

declare(strict_types=1);

namespace AJUR\Toolkit\Tests;

use AJUR\Toolkit\Currency;
use AJUR\Toolkit\Tests\Support\FakeHttpClient;
use AJUR\Toolkit\Tests\Support\TestLogger;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

final class CurrencyTest extends TestCase
{
    private TestLogger $logger;
    private FakeHttpClient $httpClient;
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->logger = new TestLogger();
        $this->httpClient = new FakeHttpClient();
        $this->httpClient->body = (string)file_get_contents(__DIR__ . '/fixtures/cbr_daily.xml');

        Currency::init(
            [
                'out_format' => '%01.2f',
                'format_method' => 'legacy',
                'locale' => 'ru_RU',
            ],
            $this->logger,
            $this->httpClient
        );

        $this->tmpDir = sys_get_temp_dir() . '/ajur-currency-tests-' . bin2hex(random_bytes(6));
        mkdir($this->tmpDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->tmpDir)) {
            return;
        }

        foreach (scandir($this->tmpDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $this->tmpDir . '/' . $entry;
            is_dir($path) ? rmdir($path) : unlink($path);
        }
        rmdir($this->tmpDir);
    }

    public function testLoadFileWorksBeforeInitWithLazyNullLogger(): void
    {
        $loggerProperty = new ReflectionProperty(Currency::class, 'logger');
        $loggerProperty->setValue(null, null);

        $this->assertSame([], Currency::loadFile($this->tmpDir . '/missing.json'));
    }

    public function testLoadFileReturnsFormattedValues(): void
    {
        $result = Currency::loadFile(__DIR__ . '/fixtures/currency.json');

        $this->assertSame(
            [
                'USD' => '78.20',
                'EUR' => '91.06',
                'CNY' => '11.50',
            ],
            $result
        );
    }

    public function testLoadFileUsesMetadataFormatterWhenEnabled(): void
    {
        Currency::init(
            [
                'out_format' => '%01.2f',
                'format_method' => 'meta',
                'locale' => 'ru_RU',
            ],
            $this->logger,
            $this->httpClient
        );

        $this->assertSame(
            [
                'USD' => '78.20',
                'EUR' => '91,06',
                'CNY' => '11.50',
            ],
            Currency::loadFile(__DIR__ . '/fixtures/currency.json')
        );
    }

    public function testLoadFileReturnsEmptyAndLogsOnMissingFile(): void
    {
        $this->assertSame([], Currency::loadFile($this->tmpDir . '/missing.json'));
        $this->assertSame(1, $this->logger->count());
        $this->assertSame('[ERROR] Load Currency', $this->logger->lastMessage());
    }

    public function testLoadFileReturnsEmptyOnInvalidJson(): void
    {
        $file = $this->tmpDir . '/broken.json';
        file_put_contents($file, '{broken');

        $this->assertSame([], Currency::loadFile($file));
        $this->assertSame(1, $this->logger->count());
    }

    public function testLoadFileReturnsEmptyOnInvalidSummary(): void
    {
        $file = $this->tmpDir . '/invalid-summary.json';

        file_put_contents($file, '{"summary":"not-an-array"}');
        $this->assertSame([], Currency::loadFile($file));

        file_put_contents($file, '{"summary":{"USD":"not-a-number"}}');
        $this->assertSame([], Currency::loadFile($file));

        $this->assertSame(2, $this->logger->count());
    }

    public function testLoadFileReturnsEmptyOnInvalidOutFormat(): void
    {
        Currency::init(
            [
                'out_format' => '%q',
                'format_method' => 'legacy',
                'locale' => 'ru_RU',
            ],
            $this->logger,
            $this->httpClient
        );

        $this->assertSame([], Currency::loadFile(__DIR__ . '/fixtures/currency.json'));
        $this->assertSame(1, $this->logger->count());
    }

    public function testStoreFileWritesJsonAtomically(): void
    {
        Currency::selectCurrencySet(['USD', 'EUR']);
        $file = $this->tmpDir . '/currency.json';

        $written = Currency::storeFile($file);

        $this->assertGreaterThan(0, $written);
        $this->assertFileExists($file);

        $data = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('update_ts', $data);
        $this->assertArrayHasKey('update_time', $data);
        $this->assertSame(Currency::getPricesCompact(), $data['summary']);
        $this->assertSame(Currency::getPrices(), $data['data']);

        $this->assertGreaterThan(0, Currency::storeFile($file));
        $leftovers = array_values(array_filter(
            scandir($this->tmpDir) ?: [],
            static fn(string $entry): bool => str_starts_with($entry, '.currency-')
        ));
        $this->assertSame([], $leftovers);
    }

    public function testStoreFileReturnsMinusOneOnFailure(): void
    {
        $this->assertSame(-1, Currency::storeFile($this->tmpDir . '/missing/currency.json'));
        $this->assertSame(1, $this->logger->count());
    }

    public function testSelectCurrencySetFiltersCurrenciesAndSendsDate(): void
    {
        $this->assertTrue(Currency::selectCurrencySet(['USD', 'EUR', 'CNY'], '25/12/2026'));

        $this->assertSame(
            [
                'USD' => '78.20',
                'EUR' => '91.06',
                'CNY' => '11.50',
            ],
            Currency::getPricesCompact()
        );

        $prices = Currency::getPrices();
        $this->assertSame('USD', $prices['USD']['Code']);
        $this->assertSame('Доллар США', $prices['USD']['Name']);
        $this->assertSame('78.20', $prices['USD']['Value']);
        $this->assertSame('1', $prices['USD']['Nominal']);
        $this->assertSame('78,2000', $prices['USD']['PureValue']);

        $this->assertCount(1, $this->httpClient->requests);
        $this->assertStringContainsString('date_req=25%2F12%2F2026', $this->httpClient->requests[0]->getUrl());
    }

    public function testSelectCurrencySetReturnsAllCurrenciesForEmptyCodes(): void
    {
        $this->assertTrue(Currency::selectCurrencySet([]));

        $this->assertSame(['USD', 'EUR', 'CNY', 'KZT'], array_keys(Currency::getPricesCompact()));
        $this->assertNotEmpty(Currency::$cbr_response_raw_data);
    }

    public function testSelectCurrencySetThrowsOnHttpError(): void
    {
        $this->httpClient->httpCode = 500;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('[HTTP] Error');

        Currency::selectCurrencySet(['USD']);
    }

    public function testSelectCurrencySetThrowsOnInvalidXml(): void
    {
        $this->httpClient->body = '<ValCurs><broken';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid XML response');

        Currency::selectCurrencySet(['USD']);
    }

    public function testSelectCurrencySetThrowsOnEmptyDataset(): void
    {
        $this->httpClient->body = '<?xml version="1.0" encoding="UTF-8"?><ValCurs Date="25/12/2026"></ValCurs>';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('CBR API returns empty data');

        Currency::selectCurrencySet(['USD']);
    }

    public function testFormatMoneyUsesCurrencyMetadata(): void
    {
        $this->assertSame('$1,234.50', Currency::formatMoney(1234.5, 'USD'));
        $this->assertSame('-$1,234.50', Currency::formatMoney(-1234.5, 'USD'));
        $this->assertSame('€78,20', Currency::formatMoney('78,2', 'EUR'));
        $this->assertSame('78,20 ₽', Currency::formatMoney(78.2, 'RUB'));
        $this->assertSame('¥11.50', Currency::formatMoney(11.5, 'CNY'));
        $this->assertSame('¥1,234', Currency::formatMoney(1234, 'JPY'));
        $this->assertSame('$0.00', Currency::formatMoney(-0.001, 'USD'));
        $this->assertSame('12.00 ZZZ', Currency::formatMoney(12, 'ZZZ'));
    }

    public function testFormatMoneySimpleOmitsSymbol(): void
    {
        $this->assertSame('1,234.50', Currency::formatMoneySimple(1234.5, 'USD'));
        $this->assertSame('1.234,50', Currency::formatMoneySimple(1234.5, 'EUR'));
        $this->assertSame('-1.234,50', Currency::formatMoneySimple(-1234.5, 'RUB'));
    }

    public function testMoneyFormatWithLocaleReturnsString(): void
    {
        $result = Currency::money_format_with_locale('%.2i', 1234.5);

        $this->assertIsString($result);
        $this->assertStringContainsString('1', $result);
    }
}
