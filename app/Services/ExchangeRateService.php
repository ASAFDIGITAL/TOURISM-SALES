<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ExchangeRateService
{
    public const CACHE_TTL_HOURS = 6;

    /**
     * Curated world currencies for travel agencies with localized names (he, ar, en) and symbols.
     *
     * @var array<string, array{symbol: string, he: string, ar: string, en: string, usd_fallback: float}>
     */
    public const WORLD_CURRENCIES = [
        'ILS' => ['symbol' => '₪', 'he' => 'שקל חדש', 'ar' => 'شيكل إسرائيلي', 'en' => 'Israeli Shekel', 'usd_fallback' => 3.65],
        'USD' => ['symbol' => '$', 'he' => 'דולר אמריקאי', 'ar' => 'دولار أمريكي', 'en' => 'US Dollar', 'usd_fallback' => 1.00],
        'EUR' => ['symbol' => '€', 'he' => 'אירו', 'ar' => 'يورو', 'en' => 'Euro', 'usd_fallback' => 0.92],
        'GBP' => ['symbol' => '£', 'he' => 'לירה שטרלינג', 'ar' => 'جنيه إسترليني', 'en' => 'British Pound', 'usd_fallback' => 0.79],
        'AED' => ['symbol' => 'د.إ', 'he' => 'דירהם אמירתי', 'ar' => 'درهم إماراتي', 'en' => 'UAE Dirham', 'usd_fallback' => 3.67],
        'JOD' => ['symbol' => 'د.أ', 'he' => 'דינר ירדני', 'ar' => 'دينار أردني', 'en' => 'Jordanian Dinar', 'usd_fallback' => 0.71],
        'EGP' => ['symbol' => 'E£', 'he' => 'לירה מצרית', 'ar' => 'جنيه مصري', 'en' => 'Egyptian Pound', 'usd_fallback' => 49.00],
        'SAR' => ['symbol' => 'ر.س', 'he' => 'ריאל סעודי', 'ar' => 'ريال سعودي', 'en' => 'Saudi Riyal', 'usd_fallback' => 3.75],
        'QAR' => ['symbol' => 'ر.ق', 'he' => 'ריאל קטארי', 'ar' => 'ريال قطري', 'en' => 'Qatari Riyal', 'usd_fallback' => 3.64],
        'TRY' => ['symbol' => '₺', 'he' => 'לירה טורקית', 'ar' => 'ليرة تركية', 'en' => 'Turkish Lira', 'usd_fallback' => 35.00],
        'CHF' => ['symbol' => 'CHF', 'he' => 'פרנק שווייצרי', 'ar' => 'فرنك سويسري', 'en' => 'Swiss Franc', 'usd_fallback' => 0.88],
        'CAD' => ['symbol' => 'C$', 'he' => 'דולר קנדי', 'ar' => 'دولار كندي', 'en' => 'Canadian Dollar', 'usd_fallback' => 1.40],
        'AUD' => ['symbol' => 'A$', 'he' => 'דולר אוסטרלי', 'ar' => 'دولار أسترالي', 'en' => 'Australian Dollar', 'usd_fallback' => 1.54],
        'THB' => ['symbol' => '฿', 'he' => 'באט תאילנדי', 'ar' => 'بات تايلندي', 'en' => 'Thai Baht', 'usd_fallback' => 34.50],
        'JPY' => ['symbol' => '¥', 'he' => 'ין יפני', 'ar' => 'ين ياباني', 'en' => 'Japanese Yen', 'usd_fallback' => 152.00],
        'MAD' => ['symbol' => 'MAD', 'he' => 'דירהם מרוקאי', 'ar' => 'درهم مغربي', 'en' => 'Moroccan Dirham', 'usd_fallback' => 9.90],
        'PLN' => ['symbol' => 'zł', 'he' => 'זלוטי פולני', 'ar' => 'زلوتي بولندي', 'en' => 'Polish Zloty', 'usd_fallback' => 4.02],
        'CZK' => ['symbol' => 'Kč', 'he' => 'קורונה צ\'כית', 'ar' => 'كرونة تشيكية', 'en' => 'Czech Koruna', 'usd_fallback' => 23.40],
        'HUF' => ['symbol' => 'Ft', 'he' => 'פורינט הונגרי', 'ar' => 'فورنت مجري', 'en' => 'Hungarian Forint', 'usd_fallback' => 375.00],
        'RON' => ['symbol' => 'lei', 'he' => 'לאו רומני', 'ar' => 'ليو روماني', 'en' => 'Romanian Leu', 'usd_fallback' => 4.60],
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
     * Get exchange rates relative to a base currency (1 BASE = rate TARGET),
     * fetched live from open.er-api.com (primary) / frankfurter.app (secondary) and cached for 6h.
     *
     * @return array<string, float>
     */
    public function getRates(string $base = 'ILS'): array
    {
        $base = strtoupper(trim($base));
        if (! self::isSupported($base)) {
            $base = 'ILS';
        }

        $cacheKey = 'fx_rates_v1_' . $base;

        return Cache::remember($cacheKey, now()->addHours(self::CACHE_TTL_HOURS), function () use ($base): array {
            $live = $this->fetchLiveRates($base);
            if (! empty($live)) {
                return $live;
            }

            return $this->buildFallbackRates($base);
        });
    }

    /**
     * Force-refresh cached exchange rates from live API.
     *
     * @return array<string, float>
     */
    public function refreshRates(string $base = 'ILS'): array
    {
        $base = strtoupper(trim($base));
        if (! self::isSupported($base)) {
            $base = 'ILS';
        }

        Cache::forget('fx_rates_v1_' . $base);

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

        // Fetch rates based on $toCode (1 TO = X FROM), then invert so 1 FROM = (1 / X) TO.
        // Because most calls convert many currencies into the tenant's single base $toCode,
        // keying by $toCode hits ONE single cache entry per tenant!
        $ratesFromTo = $this->getRates($toCode);
        if (isset($ratesFromTo[$fromCode]) && $ratesFromTo[$fromCode] > 0) {
            return 1.0 / (float) $ratesFromTo[$fromCode];
        }

        $ratesFromSource = $this->getRates($fromCode);
        if (isset($ratesFromSource[$toCode]) && $ratesFromSource[$toCode] > 0) {
            return (float) $ratesFromSource[$toCode];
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
        // Primary: Open ExchangeRate API (supports all 20 currencies including ILS, AED, JOD, EGP, SAR, QAR)
        try {
            $response = Http::timeout(app()->runningUnitTests() ? 1 : 4)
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

        // Secondary: Frankfurter (ECB)
        try {
            $response = Http::timeout(app()->runningUnitTests() ? 1 : 4)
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
