<?php

namespace App\Filament\Agent\Widgets;

use App\Filament\Agent\Pages\AgentSettings;
use App\Models\User;
use App\Services\ExchangeRateService;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class LiveExchangeRatesWidget extends Widget
{
    protected static string $view = 'filament.agent.widgets.live-exchange-rates-widget';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    public string $convertAmount = '100';
    public string $convertFrom = 'EUR';
    public string $convertTo = 'ILS';
    public int $chartRange = 30;

    public static function canView(): bool
    {
        // Displayed globally via the floating Exchange Rates button above the calculator.
        return false;
    }

    public function mount(): void
    {
        $tenant = Auth::user()?->getActiveTenant();
        $base = strtoupper((string) ($tenant?->currency ?: 'ILS'));
        $enabled = $tenant ? $tenant->getEnabledCurrencyCodes() : ExchangeRateService::DEFAULT_ENABLED_CURRENCIES;

        $this->convertTo = $base;
        $firstForeign = collect($enabled)->first(fn (string $c): bool => $c !== $base);
        $this->convertFrom = $firstForeign ?: ($base === 'USD' ? 'EUR' : 'USD');
    }

    public function swapCurrencies(): void
    {
        [$this->convertFrom, $this->convertTo] = [$this->convertTo, $this->convertFrom];
    }

    public function setChartRange(int $days): void
    {
        $this->chartRange = in_array($days, [7, 30, 90], true) ? $days : 30;
    }

    public function selectCurrencyCard(string $code): void
    {
        $code = strtoupper(trim($code));
        if (! ExchangeRateService::isSupported($code)) {
            return;
        }

        $base = strtoupper((string) (Auth::user()?->getActiveTenant()?->currency ?: 'ILS'));
        $this->convertFrom = $code;
        $this->convertTo = $code === $base ? ($base === 'USD' ? 'EUR' : 'USD') : $base;
    }

    public function refreshRates(): void
    {
        $base = strtoupper((string) (Auth::user()?->getActiveTenant()?->currency ?: 'ILS'));
        app(ExchangeRateService::class)->refreshRates($base);

        Notification::make()
            ->success()
            ->title(__('ui.exchange_rates_refreshed'))
            ->send();
    }

    protected function getViewData(): array
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant();
        $base = strtoupper((string) ($tenant?->currency ?: 'ILS'));
        $baseMeta = ExchangeRateService::getCurrencyMeta($base);
        $enabled = $tenant ? $tenant->getEnabledCurrencyCodes() : ExchangeRateService::DEFAULT_ENABLED_CURRENCIES;
        $fx = app(ExchangeRateService::class);

        $cards = [];
        foreach ($enabled as $code) {
            if ($code === $base) {
                continue;
            }
            $meta = ExchangeRateService::getCurrencyMeta($code);
            $rateToBase = $fx->getRate($code, $base);
            $decimals = $rateToBase < 0.2 ? 4 : 2;
            $sparkSeries = $fx->getHistoricalSeries($code, $base, 7);
            $sparkTrend = $sparkSeries['change_pct'] > 0.05 ? 'up' : ($sparkSeries['change_pct'] < -0.05 ? 'down' : 'flat');

            $cards[] = [
                'code' => $code,
                'symbol' => $meta['symbol'],
                'flag' => $meta['flag'],
                'color' => $meta['color'],
                'name' => $meta['name'],
                'rate_formatted' => $baseMeta['symbol'] . number_format($rateToBase, $decimals),
                'unit_pair' => "1 {$code} = {$baseMeta['symbol']}" . number_format($rateToBase, $decimals),
                'change_pct' => $sparkSeries['change_pct'],
                'trend' => $sparkTrend,
                'spark_path' => $this->buildSparklinePath($sparkSeries['points']),
                'is_active' => $this->convertFrom === $code || ($this->convertFrom === $base && $this->convertTo === $code),
            ];
        }

        // Converter calculations
        $numericAmount = max(0, (float) str_replace(',', '', $this->convertAmount));
        $unitRate = $fx->getRate($this->convertFrom, $this->convertTo);
        $inverseRate = $unitRate > 0 ? (1 / $unitRate) : 0.0;
        $convertedValue = $fx->convert($numericAmount, $this->convertFrom, $this->convertTo);

        $fromMeta = ExchangeRateService::getCurrencyMeta($this->convertFrom);
        $toMeta = ExchangeRateService::getCurrencyMeta($this->convertTo);
        $rateDecimals = $unitRate < 0.2 ? 4 : ($unitRate < 10 ? 4 : 2);
        $invDecimals = $inverseRate < 0.2 ? 4 : ($inverseRate < 10 ? 4 : 2);

        $converterOptions = [];
        foreach ($enabled as $code) {
            $meta = ExchangeRateService::getCurrencyMeta($code);
            $converterOptions[$code] = "{$meta['flag']} {$code} — {$meta['name']}";
        }
        // Ensure currently selected currencies are always in the dropdown
        foreach ([$this->convertFrom, $this->convertTo] as $sel) {
            if (! isset($converterOptions[$sel])) {
                $meta = ExchangeRateService::getCurrencyMeta($sel);
                $converterOptions[$sel] = "{$meta['flag']} {$sel} — {$meta['name']}";
            }
        }

        // Interactive historical chart for the active converter pair
        $series = $fx->getHistoricalSeries($this->convertFrom, $this->convertTo, $this->chartRange);
        $chart = $this->buildChartPayload($series, $toMeta['symbol'], $rateDecimals);

        return [
            'baseMeta' => $baseMeta,
            'fromMeta' => $fromMeta,
            'toMeta' => $toMeta,
            'cards' => $cards,
            'converterOptions' => $converterOptions,
            'unitRate' => $unitRate,
            'unitRateFormatted' => "1 {$fromMeta['code']} = {$toMeta['symbol']}" . number_format($unitRate, $rateDecimals),
            'inverseRateFormatted' => "1 {$toMeta['code']} = {$fromMeta['symbol']}" . number_format($inverseRate, $invDecimals),
            'convertedValue' => $convertedValue,
            'convertedFormatted' => $toMeta['symbol'] . number_format($convertedValue, 2),
            'chart' => $chart,
            'chartRange' => $this->chartRange,
            'canManageSettings' => $user?->hasAgentPermission(User::PERM_MANAGE_SETTINGS) ?? false,
            'settingsUrl' => AgentSettings::getUrl(),
        ];
    }

    /**
     * Build a compact SVG polyline path (viewBox 0 0 72 24) for currency ticker sparklines.
     *
     * @param  array<int, array{date: string, label: string, rate: float}>  $points
     */
    protected function buildSparklinePath(array $points): string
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
     * Build full interactive SVG chart coordinates & statistics (viewBox 0 0 560 180).
     *
     * @param  array{points: array<int, array{date: string, label: string, rate: float}>, current: float, min: float, max: float, avg: float, change: float, change_pct: float, is_live_history: bool}  $series
     * @return array<string, mixed>
     */
    protected function buildChartPayload(array $series, string $toSymbol, int $decimals): array
    {
        $points = $series['points'];
        $count = count($points);

        $padLeft = 14;
        $padRight = 14;
        $padTop = 16;
        $padBottom = 16;
        $width = 560;
        $height = 172;
        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;

        $min = $series['min'];
        $max = $series['max'];
        $isFlat = ($max - $min) < max(0.00001, $max * 0.0005);

        $yMin = $isFlat ? $min * 0.995 : $min - ($max - $min) * 0.12;
        $yMax = $isFlat ? $max * 1.005 : $max + ($max - $min) * 0.12;
        $ySpan = max(0.000001, $yMax - $yMin);

        $mapped = [];
        $lineParts = [];
        foreach ($points as $i => $pt) {
            $x = $count > 1 ? round($padLeft + ($i / ($count - 1)) * $plotW, 2) : ($padLeft + $plotW / 2);
            $y = $isFlat
                ? round($padTop + $plotH * 0.5, 2)
                : round($padTop + $plotH - (($pt['rate'] - $yMin) / $ySpan) * $plotH, 2);

            $mapped[] = [
                'x' => $x,
                'y' => $y,
                'date' => $pt['date'],
                'label' => $pt['label'],
                'rate' => $pt['rate'],
                'rate_formatted' => $toSymbol . number_format($pt['rate'], $decimals),
            ];
            $lineParts[] = ($i === 0 ? 'M ' : 'L ') . "{$x} {$y}";
        }

        $linePath = implode(' ', $lineParts);
        $firstX = $mapped[0]['x'] ?? $padLeft;
        $lastX = $mapped[count($mapped) - 1]['x'] ?? ($width - $padRight);
        $bottomY = $height - $padBottom;
        $areaPath = $linePath !== '' ? "{$linePath} L {$lastX} {$bottomY} L {$firstX} {$bottomY} Z" : '';

        $trend = $series['change_pct'] > 0.05 ? 'up' : ($series['change_pct'] < -0.05 ? 'down' : 'flat');
        $strokeColor = match ($trend) {
            'up' => '#10b981',
            'down' => '#f43f5e',
            default => '#f59e0b',
        };

        $midIdx = (int) floor(($count - 1) / 2);

        return [
            'points' => $mapped,
            'linePath' => $linePath,
            'areaPath' => $areaPath,
            'strokeColor' => $strokeColor,
            'trend' => $trend,
            'change_pct' => $series['change_pct'],
            'change_signed' => ($series['change_pct'] >= 0 ? '+' : '') . number_format($series['change_pct'], 2) . '%',
            'min_formatted' => $toSymbol . number_format($series['min'], $decimals),
            'max_formatted' => $toSymbol . number_format($series['max'], $decimals),
            'avg_formatted' => $toSymbol . number_format($series['avg'], $decimals),
            'current_formatted' => $toSymbol . number_format($series['current'], $decimals),
            'y_top' => $toSymbol . number_format($yMax, $decimals),
            'y_mid' => $toSymbol . number_format(($yMax + $yMin) / 2, $decimals),
            'y_low' => $toSymbol . number_format($yMin, $decimals),
            'x_start' => $mapped[0]['label'] ?? '',
            'x_mid' => $mapped[$midIdx]['label'] ?? '',
            'x_end' => $mapped[$count - 1]['label'] ?? '',
            'is_live_history' => $series['is_live_history'],
        ];
    }
}
