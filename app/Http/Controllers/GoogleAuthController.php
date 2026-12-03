<?php

namespace App\Http\Controllers;

use App\Filament\Resources\TenantResource;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AdminAlertMailService;
use App\Services\ReminderRuleEngine;
use App\Services\WebPushService;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GoogleAuthController extends Controller
{
    public const PENDING_GOOGLE_KEY = 'google_pending_signup';

    public function redirect(Request $request): RedirectResponse
    {
        $clientId = (string) config('services.google.client_id', '');
        $clientSecret = (string) config('services.google.client_secret', '');

        if ($clientId === '' || $clientSecret === '') {
            return back()->withErrors([
                'email' => __('ui.google_oauth_not_configured'),
            ]);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_plan', (string) $request->query('plan', 'pro'));

        $redirectUri = $this->getRedirectUri();

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $receivedState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $receivedState) || $code === '') {
            return redirect('/agent/login')->withErrors([
                'email' => __('ui.google_auth_failed'),
            ]);
        }

        $tokenResponse = Http::asForm()
            ->timeout(12)
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => (string) config('services.google.client_id'),
                'client_secret' => (string) config('services.google.client_secret'),
                'redirect_uri' => $this->getRedirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenResponse->successful() || blank($tokenResponse->json('access_token'))) {
            return redirect('/agent/login')->withErrors([
                'email' => __('ui.google_auth_failed'),
            ]);
        }

        $profileResponse = Http::withToken((string) $tokenResponse->json('access_token'))
            ->timeout(12)
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        if (! $profileResponse->successful()) {
            return redirect('/agent/login')->withErrors([
                'email' => __('ui.google_auth_failed'),
            ]);
        }

        $googleId = (string) $profileResponse->json('sub', '');
        $email = strtolower(trim((string) $profileResponse->json('email', '')));
        $name = trim((string) ($profileResponse->json('name') ?: explode('@', $email)[0]));

        if ($googleId === '' || $email === '') {
            return redirect('/agent/login')->withErrors([
                'email' => __('ui.google_auth_failed'),
            ]);
        }

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if (! $user->google_id) {
                $user->update(['google_id' => $googleId]);
            }

            if ($user->role === 'agent' && $user->tenant) {
                if ($user->tenant->status !== 'active') {
                    return redirect('/agent/login')->withErrors([
                        'email' => __('ui.suspended_message'),
                    ]);
                }
            }

            $request->session()->forget([
                'password_hash_web',
                User::IMPERSONATED_TENANT_SESSION_KEY,
            ]);
            Auth::login($user, remember: true);
            $request->session()->put('password_hash_web', $user->getAuthPassword());
            $request->session()->regenerate();

            if ($user->role === 'agent' && $user->tenant?->needsPaymentPaywall()) {
                return redirect($user->isAgencyOwner() ? '/agent/billing-and-invoices' : '/agent');
            }

            return redirect($user->isSuperAdmin() ? '/admin' : '/agent');
        }

        // New user via Google -> send to profile completion screen (name, phone, address, optional ID/company no.)
        $planSlug = (string) $request->session()->pull('google_oauth_plan', 'pro');
        $request->session()->put(self::PENDING_GOOGLE_KEY, [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name,
            'plan_slug' => $planSlug,
            'created_at' => time(),
        ]);

        return redirect()->route('auth.google.complete.show');
    }

    public function showComplete(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get(self::PENDING_GOOGLE_KEY);
        if (! is_array($pending) || empty($pending['google_id']) || empty($pending['email'])) {
            return redirect('/agent/login')->withErrors([
                'email' => __('ui.google_complete_session_expired'),
            ]);
        }

        // Expire pending Google signup after 30 minutes
        if ((time() - (int) ($pending['created_at'] ?? 0)) > 1800) {
            $request->session()->forget(self::PENDING_GOOGLE_KEY);

            return redirect('/agent/login')->withErrors([
                'email' => __('ui.google_complete_session_expired'),
            ]);
        }

        Plan::ensureDefaultPlansExist();
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $selectedPlan = $plans->firstWhere('slug', (string) ($pending['plan_slug'] ?? 'pro'))
            ?? $plans->firstWhere('is_featured', true)
            ?? $plans->first();

        $locale = app()->getLocale();

        return view('auth.google-complete', [
            'pending' => $pending,
            'plans' => $plans,
            'selectedPlan' => $selectedPlan,
            'locale' => $locale,
            'isRtl' => in_array($locale, ['he', 'ar'], true),
            'contactPhoneDisplay' => '050-231-1554',
            'contactPhoneIntl' => '972502311554',
        ]);
    }

    public function storeComplete(Request $request, WebPushService $webPush, ReminderRuleEngine $ruleEngine): RedirectResponse
    {
        $pending = $request->session()->get(self::PENDING_GOOGLE_KEY);
        if (! is_array($pending) || empty($pending['google_id']) || empty($pending['email'])) {
            return redirect('/agent/login')->withErrors([
                'email' => __('ui.google_complete_session_expired'),
            ]);
        }

        Plan::ensureDefaultPlansExist();

        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'min:2', 'max:160'],
            'agency_name' => ['required', 'string', 'min:2', 'max:160'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'business_id' => ['nullable', 'string', 'max:60'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'currency' => ['nullable', 'in:ILS,USD,EUR,GBP'],
            'accept_terms' => ['accepted'],
        ], [
            'accept_terms.accepted' => __('ui.must_accept_terms_error'),
        ]);

        $email = strtolower(trim((string) $pending['email']));
        $googleId = (string) $pending['google_id'];

        // If user already exists (e.g. double-submit), log them in cleanly
        $existing = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($existing) {
            $request->session()->forget([
                self::PENDING_GOOGLE_KEY,
                'password_hash_web',
                User::IMPERSONATED_TENANT_SESSION_KEY,
            ]);
            Auth::login($existing, remember: true);
            $request->session()->put('password_hash_web', $existing->getAuthPassword());
            $request->session()->regenerate();

            return redirect($existing->isSuperAdmin() ? '/admin' : '/agent');
        }

        $plan = ! empty($validated['plan_id'])
            ? Plan::find($validated['plan_id'])
            : (Plan::where('slug', (string) ($pending['plan_slug'] ?? 'pro'))->first()
                ?? Plan::where('is_featured', true)->first()
                ?? Plan::orderBy('sort_order')->first());

        $locale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';
        $trialDays = max(1, (int) ($plan?->trial_days ?? 14));
        $trialEnds = now()->addDays($trialDays);

        $ownerName = trim($validated['owner_name']);
        $agencyName = trim($validated['agency_name']);
        $phone = trim($validated['phone']);
        $address = filled($validated['address'] ?? null) ? trim((string) $validated['address']) : null;
        $businessId = filled($validated['business_id'] ?? null) ? trim((string) $validated['business_id']) : null;

        [$tenant, $user] = DB::transaction(function () use (
            $agencyName,
            $ownerName,
            $email,
            $phone,
            $address,
            $businessId,
            $googleId,
            $plan,
            $validated,
            $locale,
            $trialEnds,
            $ruleEngine,
            $request
        ) {
            $tenant = Tenant::create([
                'name' => $agencyName,
                'owner_name' => $ownerName,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'business_id' => $businessId,
                'status' => 'active',
                'subscription_type' => 'recurring',
                'plan_id' => $plan?->id,
                'extra_seats' => 0,
                'is_trial' => true,
                'trial_ends_at' => $trialEnds,
                'pdf_header_theme' => 'dark',
                'receipt_prefix' => 'REC',
                'receipt_next_number' => 1001,
                'currency' => $validated['currency'] ?? $plan?->currency ?? 'ILS',
                'language' => $locale,
                'joined_at' => now()->toDateString(),
                'terms_accepted_at' => now(),
                'terms_accepted_ip' => (string) $request->ip(),
                'expires_at' => $trialEnds->toDateString(),
                'subscription_amount' => 0,
                'reminders_enabled' => (bool) ($plan?->reminders_enabled ?? true),
                'allowed_channels' => $plan ? $plan->getAllowedChannels() : ['push', 'email', 'whatsapp'],
            ]);

            $user = User::create([
                'name' => $ownerName,
                'email' => $email,
                'phone' => $phone,
                'google_id' => $googleId,
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(32)),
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

        $request->session()->forget(self::PENDING_GOOGLE_KEY);

        $this->notifyAdminsNewGoogleSignup($tenant, $user, $plan, $webPush);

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
            $automation->notifyOwnerNewAgencySignup($tenant, $user, 'google');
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

    protected function getRedirectUri(): string
    {
        return (string) (config('services.google.redirect') ?: route('auth.google.callback'));
    }

    protected function notifyAdminsNewGoogleSignup(Tenant $tenant, User $owner, ?Plan $plan, WebPushService $webPush): void
    {
        $title = __('ui.admin_new_signup_title', ['tenant' => $tenant->name]);
        $body = __('ui.admin_new_signup_body', [
            'owner' => $owner->name . ' (Google)',
            'phone' => $owner->phone ?: $owner->email,
            'plan' => $plan?->getLocalizedName() ?? 'Pro',
            'days' => $plan?->trial_days ?? 14,
        ]);

        $editUrl = null;
        try {
            $editUrl = TenantResource::getUrl('edit', ['record' => $tenant], panel: 'admin');
        } catch (\Throwable) {
            $editUrl = '/admin/tenants/' . $tenant->id . '/edit';
        }

        foreach (User::where('role', 'super_admin')->get() as $admin) {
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
                $webPush->sendToUser($admin, $title, $body, url: $editUrl, tag: 'new-signup-' . $tenant->id);
            } catch (\Throwable) {
            }

            app(AdminAlertMailService::class)->sendToAdmin(
                admin: $admin,
                subject: $title,
                body: $body,
                badge: __('ui.admin_alert_badge_new_agency'),
                details: [
                    __('ui.agency_name') => $tenant->name,
                    __('ui.owner_name') => $owner->name . ' (Google)',
                    __('ui.phone') => $owner->phone ?: '-',
                    __('ui.email') => $owner->email,
                    __('ui.address') => $tenant->address ?: '-',
                    __('ui.business_id_label') => $tenant->business_id ?: '-',
                    __('ui.plan') => $plan?->getLocalizedName() ?? 'Pro',
                ],
                actionLabel: __('ui.manage_agent'),
                actionUrl: $editUrl,
                tone: 'success',
            );
        }
    }
}
