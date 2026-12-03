<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TenantResource;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class AdminRevenueAndPlansWidget extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.admin-revenue-and-plans';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    protected function getViewData(): array
    {
        Plan::ensureDefaultPlansExist();

        $plans = Plan::orderBy('sort_order')->get();
        $tenants = Tenant::with('plan')->get();

        // Paid invoices grouped by tenant & plan (accurate source of truth for online/PayPlus/UPay revenue)
        $paidInvoices = SubscriptionInvoice::query()
            ->where('status', SubscriptionInvoice::STATUS_PAID)
            ->get();

        $paidTenantIdsWithInvoices = $paidInvoices->pluck('tenant_id')->unique()->flip();

        $invoicesTotalGross = (float) $paidInvoices->sum('total_amount');
        $invoicesTotalNet = (float) $paidInvoices->sum('subtotal_amount');

        // Include manual subscription_amount ONLY for tenants that have no paid SubscriptionInvoice records (avoid double-counting)
        $manualRevenue = 0.0;
        $manualRevenueByPlan = [];
        foreach ($tenants as $t) {
            if (! $paidTenantIdsWithInvoices->has($t->id) && (float) $t->subscription_amount > 0) {
                $amt = (float) $t->subscription_amount;
                $manualRevenue += $amt;
                $pid = (int) ($t->plan_id ?? 0);
                $manualRevenueByPlan[$pid] = ($manualRevenueByPlan[$pid] ?? 0.0) + $amt;
            }
        }

        $allTimeRevenue = round($invoicesTotalGross + $manualRevenue, 2);
        $allTimeNet = round($invoicesTotalNet + $manualRevenue, 2);

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $thisMonthInvoices = $paidInvoices->filter(function (SubscriptionInvoice $inv) use ($monthStart, $monthEnd): bool {
            $dt = $inv->paid_at ?? $inv->created_at;

            return $dt !== null && $dt->between($monthStart, $monthEnd);
        });
        $thisMonthRevenue = round((float) $thisMonthInvoices->sum('total_amount'), 2);
        $thisMonthPaidCount = $thisMonthInvoices->count();

        $addonInvoices = $paidInvoices->where('billing_cycle', 'one_time');
        $addonRevenue = round((float) $addonInvoices->sum('total_amount'), 2);
        $addonCount = $addonInvoices->count();

        // End-customers per tenant (bypass tenant scope safely for Super Admin aggregate!)
        $customersByTenant = Customer::withoutGlobalScopes()
            ->select('tenant_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('tenant_id')
            ->pluck('cnt', 'tenant_id');

        $invoiceRevenueByPlan = [];
        foreach ($paidInvoices as $inv) {
            $pid = (int) ($inv->plan_id ?: ($inv->tenant?->plan_id ?? 0));
            $invoiceRevenueByPlan[$pid] = ($invoiceRevenueByPlan[$pid] ?? 0.0) + (float) $inv->total_amount;
        }

        $totalTenantsCount = $tenants->count();
        $totalMrr = 0.0;
        $totalPaidAgencies = 0;
        $totalTrialAgencies = 0;
        $totalExpiredAgencies = 0;
        $totalEndCustomers = 0;

        $planRows = [];
        $locale = app()->getLocale();

        foreach ($plans as $plan) {
            $planTenants = $tenants->where('plan_id', $plan->id);
            $registered = $planTenants->count();

            $paidActive = 0;
            $trialActive = 0;
            $expiredOrInactive = 0;
            $planMrr = 0.0;
            $planCustomers = 0;

            foreach ($planTenants as $t) {
                $planCustomers += (int) ($customersByTenant[$t->id] ?? 0);

                if ($t->status !== 'active' || $t->needsPaymentPaywall()) {
                    $expiredOrInactive++;
                } elseif ($t->isOnTrial()) {
                    $trialActive++;
                } else {
                    $paidActive++;
                    if (! $t->isLifetime()) {
                        $isYearly = $t->payplus_billing_cycle === 'yearly';
                        $baseMonthly = $isYearly
                            ? ((float) $plan->yearly_price / 12)
                            : (float) $plan->monthly_price;
                        $seatsMonthly = (int) $t->extra_seats * (float) $plan->extra_user_price * ($isYearly ? 0.88 : 1.0);
                        $planMrr += $baseMonthly + $seatsMonthly;
                    }
                }
            }

            $planRevenue = round(
                ($invoiceRevenueByPlan[$plan->id] ?? 0.0) + ($manualRevenueByPlan[$plan->id] ?? 0.0),
                2,
            );
            $planMrr = round($planMrr, 0);

            $totalMrr += $planMrr;
            $totalPaidAgencies += $paidActive;
            $totalTrialAgencies += $trialActive;
            $totalExpiredAgencies += $expiredOrInactive;
            $totalEndCustomers += $planCustomers;

            $filterUrl = TenantResource::getUrl('index', [
                'tableFilters' => [
                    'plan_id' => ['value' => $plan->id],
                ],
            ]);

            $planRows[] = [
                'id' => $plan->id,
                'name' => $plan->getLocalizedName($locale),
                'monthly_price' => (float) $plan->monthly_price,
                'currency_symbol' => $plan->getCurrencySymbol(),
                'registered' => $registered,
                'share_pct' => $totalTenantsCount > 0 ? (int) round(($registered / $totalTenantsCount) * 100) : 0,
                'paid_active' => $paidActive,
                'trial_active' => $trialActive,
                'expired_or_inactive' => $expiredOrInactive,
                'end_customers' => $planCustomers,
                'revenue' => $planRevenue,
                'mrr' => $planMrr,
                'filter_url' => $filterUrl,
                'is_featured' => (bool) $plan->is_featured,
            ];
        }

        // Unassigned / legacy tenants without plan_id
        $unassigned = $tenants->whereNull('plan_id');
        if ($unassigned->isNotEmpty()) {
            $uPaid = 0;
            $uTrial = 0;
            $uExpired = 0;
            $uCustomers = 0;
            foreach ($unassigned as $t) {
                $uCustomers += (int) ($customersByTenant[$t->id] ?? 0);
                if ($t->status !== 'active' || $t->needsPaymentPaywall()) {
                    $uExpired++;
                } elseif ($t->isOnTrial()) {
                    $uTrial++;
                } else {
                    $uPaid++;
                }
            }
            $uRev = round(($invoiceRevenueByPlan[0] ?? 0.0) + ($manualRevenueByPlan[0] ?? 0.0), 2);
            $totalPaidAgencies += $uPaid;
            $totalTrialAgencies += $uTrial;
            $totalExpiredAgencies += $uExpired;
            $totalEndCustomers += $uCustomers;

            $planRows[] = [
                'id' => 0,
                'name' => __('ui.admin_plan_unassigned'),
                'monthly_price' => 0,
                'currency_symbol' => '₪',
                'registered' => $unassigned->count(),
                'share_pct' => $totalTenantsCount > 0 ? (int) round(($unassigned->count() / $totalTenantsCount) * 100) : 0,
                'paid_active' => $uPaid,
                'trial_active' => $uTrial,
                'expired_or_inactive' => $uExpired,
                'end_customers' => $uCustomers,
                'revenue' => $uRev,
                'mrr' => 0,
                'filter_url' => TenantResource::getUrl('index'),
                'is_featured' => false,
            ];
        }

        return [
            'allTimeRevenue' => $allTimeRevenue,
            'allTimeNet' => $allTimeNet,
            'paidInvoicesCount' => $paidInvoices->count(),
            'thisMonthRevenue' => $thisMonthRevenue,
            'thisMonthPaidCount' => $thisMonthPaidCount,
            'totalMrr' => round($totalMrr, 0),
            'addonRevenue' => $addonRevenue,
            'addonCount' => $addonCount,
            'planRows' => $planRows,
            'totalTenantsCount' => $totalTenantsCount,
            'totalPaidAgencies' => $totalPaidAgencies,
            'totalTrialAgencies' => $totalTrialAgencies,
            'totalExpiredAgencies' => $totalExpiredAgencies,
            'totalEndCustomers' => $totalEndCustomers,
        ];
    }
}
