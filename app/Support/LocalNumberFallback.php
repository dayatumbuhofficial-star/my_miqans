<?php

namespace Illuminate\Support;

use Illuminate\Support\Traits\Macroable;

if (! extension_loaded('intl') && ! class_exists(Number::class, false)) {
    /**
     * Native PHP fallback for Illuminate\Support\Number when ext-intl is unavailable
     * (e.g., Windows Smart App Control blocking php_intl.dll on localhost).
     * When ext-intl IS loaded (e.g., production), Laravel's native Number class is used.
     */
    class Number
    {
        use Macroable;

        protected static $locale = 'en';

        protected static $currency = 'USD';

        public static function format(int|float $number, ?int $precision = null, ?int $maxPrecision = null, ?string $locale = null)
        {
            $activeLocale = strtolower((string) ($locale ?? static::$locale));
            $isIndonesian = str_starts_with($activeLocale, 'id');
            $decimalSep = $isIndonesian ? ',' : '.';
            $thousandSep = $isIndonesian ? '.' : ',';

            if (! is_null($precision)) {
                return number_format((float) $number, $precision, $decimalSep, $thousandSep);
            }

            if (! is_null($maxPrecision)) {
                $formatted = number_format((float) $number, $maxPrecision, $decimalSep, $thousandSep);
                if (str_contains($formatted, $decimalSep)) {
                    $formatted = rtrim(rtrim($formatted, '0'), $decimalSep);
                }

                return $formatted;
            }

            if (is_int($number) || floor((float) $number) === (float) $number) {
                return number_format((float) $number, 0, $decimalSep, $thousandSep);
            }

            $parts = explode('.', (string) $number);
            $decimals = isset($parts[1]) ? strlen(rtrim($parts[1], '0')) : 0;

            return number_format((float) $number, $decimals, $decimalSep, $thousandSep);
        }

        public static function parse(string $string, ?int $type = null, ?string $locale = null): int|float|false
        {
            $activeLocale = strtolower((string) ($locale ?? static::$locale));
            $isIndonesian = str_starts_with($activeLocale, 'id');
            $normalized = $isIndonesian
                ? str_replace(['.', ','], ['', '.'], trim($string))
                : str_replace(',', '', trim($string));

            if (! is_numeric($normalized)) {
                return false;
            }

            return str_contains($normalized, '.') ? (float) $normalized : (int) $normalized;
        }

        public static function parseInt(string $string, ?string $locale = null): int|false
        {
            $parsed = static::parse($string, null, $locale);

            return $parsed === false ? false : (int) $parsed;
        }

        public static function parseFloat(string $string, ?string $locale = null): float|false
        {
            $parsed = static::parse($string, null, $locale);

            return $parsed === false ? false : (float) $parsed;
        }

        public static function spell(int|float $number, ?string $locale = null, ?int $after = null, ?int $until = null)
        {
            return (string) $number;
        }

        public static function ordinal(int|float $number, ?string $locale = null)
        {
            return (string) $number;
        }

        public static function spellOrdinal(int|float $number, ?string $locale = null)
        {
            return (string) $number;
        }

        public static function percentage(int|float $number, int $precision = 0, ?int $maxPrecision = null, ?string $locale = null)
        {
            return static::format($number, $precision, $maxPrecision, $locale) . '%';
        }

        public static function currency(int|float $number, string $in = '', ?string $locale = null, ?int $precision = null)
        {
            $currency = strtoupper($in ?: static::$currency);
            $prec = $precision ?? ($currency === 'IDR' ? 0 : 2);
            $formatted = static::format($number, $prec, null, $locale);

            return match ($currency) {
                'IDR' => 'Rp' . $formatted,
                'USD' => '$' . $formatted,
                default => $currency . ' ' . $formatted,
            };
        }

        public static function fileSize(int|float $bytes, int $precision = 0, ?int $maxPrecision = null)
        {
            $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
            for ($i = 0; ($bytes / 1024) > 0.9 && ($i < count($units) - 1); $i++) {
                $bytes /= 1024;
            }

            return sprintf('%s %s', static::format($bytes, $precision, $maxPrecision), $units[$i]);
        }

        public static function abbreviate(int|float $number, int $precision = 0, ?int $maxPrecision = null)
        {
            return static::forHumans($number, $precision, $maxPrecision, abbreviate: true);
        }

        public static function forHumans(int|float $number, int $precision = 0, ?int $maxPrecision = null, bool $abbreviate = false)
        {
            return static::summarize($number, $precision, $maxPrecision, $abbreviate ? [
                3 => 'K',
                6 => 'M',
                9 => 'B',
                12 => 'T',
                15 => 'Q',
            ] : [
                3 => ' thousand',
                6 => ' million',
                9 => ' billion',
                12 => ' trillion',
                15 => ' quadrillion',
            ]);
        }

        protected static function summarize(int|float $number, int $precision = 0, ?int $maxPrecision = null, array $units = [])
        {
            if (empty($units)) {
                $units = [
                    3 => 'K',
                    6 => 'M',
                    9 => 'B',
                    12 => 'T',
                    15 => 'Q',
                ];
            }

            switch (true) {
                case floatval($number) === 0.0:
                    return $precision > 0 ? static::format(0, $precision, $maxPrecision) : '0';
                case $number < 0:
                    return sprintf('-%s', static::summarize(abs($number), $precision, $maxPrecision, $units));
                case $number >= 1e15:
                    return sprintf('%s' . end($units), static::summarize($number / 1e15, $precision, $maxPrecision, $units));
            }

            $numberExponent = floor(log10($number));
            $displayExponent = $numberExponent - ($numberExponent % 3);
            $numberExponent -= $displayExponent;
            $num = $number / pow(10, $displayExponent);

            if ($num >= 1000) {
                $num /= 1000;
                $displayExponent += 3;
            }

            $unit = $units[$displayExponent] ?? '';

            return trim(sprintf('%s%s', static::format($num, $precision, $maxPrecision), $unit));
        }

        public static function clamp(int|float $number, int|float $min, int|float $max)
        {
            return min(max($number, $min), $max);
        }

        public static function pairs(int|float $to, int|float $by, int|float $start = 0, int|float $offset = 1)
        {
            $values = [];
            for ($lower = $start; $lower < $to; $lower += $by) {
                $upper = $lower + $by - $offset;
                if ($upper > $to) {
                    $upper = $to;
                }
                $values[] = [$lower, $upper];
            }

            return $values;
        }

        public static function trim(int|float $number)
        {
            return json_decode(json_encode($number));
        }

        public static function withLocale(string $locale, callable $callback)
        {
            $previousLocale = static::$locale;
            static::useLocale($locale);

            try {
                return $callback();
            } finally {
                static::useLocale($previousLocale);
            }
        }

        public static function withCurrency(string $currency, callable $callback)
        {
            $previousCurrency = static::$currency;
            static::useCurrency($currency);

            try {
                return $callback();
            } finally {
                static::useCurrency($previousCurrency);
            }
        }

        public static function useLocale(string $locale)
        {
            static::$locale = $locale;
        }

        public static function useCurrency(string $currency)
        {
            static::$currency = $currency;
        }

        public static function defaultLocale()
        {
            return static::$locale;
        }

        public static function defaultCurrency()
        {
            return static::$currency;
        }
    }
}
