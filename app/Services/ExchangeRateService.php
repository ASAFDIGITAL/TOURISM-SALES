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
     * Currencies published directly by the European Central Bank (Frankfurter time-series API).
     *
     * @var array<int, string>
     */
    public const ECB_HISTORY_CURRENCIES = [
        'ILS', 'USD', 'EUR', 'GBP', 'TRY', 'CHF', 'CAD', 'AUD', 'THB', 'JPY', 'PLN', 'CZK', 'HUF', 'RON',
    ];

    /**
     * In-memory per-request cache of historical EUR-based rates per range (0ms inside loops).
     *
     * @var array<int, array<string, array<string, float>>>
     */
    private static array $historyMasterMemory = [];

    /**
     * Force-refresh cached exchange rates from live API.
     *
     * @return array<string, float>
     */
    public function refreshRates(string $base = 'ILS'): array
    {
        self::$masterRatesMemory = null;
        self::$historyMasterMemory = [];
        Cache::forget('fx_rates_master_v2_ILS');
        foreach ([7, 30, 90] as $days) {
            Cache::forget("fx_history_master_v1_{$days}d");
        }

        return $this->getRates($base);
    }

    /**
     * Get historical exchange rate points for a currency pair over $days (7, 30, or 90),
     * computed from a single cached ECB/Frankfurter time-series table with zero extra HTTP calls per pair.
     *
     * @return array{
     *   points: array<int, array{date: string, label: string, rate: float}>,
     *   current: float,
     *   min: float,
     *   max: float,
     *   avg: float,
     *   change: float,
     *   change_pct: float,
     *   is_live_history: bool
     * }
     */
    public function getHistoricalSeries(string $from, string $to, int $days = 30): array
    {
        $fromCode = strtoupper(trim($from));
        $toCode = strtoupper(trim($to));
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $liveRate = $this->getRate($fromCode, $toCode);

        if ($fromCode === $toCode || $fromCode === '' || $toCode === '') {
            return $this->buildFlatSeries($liveRate, $days);
        }

        $historyTable = $this->getMasterHistory($days);
        $isLiveHistory = ! empty($historyTable);
        $points = [];

        if ($isLiveHistory) {
            $liveMaster = $this->getMasterRates();
            $liveUsdPerIls = (float) ($liveMaster['USD'] ?? 0.0);

            foreach ($historyTable as $date => $eurRates) {
                $fromPerEur = $this->resolveRatePerEur($fromCode, $eurRates, $liveMaster, $liveUsdPerIls);
                $toPerEur = $this->resolveRatePerEur($toCode, $eurRates, $liveMaster, $liveUsdPerIls);

                if ($fromPerEur > 0 && $toPerEur > 0) {
                    $rate = round($toPerEur / $fromPerEur, 6);
                    $points[] = [
                        'date' => $date,
                        'label' => date('d/m', strtotime($date)),
                        'rate' => $rate,
                    ];
                }
            }

            // Ensure the series terminates at today's live rate (handles weekends/holidays when ECB doesn't publish)
            $today = now()->toDateString();
            if (! empty($points)) {
                $lastIdx = count($points) - 1;
                if ($points[$lastIdx]['date'] !== $today) {
                    $points[] = [
                        'date' => $today,
                        'label' => now()->format('d/m'),
                        'rate' => round($liveRate, 6),
                    ];
                } else {
                    $points[$lastIdx]['rate'] = round($liveRate, 6);
                }
            }
        }

        if (count($points) < 2) {
            return $this->buildFlatSeries($liveRate, $days);
        }

        return $this->summarizeSeries($points, $liveRate, $isLiveHistory);
    }

    /**
     * Return compact EUR-based daily historical rows (up to $days) for instant client-side charting
     * across any currency pair and range (7D / 30D / 90D) with zero extra HTTP requests.
     *
     * @return array<int, array{date: string, label: string, rates: array<string, float>}>
     */
    public function getClientHistoryTable(int $days = 90): array
    {
        $historyTable = $this->getMasterHistory($days);
        $rows = [];

        foreach ($historyTable as $date => $eurRates) {
            $rows[] = [
                'date' => $date,
                'label' => date('d/m', strtotime($date)),
                'rates' => $eurRates,
            ];
        }

        return $rows;
    }

    /**
     * Build a compact SVG path (viewBox 0 0 72 24) for currency ticker sparklines.
     *
     * @param  array<int, array{date: string, label: string, rate: float}>  $points
     */
    public static function buildSparklinePath(array $points): string
    {
        $count = count($points);
        if ($count < 2) {
            return 'M 2 12 L 70 12';
        }

        $rates = array_column($points, 'rate');
        $min = min($rates);
        $max = max($rates);
        $span = max(0.000001, $max - $min);
        $isFlat = ($max - $min) < ($max * 0.0001);

        $coords = [];
        foreach ($points as $i => $pt) {
            $x = round(2 + ($i / ($count - 1)) * 68, 2);
            $y = $isFlat ? 12.0 : round(21 - (($pt['rate'] - $min) / $span) * 18, 2);
            $coords[] = ($i === 0 ? 'M ' : 'L ') . "{$x} {$y}";
        }

        return implode(' ', $coords);
    }

    /**
     * Resolve 1 EUR = ? $code for a given historical date, using USD peg/cross-ratio for non-ECB currencies.
     *
     * @param  array<string, float>  $eurRates
     * @param  array<string, float>  $liveMaster
     */
    protected function resolveRatePerEur(string $code, array $eurRates, array $liveMaster, float $liveUsdPerIls): float
    {
        if ($code === 'EUR') {
            return 1.0;
        }

        if (isset($eurRates[$code]) && $eurRates[$code] > 0) {
            return (float) $eurRates[$code];
        }

        // Cross-derive non-ECB currencies (AED, SAR, JOD, QAR, EGP, MAD) through USD
        $usdPerEur = (float) ($eurRates['USD'] ?? 0.0);
        $codePerIls = (float) ($liveMaster[$code] ?? 0.0);
        if ($usdPerEur > 0 && $liveUsdPerIls > 0 && $codePerIls > 0) {
            return $usdPerEur * ($codePerIls / $liveUsdPerIls);
        }

        return 0.0;
    }

    /**
     * Load cached EUR-based historical time-series from Frankfurter (ECB) once per 6 hours.
     *
     * @return array<string, array<string, float>>
     */
    protected function getMasterHistory(int $days): array
    {
        if (! app()->runningUnitTests() && array_key_exists($days, self::$historyMasterMemory)) {
            return self::$historyMasterMemory[$days];
        }

        $cacheKey = "fx_history_master_v1_{$days}d";
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            if (! app()->runningUnitTests()) {
                self::$historyMasterMemory[$days] = $cached;
            }

            return $cached;
        }

        $fetched = $this->fetchFrankfurterHistory($days);
        // Cache live history for 6 hours, empty fallback for 15 minutes so offline/timeout never stalls requests
        Cache::put($cacheKey, $fetched, now()->addMinutes(! empty($fetched) ? 360 : 15));

        if (! app()->runningUnitTests()) {
            self::$historyMasterMemory[$days] = $fetched;
        }

        return $fetched;
    }

    /**
     * @return array<string, array<string, float>>
     */
    protected function fetchFrankfurterHistory(int $days): array
    {
        $start = now()->subDays($days + 2)->toDateString();
        $end = now()->toDateString();
        $targets = implode(',', array_values(array_diff(self::ECB_HISTORY_CURRENCIES, ['EUR'])));

        $connectTimeout = app()->runningUnitTests() ? 1 : 1.5;
        $requestTimeout = app()->runningUnitTests() ? 1 : 3.0;

        try {
            $response = Http::connectTimeout($connectTimeout)
                ->timeout($requestTimeout)
                ->acceptJson()
                ->get("https://api.frankfurter.app/{$start}..{$end}", [
                    'from' => 'EUR',
                    'to' => $targets,
                ]);

            $rawRates = $response->successful() ? $response->json('rates') : null;
            if (! is_array($rawRates) || count($rawRates) < 2) {
                return [];
            }

            ksort($rawRates);
            $normalized = [];
            foreach ($rawRates as $date => $dayRates) {
                if (! is_array($dayRates)) {
                    continue;
                }
                $clean = ['EUR' => 1.0];
                foreach ($dayRates as $code => $val) {
                    if (is_numeric($val) && (float) $val > 0) {
                        $clean[strtoupper((string) $code)] = (float) $val;
                    }
                }
                if (count($clean) > 1) {
                    $normalized[(string) $date] = $clean;
                }
            }

            return $normalized;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array{points: array<int, array{date: string, label: string, rate: float}>, current: float, min: float, max: float, avg: float, change: float, change_pct: float, is_live_history: bool}
     */
    protected function buildFlatSeries(float $rate, int $days): array
    {
        $steps = min(max(6, (int) round($days / 5)), 12);
        $points = [];
        for ($i = $steps - 1; $i >= 0; $i--) {
            $d = now()->subDays((int) round(($i / max(1, $steps - 1)) * $days));
            $points[] = [
                'date' => $d->toDateString(),
                'label' => $d->format('d/m'),
                'rate' => round($rate, 6),
            ];
        }

        return $this->summarizeSeries($points, $rate, false);
    }

    /**
     * @param  array<int, array{date: string, label: string, rate: float}>  $points
     * @return array{points: array<int, array{date: string, label: string, rate: float}>, current: float, min: float, max: float, avg: float, change: float, change_pct: float, is_live_history: bool}
     */
    protected function summarizeSeries(array $points, float $liveRate, bool $isLiveHistory): array
    {
        $values = array_column($points, 'rate');
        $first = (float) ($values[0] ?? $liveRate);
        $last = (float) ($values[count($values) - 1] ?? $liveRate);
        $min = min($values);
        $max = max($values);
        $avg = array_sum($values) / max(1, count($values));
        $change = $last - $first;
        $changePct = $first > 0 ? ($change / $first) * 100 : 0.0;

        return [
            'points' => $points,
            'current' => round($last, 6),
            'min' => round($min, 6),
            'max' => round($max, 6),
            'avg' => round($avg, 6),
            'change' => round($change, 6),
            'change_pct' => round($changePct, 2),
            'is_live_history' => $isLiveHistory,
        ];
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
