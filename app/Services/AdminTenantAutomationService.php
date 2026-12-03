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
     * Build the localized, marketing-oriented welcome & free demo WhatsApp message for an agency.
     */
    public function buildWelcomeWhatsAppMessage(Tenant $tenant, ?User $owner = null, ?string $overrideLocale = null): string
    {
        $locale = in_array($overrideLocale, ['he', 'ar', 'en'], true)
            ? $overrideLocale
            : $this->resolveTenantLocale($tenant, $owner);

        $ownerName = trim((string) ($tenant->owner_name ?: $owner?->name ?: $tenant->name));
        $agencyName = trim((string) ($tenant->name ?: $ownerName));
        $loginUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . '/agent/login';

        $originalLocale = App::getLocale();
        App::setLocale($locale);

        try {
            return __('ui.auto_welcome_wa_message', [
                'owner' => $ownerName,
                'agency' => $agencyName,
                'url' => $loginUrl,
            ]);
        } finally {
            App::setLocale($originalLocale);
        }
    }

    /**
     * Resolve the best WhatsApp phone number for an agency (tenant phone -> owner user phone).
     */
    public function resolveAgencyPhone(Tenant $tenant, ?User $owner = null): ?string
    {
        $candidates = [];
        if (filled($tenant->phone)) {
            $candidates[] = (string) $tenant->phone;
        }
        if ($owner && filled($owner->phone)) {
            $candidates[] = (string) $owner->phone;
        }
        if (empty($candidates)) {
            $ownerUser = User::query()
                ->where('tenant_id', $tenant->id)
                ->where('role', 'agent')
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->orderByRaw("CASE WHEN agency_role = 'owner' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->first();
            if ($ownerUser && filled($ownerUser->phone)) {
                $candidates[] = (string) $ownerUser->phone;
            }
        }

        foreach ($candidates as $phone) {
            $norm = $this->evolution->normalizePhone($phone);
            if (strlen($norm) >= 8) {
                return $phone;
            }
        }

        return null;
    }

    /**
     * Send the welcome & demo offer WhatsApp message from the Admin's connected business WhatsApp.
     * Automatic mode skips if disabled or already sent; manual mode allows sending/resending with optional edited text.
     *
     * @return array{success: bool, skipped?: bool, error?: ?string, locale?: string}
     */
    public function sendWelcomeWhatsApp(
        Tenant $tenant,
        ?User $owner = null,
        bool $forceManual = false,
        ?string $customMessage = null,
        ?string $overrideLocale = null,
    ): array {
        if (! $forceManual) {
            if (! SystemSetting::getBool('admin_auto_welcome_signup_enabled', true)) {
                return ['success' => false, 'skipped' => true, 'error' => null];
            }
            if ($tenant->welcome_whatsapp_sent_at !== null) {
                return ['success' => false, 'skipped' => true, 'error' => null];
            }
        }

        if (! $this->evolution->isAdminConnected()) {
            return [
                'success' => false,
                'skipped' => ! $forceManual,
                'error' => __('ui.send_welcome_wa_admin_not_connected'),
            ];
        }

        $phone = $this->resolveAgencyPhone($tenant, $owner);
        if (! $phone) {
            return [
                'success' => false,
                'skipped' => ! $forceManual,
                'error' => __('ui.send_welcome_wa_no_phone'),
            ];
        }

        $locale = in_array($overrideLocale, ['he', 'ar', 'en'], true)
            ? $overrideLocale
            : $this->resolveTenantLocale($tenant, $owner);

        $message = filled($customMessage)
            ? trim((string) $customMessage)
            : $this->buildWelcomeWhatsAppMessage($tenant, $owner, $locale);

        $res = $this->evolution->sendAdminText($phone, $message);
        if ($res['success'] ?? false) {
            $tenant->forceFill(['welcome_whatsapp_sent_at' => now()])->saveQuietly();

            return [
                'success' => true,
                'locale' => $locale,
                'error' => null,
            ];
        }

        return [
            'success' => false,
            'locale' => $locale,
            'error' => (string) ($res['error'] ?? __('ui.wa_test_sent_failed')),
        ];
    }

    /**
     * Immediately notify the platform owner via WhatsApp (default 0502311554)
     * whenever a new agency registers via Email or Google.
     *
     * @return array{success: bool, skipped?: bool, error?: ?string}
     */
    public function notifyOwnerNewAgencySignup(Tenant $tenant, ?User $owner = null, string $source = 'email'): array
    {
        if (! SystemSetting::getBool('admin_auto_notify_owner_signup_enabled', true)) {
            return ['success' => false, 'skipped' => true, 'error' => null];
        }

        if (! $this->evolution->isAdminConnected()) {
            return ['success' => false, 'skipped' => true, 'error' => null];
        }

        $ownerAlertPhone = trim((string) SystemSetting::getValue('admin_owner_alert_phone', '0502311554'));
        if ($ownerAlertPhone === '') {
            $ownerAlertPhone = '0502311554';
        }

        $planName = $tenant->plan?->getLocalizedName('he') ?? 'Pro';
        $langLabel = match ($tenant->language) {
            'ar' => 'ערבית (AR)',
            'en' => 'אנגלית (EN)',
            default => 'עברית (HE)',
        };
        $sourceLabel = $source === 'google' ? 'Google' : 'אימייל (OTP)';
        $phone = $this->resolveAgencyPhone($tenant, $owner) ?: '-';
        $ownerName = trim((string) ($tenant->owner_name ?: $owner?->name ?: '-'));
        $adminUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . '/admin/tenants/' . $tenant->id . '/edit';

        $lines = [
            '🎉 *סוכנות חדשה נרשמה ל־TOURISM-SALES!*',
            '',
            "🏢 *סוכנות:* {$tenant->name}",
            "👤 *שם:* {$ownerName}",
            "📞 *טלפון:* {$phone}",
            '📧 *אימייל:* ' . ($tenant->email ?: ($owner?->email ?: '-')),
        ];
        if (filled($tenant->address)) {
            $lines[] = "📍 *כתובת:* {$tenant->address}";
        }
        if (filled($tenant->business_id)) {
            $lines[] = "🪪 *ת.ז / ח.פ:* {$tenant->business_id}";
        }
        $lines[] = "📦 *חבילה:* {$planName}";
        $lines[] = "🌐 *שפה:* {$langLabel}";
        $lines[] = "🔑 *מקור הרשמה:* {$sourceLabel}";
        $lines[] = '';
        $lines[] = '🔗 לניהול הסוכנות:';
        $lines[] = $adminUrl;

        $res = $this->evolution->sendAdminText($ownerAlertPhone, implode("\n", $lines));

        return [
            'success' => (bool) ($res['success'] ?? false),
            'error' => $res['error'] ?? null,
        ];
    }

    /**
     * Immediately notify all super admins (Bell + Web Push + Email) and platform owner WhatsApp
     * when an agency updates payment details, stops auto-renewal, or sends a cancellation request.
     */
    public function notifyAdminsBillingAction(
        Tenant $tenant,
        string $actionType,
        ?User $actor = null,
        ?string $reason = null,
        ?int $ticketId = null,
    ): void {
        $adminUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . '/admin/tenants/' . $tenant->id . '/edit';
        $planName = $tenant->plan?->getLocalizedName('he') ?? '-';
        $phone = $this->resolveAgencyPhone($tenant, $actor) ?: '-';
        $expiresStr = $tenant->expires_at ? \Carbon\Carbon::parse($tenant->expires_at)->format('d/m/Y') : '-';
        $cleanReason = trim((string) $reason);

        [$title, $badge, $tone, $waHeading] = match ($actionType) {
            'cancelled_direct' => [
                __('ui.admin_sub_cancelled_title', ['tenant' => $tenant->name]),
                __('ui.admin_alert_badge_payment'),
                'danger',
                '🛑 *סוכנות עצרה חיוב אוטומטי (מנוי בוטל)*',
            ],
            'card_update_request' => [
                __('ui.admin_card_update_req_title', ['tenant' => $tenant->name]),
                __('ui.admin_alert_badge_payment'),
                'warning',
                '💳 *סוכנות ביקשה לעדכן פרטי תשלום / כרטיס אשראי*',
            ],
            default => [
                __('ui.admin_sub_cancel_req_title', ['tenant' => $tenant->name]),
                __('ui.admin_alert_badge_payment'),
                'warning',
                '⚠️ *בקשת עצירה / ביטול מנוי מסוכנות*',
            ],
        };

        $body = $cleanReason !== ''
            ? __('ui.admin_billing_action_body_with_reason', [
                'tenant' => $tenant->name,
                'plan' => $planName,
                'reason' => $cleanReason,
            ])
            : __('ui.admin_billing_action_body', [
                'tenant' => $tenant->name,
                'plan' => $planName,
            ]);

        $webPush = app(WebPushService::class);
        $mailService = app(AdminAlertMailService::class);

        $details = [
            __('ui.agency_name') => $tenant->name,
            __('ui.phone') => $phone,
            __('ui.email') => (string) ($tenant->email ?: ($actor?->email ?: '-')),
            __('ui.plan') => $planName,
            __('ui.expires_at') => $expiresStr,
        ];
        if (filled($tenant->payplus_card_last4)) {
            $details[__('ui.card_last4_label')] = '•••• ' . $tenant->payplus_card_last4;
        }
        if ($cleanReason !== '') {
            $details[__('ui.cancel_reason_label')] = $cleanReason;
        }
        if ($ticketId) {
            $details[__('ui.support_tickets')] = '#' . $ticketId;
        }

        foreach (User::where('role', 'super_admin')->get() as $admin) {
            $notif = Notification::make()
                ->title($title)
                ->body($body)
                ->icon($tone === 'danger' ? 'heroicon-o-x-circle' : 'heroicon-o-exclamation-triangle');

            if ($tone === 'danger') {
                $notif->danger();
            } else {
                $notif->warning();
            }

            $notif->sendToDatabase($admin);

            try {
                $webPush->sendToUser($admin, $title, $body, url: '/admin/tenants/' . $tenant->id . '/edit', tag: 'billing-action-' . $tenant->id . '-' . $actionType);
            } catch (\Throwable) {
            }

            try {
                $mailService->sendToAdmin(
                    admin: $admin,
                    subject: $title,
                    body: $body,
                    badge: $badge,
                    details: $details,
                    actionLabel: __('ui.manage_agent'),
                    actionUrl: '/admin/tenants/' . $tenant->id . '/edit',
                    tone: $tone,
                );
            } catch (\Throwable) {
            }
        }

        if ($this->evolution->isAdminConnected()) {
            $ownerAlertPhone = trim((string) SystemSetting::getValue('admin_owner_alert_phone', '0502311554'));
            if ($ownerAlertPhone === '') {
                $ownerAlertPhone = '0502311554';
            }

            $waLines = [
                $waHeading,
                '',
                "🏢 *סוכנות:* {$tenant->name}",
                "📞 *טלפון:* {$phone}",
                "📦 *חבילה:* {$planName}",
                "📅 *תוקף נוכחי:* {$expiresStr}",
            ];
            if (filled($tenant->payplus_card_last4)) {
                $waLines[] = "💳 *כרטיס:* •••• {$tenant->payplus_card_last4}";
            }
            if ($cleanReason !== '') {
                $waLines[] = "📝 *סיבה / הערה:* {$cleanReason}";
            }
            if ($ticketId) {
                $waLines[] = "🎫 *קריאת שירות:* #{$ticketId}";
            }
            $waLines[] = '';
            $waLines[] = '🔗 לניהול הסוכנות:';
            $waLines[] = $adminUrl;

            try {
                $this->evolution->sendAdminText($ownerAlertPhone, implode("\n", $waLines));
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Build the localized 24h inactive follow-up WhatsApp message.
     */
    public function buildInactive24hMessage(Tenant $tenant, ?User $owner = null): string
    {
        $locale = $this->resolveTenantLocale($tenant, $owner);
        $ownerName = trim((string) ($tenant->owner_name ?: $owner?->name ?: $tenant->name));
        $agencyName = trim((string) ($tenant->name ?: $ownerName));
        $loginUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . '/agent/login';

        $originalLocale = App::getLocale();
        App::setLocale($locale);

        try {
            return __('ui.auto_inactive_24h_wa_message', [
                'owner' => $ownerName,
                'agency' => $agencyName,
                'url' => $loginUrl,
            ]);
        } finally {
            App::setLocale($originalLocale);
        }
    }

    /**
     * Send a 24h inactive follow-up WhatsApp to a newly registered agency that has not logged in/been active for 24h.
     *
     * @return array{success: bool, skipped?: bool, error?: ?string}
     */
    public function sendInactive24hFollowUp(Tenant $tenant): array
    {
        if (! SystemSetting::getBool('admin_auto_inactive_24h_enabled', true)) {
            return ['success' => false, 'skipped' => true, 'error' => null];
        }

        if ($tenant->inactive_24h_whatsapp_sent_at !== null) {
            return ['success' => false, 'skipped' => true, 'error' => null];
        }

        if (! $this->evolution->isAdminConnected()) {
            return ['success' => false, 'skipped' => true, 'error' => null];
        }

        $phone = $this->resolveAgencyPhone($tenant);
        if (! $phone) {
            return ['success' => false, 'skipped' => true, 'error' => null];
        }

        $message = $this->buildInactive24hMessage($tenant);
        $res = $this->evolution->sendAdminText($phone, $message);

        if ($res['success'] ?? false) {
            $tenant->forceFill(['inactive_24h_whatsapp_sent_at' => now()])->saveQuietly();

            return ['success' => true, 'error' => null];
        }

        return ['success' => false, 'error' => $res['error'] ?? null];
    }

    /**
     * Scan newly registered agencies (24h to 7d old) that have been inactive for >= 24h and send them a follow-up WhatsApp.
     *
     * @return array{checked: int, sent: int, failed: int}
     */
    public function processInactive24hFollowUps(): array
    {
        if (! SystemSetting::getBool('admin_auto_inactive_24h_enabled', true) || ! $this->evolution->isAdminConnected()) {
            return ['checked' => 0, 'sent' => 0, 'failed' => 0];
        }

        $cutoff = now()->subHours(24);
        $windowStart = now()->subDays(7);

        $candidates = Tenant::query()
            ->where('status', 'active')
            ->whereNull('inactive_24h_whatsapp_sent_at')
            ->where('created_at', '<=', $cutoff)
            ->where('created_at', '>=', $windowStart)
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('last_activity_at')
                    ->orWhere('last_activity_at', '<=', $cutoff);
            })
            ->get();

        $checked = 0;
        $sent = 0;
        $failed = 0;

        foreach ($candidates as $tenant) {
            $checked++;

            // Double-check no agent user in this tenant was seen/logged in within the last 24h
            $recentlySeen = User::query()
                ->where('tenant_id', $tenant->id)
                ->where('role', 'agent')
                ->where(function ($q) use ($cutoff) {
                    $q->where('last_seen_at', '>', $cutoff)
                        ->orWhere('last_login_at', '>', $cutoff);
                })
                ->exists();

            if ($recentlySeen) {
                continue;
            }

            $res = $this->sendInactive24hFollowUp($tenant);
            if ($res['success'] ?? false) {
                $sent++;
            } elseif (empty($res['skipped'])) {
                $failed++;
            }
        }

        return ['checked' => $checked, 'sent' => $sent, 'failed' => $failed];
    }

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

    private function resolveTenantLocale(Tenant $tenant, ?User $owner = null): string
    {
        if (in_array($tenant->language, ['he', 'ar', 'en'], true)) {
            return (string) $tenant->language;
        }
        if ($owner && in_array($owner->language, ['he', 'ar', 'en'], true)) {
            return (string) $owner->language;
        }

        return 'he';
    }
}
