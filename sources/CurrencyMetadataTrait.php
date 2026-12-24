<?php

declare(strict_types=1);

namespace AJUR\Toolkit;

/**
 * Currency metadata for CBR daily rates and RUB.
 *
 * Adapted from akaunting/laravel-money config/money.php.
 * Copyright (c) 2015 Ricardo Gobbo de Souza
 * Copyright (c) 2017 Akaunting
 * Licensed under the MIT License (see LICENSE-akaunting.md).
 */
trait CurrencyMetadataTrait
{
    /**
     * @var array<string, array{symbol: string, symbol_first: bool, precision: int, decimal_mark: string, thousands_separator: string}>
     */
    protected static array $currencyMetadata = [
        'AUD' => ['symbol' => '$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ' '],
        'AZN' => ['symbol' => '₼', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'DZD' => ['symbol' => 'د.ج', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'GBP' => ['symbol' => '£', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'AMD' => ['symbol' => 'դր.', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'BHD' => ['symbol' => 'ب.د', 'symbol_first' => true, 'precision' => 3, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'BYN' => ['symbol' => 'Br', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => ' '],
        'BOB' => ['symbol' => 'Bs.', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'BRL' => ['symbol' => 'R$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'HUF' => ['symbol' => 'Ft', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'VND' => ['symbol' => '₫', 'symbol_first' => true, 'precision' => 0, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'HKD' => ['symbol' => '$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'GEL' => ['symbol' => '₾', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'DKK' => ['symbol' => 'kr', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'AED' => ['symbol' => 'د.إ', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'USD' => ['symbol' => '$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'EUR' => ['symbol' => '€', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'EGP' => ['symbol' => 'ج.م', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'INR' => ['symbol' => '₹', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'IDR' => ['symbol' => 'Rp', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'IRR' => ['symbol' => '﷼', 'symbol_first' => true, 'precision' => 0, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'KZT' => ['symbol' => '₸', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'CAD' => ['symbol' => '$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'QAR' => ['symbol' => 'ر.ق', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'KGS' => ['symbol' => 'som', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'CNY' => ['symbol' => '¥', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'CUP' => ['symbol' => '$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'MDL' => ['symbol' => 'L', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'MNT' => ['symbol' => '₮', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'NGN' => ['symbol' => '₦', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'NZD' => ['symbol' => '$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'NOK' => ['symbol' => 'kr', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'OMR' => ['symbol' => 'ر.ع.', 'symbol_first' => true, 'precision' => 3, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'PLN' => ['symbol' => 'zł', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => ' '],
        'SAR' => ['symbol' => 'ر.س', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'RON' => ['symbol' => 'Lei', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'XDR' => ['symbol' => 'SDR', 'symbol_first' => false, 'precision' => 0, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'SGD' => ['symbol' => '$', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'TJS' => ['symbol' => 'ЅМ', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'THB' => ['symbol' => '฿', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'BDT' => ['symbol' => '৳', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'TRY' => ['symbol' => '₺', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'TMT' => ['symbol' => 'T', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'UZS' => ['symbol' => 'so\'m', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'UAH' => ['symbol' => '₴', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'CZK' => ['symbol' => 'Kč', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
        'SEK' => ['symbol' => 'kr', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => ' '],
        'CHF' => ['symbol' => 'CHF', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'ETB' => ['symbol' => 'Br', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'RSD' => ['symbol' => 'РСД', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'ZAR' => ['symbol' => 'R', 'symbol_first' => true, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'KRW' => ['symbol' => '₩', 'symbol_first' => true, 'precision' => 0, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'JPY' => ['symbol' => '¥', 'symbol_first' => true, 'precision' => 0, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'MMK' => ['symbol' => 'K', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => '.', 'thousands_separator' => ','],
        'RUB' => ['symbol' => '₽', 'symbol_first' => false, 'precision' => 2, 'decimal_mark' => ',', 'thousands_separator' => '.'],
    ];

    /**
     * Returns metadata for a currency; unknown currencies use a safe default.
     *
     * @param string $currencyCode
     * @return array{symbol: string, symbol_first: bool, precision: int, decimal_mark: string, thousands_separator: string}
     */
    protected static function currencyMetadata(string $currencyCode): array
    {
        $currencyCode = strtoupper(trim($currencyCode));

        return self::$currencyMetadata[$currencyCode] ?? [
            "symbol" => $currencyCode,
            "symbol_first" => false,
            "precision" => 2,
            "decimal_mark" => ".",
            "thousands_separator" => "",
        ];
    }
}
