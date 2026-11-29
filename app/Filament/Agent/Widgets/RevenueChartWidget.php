<?php

namespace App\Filament\Agent\Widgets;

use App\Models\Payment;
use App\Models\Trip;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class RevenueChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    protected static ?string $maxHeight = '300px';

    public ?string $filter = '6';

    public static function canView(): bool
    {
        return Auth::user()?->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS) ?? false;
    }

    public function getHeading(): string
    {
        return __('ui.revenue_trend_6m');
    }

    public function getDescription(): ?string
    {
        return __('ui.revenue_trend_6m_desc');
    }

    protected function getFilters(): ?array
    {
        return [
            '6' => __('ui.last_6_months'),
            '12' => __('ui.last_12_months'),
        ];
    }

    protected function getData(): array
    {
        $tenant = Auth::user()?->getActiveTenant();
        $tenantId = $tenant?->id;
        $baseCurrency = strtoupper((string) ($tenant?->currency ?: 'ILS'));
        $fx = app(\App\Services\ExchangeRateService::class);
        $monthsCount = (int) ($this->filter ?: 6);

        $rangeStart = now()->startOfMonth()->subMonths($monthsCount - 1)->startOfDay();
        $rangeEnd = now()->endOfMonth()->endOfDay();

        $paymentsByMonth = [];
        $tripsByMonth = [];

        if ($tenantId) {
            $payments = Payment::query()
                ->where('tenant_id', $tenantId)
                ->whereBetween('paid_at', [$rangeStart, $rangeEnd])
                ->with(['trip:id,currency,tenant_id'])
                ->get(['id', 'trip_id', 'amount', 'currency', 'paid_at']);

            foreach ($payments as $payment) {
                $key = $payment->paid_at?->format('Y-m');
                if (! $key) {
                    continue;
                }
                $payCurrency = strtoupper((string) ($payment->currency ?: ($payment->trip?->currency ?: $baseCurrency)));
                $paymentsByMonth[$key] = ($paymentsByMonth[$key] ?? 0.0)
                    + $fx->convert((float) $payment->amount, $payCurrency, $baseCurrency);
            }

            $trips = Trip::query()
                ->where('tenant_id', $tenantId)
                ->where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [$rangeStart, $rangeEnd])
                ->get(['id', 'total_amount', 'currency', 'created_at']);

            foreach ($trips as $trip) {
                $key = $trip->created_at?->format('Y-m');
                if (! $key) {
                    continue;
                }
                $tripCurrency = strtoupper((string) ($trip->currency ?: $baseCurrency));
                $tripsByMonth[$key] = ($tripsByMonth[$key] ?? 0.0)
                    + $fx->convert((float) $trip->total_amount, $tripCurrency, $baseCurrency);
            }
        }

        $labels = [];
        $collected = [];
        $booked = [];

        for ($i = $monthsCount - 1; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $key = $month->format('Y-m');
            $labels[] = $month->format('m/Y');

            $collected[] = round((float) ($paymentsByMonth[$key] ?? 0.0), 2);
            $booked[] = round((float) ($tripsByMonth[$key] ?? 0.0), 2);
        }

        return [
            'datasets' => [
                [
                    'label' => __('ui.collected_payments_series'),
                    'data' => $collected,
                    'backgroundColor' => 'rgba(245, 158, 11, 0.85)',
                    'borderColor' => '#d97706',
                    'borderWidth' => 1.5,
                    'borderRadius' => 7,
                ],
                [
                    'label' => __('ui.sales_volume_series'),
                    'data' => $booked,
                    'backgroundColor' => 'rgba(14, 165, 233, 0.25)',
                    'borderColor' => '#0ea5e9',
                    'borderWidth' => 2,
                    'borderRadius' => 7,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
