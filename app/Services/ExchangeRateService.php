<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ExchangeRateService
{
    public const CACHE_TTL_HOURS = 12;

    /**
     * In-memory per-request cache of master ILS-based rates (0ms, 0 DB queries inside loops).
     *
     * @var array<string, float>|null
     */
    private static ?array $masterRatesMemory = null;

    /**
     * Curated world currencies for travel agencies with localized names (he, ar, en), symbols, flags, and accent colors.
     *
     * @var array<string, array{symbol: string, flag: string, color: string, he: string, ar: string, en: string, usd_fallback: float}>
     */
    public const WORLD_CURRENCIES = [
        'ILS' => ['symbol' => '₪', 'flag' => '🇮🇱', 'color' => '#0284c7', 'he' => 'שקל חדש', 'ar' => 'شيكل إسرائيلي', 'en' => 'Israeli Shekel', 'usd_fallback' => 3.65],
        'USD' => ['symbol' => '$', 'flag' => '🇺🇸', 'color' => '#059669', 'he' => 'דולר אמריקאי', 'ar' => 'دولار أمريكي', 'en' => 'US Dollar', 'usd_fallback' => 1.00],
        'EUR' => ['symbol' => '€', 'flag' => '🇪🇺', 'color' => '#2563eb', 'he' => 'אירו', 'ar' => 'يورو', 'en' => 'Euro', 'usd_fallback' => 0.92],
        'GBP' => ['symbol' => '£', 'flag' => '🇬🇧', 'color' => '#7c3aed', 'he' => 'לירה שטרלינג', 'ar' => 'جنيه إسترليني', 'en' => 'British Pound', 'usd_fallback' => 0.79],
        'AED' => ['symbol' => 'د.إ', 'flag' => '🇦🇪', 'color' => '#d97706', 'he' => 'דירהם אמירתי', 'ar' => 'درهم إماراتي', 'en' => 'UAE Dirham', 'usd_fallback' => 3.67],
        'JOD' => ['symbol' => 'د.أ', 'flag' => '🇯🇴', 'color' => '#dc2626', 'he' => 'דינר ירדני', 'ar' => 'دينار أردني', 'en' => 'Jordanian Dinar', 'usd_fallback' => 0.71],
        'EGP' => ['symbol' => 'E£', 'flag' => '🇪🇬', 'color' => '#b45309', 'he' => 'לירה מצרית', 'ar' => 'جنيه مصري', 'en' => 'Egyptian Pound', 'usd_fallback' => 49.00],
        'SAR' => ['symbol' => 'ر.س', 'flag' => '🇸🇦', 'color' => '#15803d', 'he' => 'ריאל סעודי', 'ar' => 'ريال سعودي', 'en' => 'Saudi Riyal', 'usd_fallback' => 3.75],
        'QAR' => ['symbol' => 'ر.ق', 'flag' => '🇶🇦', 'color' => '#9f1239', 'he' => 'ריאל קטארי', 'ar' => 'ريال قطري', 'en' => 'Qatari Riyal', 'usd_fallback' => 3.64],
        'TRY' => ['symbol' => '₺', 'flag' => '🇹🇷', 'color' => '#e11d48', 'he' => 'לירה טורקית', 'ar' => 'ليرة تركية', 'en' => 'Turkish Lira', 'usd_fallback' => 35.00],
        'CHF' => ['symbol' => 'CHF', 'flag' => '🇨🇭', 'color' => '#dc2626', 'he' => 'פרנק שווייצרי', 'ar' => 'فرنك سويسري', 'en' => 'Swiss Franc', 'usd_fallback' => 0.88],
        'CAD' => ['symbol' => 'C$', 'flag' => '🇨🇦', 'color' => '#ef4444', 'he' => 'דולר קנדי', 'ar' => 'دולار كندي', 'en' => 'Canadian Dollar', 'usd_fallback' => 1.40],
        'AUD' => ['symbol' => 'A$', 'flag' => '🇦🇺', 'color' => '#0369a1', 'he' => 'דולר אוסטרלי', 'ar' => 'دולار أسترالي', 'en' => 'Australian Dollar', 'usd_fallback' => 1.54],
        'THB' => ['symbol' => '฿', 'flag' => '🇹🇭', 'color' => '#4f46e5', 'he' => 'באט תאילנדי', 'ar' => 'بات تايلندي', 'en' => 'Thai Baht', 'usd_fallback' => 34.50],
        'JPY' => ['symbol' => '¥', 'flag' => '🇯🇵', 'color' => '#be123c', 'he' => 'ין יפני', 'ar' => 'ين ياباني', 'en' => 'Japanese Yen', 'usd_fallback' => 152.00],
        'MAD' => ['symbol' => 'MAD', 'flag' => '🇲🇦', 'color' => '#b91c1c', 'he' => 'דירהם מרוקאי', 'ar' => 'درهم مغربي', 'en' => 'Moroccan Dirham', 'usd_fallback' => 9.90],
        'PLN' => ['symbol' => 'zł', 'flag' => '🇵🇱', 'color' => '#e11d48', 'he' => 'זלוטי פולני', 'ar' => 'زلوتي بولندي', 'en' => 'Polish Zloty', 'usd_fallback' => 4.02],
        'CZK' => ['symbol' => 'Kč', 'flag' => '🇨🇿', 'color' => '#1d4ed8', 'he' => 'קורונה צ\'כית', 'ar' => 'كرونة تشيكية', 'en' => 'Czech Koruna', 'usd_fallback' => 23.40],
        'HUF' => ['symbol' => 'Ft', 'flag' => '🇭🇺', 'color' => '#16a34a', 'he' => 'פורינט הונגרי', 'ar' => 'فورنت مجري', 'en' => 'Hungarian Forint', 'usd_fallback' => 375.00],
        'RON' => ['symbol' => 'lei', 'flag' => '🇷🇴', 'color' => '#ca8a04', 'he' => 'לאו רומני', 'ar' => 'ليو روماني', 'en' => 'Romanian Leu', 'usd_fallback' => 4.60],
    ];

    public const DEFAULT_ENABLED_CURRENCIES = ['ILS', 'USD', 'EUR', 'GBP'];

    public static function isSupported(?string $code): bool
    {
        return filled($code) && isset(self::WORLD_CURRENCIES[strtoupper((string) $code)]);
    }

    public static function getSymbol(?string $code): string
    {
        $upper = strtoupper((string) $code);

        return self::WORLD_CURRENCIES[$upper]['symbol'] ?? ($upper !== '' ? $upper : '$');
    }

    /**
     * @return array{code: string, symbol: string, flag: string, color: string, name: string}
     */
    public static function getCurrencyMeta(string $code, ?string $locale = null): array
    {
        $upper = strtoupper($code);
        $lang = $locale ?: app()->getLocale();
        $lang = in_array($lang, ['he', 'ar', 'en'], true) ? $lang : 'he';
        $meta = self::WORLD_CURRENCIES[$upper] ?? null;

        return [
            'code' => $upper,
            'symbol' => $meta['symbol'] ?? $upper,
            'flag' => $meta['flag'] ?? '💱',
            'color' => $meta['color'] ?? '#f59e0b',
            'name' => $meta[$lang] ?? $upper,
        ];
    }

    public static function getLocalizedLabel(string $code, ?string $locale = null): string
    {
        $upper = strtoupper($code);
        $lang = $locale ?: app()->getLocale();
        $lang = in_array($lang, ['he', 'ar', 'en'], true) ? $lang : 'he';

        if (! isset(self::WORLD_CURRENCIES[$upper])) {
            return $upper;
        }

        $meta = self::WORLD_CURRENCIES[$upper];

        return "{$meta['symbol']} {$upper} ({$meta[$lang]})";
    }

    /**
     * All supported world currencies as [CODE => Localized Label].
     *
     * @return array<string, string>
     */
    public static function allCurrencyOptions(?string $locale = null): array
    {
        $options = [];
        foreach (array_keys(self::WORLD_CURRENCIES) as $code) {
            $options[$code] = self::getLocalizedLabel($code, $locale);
        }

        return $options;
    }

    /**
     * Load the single master exchange-rate table (1 ILS = rate TARGET) once per 12h
     * and cache it in memory for the lifetime of the request so loops never hit HTTP or DB cache.
     *
     * @return array<string, float>
     */
    protected function getMasterRates(): array
    {
        if (! app()->runningUnitTests() && self::$masterRatesMemory !== null) {
            return self::$masterRatesMemory;
        }

        $cacheKey = 'fx_rates_master_v2_ILS';
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached)) {
            if (! app()->runningUnitTests()) {
                self::$masterRatesMemory = $cached;
            }

            return $cached;
        }

        $live = $this->fetchLiveRates('ILS');
        if (! empty($live)) {
            Cache::put($cacheKey, $live, now()->addHours(self::CACHE_TTL_HOURS));
            if (! app()->runningUnitTests()) {
                self::$masterRatesMemory = $live;
            }

            return $live;
        }

        // Fallback cached for 15 minutes so unreachable APIs never stall consecutive requests
        $fallback = $this->buildFallbackRates('ILS');
        Cache::put($cacheKey, $fallback, now()->addMinutes(15));
        if (! app()->runningUnitTests()) {
            self::$masterRatesMemory = $fallback;
        }

        return $fallback;
    }

    /**
     * Get exchange rates relative to a base currency (1 BASE = rate TARGET),
     * derived mathematically from the single cached master rate table (at most 1 HTTP call total).
     *
     * @return array<string, float>
     */
    public function getRates(string $base = 'ILS'): array
    {
        $base = strtoupper(trim($base));
        if (! self::isSupported($base)) {
            $base = 'ILS';
        }

        $master = $this->getMasterRates();
        if ($base === 'ILS') {
            return $master;
        }

        $basePerIls = (float) ($master[$base] ?? 0.0);
        if ($basePerIls <= 0) {
            return $this->buildFallbackRates($base);
        }

        $rebased = [];
        foreach ($master as $code => $perIls) {
            if ($perIls > 0) {
                $rebased[$code] = round($perIls / $basePerIls, 6);
            }
        }
        $rebased[$base] = 1.0;

        return $rebased;
    }

    /**
     * Force-refresh cached exchange rates from live API.
     *
     * @return array<string, float>
     */
    public function refreshRates(string $base = 'ILS'): array
    {
        self::$masterRatesMemory = null;
        Cache::forget('fx_rates_master_v2_ILS');

        return $this->getRates($base);
    }

    /**
     * Exchange rate: 1 unit of $from = ? units of $to.
     */
    public function getRate(string $from, string $to): float
    {
        $fromCode = strtoupper(trim($from));
        $toCode = strtoupper(trim($to));

        if ($fromCode === $toCode || $fromCode === '' || $toCode === '') {
            return 1.0;
        }

        $master = $this->getMasterRates();
        $fromPerIls = (float) ($master[$fromCode] ?? 0.0);
        $toPerIls = (float) ($master[$toCode] ?? 0.0);

        if ($fromPerIls > 0 && $toPerIls > 0) {
            return $toPerIls / $fromPerIls;
        }

        return 1.0;
    }

    /**
     * Convert an amount from one currency to another using live exchange rates.
     */
    public function convert(float $amount, string $from, string $to): float
    {
        if (abs($amount) < 0.00001) {
            return 0.0;
        }

        $fromCode = strtoupper(trim($from));
        $toCode = strtoupper(trim($to));

        if ($fromCode === $toCode) {
            return round($amount, 2);
        }

        return round($amount * $this->getRate($fromCode, $toCode), 2);
    }

    /**
     * @return array<string, float>
     */
    protected function fetchLiveRates(string $base): array
    {
        $connectTimeout = app()->runningUnitTests() ? 1 : 1.5;
        $requestTimeout = app()->runningUnitTests() ? 1 : 2.5;

        try {
            $response = Http::connectTimeout($connectTimeout)
                ->timeout($requestTimeout)
                ->acceptJson()
                ->get("https://open.er-api.com/v6/latest/{$base}");

            if ($response->successful() && is_array($response->json('rates'))) {
                $rates = [];
                foreach ($response->json('rates') as $code => $rate) {
                    if (is_numeric($rate) && (float) $rate > 0) {
                        $rates[strtoupper((string) $code)] = (float) $rate;
                    }
                }
                if (! empty($rates)) {
                    $rates[$base] = 1.0;

                    return $rates;
                }
            }
        } catch (\Throwable) {
        }

        try {
            $response = Http::connectTimeout($connectTimeout)
                ->timeout($requestTimeout)
                ->acceptJson()
                ->get('https://api.frankfurter.app/latest', ['from' => $base]);

            if ($response->successful() && is_array($response->json('rates'))) {
                $rates = [$base => 1.0];
                foreach ($response->json('rates') as $code => $rate) {
                    if (is_numeric($rate) && (float) $rate > 0) {
                        $rates[strtoupper((string) $code)] = (float) $rate;
                    }
                }
                if (count($rates) > 1) {
                    return $rates;
                }
            }
        } catch (\Throwable) {
        }

        return [];
    }

    /**
     * Build deterministic offline fallback rates relative to $base.
     *
     * @return array<string, float>
     */
    protected function buildFallbackRates(string $base): array
    {
        $basePerUsd = self::WORLD_CURRENCIES[$base]['usd_fallback'] ?? 1.0;
        $rates = [];

        foreach (self::WORLD_CURRENCIES as $code => $meta) {
            $rates[$code] = round($meta['usd_fallback'] / $basePerUsd, 6);
        }
        $rates[$base] = 1.0;

        return $rates;
    }
}
