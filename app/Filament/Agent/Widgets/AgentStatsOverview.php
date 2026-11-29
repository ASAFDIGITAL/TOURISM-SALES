<?php

namespace App\Filament\Agent\Widgets;

use App\Models\Payment;
use App\Models\Trip;
use App\Services\ExchangeRateService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class AgentStatsOverview extends BaseWidget
{
    protected static ?int $sort = 2;

    /**
     * Format concise secondary breakdown when multiple currencies exist (e.g. "₪10,000 + €2,000").
     *
     * @param  array<string, float>  $byCurrency
     */
    private function formatBreakdownSummary(array $byCurrency, string $defaultCurrency): ?string
    {
        $nonZero = array_filter($byCurrency, fn (float $v): bool => abs($v) >= 0.01);
        if (count($nonZero) <= 1) {
            return null;
        }

        uksort($nonZero, fn (string $a, string $b): int => $a === $defaultCurrency ? -1 : ($b === $defaultCurrency ? 1 : $nonZero[$b] <=> $nonZero[$a]));

        $parts = [];
        foreach ($nonZero as $code => $amt) {
            $parts[] = Trip::symbolForCurrency($code) . number_format((float) $amt, 0);
        }

        return implode(' + ', $parts);
    }

    protected function getStats(): array
    {
        $user = Auth::user();
        $tenantId = $user->getActiveTenantId();
        $tenant = $user->getActiveTenant();
        $baseCurrency = strtoupper((string) ($tenant?->currency ?: 'ILS'));
        $baseSymbol = Trip::symbolForCurrency($baseCurrency);
        $fx = app(ExchangeRateService::class);

        $canViewFinancials = $user->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS);
        $canViewAllTrips = $user->hasAgentPermission(\App\Models\User::PERM_VIEW_ALL_TRIPS);

        $tripsSparkline = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $tripsSparkline[] = Trip::where('tenant_id', $tenantId)
                ->when(! $canViewAllTrips, fn ($q) => $q->where('created_by_user_id', $user->id))
                ->whereYear('created_at', $m->year)
                ->whereMonth('created_at', $m->month)
                ->count();
        }

        $activeTrips = Trip::where('tenant_id', $tenantId)
            ->when(! $canViewAllTrips, fn ($q) => $q->where('created_by_user_id', $user->id))
            ->whereIn('status', ['confirmed', 'draft'])
            ->count();

        if (! $canViewFinancials) {
            $customersCount = \App\Models\Customer::where('tenant_id', $tenantId)
                ->when(! $canViewAllTrips, fn ($q) => $q->where('created_by_user_id', $user->id))
                ->count();

            $upcomingDepartures = Trip::where('tenant_id', $tenantId)
                ->when(! $canViewAllTrips, fn ($q) => $q->where('created_by_user_id', $user->id))
                ->where('status', '!=', 'cancelled')
                ->whereDate('start_date', '>=', now()->toDateString())
                ->whereDate('start_date', '<=', now()->addDays(14)->toDateString())
                ->count();

            return [
                Stat::make(__('ui.active_trips'), $activeTrips)
                    ->description(__('ui.active_trips_desc'))
                    ->icon('heroicon-o-globe-americas')
                    ->chart($tripsSparkline)
                    ->color('info'),
                Stat::make(__('ui.customers_in_crm'), $customersCount)
                    ->description(__('ui.customers'))
                    ->icon('heroicon-o-users')
                    ->color('primary'),
                Stat::make(__('ui.upcoming_departures_14d'), $upcomingDepartures)
                    ->description(__('ui.upcoming_departures'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning'),
            ];
        }

        $activeTripsList = Trip::where('tenant_id', $tenantId)
            ->where('status', '!=', 'cancelled')
            ->with(['payments', 'tenant'])
            ->get();

        $balanceByCurrency = [];
        $totalBalanceConverted = 0.0;
        $unpaidCount = 0;

        foreach ($activeTripsList as $t) {
            $tripCurrency = $t->resolved_currency;
            $paidConvertedToTrip = 0.0;
            foreach ($t->payments as $p) {
                $paidConvertedToTrip += $fx->convert((float) $p->amount, $p->resolved_currency, $tripCurrency);
            }
            $bal = max(0, round((float) $t->total_amount - $paidConvertedToTrip, 2));
            if ($bal > 0) {
                $unpaidCount++;
                $balanceByCurrency[$tripCurrency] = ($balanceByCurrency[$tripCurrency] ?? 0.0) + $bal;
                $totalBalanceConverted += $fx->convert($bal, $tripCurrency, $baseCurrency);
            }
        }

        $monthlyPayments = Payment::where('tenant_id', $tenantId)
            ->with(['trip', 'tenant'])
            ->whereYear('paid_at', now()->year)
            ->whereMonth('paid_at', now()->month)
            ->get();

        $revenueByCurrency = [];
        $monthlyRevenueConverted = 0.0;
        foreach ($monthlyPayments as $p) {
            $curr = $p->resolved_currency;
            $amt = (float) $p->amount;
            $revenueByCurrency[$curr] = ($revenueByCurrency[$curr] ?? 0.0) + $amt;
            $monthlyRevenueConverted += $fx->convert($amt, $curr, $baseCurrency);
        }

        $prevMonth = now()->subMonth();
        $prevMonthPayments = Payment::where('tenant_id', $tenantId)
            ->with(['trip', 'tenant'])
            ->whereYear('paid_at', $prevMonth->year)
            ->whereMonth('paid_at', $prevMonth->month)
            ->get();

        $prevMonthRevenueConverted = 0.0;
        foreach ($prevMonthPayments as $p) {
            $prevMonthRevenueConverted += $fx->convert((float) $p->amount, $p->resolved_currency, $baseCurrency);
        }

        $revenueSparkline = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $monthTotal = 0.0;
            $mPayments = Payment::where('tenant_id', $tenantId)
                ->with(['trip', 'tenant'])
                ->whereYear('paid_at', $m->year)
                ->whereMonth('paid_at', $m->month)
                ->get();
            foreach ($mPayments as $p) {
                $monthTotal += $fx->convert((float) $p->amount, $p->resolved_currency, $baseCurrency);
            }
            $revenueSparkline[] = round($monthTotal, 2);
        }

        $revBreakdown = $this->formatBreakdownSummary($revenueByCurrency, $baseCurrency);
        $revenueDesc = __('ui.revenue_desc');
        if ($revBreakdown !== null) {
            $revenueDesc = $revBreakdown;
        } elseif ($prevMonthRevenueConverted > 0) {
            $diffPct = (int) round((($monthlyRevenueConverted - $prevMonthRevenueConverted) / $prevMonthRevenueConverted) * 100);
            $sign = $diffPct >= 0 ? '+' : '';
            $revenueDesc = __('ui.vs_last_month', ['pct' => $sign . $diffPct . '%']);
        }

        $balBreakdown = $this->formatBreakdownSummary($balanceByCurrency, $baseCurrency);
        $balanceDesc = $unpaidCount > 0
            ? ($balBreakdown ? $balBreakdown : __('ui.unpaid_trips_count_desc', ['count' => $unpaidCount]))
            : __('ui.all_balances_settled');

        $isLifetime = $tenant?->isLifetime() ?? false;
        $expiresAt = $tenant?->expires_at;
        $daysRemaining = (! $isLifetime && $expiresAt)
            ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($expiresAt)->startOfDay(), false)
            : null;

        return [
            Stat::make(__('ui.active_trips'), $activeTrips)
                ->description(__('ui.active_trips_desc'))
                ->icon('heroicon-o-globe-americas')
                ->chart($tripsSparkline)
                ->color('info'),
            Stat::make(__('ui.monthly_revenue'), $baseSymbol . number_format($monthlyRevenueConverted, 2))
                ->description($revenueDesc)
                ->icon('heroicon-o-currency-dollar')
                ->chart($revenueSparkline)
                ->color('success'),
            Stat::make(__('ui.open_balances'), $baseSymbol . number_format($totalBalanceConverted, 2))
                ->description($balanceDesc)
                ->icon('heroicon-o-credit-card')
                ->color($totalBalanceConverted > 0 ? 'danger' : 'success'),
            Stat::make(__('ui.days_remaining'), $isLifetime ? __('ui.subscription_lifetime_short') : ($daysRemaining ?? 'N/A'))
                ->description(__('ui.subscription'))
                ->icon('heroicon-o-clock')
                ->color(match (true) {
                    $isLifetime => 'success',
                    $daysRemaining === null => 'gray',
                    $daysRemaining <= 0 => 'danger',
                    $daysRemaining <= 7 => 'warning',
                    default => 'success',
                }),
        ];
    }
}
