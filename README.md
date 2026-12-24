# AJUR Media Steamboat Currency Toolkit

Курсы валют ЦБР, их кэширование в файл и форматирование сумм по метаданным валют.

Требования: PHP 8.2+, расширения `ext-curl`, `ext-json`, `ext-simplexml`, пакет `psr/log`.

## Методы

### `Currency::init(array $options = [], ?LoggerInterface $logger = null, ?HttpClientInterface $httpClient = null): void`

Инициализирует опции, логгер и (опционально) HTTP-клиент. Логгер можно не передавать — при первом использовании будет создан `NullLogger`. HTTP-клиент по умолчанию — `CurlHttpClient` с таймаутами подключения 5 сек. и запроса 15 сек.; свой клиент (`HttpClientInterface`) можно передать для тестов или кастомной реализации.

Опции:

- `locale` — локаль для legacy-форматирования, по умолчанию `ru_RU`.
- `out_format` — формат `sprintf()` для `format_method = legacy`, по умолчанию `%01.2f`.
- `format_method`:
  - `legacy` (по умолчанию) — форматирование через `sprintf(out_format, ...)`;
  - `meta` — форматирование по метаданным валюты (`formatMoneySimple()`);
  - `numfmt` — псевдоним `meta` (оставлен для совместимости).

### `Currency::selectCurrencySet(array $codes = [], ?string $fetch_date = null): bool`

Загружает данные с ЦБР и выбирает валюты с указанными символьными кодами (в верхнем регистре, например `['USD', 'EUR', 'CNY']`). Пустой `$codes` выбирает все валюты из фида. `$fetch_date` — дата в формате `d/m/Y`; по умолчанию текущая дата.

При ошибке HTTP, невалидном XML или пустом наборе данных выбрасывает `RuntimeException`.

CNY в фиде ЦБР имеет внутренний ID `R01375`, но выбирается по символьному коду `CNY`.

### `Currency::getPrices(): array`

Полные данные по выбранным валютам: `Code`, `Name`, `Value`, `Nominal`, `PureValue`.

### `Currency::getPricesCompact(): array`

Компактные данные вида `['USD' => '78.20', 'EUR' => '91.06', ...]`.

### `Currency::storeFile(string $filename): int`

Сохраняет загруженные валюты в JSON-файл атомарно: запись во временный файл в той же директории и `rename()`. Возвращает число записанных байт или `-1` при ошибке (причина пишется в логгер).

### `Currency::loadFile(string $filename): array`

Загружает данные из файла и форматирует значения согласно `format_method`. Если файл отсутствует, нечитаем, содержит битый JSON или неверную структуру — возвращает `[]` и пишет причину в логгер.

### `Currency::formatMoney(float|int|string $amount, string $currencyCode): string`

Форматирует сумму с символом валюты по метаданным (`symbol`, `precision`, разделители).

```php
Currency::formatMoney(1234.5, 'USD'); // $1,234.50
Currency::formatMoney(78.2, 'EUR');   // €78,20
Currency::formatMoney(78.2, 'RUB');   // 78,20 ₽
Currency::formatMoney(11.5, 'CNY');   // ¥11.50
```

### `Currency::formatMoneySimple(float|int|string $amount, string $currencyCode): string`

То же без символа валюты.

Метаданные 54 валют из фида ЦБР и `RUB` взяты из `akaunting/laravel-money` (MIT), см. `LICENSE-akaunting.md`.

### `Currency::money_format_with_locale($format, $number): mixed`

Устаревший метод форматирования по локали. Помечен `@deprecated`; для нового кода используйте `formatMoney()` / `formatMoneySimple()`.

## Использование

### Получение данных (в cron)

```php
use AJUR\Toolkit\Currency;

Currency::init([], $logger);

try {
    Currency::selectCurrencySet(['USD', 'EUR', 'CNY']);
    $bytes = Currency::storeFile('data.json');
    if ($bytes < 0) {
        $logger->error('Не удалось сохранить курсы валют');
    }
} catch (RuntimeException $e) {
    $logger->error('Не удалось получить курсы ЦБР', ['exception' => $e]);
}
```

### Загрузка данных из файла (в движке)

```php
use AJUR\Toolkit\Currency;

Currency::init([], $logger);

$currency = Currency::loadFile(getenv('STORAGE.CURRENCY'));
if ($currency === []) {
    $logger->warning('Курсы валют не загружены');
}
```

### Форматирование

```php
use AJUR\Toolkit\Currency;

Currency::init(['format_method' => 'meta']);

$rates = Currency::loadFile(getenv('STORAGE.CURRENCY'));
echo Currency::formatMoney($rates['CNY'] ?? 0, 'CNY');
```

## Тесты

```bash
composer test
# или
make test
```

Тесты PHPUnit офлайн: HTTP-клиент подменяется моком, фикстуры лежат в `tests/fixtures`.
