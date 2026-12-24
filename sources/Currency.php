<?php

namespace AJUR\Toolkit;

use DateTime;
use Mj4444\SimpleHttpClient\Contracts\HttpClientInterface;
use Mj4444\SimpleHttpClient\CurlHttpClient;
use Mj4444\SimpleHttpClient\HttpRequest\HttpRequest;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

class Currency implements CurrencyInterface
{
    use CurrencyMetadataTrait;

    /**
     * @var array [
     * - locale - локаль, по умолчанию ru_RU
     * - out_format - формат sprintf для legacy-режима
     * - format_method - legacy | meta | numfmt (alias meta)
     * ]
     */
    private static array $options = [
        'out_format'                    =>  "%01.2f",
        'format_method'                 =>  'legacy',
        'locale'                        =>  'ru_RU'
    ];

    /**
     * @var array Список валют, общий вид
     */
    private static array $cbr_prices = [];

    /**
     * @var array Список валют, компактный вид
     */
    private static array $cbr_prices_compact = [];

    /**
     * @var array Отладочный набор данных
     */
    private static array $cbr_prices_full = [];

    /**
     * @var array Полный набор данных
     */
    public static array $cbr_response_raw_data = [];

    /**
     * @var LoggerInterface|null
     */
    private static ?LoggerInterface $logger = null;

    /**
     * @var HttpClientInterface|null
     */
    private static ?HttpClientInterface $httpClient = null;

    private const HTTP_CONNECT_TIMEOUT_MS = 5000;
    private const HTTP_TIMEOUT_MS = 15000;

    /**
     * @param array $options
     * @param LoggerInterface|null $logger
     * @param HttpClientInterface|null $httpClient
     * @return void
     */
    public static function init(
        array $options = [],
        ?LoggerInterface $logger = null,
        ?HttpClientInterface $httpClient = null
    ): void {
        /*self::$options['locale']
            = array_key_exists('locale', $options)
            ? $options['locale']
            : 'ru_RU';

        setlocale(LC_MONETARY, self::$options['locale']);

        self::$options['out_format']
            = array_key_exists('out_format', $options)
            ? $options['out_format']
            : "%01.2f";

        self::$options['format_method']
            = array_key_exists('format_method', $options)
            ? $options['format_method']
            : 'legacy';*/

        self::$options = [
            ...self::$options,
            ...$options
        ];

        if (!in_array(self::$options['format_method'], ['legacy', 'meta', 'numfmt'], true)) {
            self::$options['format_method'] = 'legacy';
        }

        setlocale(LC_MONETARY, self::$options['locale']);

        /*self::$logger
            = $logger instanceof LoggerInterface
            ? $logger
            : new NullLogger();*/

        self::$logger = $logger ?? new NullLogger();
        self::$httpClient = $httpClient;
    }

    /**
     * Возвращает логгер; при отсутствии инициализации использует NullLogger.
     *
     * @return LoggerInterface
     */
    private static function logger(): LoggerInterface
    {
        return self::$logger ??= new NullLogger();
    }

    /**
     * Возвращает HTTP-клиент с таймаутами по умолчанию.
     *
     * @return HttpClientInterface
     */
    private static function httpClient(): HttpClientInterface
    {
        return self::$httpClient ??= (new CurlHttpClient())
            ->setConnectTimeout(self::HTTP_CONNECT_TIMEOUT_MS)
            ->setTimeout(self::HTTP_TIMEOUT_MS);
    }

    /**
     * Фильтрует набор данных из ЦБР на предмет валют по набору кодов
     *
     * @param array $codes
     * @param string|null $fetch_date
     * @return bool
     */
    public static function selectCurrencySet(array $codes = [], ?string $fetch_date = null): bool
    {
        $daily = self::loadCurrencyDataset($fetch_date);

        if (!$daily || !array_key_exists('Valute', $daily) || !is_array($daily['Valute'])) {
            throw new RuntimeException("[ERROR] CBR API returns empty data");
        }

        $cbr_prices = [];
        $cbr_prices_compact = [];

        $cbr_prices_full = array_filter($daily['Valute'], function ($price) use (&$cbr_prices, &$cbr_prices_compact, $codes) {
            if (empty($codes) || in_array($price['CharCode'], $codes, true)) {
                $_code = $price['CharCode'];
                $cbr_prices[ $_code ] = [
                    'Code'      =>  $price['CharCode'],
                    'Name'      =>  $price['Name'],
                    'Value'     =>  self::formatCurrencyValue($price['Value']),
                    'Nominal'   =>  $price['Nominal'],
                    'PureValue' =>  $price['Value']
                ];

                $cbr_prices_compact[ $_code ] = self::formatCurrencyValue($price['Value']);
                return true;
            }
            return false;
        });

        self::$cbr_prices = $cbr_prices;
        self::$cbr_prices_full = $cbr_prices_full;
        self::$cbr_prices_compact = $cbr_prices_compact;
        return true;
    }

    /**
     * Возвращает информацию о загруженных валютах
     *
     * @return array
     */
    public static function getPrices():array
    {
        return self::$cbr_prices;
    }

    /**
     * Возвращает информацию о загруженных валютах в компактном виде
     *
     * @return mixed
     */
    public static function getPricesCompact():array
    {
        return self::$cbr_prices_compact;
    }

    /**
     * Сохраняет данные в файл
     *
     * @param string $filename
     * @return int
     */
    public static function storeFile(string $filename): int
    {
        $asset = [
            'update_ts'     =>  time(),
            'update_time'   =>  (new DateTime())->format('Y-m-d H-i-s'),
            'summary'       =>  self::getPricesCompact(),
            'data'          =>  self::getPrices()
        ];

        try {
            $json = json_encode(
                $asset,
                JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (\Throwable $e) {
            self::logger()->error('[ERROR] Store Currency', ['message' => $e->getMessage(), 'exception' => $e]);
            return -1;
        }

        $directory = dirname($filename);
        if ($filename === '' || !is_dir($directory) || !is_writable($directory)) {
            self::logger()->error('[ERROR] Store Currency: directory is not writable', ['filename' => $filename]);
            return -1;
        }

        $temp = @tempnam($directory, '.currency-');
        if ($temp === false) {
            self::logger()->error('[ERROR] Store Currency: cannot create temporary file', ['filename' => $filename]);
            return -1;
        }

        try {
            $writtenBytes = file_put_contents($temp, $json);
            if ($writtenBytes === false) {
                @unlink($temp);
                self::logger()->error('[ERROR] Store Currency: cannot write temporary file', ['filename' => $filename]);
                return -1;
            }

            if (file_exists($filename)) {
                $mode = fileperms($filename) & 0777;
                if ($mode !== 0) {
                    @chmod($temp, $mode);
                }
            } else {
                @chmod($temp, 0666 & ~umask());
            }

            if (!@rename($temp, $filename)) {
                @unlink($temp);
                self::logger()->error('[ERROR] Store Currency: cannot replace target file', ['filename' => $filename]);
                return -1;
            }

            return $writtenBytes;
        } catch (\Throwable $e) {
            @unlink($temp);
            self::logger()->error('[ERROR] Store Currency', ['message' => $e->getMessage(), 'exception' => $e]);
            return -1;
        }
    }

    /**
     * Загружает данные из файла
     *
     * @param string $filename
     * @return array
     */
    public static function loadFile(string $filename): array
    {
        $current_currency = [];

        try {
            if (empty($filename)) {
                throw new RuntimeException( "Currency file not defined (null or empty string given)", 4 );
            }

            if (!is_file($filename)) {
                throw new RuntimeException("Currency file `{$filename}` not found", 1);
            }

            if (!is_readable($filename)) {
                throw new RuntimeException("Currency file `{$filename}` not readable", 1);
            }

            $file_content = file_get_contents($filename);
            if ($file_content === false) {
                throw new RuntimeException( "Currency file `{$filename}` can't be retrieved", 1 );
            }

            $file_content = json_decode($file_content, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($file_content)) {
                throw new RuntimeException( "Currency data can't be parsed", 2 );
            }

            if (!array_key_exists('summary', $file_content) || !is_array($file_content['summary'])) {
                throw new RuntimeException( "Currency file does not contain DATA section", 3 );
            }

            $formatted = [];
            foreach ($file_content['summary'] as $currency_code => $currency_data) {
                if (!is_string($currency_code) || $currency_code === '' || !is_numeric($currency_data)) {
                    throw new RuntimeException("Currency data has invalid summary entry", 2);
                }
                $formatted[$currency_code] = self::formatFileValue($currency_data, $currency_code);
            }
            $current_currency = $formatted;

        } catch (\Throwable $e) {
            self::logger()->error('[ERROR] Load Currency', ['message' => $e->getMessage(), 'exception' => $e]);
            $current_currency = [];
        }

        return $current_currency;
    }

    /**
     * @param string|null $fetch_date
     * @return array
     */
    private static function loadCurrencyDataset(?string $fetch_date): array
    {
        $fetchDate = $fetch_date ?? (new DateTime())->format('d/m/Y');
        $request = new HttpRequest(self::CBR_URL, ['date_req' => $fetchDate]);

        try {
            $response = self::httpClient()->request($request);
            $response->checkHttpCode(200);
            $body = $response->getBody();
        } catch (\Throwable $e) {
            throw new RuntimeException('[HTTP] Error: ' . $e->getMessage(), (int)$e->getCode(), $e);
        }

        try {
            $previousUseErrors = libxml_use_internal_errors(true);
            try {
                $xml = simplexml_load_string($body);
                $xmlErrors = libxml_get_errors();
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previousUseErrors);
            }

            if ($xml === false) {
                $errorMessage = isset($xmlErrors[0]) ? trim($xmlErrors[0]->message) : 'Unknown XML error';
                throw new RuntimeException('[CBR] Invalid XML response: ' . $errorMessage);
            }

            $json = json_encode($xml);
            if ($json === false) {
                throw new RuntimeException('[CBR] Cannot encode XML response');
            }

            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new RuntimeException('[CBR] Invalid XML response: ' . $e->getMessage(), 0, $e);
        }

        self::$cbr_response_raw_data = is_array($data) ? $data : [];

        return self::$cbr_response_raw_data;
    }

    /**
     * Форматирует числовое значение по метаданным валюты.
     *
     * @param float|int|string $amount
     * @param string $currencyCode
     * @param bool $withSymbol
     * @return string
     */
    private static function formatAmountByMetadata(float|int|string $amount, string $currencyCode, bool $withSymbol): string
    {
        if (is_string($amount)) {
            $amount = str_replace(',', '.', $amount);
        }

        $metadata = self::currencyMetadata($currencyCode);
        $value = round((float)$amount, $metadata['precision']);
        if ($value == 0.0) {
            $value = 0.0;
        }

        $negative = $value < 0;
        $formatted = number_format(
            abs($value),
            $metadata['precision'],
            $metadata['decimal_mark'],
            $metadata['thousands_separator']
        );

        if (!$withSymbol) {
            return ($negative ? '-' : '') . $formatted;
        }

        $symbol = $metadata['symbol'];
        $symbolSuffix = $symbol === '' ? '' : ' ' . $symbol;

        if ($metadata['symbol_first']) {
            return ($negative ? '-' : '') . $symbol . $formatted;
        }

        return ($negative ? '-' : '') . $formatted . $symbolSuffix;
    }

    /**
     * Форматирует сумму с символом валюты по метаданным.
     *
     * @param float|int|string $amount
     * @param string $currencyCode
     * @return string
     */
    public static function formatMoney(float|int|string $amount, string $currencyCode): string
    {
        return self::formatAmountByMetadata($amount, $currencyCode, true);
    }

    /**
     * Форматирует сумму без символа валюты по метаданным.
     *
     * @param float|int|string $amount
     * @param string $currencyCode
     * @return string
     */
    public static function formatMoneySimple(float|int|string $amount, string $currencyCode): string
    {
        return self::formatAmountByMetadata($amount, $currencyCode, false);
    }

    /**
     * Форматирует значение из файла согласно выбранному format_method.
     *
     * @param mixed $value
     * @param string $currencyCode
     * @return string
     */
    private static function formatFileValue(mixed $value, string $currencyCode): string
    {
        $method = self::$options['format_method'];

        if ($method === 'meta' || $method === 'numfmt') {
            return self::formatMoneySimple($value, $currencyCode);
        }

        return sprintf(self::$options['out_format'], $value);
    }

    /**
     * Форматирует
     *
     * @param $value
     * @return string
     */
    private static function formatCurrencyValue($value): string
    {
        return number_format(
            str_replace(
                ',',
                '.',
                $value
            ),
            2,
            '.',
            ''
        );
    }

    /**
     * Форматирует деньги с учетом параметров локали.
     * Это НЕ числовое форматирование
     *
     * @param $format
     * @param $number
     * @return array|mixed|string|string[]
     * @deprecated Use formatMoney() or formatMoneySimple() instead.
     */
    public static function money_format_with_locale($format, $number): mixed
    {
        $regex  = '/%((?:[\^!\-]|\+|\(|\=.)*)([0-9]+)?(?:#([0-9]+))?(?:\.([0-9]+))?([in%])/';
        if (setlocale(LC_MONETARY, 0) == 'C') {
            setlocale(LC_MONETARY, '');
        }
        $locale = localeconv();
        $decimalPoint = (string)($locale['mon_decimal_point'] ?? '');
        if ($decimalPoint === '') {
            $decimalPoint = '.';
        }
        $thousandsSeparator = (string)($locale['mon_thousands_sep'] ?? '');

        preg_match_all($regex, (string) $format, $matches, PREG_SET_ORDER);
        foreach ($matches as $fmatch) {
            $value = (float)$number;
            $flags = [
                'fillchar'  => preg_match('/\=(.)/', $fmatch[1], $match) ? $match[1] : ' ',
                'nogroup'   => str_contains($fmatch[1], '^'),
                'usesignal' => preg_match('/\+|\(/', $fmatch[1], $match) ? $match[0] : '+',
                'nosimbol'  => str_contains($fmatch[1], '!'),
                'isleft'    => str_contains($fmatch[1], '-')
            ];
            $width = (int)($fmatch[2] ?? 0);
            $left = (int)($fmatch[3] ?? 0);
            $right = trim((string)($fmatch[4] ?? '')) === ''
                ? (int)($locale['int_frac_digits'] ?? 2)
                : (int)$fmatch[4];
            $conversion = $fmatch[5];

            $positive = true;
            if ($value < 0) {
                $positive = false;
                $value  *= -1;
            }
            $letter = $positive ? 'p' : 'n';

            $prefix = $suffix = $cprefix = $csuffix = $signal = '';

            $signal = $positive ? $locale['positive_sign'] : $locale['negative_sign'];
            switch (true) {
                case $locale["{$letter}_sign_posn"] == 1 && $flags['usesignal'] == '+':
                    $prefix = $signal;
                    break;
                case $locale["{$letter}_sign_posn"] == 2 && $flags['usesignal'] == '+':
                    $suffix = $signal;
                    break;
                case $locale["{$letter}_sign_posn"] == 3 && $flags['usesignal'] == '+':
                    $cprefix = $signal;
                    break;
                case $locale["{$letter}_sign_posn"] == 4 && $flags['usesignal'] == '+':
                    $csuffix = $signal;
                    break;
                case $flags['usesignal'] == '(' && $letter === 'n':
                case $locale["{$letter}_sign_posn"] == 0:
                    $prefix = '(';
                    $suffix = ')';
                    break;
            }
            if (!$flags['nosimbol']) {
                $currency = $cprefix . ($conversion == 'i' ? $locale['int_curr_symbol'] : $locale['currency_symbol'] ) . $csuffix;
            } else {
                $currency = '';
            }
            $space  = $locale["{$letter}_sep_by_space"] ? ' ' : '';

            $value = number_format(
                $value,
                $right,
                $decimalPoint,
                $flags['nogroup'] ? '' : $thousandsSeparator
            );
            $value = explode($decimalPoint, $value);

            $n = strlen((string) $prefix) + strlen($currency) + strlen($value[0]);
            if ($left > 0 && $left > $n) {
                $value[0] = str_repeat($flags['fillchar'], $left - $n) . $value[0];
            }
            $value = implode($decimalPoint, $value);
            if ($locale["{$letter}_cs_precedes"]) {
                $value = $prefix . $currency . $space . $value . $suffix;
            } else {
                $value = $prefix . $value . $space . $currency . $suffix;
            }
            if ($width > 0) {
                $value = str_pad(
                    $value,
                    $width,
                    $flags['fillchar'],
                    $flags['isleft'] ? STR_PAD_RIGHT : STR_PAD_LEFT
                );
            }

            $format = str_replace($fmatch[0], $value, $format);
        }
        return $format;
    }
}

# -eof- #
