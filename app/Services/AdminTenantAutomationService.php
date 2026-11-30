<?php

namespace App\Services;

use App\Mail\TrialOnboardingMail;
use App\Models\SubscriptionInvoice;
use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminTenantAutomationService
{
    public function __construct(
        private EvolutionWhatsAppService $evolution,
    ) {}

    /**
     * Automatically alert an agency (WhatsApp from Admin + Branded Email + In-App Bell)
     * when a PayPlus recurring/card charge fails.
     */
    public function notifyPaymentFailed(Tenant $tenant, ?SubscriptionInvoice $invoice = null): void
    {
        if (! SystemSetting::getBool('admin_auto_payment_failed_enabled', true)) {
            return;
        }

        $locale = $this->resolveTenantLocale($tenant);
        $billingUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . '/agent/billing-and-invoices';
        $amountStr = $invoice
            ? $invoice->getCurrencySymbol() . number_format((float) $invoice->total_amount, 2)
            : '';

        $originalLocale = App::getLocale();
        App::setLocale($locale);

        try {
            $subject = __('ui.auto_pay_failed_subject', ['agency' => $tenant->name]);
            $body = __('ui.auto_pay_failed_body', [
                'agency' => $tenant->name,
                'amount' => $amountStr ?: '-',
                'url' => $billingUrl,
            ]);
            $ctaLabel = __('ui.auto_pay_failed_cta');

            $this->deliverToAgency($tenant, $subject, $body, $ctaLabel, $billingUrl, $locale, 'danger', 'payment_failed');
        } finally {
            App::setLocale($originalLocale);
        }
    }

    /**
     * Automatically alert an agency when they hit a monthly quota (whatsapp_campaigns / sms / email),
     * offering +500 messages for ₪50 + VAT or a plan upgrade inside the system.
     * Rate-limited to once per calendar month per tenant+channel so we never spam.
     */
    public function notifyQuotaReached(Tenant $tenant, string $channel, int $used, int $limit): void
    {
        if (! SystemSetting::getBool('admin_auto_quota_reached_enabled', true)) {
            return;
        }

        $monthKey = now()->format('Y-m');
        $cacheKey = "auto-quota-alert:{$tenant->id}:{$channel}:{$monthKey}";
        if (Cache::has($cacheKey)) {
            return;
        }
        Cache::put($cacheKey, true, now()->endOfMonth());

        $locale = $this->resolveTenantLocale($tenant);
        $billingUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . '/agent/billing-and-invoices';

        $originalLocale = App::getLocale();
        App::setLocale($locale);

        try {
            $channelLabel = match ($channel) {
                'whatsapp_campaigns' => __('ui.wa_campaigns_nav'),
                'sms' => 'SMS',
                default => __('ui.email'),
            };

            $subject = __('ui.auto_quota_subject', ['channel' => $channelLabel]);
            $body = __('ui.auto_quota_body', [
                'agency' => $tenant->name,
                'channel' => $channelLabel,
                'used' => $used,
                'limit' => $limit,
                'url' => $billingUrl,
            ]);
            $ctaLabel = __('ui.auto_quota_cta');

            $this->deliverToAgency($tenant, $subject, $body, $ctaLabel, $billingUrl, $locale, 'warning', 'quota_' . $channel);
        } finally {
            App::setLocale($originalLocale);
        }
    }

    /**
     * Automatically alert an agency when their subscription is cancelled or expired.
     */
    public function notifySubscriptionCancelled(Tenant $tenant): void
    {
        if (! SystemSetting::getBool('admin_auto_subscription_cancelled_enabled', true)) {
            return;
        }

        $locale = $this->resolveTenantLocale($tenant);
        $billingUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . '/agent/billing-and-invoices';

        $originalLocale = App::getLocale();
        App::setLocale($locale);

        try {
            $subject = __('ui.auto_sub_cancelled_subject', ['agency' => $tenant->name]);
            $body = __('ui.auto_sub_cancelled_body', [
                'agency' => $tenant->name,
                'url' => $billingUrl,
            ]);
            $ctaLabel = __('ui.auto_sub_cancelled_cta');

            $this->deliverToAgency($tenant, $subject, $body, $ctaLabel, $billingUrl, $locale, 'warning', 'subscription_cancelled');
        } finally {
            App::setLocale($originalLocale);
        }
    }

    private function deliverToAgency(
        Tenant $tenant,
        string $subject,
        string $body,
        string $ctaLabel,
        string $ctaUrl,
        string $locale,
        string $tone,
        string $stepKey,
    ): void {
        $owners = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', 'agent')
            ->where('agency_role', User::AGENCY_ROLE_OWNER)
            ->get();

        if ($owners->isEmpty()) {
            $owners = User::query()
                ->where('tenant_id', $tenant->id)
                ->where('role', 'agent')
                ->limit(1)
                ->get();
        }

        $phones = [];
        $emails = [];

        foreach ($owners as $owner) {
            // In-App Bell notification
            $notif = Notification::make()
                ->title($subject)
                ->body($body)
                ->icon($tone === 'danger' ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-sparkles');

            if ($tone === 'danger') {
                $notif->danger();
            } else {
                $notif->warning();
            }
            $notif->sendToDatabase($owner);

            if (filled($owner->phone)) {
                $phones[] = (string) $owner->phone;
            }
            if (filled($owner->email)) {
                $emails[] = strtolower(trim((string) $owner->email));
            }
        }

        if (filled($tenant->phone)) {
            $phones[] = (string) $tenant->phone;
        }
        if (filled($tenant->email)) {
            $emails[] = strtolower(trim((string) $tenant->email));
        }

        // Send via Admin's connected WhatsApp (deduplicated)
        if ($this->evolution->isAdminConnected()) {
            $sentPhones = [];
            foreach ($phones as $phone) {
                $norm = $this->evolution->normalizePhone($phone);
                if (strlen($norm) < 8 || isset($sentPhones[$norm])) {
                    continue;
                }
                $sentPhones[$norm] = true;
                $this->evolution->sendAdminText($phone, "*{$subject}*\n\n{$body}");
            }
        }

        // Send Branded Email (deduplicated)
        $sentEmails = [];
        foreach ($emails as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || isset($sentEmails[$email])) {
                continue;
            }
            $sentEmails[$email] = true;
            try {
                Mail::to($email)->send(new TrialOnboardingMail(
                    tenant: $tenant,
                    step: $stepKey,
                    subjectLine: $subject,
                    heading: $subject,
                    introText: $body,
                    highlights: [],
                    ctaLabel: $ctaLabel,
                    ctaUrl: $ctaUrl,
                    localeCode: $locale,
                ));
            } catch (\Throwable $e) {
                Log::warning('AdminTenantAutomationService email failed', [
                    'tenant_id' => $tenant->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function resolveTenantLocale(Tenant $tenant): string
    {
        return in_array($tenant->language, ['he', 'ar', 'en'], true) ? (string) $tenant->language : 'he';
    }
}
