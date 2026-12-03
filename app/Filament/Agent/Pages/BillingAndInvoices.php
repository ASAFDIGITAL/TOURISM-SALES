<?php

namespace App\Filament\Agent\Pages;

use App\Filament\Agent\Actions\RequestPlanUpgradeAction;
use App\Models\Coupon;
use App\Models\Plan;
use App\Models\SubscriptionInvoice;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Services\AdminTenantAutomationService;
use App\Services\PayPlusService;
use App\Services\SupportTicketService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class BillingAndInvoices extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.agent.pages.billing-and-invoices';

    public string $cycle = 'monthly';

    public int $extraSeats = 0;

    public string $couponCodeInput = '';

    public ?string $appliedCouponCode = null;

    public ?string $couponError = null;

    public bool $showCancelModal = false;

    public string $cancelMode = 'request';

    public string $cancelReason = '';

    public static function getNavigationLabel(): string
    {
        return __('ui.billing_and_invoices');
    }

    public function getTitle(): string
    {
        return __('ui.billing_and_invoices');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->getActiveTenantId() !== null && $user->isAgencyOwner();
    }

    public function mount(): void
    {
        Plan::ensureDefaultPlansExist();

        $tenant = Auth::user()?->getActiveTenant()?->load('coupon');
        $this->extraSeats = 0;
        if ($tenant?->payplus_billing_cycle === 'yearly') {
            $this->cycle = 'yearly';
        }
        if ($tenant?->coupon && $tenant->coupon->isValidFor()) {
            $this->appliedCouponCode = $tenant->coupon->code;
            $this->couponCodeInput = $tenant->coupon->code;
        }
    }

    public function updatedExtraSeats($value): void
    {
        $this->extraSeats = max(0, min(50, (int) $value));
    }

    public function applyCoupon(): void
    {
        $this->couponError = null;
        $code = strtoupper(trim($this->couponCodeInput));

        if ($code === '') {
            $this->removeCoupon();

            return;
        }

        $coupon = Coupon::findValidByCode($code);
        if (! $coupon) {
            $this->appliedCouponCode = null;
            $this->couponError = __('ui.coupon_invalid_or_expired');

            return;
        }

        $this->appliedCouponCode = $coupon->code;
        $this->couponCodeInput = $coupon->code;

        $tenant = Auth::user()?->getActiveTenant();
        if ($tenant) {
            $tenant->update(['coupon_id' => $coupon->id]);
        }
    }

    public function removeCoupon(): void
    {
        $this->appliedCouponCode = null;
        $this->couponCodeInput = '';
        $this->couponError = null;

        $tenant = Auth::user()?->getActiveTenant();
        if ($tenant && $tenant->coupon_id !== null) {
            $tenant->update(['coupon_id' => null]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            \App\Filament\Agent\Actions\RequestMessagingQuotaAction::make(),
            RequestPlanUpgradeAction::make('upgrade_plan'),
        ];
    }

    public function setCycle(string $cycle): void
    {
        $this->cycle = $cycle === 'yearly' ? 'yearly' : 'monthly';
    }

    public function requestExtraWhatsAppQuotaTicket(): void
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant();
        if (! $user || ! $tenant) {
            return;
        }

        app(SupportTicketService::class)->createTicket(
            tenant: $tenant,
            creator: $user,
            subject: __('ui.wa_extra_quota_ticket_subject'),
            body: __('ui.wa_extra_quota_ticket_body', ['agency' => $tenant->name]),
            category: SupportTicket::CATEGORY_BILLING,
            priority: SupportTicket::PRIORITY_NORMAL,
            senderType: SupportMessage::SENDER_AGENT,
        );

        Notification::make()
            ->success()
            ->title(__('ui.wa_extra_quota_ticket_created'))
            ->send();
    }

    public function openCancelModal(): void
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant();
        if (! $user || ! $tenant || ! $user->isAgencyOwner()) {
            return;
        }

        if ($tenant->isWithinFirstMonthCancelLock()) {
            $unlockDate = $tenant->getCancellationUnlockAt()?->format('d/m/Y') ?? '-';
            Notification::make()
                ->warning()
                ->title(__('ui.cancel_locked_first_month_title'))
                ->body(__('ui.cancel_locked_first_month_body', ['date' => $unlockDate]))
                ->send();

            return;
        }

        $canStopDirectly = app(PayPlusService::class)->canManageRecurringDirectly($tenant);
        $this->cancelMode = $canStopDirectly ? 'stop_now' : 'request';
        $this->cancelReason = '';
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelReason = '';
    }

    public function submitSubscriptionStop(): void
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant()?->load('plan');
        if (! $user || ! $tenant || ! $user->isAgencyOwner()) {
            return;
        }

        // Hard server-side enforcement: no cancellation/refund during the first paid month
        if ($tenant->isWithinFirstMonthCancelLock()) {
            $unlockDate = $tenant->getCancellationUnlockAt()?->format('d/m/Y') ?? '-';
            $this->closeCancelModal();
            Notification::make()
                ->danger()
                ->title(__('ui.cancel_locked_first_month_title'))
                ->body(__('ui.cancel_locked_first_month_body', ['date' => $unlockDate]))
                ->send();

            return;
        }

        $reason = trim($this->cancelReason);
        $payPlus = app(PayPlusService::class);
        $canStopDirectly = $payPlus->canManageRecurringDirectly($tenant);
        $wantsDirectStop = $this->cancelMode === 'stop_now' && $canStopDirectly;

        if ($wantsDirectStop) {
            $res = $payPlus->cancelRecurringStandingOrder($tenant);
            if ($res['ok'] ?? false) {
                $ticket = app(SupportTicketService::class)->createTicket(
                    tenant: $tenant,
                    creator: $user,
                    subject: __('ui.sub_stopped_ticket_subject'),
                    body: __('ui.sub_stopped_ticket_body', [
                        'agency' => $tenant->name,
                        'plan' => $tenant->plan?->getLocalizedName() ?? '-',
                        'reason' => $reason !== '' ? $reason : __('ui.no_reason_provided'),
                    ]),
                    category: SupportTicket::CATEGORY_BILLING,
                    priority: SupportTicket::PRIORITY_HIGH,
                    senderType: SupportMessage::SENDER_AGENT,
                );

                app(AdminTenantAutomationService::class)->notifyAdminsBillingAction(
                    tenant: $tenant,
                    actionType: 'cancelled_direct',
                    actor: $user,
                    reason: $reason,
                    ticketId: $ticket->id,
                );

                $this->closeCancelModal();

                Notification::make()
                    ->success()
                    ->title(__('ui.sub_stopped_success_title'))
                    ->body(__('ui.sub_stopped_success_body'))
                    ->send();

                return;
            }
        }

        // Request cancellation mode (or graceful fallback if direct API stop returned an error)
        $tenant->update([
            'payplus_status' => 'cancel_requested',
        ]);

        $ticket = app(SupportTicketService::class)->createTicket(
            tenant: $tenant,
            creator: $user,
            subject: __('ui.sub_cancel_request_ticket_subject'),
            body: __('ui.sub_cancel_request_ticket_body', [
                'agency' => $tenant->name,
                'plan' => $tenant->plan?->getLocalizedName() ?? '-',
                'reason' => $reason !== '' ? $reason : __('ui.no_reason_provided'),
            ]),
            category: SupportTicket::CATEGORY_BILLING,
            priority: SupportTicket::PRIORITY_URGENT,
            senderType: SupportMessage::SENDER_AGENT,
        );

        app(AdminTenantAutomationService::class)->notifyAdminsBillingAction(
            tenant: $tenant,
            actionType: 'cancel_request',
            actor: $user,
            reason: $reason,
            ticketId: $ticket->id,
        );

        $this->closeCancelModal();

        Notification::make()
            ->success()
            ->title(__('ui.sub_cancel_request_sent_title'))
            ->body(__('ui.sub_cancel_request_sent_body'))
            ->send();
    }

    protected function getViewData(): array
    {
        $tenant = Auth::user()?->getActiveTenant()?->load('plan');
        $payPlus = app(PayPlusService::class);
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        $invoices = $tenant
            ? SubscriptionInvoice::where('tenant_id', $tenant->id)->with('plan')->orderByDesc('id')->limit(30)->get()
            : collect();

        $activeCoupon = $this->appliedCouponCode
            ? Coupon::findValidByCode($this->appliedCouponCode)
            : null;

        $planSummaries = $plans->map(function (Plan $plan) use ($payPlus, $activeCoupon) {
            return [
                'plan' => $plan,
                'totals' => $payPlus->calculateTotals($plan, $this->extraSeats, $this->cycle, $activeCoupon),
            ];
        });

        return [
            'tenant' => $tenant,
            'payPlusConfigured' => $payPlus->isConfigured(),
            'canManageRecurringDirectly' => $tenant ? $payPlus->canManageRecurringDirectly($tenant) : false,
            'cancelLockedFirstMonth' => $tenant ? $tenant->isWithinFirstMonthCancelLock() : false,
            'cancelUnlockDate' => $tenant?->getCancellationUnlockAt()?->format('d/m/Y'),
            'payPlusEnv' => config('payplus.env'),
            'vatRate' => $payPlus->getVatRate(),
            'activeCoupon' => $activeCoupon,
            'planSummaries' => $planSummaries,
            'invoices' => $invoices,
        ];
    }
}
