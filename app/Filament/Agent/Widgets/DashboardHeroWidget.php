<?php

namespace App\Filament\Agent\Widgets;

use App\Filament\Agent\Pages\MobileAppNotifications;
use App\Filament\Agent\Pages\SalesReports;
use App\Filament\Agent\Resources\CustomerResource;
use App\Filament\Agent\Resources\ReminderRuleResource;
use App\Filament\Agent\Resources\TripResource;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Trip;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class DashboardHeroWidget extends Widget
{
    protected static string $view = 'filament.agent.widgets.dashboard-hero-widget';

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant();
        $tenantId = $user?->getActiveTenantId();

        $hour = now()->hour;
        $greetingKey = match (true) {
            $hour >= 5 && $hour < 12 => 'ui.greeting_morning',
            $hour >= 12 && $hour < 18 => 'ui.greeting_afternoon',
            default => 'ui.greeting_evening',
        };

        $canViewAllTrips = $user?->hasAgentPermission(\App\Models\User::PERM_VIEW_ALL_TRIPS) ?? true;
        $canViewFinancials = $user?->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS) ?? true;
        $canViewSalesReports = $user?->hasAgentPermission(\App\Models\User::PERM_VIEW_SALES_REPORTS) ?? true;
        $canManageReminders = $user?->hasAgentPermission(\App\Models\User::PERM_MANAGE_REMINDERS) ?? true;

        $customersCount = $tenantId
            ? Customer::where('tenant_id', $tenantId)
                ->when(! $canViewAllTrips, fn ($q) => $q->where('created_by_user_id', $user->id))
                ->count()
            : 0;

        $upcomingDeparturesCount = $tenantId
            ? Trip::where('tenant_id', $tenantId)
                ->when(! $canViewAllTrips, fn ($q) => $q->where('created_by_user_id', $user->id))
                ->where('status', '!=', 'cancelled')
                ->whereDate('start_date', '>=', now()->toDateString())
                ->whereDate('start_date', '<=', now()->addDays(14)->toDateString())
                ->count()
            : 0;

        $baseCurrency = strtoupper((string) ($tenant?->currency ?: 'ILS'));
        $fx = app(\App\Services\ExchangeRateService::class);

        $totalSalesConverted = 0.0;
        $totalCollectedConverted = 0.0;

        if ($tenantId && $canViewFinancials) {
            $allTrips = Trip::where('tenant_id', $tenantId)
                ->where('status', '!=', 'cancelled')
                ->with('tenant')
                ->get();
            foreach ($allTrips as $t) {
                $totalSalesConverted += $fx->convert((float) $t->total_amount, $t->resolved_currency, $baseCurrency);
            }

            $allPayments = Payment::where('tenant_id', $tenantId)->with(['trip', 'tenant'])->get();
            foreach ($allPayments as $p) {
                $totalCollectedConverted += $fx->convert((float) $p->amount, $p->resolved_currency, $baseCurrency);
            }
        }

        $collectionRate = $totalSalesConverted > 0
            ? (int) min(100, round(($totalCollectedConverted / $totalSalesConverted) * 100))
            : 100;

        $totalCollectedFormatted = Trip::symbolForCurrency($baseCurrency) . number_format($totalCollectedConverted, 0);

        $remindersEnabled = ($tenant?->hasRemindersEnabled() ?? true) && $canManageReminders;

        return [
            'greeting' => __($greetingKey),
            'userName' => $user?->name ?? '',
            'agencyName' => $tenant?->name ?? 'TOURISM-SALES',
            'todayLabel' => now()->translatedFormat('d/m/Y'),
            'customersCount' => $customersCount,
            'upcomingDeparturesCount' => $upcomingDeparturesCount,
            'canViewFinancials' => $canViewFinancials,
            'collectionRate' => $collectionRate,
            'totalCollectedFormatted' => $totalCollectedFormatted,
            'remindersEnabled' => $remindersEnabled,
            'urls' => [
                'new_trip' => TripResource::getUrl('create'),
                'new_customer' => CustomerResource::getUrl('create'),
                'sales_reports' => $canViewSalesReports ? SalesReports::getUrl() : null,
                'reminder_rules' => $remindersEnabled ? ReminderRuleResource::getUrl('index') : null,
                'mobile_alerts' => MobileAppNotifications::getUrl(),
            ],
        ];
    }
}
