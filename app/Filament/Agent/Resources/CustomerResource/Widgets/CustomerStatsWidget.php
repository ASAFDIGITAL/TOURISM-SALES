<?php

namespace App\Filament\Agent\Resources\CustomerResource\Widgets;

use App\Models\Customer;
use App\Models\Trip;
use App\Services\ExchangeRateService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

class CustomerStatsWidget extends BaseWidget
{
    public ?Model $record = null;

    protected function getStats(): array
    {
        if (!$this->record) {
            return [];
        }

        $currency = strtoupper((string) ($this->record->tenant?->currency ?? 'ILS'));
        $symbol = Trip::symbolForCurrency($currency);
        $fx = app(ExchangeRateService::class);

        $trips = $this->record->trips()->with(['payments', 'tenant'])->get();

        $totalAmount = round($trips->sum(
            fn (Trip $trip): float => $fx->convert((float) $trip->total_amount, $trip->resolved_currency, $currency)
        ), 2);

        $paidAmount = round($trips->sum(function (Trip $trip) use ($fx, $currency): float {
            return $trip->payments->sum(
                fn ($payment): float => $fx->convert((float) $payment->amount, $payment->resolved_currency, $currency)
            );
        }), 2);

        $balance = round($totalAmount - $paidAmount, 2);

        return [
            Stat::make(__('ui.total_amount'), $symbol . ' ' . number_format($totalAmount, 2))
                ->description(__('ui.total_spent_customer'))
                ->icon('heroicon-o-shopping-bag'),
            Stat::make(__('ui.paid'), $symbol . ' ' . number_format($paidAmount, 2))
                ->description(__('ui.total_paid_customer'))
                ->icon('heroicon-o-check-circle')
                ->color('success'),
            Stat::make(__('ui.balance'), $symbol . ' ' . number_format($balance, 2))
                ->description(__('ui.open_balance_customer'))
                ->icon('heroicon-o-credit-card')
                ->color($balance > 0 ? 'danger' : 'success'),
        ];
    }
}
