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

            $cards[] = [
                'code' => $code,
                'symbol' => $meta['symbol'],
                'flag' => $meta['flag'],
                'color' => $meta['color'],
                'name' => $meta['name'],
                'rate_formatted' => $baseMeta['symbol'] . number_format($rateToBase, $decimals),
                'unit_pair' => "1 {$code} = {$baseMeta['symbol']}" . number_format($rateToBase, $decimals),
            ];
        }

        // Quick converter calculation
        $numericAmount = max(0, (float) str_replace(',', '', $this->convertAmount));
        $convertedValue = $fx->convert($numericAmount, $this->convertFrom, $this->convertTo);
        $toMeta = ExchangeRateService::getCurrencyMeta($this->convertTo);
        $converterOptions = [];
        foreach ($enabled as $code) {
            $meta = ExchangeRateService::getCurrencyMeta($code);
            $converterOptions[$code] = "{$meta['flag']} {$code} — {$meta['name']}";
        }

        return [
            'baseMeta' => $baseMeta,
            'cards' => $cards,
            'converterOptions' => $converterOptions,
            'convertedFormatted' => $toMeta['symbol'] . number_format($convertedValue, 2),
            'canManageSettings' => $user?->hasAgentPermission(User::PERM_MANAGE_SETTINGS) ?? false,
            'settingsUrl' => AgentSettings::getUrl(),
        ];
    }
}
