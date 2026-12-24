<?php

namespace AJUR\Toolkit;

use Mj4444\SimpleHttpClient\Contracts\HttpClientInterface;
use Psr\Log\LoggerInterface;

interface CurrencyInterface
{
    /**
     *
     */
    const CBR_URL = 'https://www.cbr.ru/scripts/XML_daily.asp';

    const credentials = [
        // internal codes
        'currencies'    =>  [ 'R01235', 'R01239' ], // usd, euro
        'API_key'       =>  '',
        'URL'           =>  'https://www.cbr.ru/scripts/XML_daily.asp'
    ];

    /**
     * Инициализирует класс.
     * Необязательное действие. Основные значения заданы по умолчанию.
     *
     * @param array $options
     * @param LoggerInterface|null $logger
     * @param HttpClientInterface|null $httpClient
     * @return void
     */
    public static function init(
        array $options = [],
        ?LoggerInterface $logger = null,
        ?HttpClientInterface $httpClient = null
    ): void;

    /**
     * Фильтрует набор данных из ЦБР на предмет валют по набору кодов
     *
     * @param array $codes
     * @param string|null $fetch_date дата в формате d/m/Y
     * @return bool
     */
    public static function selectCurrencySet(array $codes = [], ?string $fetch_date = null): bool;

    /**
     * Возвращает информацию о загруженных валютах
     *
     * @return array
     */
    public static function getPrices():array ;

    /**
     * Возвращает информацию о загруженных валютах в компактном виде
     *
     * @return array
     */
    public static function getPricesCompact():array;

    /**
     * Сохраняет данные в файл
     *
     * @param string $filename
     * @return int
     */
    public static function storeFile(string $filename): int;

    /**
     * Загружает данные из файла
     *
     * @param string $filename
     * @return array
     */
    public static function loadFile(string $filename): array;

    /**
     * Форматирует сумму с символом валюты по метаданным.
     *
     * @param float|int|string $amount
     * @param string $currencyCode
     * @return string
     */
    public static function formatMoney(float|int|string $amount, string $currencyCode): string;

    /**
     * Форматирует сумму без символа валюты по метаданным.
     *
     * @param float|int|string $amount
     * @param string $currencyCode
     * @return string
     */
    public static function formatMoneySimple(float|int|string $amount, string $currencyCode): string;
}