<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tenant extends Model
{
    use HasFactory;

    public const ALL_CHANNELS = ['push', 'email', 'whatsapp', 'sms'];

    protected $fillable = [
        'name',
        'owner_name',
        'email',
        'phone',
        'address',
        'business_id',
        'status',
        'subscription_type',
        'plan_id',
        'coupon_id',
        'extra_seats',
        'extra_email_quota',
        'extra_sms_quota',
        'whatsapp_automation_enabled',
        'extra_whatsapp_campaign_quota',
        'whatsapp_instance_name',
        'whatsapp_status',
        'whatsapp_phone',
        'whatsapp_connected_at',
        'welcome_whatsapp_sent_at',
        'inactive_24h_whatsapp_sent_at',
        'leads_webhook_token',
        'is_trial',
        'trial_ends_at',
        'trial_drip_steps_sent',
        'last_activity_at',
        'logo_path',
        'pdf_header_theme',
        'receipt_prefix',
        'receipt_next_number',
        'currency',
        'enabled_currencies',
        'language',
        'joined_at',
        'terms_accepted_at',
        'terms_accepted_ip',
        'expires_at',
        'subscription_amount',
        'renewal_payment_url',
        'payplus_customer_uid',
        'payplus_recurring_uid',
        'payplus_billing_cycle',
        'payplus_status',
        'payplus_card_last4',
        'reminders_enabled',
        'allowed_channels',
    ];

    protected $casts = [
        'extra_seats' => 'integer',
        'extra_email_quota' => 'integer',
        'extra_sms_quota' => 'integer',
        'whatsapp_automation_enabled' => 'boolean',
        'extra_whatsapp_campaign_quota' => 'integer',
        'whatsapp_connected_at' => 'datetime',
        'welcome_whatsapp_sent_at' => 'datetime',
        'inactive_24h_whatsapp_sent_at' => 'datetime',
        'is_trial' => 'boolean',
        'trial_ends_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'trial_drip_steps_sent' => 'array',
        'last_activity_at' => 'datetime',
        'reminders_enabled' => 'boolean',
        'allowed_channels' => 'array',
        'enabled_currencies' => 'array',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function getOrCreateLeadsWebhookToken(): string
    {
        if (blank($this->leads_webhook_token)) {
            $this->leads_webhook_token = 'ag_' . \Illuminate\Support\Str::random(36);
            $this->saveQuietly();
        }

        return (string) $this->leads_webhook_token;
    }

    public function rotateLeadsWebhookToken(): string
    {
        $this->leads_webhook_token = 'ag_' . \Illuminate\Support\Str::random(36);
        $this->saveQuietly();

        return (string) $this->leads_webhook_token;
    }

    public function isLifetime(): bool
    {
        return $this->subscription_type === 'lifetime';
    }

    public function isOnTrial(): bool
    {
        return (bool) $this->is_trial && (! $this->trial_ends_at || $this->trial_ends_at->isFuture());
    }

    public function isTrialExpired(): bool
    {
        return (bool) $this->is_trial && $this->trial_ends_at !== null && $this->trial_ends_at->isPast();
    }

    public function isSubscriptionExpired(): bool
    {
        if ($this->isLifetime() || empty($this->expires_at)) {
            return false;
        }

        return \Carbon\Carbon::parse($this->expires_at)->endOfDay()->isPast();
    }

    public function needsPaymentPaywall(): bool
    {
        if ($this->isLifetime()) {
            return false;
        }

        return $this->isTrialExpired() || $this->isSubscriptionExpired();
    }

    public function getTrialDaysLeft(): int
    {
        if (! $this->isOnTrial() || ! $this->trial_ends_at) {
            return 0;
        }

        return max(0, (int) now()->startOfDay()->diffInDays($this->trial_ends_at->copy()->startOfDay(), false));
    }

    public function getIncludedUsersCount(): int
    {
        return max(1, (int) ($this->plan?->included_users ?? 1));
    }

    public function getMaxUsers(): int
    {
        return max(1, $this->getIncludedUsersCount() + (int) $this->extra_seats);
    }

    public function getActiveUsersCount(): int
    {
        return $this->users()->where('role', 'agent')->count();
    }

    public function canAddMoreUsers(): bool
    {
        return $this->getActiveUsersCount() < $this->getMaxUsers();
    }

    public function getExtraUserPrice(): float
    {
        return (float) ($this->plan?->extra_user_price ?? 49);
    }

    public function canUseEmployeeReports(): bool
    {
        if (! $this->plan) {
            return true;
        }

        return (bool) $this->plan->can_use_employee_reports;
    }

    public function applyPlan(Plan $plan, bool $syncChannels = true): void
    {
        $updates = [
            'plan_id' => $plan->id,
        ];

        if ($syncChannels) {
            $updates['reminders_enabled'] = (bool) $plan->reminders_enabled;
            $updates['allowed_channels'] = $plan->getAllowedChannels();
        }

        $this->update($updates);
    }

    public function hasRemindersEnabled(): bool
    {
        return $this->reminders_enabled ?? true;
    }

    /**
     * @return array<int, string>
     */
    public function getAllowedChannels(): array
    {
        if ($this->allowed_channels === null) {
            return self::ALL_CHANNELS;
        }

        return array_values(array_intersect(self::ALL_CHANNELS, (array) $this->allowed_channels));
    }

    public function canUseChannel(string $channel): bool
    {
        if (! $this->hasRemindersEnabled()) {
            return false;
        }

        return in_array($channel, $this->getAllowedChannels(), true);
    }

    public function getMonthlyEmailLimit(): ?int
    {
        if (! $this->plan || $this->plan->monthly_email_limit === null) {
            return null;
        }

        return max(0, (int) $this->plan->monthly_email_limit + (int) $this->extra_email_quota);
    }

    public function getMonthlySmsLimit(): ?int
    {
        if (! $this->plan || $this->plan->monthly_sms_limit === null) {
            return null;
        }

        return max(0, (int) $this->plan->monthly_sms_limit + (int) $this->extra_sms_quota);
    }

    public function getMonthlySentCount(string $channel, ?\Carbon\Carbon $month = null): int
    {
        $target = $month ? $month->copy() : now();

        return Reminder::withoutGlobalScopes()
            ->where('tenant_id', $this->id)
            ->where('channel', $channel)
            ->where('status', 'sent')
            ->whereBetween('created_at', [
                $target->copy()->startOfMonth(),
                $target->copy()->endOfMonth(),
            ])
            ->count();
    }

    public function getMonthlyEmailSentCount(?\Carbon\Carbon $month = null): int
    {
        return $this->getMonthlySentCount('email', $month);
    }

    public function getMonthlySmsSentCount(?\Carbon\Carbon $month = null): int
    {
        return $this->getMonthlySentCount('sms', $month);
    }

    public function getRemainingMonthlyEmails(): ?int
    {
        $limit = $this->getMonthlyEmailLimit();

        return $limit === null ? null : max(0, $limit - $this->getMonthlyEmailSentCount());
    }

    public function getRemainingMonthlySms(): ?int
    {
        $limit = $this->getMonthlySmsLimit();

        return $limit === null ? null : max(0, $limit - $this->getMonthlySmsSentCount());
    }

    public function hasMonthlyEmailQuota(): bool
    {
        $limit = $this->getMonthlyEmailLimit();

        return $limit === null || $this->getMonthlyEmailSentCount() < $limit;
    }

    public function hasMonthlySmsQuota(): bool
    {
        $limit = $this->getMonthlySmsLimit();

        return $limit === null || $this->getMonthlySmsSentCount() < $limit;
    }

    public function canSendEmailNow(): bool
    {
        return $this->canUseChannel('email') && $this->hasMonthlyEmailQuota();
    }

    public function canSendSmsNow(): bool
    {
        return $this->canUseChannel('sms') && $this->hasMonthlySmsQuota();
    }

    /**
     * Monthly Travel Package creation limit based on the tenant's plan:
     * - Start (basic): 1 / month
     * - Pro (pro): 7 / month
     * - Business (business): null (unlimited)
     */
    public function getMonthlyPackageLimit(): ?int
    {
        $plan = $this->plan;
        if (! $plan) {
            return 1;
        }

        if ($plan->monthly_package_limit !== null) {
            return max(0, (int) $plan->monthly_package_limit);
        }

        // Business plan (or any plan explicitly left null) is unlimited; fallback guard by slug just in case
        return match ($plan->slug) {
            'basic' => 1,
            'pro' => 7,
            default => null,
        };
    }

    public function getMonthlyPackageCreatedCount(?\Carbon\Carbon $month = null): int
    {
        $target = $month ? $month->copy() : now();

        return TravelPackage::withoutGlobalScopes()
            ->where('tenant_id', $this->id)
            ->whereBetween('created_at', [
                $target->copy()->startOfMonth(),
                $target->copy()->endOfMonth(),
            ])
            ->count();
    }

    public function getRemainingMonthlyPackages(): ?int
    {
        $limit = $this->getMonthlyPackageLimit();

        return $limit === null ? null : max(0, $limit - $this->getMonthlyPackageCreatedCount());
    }

    public function hasMonthlyPackageQuota(): bool
    {
        $limit = $this->getMonthlyPackageLimit();

        return $limit === null || $this->getMonthlyPackageCreatedCount() < $limit;
    }

    public function hasWhatsAppAutomationEnabled(): bool
    {
        if ($this->whatsapp_automation_enabled !== null) {
            return (bool) $this->whatsapp_automation_enabled;
        }

        if ($this->plan) {
            return (bool) $this->plan->whatsapp_automation_enabled;
        }

        return false;
    }

    public function isWhatsAppConnected(): bool
    {
        return $this->hasWhatsAppAutomationEnabled()
            && $this->whatsapp_status === 'connected'
            && filled($this->whatsapp_instance_name);
    }

    public function getOrCreateWhatsAppInstanceName(): string
    {
        if (filled($this->whatsapp_instance_name)) {
            return (string) $this->whatsapp_instance_name;
        }

        $name = 'tenant_' . $this->id;
        $this->forceFill(['whatsapp_instance_name' => $name])->save();

        return $name;
    }

    public function getMonthlyWhatsAppCampaignLimit(): ?int
    {
        if (! $this->hasWhatsAppAutomationEnabled()) {
            return 0;
        }

        if (! $this->plan) {
            return (int) $this->extra_whatsapp_campaign_quota;
        }

        if ($this->plan->monthly_whatsapp_campaign_limit === null) {
            return null;
        }

        return max(0, (int) $this->plan->monthly_whatsapp_campaign_limit + (int) $this->extra_whatsapp_campaign_quota);
    }

    public function getMonthlyWhatsAppCampaignSentCount(?\Carbon\Carbon $month = null): int
    {
        $target = $month ? $month->copy() : now();

        try {
            return WhatsAppCampaignRecipient::withoutGlobalScopes()
                ->where('tenant_id', $this->id)
                ->where('status', WhatsAppCampaignRecipient::STATUS_SENT)
                ->whereBetween('sent_at', [
                    $target->copy()->startOfMonth(),
                    $target->copy()->endOfMonth(),
                ])
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function getRemainingMonthlyWhatsAppCampaigns(): ?int
    {
        $limit = $this->getMonthlyWhatsAppCampaignLimit();

        return $limit === null ? null : max(0, $limit - $this->getMonthlyWhatsAppCampaignSentCount());
    }

    public function hasMonthlyWhatsAppCampaignQuota(int $needed = 1): bool
    {
        $limit = $this->getMonthlyWhatsAppCampaignLimit();

        return $limit === null || ($this->getMonthlyWhatsAppCampaignSentCount() + $needed) <= $limit;
    }

    public function whatsappCampaigns()
    {
        return $this->hasMany(WhatsAppCampaign::class);
    }

    public function travelPackages()
    {
        return $this->hasMany(TravelPackage::class);
    }

    public function packageLeads()
    {
        return $this->hasMany(PackageLead::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function customerGroups()
    {
        return $this->hasMany(CustomerGroup::class);
    }

    public function hotels()
    {
        return $this->hasMany(Hotel::class);
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function subscriptionInvoices()
    {
        return $this->hasMany(SubscriptionInvoice::class)->orderByDesc('id');
    }

    public function hasActivePayPlusStandingOrder(): bool
    {
        return filled($this->payplus_recurring_uid) && $this->payplus_status === 'active';
    }

    public function hasAcceptedTerms(): bool
    {
        return $this->terms_accepted_at !== null;
    }

    /**
     * Earliest paid subscription activation date (excluding one-time add-on packs).
     */
    public function getFirstPaidSubscriptionAt(): ?\Carbon\Carbon
    {
        if ($this->is_trial || $this->isLifetime()) {
            return null;
        }

        $firstInvoice = $this->subscriptionInvoices()
            ->where('status', SubscriptionInvoice::STATUS_PAID)
            ->where('billing_cycle', '!=', 'one_time')
            ->orderBy('id')
            ->first();

        if ($firstInvoice) {
            return ($firstInvoice->paid_at ?? $firstInvoice->created_at)?->copy();
        }

        if ($this->joined_at) {
            return \Carbon\Carbon::parse($this->joined_at)->startOfDay();
        }

        return $this->created_at?->copy();
    }

    /**
     * Paid subscriptions have a strict 1-month minimum commitment (no cancellation or refund during the first month).
     */
    public function getCancellationUnlockAt(): ?\Carbon\Carbon
    {
        $firstPaidAt = $this->getFirstPaidSubscriptionAt();

        return $firstPaidAt ? $firstPaidAt->copy()->addMonth() : null;
    }

    public function isWithinFirstMonthCancelLock(): bool
    {
        $unlockAt = $this->getCancellationUnlockAt();

        return $unlockAt !== null && now()->lt($unlockAt);
    }

    /**
     * All currencies enabled for this agency (primary currency always first).
     *
     * @return list<string>
     */
    public function getEnabledCurrencyCodes(): array
    {
        $primary = strtoupper((string) ($this->currency ?: 'ILS'));
        if (! \App\Services\ExchangeRateService::isSupported($primary)) {
            $primary = 'ILS';
        }

        $configured = is_array($this->enabled_currencies) && count($this->enabled_currencies) > 0
            ? $this->enabled_currencies
            : \App\Services\ExchangeRateService::DEFAULT_ENABLED_CURRENCIES;

        $codes = [$primary];
        foreach ($configured as $code) {
            $upper = strtoupper(trim((string) $code));
            if (\App\Services\ExchangeRateService::isSupported($upper) && ! in_array($upper, $codes, true)) {
                $codes[] = $upper;
            }
        }

        return $codes;
    }

    /**
     * Localized currency options [CODE => Label] for this agency.
     *
     * @return array<string, string>
     */
    public function getCurrencyOptions(?string $locale = null): array
    {
        $options = [];
        foreach ($this->getEnabledCurrencyCodes() as $code) {
            $options[$code] = \App\Services\ExchangeRateService::getLocalizedLabel($code, $locale);
        }

        return $options;
    }
}
