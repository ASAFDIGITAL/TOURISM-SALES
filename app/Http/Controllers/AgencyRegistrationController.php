<?php

namespace App\Http\Controllers;

use App\Filament\Resources\TenantResource;
use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AdminAlertMailService;
use App\Services\EmailOtpService;
use App\Services\ReminderRuleEngine;
use App\Services\WebPushService;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgencyRegistrationController extends Controller
{
    public const PENDING_SESSION_KEY = 'pending_agency_registration_token';

    public function show(Request $request): View
    {
        Plan::ensureDefaultPlansExist();

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $selectedSlug = (string) $request->query('plan', 'pro');
        $selectedPlan = $plans->firstWhere('slug', $selectedSlug) ?? $plans->firstWhere('is_featured', true) ?? $plans->first();
        $billing = $request->query('billing') === 'yearly' ? 'yearly' : 'monthly';

        $locale = app()->getLocale();

        return view('auth.register', [
            'plans' => $plans,
            'selectedPlan' => $selectedPlan,
            'billing' => $billing,
            'locale' => $locale,
            'isRtl' => in_array($locale, ['he', 'ar'], true),
            'contactPhoneDisplay' => '050-231-1554',
            'contactPhoneIntl' => '972502311554',
        ]);
    }

    public function store(Request $request, EmailOtpService $otpService): RedirectResponse
    {
        // Anti-spam honeypot field (hidden from real humans; bots fill it)
        if (filled($request->input('website_url'))) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'website_url']))
                ->withErrors(['email' => __('ui.email_otp_spam_blocked')]);
        }

        Plan::ensureDefaultPlansExist();

        $validated = $request->validate([
            'agency_name' => ['required', 'string', 'min:2', 'max:160'],
            'owner_name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'plan_id' => ['required', 'exists:plans,id'],
            'currency' => ['nullable', 'in:ILS,USD,EUR,GBP'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
            'accept_terms' => ['accepted'],
        ], [
            'accept_terms.accepted' => __('ui.must_accept_terms_error'),
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $couponId = null;
        if (! empty(trim((string) ($validated['coupon_code'] ?? '')))) {
            $coupon = Coupon::findValidByCode($validated['coupon_code'], $plan);
            if (! $coupon) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['coupon_code' => __('ui.coupon_invalid_or_expired')]);
            }
            $couponId = $coupon->id;
        }

        $email = $otpService->normalizeEmail($validated['email']);
        $locale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';

        $sent = $otpService->send($email, EmailOtpService::PURPOSE_REGISTER, $locale, $request->ip());
        if (! ($sent['success'] ?? false)) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => $sent['error'] ?? __('ui.email_otp_send_failed')]);
        }

        // Clear any prior pending token in this session
        $oldToken = (string) $request->session()->get(self::PENDING_SESSION_KEY, '');
        if ($oldToken !== '') {
            Cache::forget($this->pendingCacheKey($oldToken));
        }

        $token = Str::random(40);
        Cache::put($this->pendingCacheKey($token), [
            'agency_name' => trim($validated['agency_name']),
            'owner_name' => trim($validated['owner_name']),
            'email' => $email,
            'phone' => trim($validated['phone']),
            'password_hash' => Hash::make($validated['password']),
            'plan_id' => $plan->id,
            'coupon_id' => $couponId,
            'currency' => $validated['currency'] ?? $plan->currency ?? 'ILS',
            'locale' => $locale,
            'terms_accepted_at' => now()->toIso8601String(),
            'terms_accepted_ip' => (string) $request->ip(),
            'masked_email' => (string) ($sent['masked_email'] ?? $otpService->maskEmail($email)),
        ], now()->addMinutes(15));

        $request->session()->put(self::PENDING_SESSION_KEY, $token);

        return redirect()->route('register.verify.show');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $token = (string) $request->session()->get(self::PENDING_SESSION_KEY, '');
        $pending = $token !== '' ? Cache::get($this->pendingCacheKey($token)) : null;

        if (! is_array($pending) || empty($pending['email'])) {
            $request->session()->forget(self::PENDING_SESSION_KEY);

            return redirect()->route('register.show')
                ->withErrors(['email' => __('ui.email_otp_session_expired')]);
        }

        $locale = app()->getLocale();

        return view('auth.register-verify', [
            'maskedEmail' => (string) ($pending['masked_email'] ?? $pending['email']),
            'agencyName' => (string) ($pending['agency_name'] ?? ''),
            'locale' => $locale,
            'isRtl' => in_array($locale, ['he', 'ar'], true),
            'contactPhoneDisplay' => '050-231-1554',
            'contactPhoneIntl' => '972502311554',
        ]);
    }

    public function resendCode(Request $request, EmailOtpService $otpService): RedirectResponse
    {
        $token = (string) $request->session()->get(self::PENDING_SESSION_KEY, '');
        $pending = $token !== '' ? Cache::get($this->pendingCacheKey($token)) : null;

        if (! is_array($pending) || empty($pending['email'])) {
            $request->session()->forget(self::PENDING_SESSION_KEY);

            return redirect()->route('register.show')
                ->withErrors(['email' => __('ui.email_otp_session_expired')]);
        }

        $sent = $otpService->send(
            $pending['email'],
            EmailOtpService::PURPOSE_REGISTER,
            $pending['locale'] ?? app()->getLocale(),
            $request->ip(),
        );

        if (! ($sent['success'] ?? false)) {
            return back()->withErrors(['code' => $sent['error'] ?? __('ui.email_otp_send_failed')]);
        }

        // Extend pending registration payload TTL alongside the refreshed code
        Cache::put($this->pendingCacheKey($token), $pending, now()->addMinutes(15));

        return back()->with('otp_resent', __('ui.email_otp_resend_success'));
    }

    public function verify(
        Request $request,
        EmailOtpService $otpService,
        WebPushService $webPush,
        ReminderRuleEngine $ruleEngine,
    ): RedirectResponse {
        $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:10'],
        ]);

        $token = (string) $request->session()->get(self::PENDING_SESSION_KEY, '');
        $pending = $token !== '' ? Cache::get($this->pendingCacheKey($token)) : null;

        if (! is_array($pending) || empty($pending['email'])) {
            $request->session()->forget(self::PENDING_SESSION_KEY);

            return redirect()->route('register.show')
                ->withErrors(['email' => __('ui.email_otp_session_expired')]);
        }

        $check = $otpService->verify(
            $pending['email'],
            EmailOtpService::PURPOSE_REGISTER,
            (string) $request->input('code', ''),
            $pending['locale'] ?? app()->getLocale(),
        );

        if (! ($check['valid'] ?? false)) {
            return back()->withErrors(['code' => $check['error'] ?? __('ui.otp_invalid')]);
        }

        // Guard against duplicate signup race condition
        if (User::whereRaw('LOWER(email) = ?', [strtolower($pending['email'])])->exists()) {
            Cache::forget($this->pendingCacheKey($token));
            $request->session()->forget(self::PENDING_SESSION_KEY);

            return redirect()->route('register.show')
                ->withErrors(['email' => __('validation.unique', ['attribute' => __('ui.email')])]);
        }

        $plan = Plan::findOrFail($pending['plan_id']);
        $locale = in_array($pending['locale'] ?? 'he', ['he', 'ar', 'en'], true) ? $pending['locale'] : 'he';
        $trialDays = max(1, (int) $plan->trial_days);
        $trialEnds = now()->addDays($trialDays);

        [$tenant, $user] = DB::transaction(function () use ($pending, $plan, $locale, $trialEnds, $ruleEngine) {
            $tenant = Tenant::create([
                'name' => $pending['agency_name'],
                'owner_name' => $pending['owner_name'],
                'email' => $pending['email'],
                'phone' => $pending['phone'],
                'status' => 'active',
                'subscription_type' => 'recurring',
                'plan_id' => $plan->id,
                'coupon_id' => $pending['coupon_id'] ?? null,
                'extra_seats' => 0,
                'is_trial' => true,
                'trial_ends_at' => $trialEnds,
                'pdf_header_theme' => 'dark',
                'receipt_prefix' => 'REC',
                'receipt_next_number' => 1001,
                'currency' => $pending['currency'] ?? $plan->currency ?? 'ILS',
                'language' => $locale,
                'joined_at' => now()->toDateString(),
                'terms_accepted_at' => ! empty($pending['terms_accepted_at']) ? \Carbon\Carbon::parse($pending['terms_accepted_at']) : now(),
                'terms_accepted_ip' => $pending['terms_accepted_ip'] ?? null,
                'expires_at' => $trialEnds->toDateString(),
                'subscription_amount' => 0,
                'reminders_enabled' => (bool) $plan->reminders_enabled,
                'allowed_channels' => $plan->getAllowedChannels(),
            ]);

            $user = User::create([
                'name' => $pending['owner_name'],
                'email' => $pending['email'],
                'phone' => $pending['phone'],
                'email_verified_at' => now(),
                'password' => $pending['password_hash'],
                'tenant_id' => $tenant->id,
                'role' => 'agent',
                'agency_role' => User::AGENCY_ROLE_OWNER,
                'language' => $locale,
                'currency' => $tenant->currency,
            ]);

            if ($tenant->hasRemindersEnabled()) {
                $ruleEngine->createDefaultRulesForTenant($tenant->id);
            }

            return [$tenant, $user];
        });

        Cache::forget($this->pendingCacheKey($token));
        $request->session()->forget(self::PENDING_SESSION_KEY);

        $this->notifyAdmins($tenant, $user, $plan, $webPush);

        try {
            app(\App\Services\TrialOnboardingService::class)->sendStepIfNeeded(
                $tenant,
                \App\Services\TrialOnboardingService::STEP_DAY_0
            );
        } catch (\Throwable) {
        }

        try {
            $automation = app(\App\Services\AdminTenantAutomationService::class);
            $automation->sendWelcomeWhatsApp($tenant, $user);
            $automation->notifyOwnerNewAgencySignup($tenant, $user, 'email');
        } catch (\Throwable) {
        }

        $request->session()->forget([
            'password_hash_web',
            User::IMPERSONATED_TENANT_SESSION_KEY,
        ]);
        Auth::login($user, remember: true);
        $request->session()->put('password_hash_web', $user->getAuthPassword());
        $request->session()->regenerate();

        return redirect('/agent');
    }

    protected function pendingCacheKey(string $token): string
    {
        return 'pending-agency-registration:' . $token;
    }

    protected function notifyAdmins(Tenant $tenant, User $owner, Plan $plan, WebPushService $webPush): void
    {
        $admins = User::query()->where('role', 'super_admin')->get();
        if ($admins->isEmpty()) {
            return;
        }

        $title = __('ui.admin_new_signup_title', ['tenant' => $tenant->name]);
        $body = __('ui.admin_new_signup_body', [
            'owner' => $owner->name,
            'phone' => $owner->phone ?: '-',
            'plan' => $plan->getLocalizedName(),
            'days' => $plan->trial_days,
        ]);

        $editUrl = null;
        try {
            $editUrl = TenantResource::getUrl('edit', ['record' => $tenant], panel: 'admin');
        } catch (\Throwable) {
            $editUrl = '/admin/tenants/' . $tenant->id . '/edit';
        }

        foreach ($admins as $admin) {
            $notif = Notification::make()
                ->title($title)
                ->body($body)
                ->icon('heroicon-o-building-storefront')
                ->success();

            if ($editUrl) {
                $notif->actions([
                    NotificationAction::make('view_tenant')
                        ->label(__('ui.manage_agent'))
                        ->url($editUrl)
                        ->button(),
                ]);
            }

            $notif->sendToDatabase($admin);

            try {
                $webPush->sendToUser(
                    $admin,
                    $title,
                    $body,
                    url: $editUrl,
                    tag: 'new-signup-' . $tenant->id,
                );
            } catch (\Throwable) {
            }

            app(AdminAlertMailService::class)->sendToAdmin(
                admin: $admin,
                subject: $title,
                body: $body,
                badge: __('ui.admin_alert_badge_new_agency'),
                details: [
                    __('ui.agency_name') => $tenant->name,
                    __('ui.owner_name') => $owner->name,
                    __('ui.phone') => $owner->phone ?: '-',
                    __('ui.email') => $owner->email,
                    __('ui.plan') => $plan->getLocalizedName(),
                    __('ui.coupon') => $tenant->coupon?->code ?? '',
                ],
                actionLabel: __('ui.manage_agent'),
                actionUrl: $editUrl,
                tone: 'success',
            );
        }
    }
}
