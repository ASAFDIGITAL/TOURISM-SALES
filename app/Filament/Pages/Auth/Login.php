<?php

namespace App\Filament\Pages\Auth;

use App\Models\Tenant;
use App\Models\User;
use App\Services\EmailOtpService;
use App\Services\InforuSmsService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected static string $layout = 'filament.pages.auth.split-layout';

    protected static string $view = 'filament.pages.auth.login';

    public string $loginMethod = 'email';

    public bool $emailOtpSent = false;

    public string $emailOtpCode = '';

    public string $emailChallengeId = '';

    public string $maskedEmail = '';

    public string $emailOtpResentNotice = '';

    public string $phone = '';

    public string $otpCode = '';

    public bool $otpSent = false;

    public string $maskedPhone = '';

    public function switchLoginMethod(string $method): void
    {
        if (!in_array($method, ['email', 'phone'], true)) {
            return;
        }

        $this->loginMethod = $method;
        $this->resetValidation();
    }

    public function resetEmailOtp(): void
    {
        if ($this->emailChallengeId !== '') {
            Cache::forget($this->emailChallengeCacheKey($this->emailChallengeId));
        }

        $this->emailOtpSent = false;
        $this->emailOtpCode = '';
        $this->emailChallengeId = '';
        $this->maskedEmail = '';
        $this->emailOtpResentNotice = '';
        $this->resetValidation();
    }

    public function resetPhoneLogin(): void
    {
        $this->otpSent = false;
        $this->otpCode = '';
        $this->maskedPhone = '';
        $this->resetValidation();
    }

    public function sendOtp(): void
    {
        $this->resetValidation();

        $smsService = app(InforuSmsService::class);
        $normalizedPhone = $smsService->normalizePhone($this->phone);

        if (strlen($normalizedPhone) < 9 || strlen($normalizedPhone) > 15) {
            throw ValidationException::withMessages([
                'phone' => __('ui.phone_not_found'),
            ]);
        }

        $rateLimitKey = 'login-otp-send:' . $normalizedPhone . ':' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            throw ValidationException::withMessages([
                'phone' => __('ui.otp_rate_limited', ['seconds' => $seconds]),
            ]);
        }

        $cooldownKey = 'login-otp-cooldown:' . $normalizedPhone;
        if (Cache::has($cooldownKey)) {
            $seconds = max(1, (int) Cache::get($cooldownKey) - time());
            throw ValidationException::withMessages([
                'phone' => __('ui.otp_rate_limited', ['seconds' => $seconds]),
            ]);
        }

        $user = $this->findUserByPhone($normalizedPhone, $smsService);

        if (!$user) {
            RateLimiter::hit($rateLimitKey, 600);
            throw ValidationException::withMessages([
                'phone' => __('ui.phone_not_found'),
            ]);
        }

        if ($user->role === 'agent' && $user->tenant && $user->tenant->status !== 'active') {
            throw ValidationException::withMessages([
                'phone' => __('ui.suspended_message'),
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $message = __('ui.otp_sms_text', ['code' => $code]);

        $result = $smsService->sendSms($normalizedPhone, $message);

        if (!$result['success']) {
            throw ValidationException::withMessages([
                'phone' => __('ui.sms_send_failed'),
            ]);
        }

        RateLimiter::hit($rateLimitKey, 600);
        Cache::put($cooldownKey, time() + 60, now()->addSeconds(60));
        Cache::put($this->otpCacheKey($normalizedPhone), [
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(5));

        $this->otpSent = true;
        $this->otpCode = '';
        $this->maskedPhone = $this->maskPhone($normalizedPhone);
    }

    public function verifyOtp(): ?LoginResponse
    {
        $this->resetValidation();

        $smsService = app(InforuSmsService::class);
        $normalizedPhone = $smsService->normalizePhone($this->phone);
        $cacheKey = $this->otpCacheKey($normalizedPhone);
        $stored = Cache::get($cacheKey);

        if (!is_array($stored) || empty($stored['code_hash']) || empty($stored['user_id'])) {
            throw ValidationException::withMessages([
                'otpCode' => __('ui.otp_expired'),
            ]);
        }

        $submittedCode = preg_replace('/\D+/', '', $this->otpCode) ?? '';

        if ($submittedCode === '' || !Hash::check($submittedCode, $stored['code_hash'])) {
            $attempts = ((int) ($stored['attempts'] ?? 0)) + 1;
            if ($attempts >= 5) {
                Cache::forget($cacheKey);
                $this->otpSent = false;
                throw ValidationException::withMessages([
                    'otpCode' => __('ui.otp_expired'),
                ]);
            }

            $stored['attempts'] = $attempts;
            Cache::put($cacheKey, $stored, now()->addMinutes(5));

            throw ValidationException::withMessages([
                'otpCode' => __('ui.otp_invalid'),
            ]);
        }

        /** @var User|null $user */
        $user = User::with('tenant')->find($stored['user_id']);
        Cache::forget($cacheKey);

        if (!$user) {
            throw ValidationException::withMessages([
                'phone' => __('ui.phone_not_found'),
            ]);
        }

        if ($user->role === 'agent' && $user->tenant && $user->tenant->status !== 'active') {
            throw ValidationException::withMessages([
                'otpCode' => __('ui.suspended_message'),
            ]);
        }

        if (
            ($user instanceof FilamentUser) &&
            (!$user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            throw ValidationException::withMessages([
                'otpCode' => __('filament-panels::pages/auth/login.messages.failed'),
            ]);
        }

        session()->forget(['password_hash_web', User::IMPERSONATED_TENANT_SESSION_KEY]);
        Filament::auth()->login($user, remember: true);
        session()->put('password_hash_web', $user->getAuthPassword());
        session()->regenerate();

        return app(LoginResponse::class);
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        /** @var User|null $user */
        $user = User::with('tenant')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user || ! Hash::check($password, (string) $user->password)) {
            $this->throwFailureValidationException();
        }

        if ($user->role === 'agent' && $user->tenant && $user->tenant->status !== 'active') {
            throw ValidationException::withMessages([
                'data.email' => __('ui.suspended_message'),
            ]);
        }

        if (
            ($user instanceof FilamentUser) &&
            (! $user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            $this->throwFailureValidationException();
        }

        $otpService = app(EmailOtpService::class);
        $sent = $otpService->send($user->email, EmailOtpService::PURPOSE_LOGIN);

        if (! ($sent['success'] ?? false)) {
            throw ValidationException::withMessages([
                'data.email' => $sent['error'] ?? __('ui.email_otp_send_failed'),
            ]);
        }

        if ($this->emailChallengeId !== '') {
            Cache::forget($this->emailChallengeCacheKey($this->emailChallengeId));
        }

        $challengeId = Str::random(40);
        Cache::put($this->emailChallengeCacheKey($challengeId), [
            'user_id' => $user->id,
            'email' => strtolower($user->email),
            'remember' => (bool) ($data['remember'] ?? false),
            'panel_id' => Filament::getCurrentPanel()->getId(),
        ], now()->addMinutes(EmailOtpService::EXPIRY_MINUTES));

        $this->emailChallengeId = $challengeId;
        $this->maskedEmail = (string) ($sent['masked_email'] ?? $otpService->maskEmail($user->email));
        $this->emailOtpSent = true;
        $this->emailOtpCode = '';
        $this->emailOtpResentNotice = '';

        return null;
    }

    public function resendEmailOtp(): void
    {
        $this->resetValidation();
        $this->emailOtpResentNotice = '';

        $challenge = $this->emailChallengeId !== ''
            ? Cache::get($this->emailChallengeCacheKey($this->emailChallengeId))
            : null;

        if (! is_array($challenge) || empty($challenge['email'])) {
            $this->resetEmailOtp();
            throw ValidationException::withMessages([
                'data.email' => __('ui.otp_expired'),
            ]);
        }

        $sent = app(EmailOtpService::class)->send($challenge['email'], EmailOtpService::PURPOSE_LOGIN);

        if (! ($sent['success'] ?? false)) {
            throw ValidationException::withMessages([
                'emailOtpCode' => $sent['error'] ?? __('ui.email_otp_send_failed'),
            ]);
        }

        // Refresh challenge TTL alongside the new code
        Cache::put(
            $this->emailChallengeCacheKey($this->emailChallengeId),
            $challenge,
            now()->addMinutes(EmailOtpService::EXPIRY_MINUTES),
        );

        $this->emailOtpResentNotice = __('ui.email_otp_resend_success');
    }

    public function verifyEmailOtp(): ?LoginResponse
    {
        $this->resetValidation();
        $this->emailOtpResentNotice = '';

        $cacheKey = $this->emailChallengeId !== '' ? $this->emailChallengeCacheKey($this->emailChallengeId) : '';
        $challenge = $cacheKey !== '' ? Cache::get($cacheKey) : null;

        if (
            ! is_array($challenge)
            || empty($challenge['user_id'])
            || empty($challenge['email'])
            || ($challenge['panel_id'] ?? null) !== Filament::getCurrentPanel()->getId()
        ) {
            $this->resetEmailOtp();
            throw ValidationException::withMessages([
                'data.email' => __('ui.otp_expired'),
            ]);
        }

        $check = app(EmailOtpService::class)->verify(
            $challenge['email'],
            EmailOtpService::PURPOSE_LOGIN,
            $this->emailOtpCode,
        );

        if (! ($check['valid'] ?? false)) {
            if (! empty($check['expired'])) {
                Cache::forget($cacheKey);
                $this->emailOtpSent = false;
                $this->emailChallengeId = '';
            }

            throw ValidationException::withMessages([
                'emailOtpCode' => $check['error'] ?? __('ui.otp_invalid'),
            ]);
        }

        Cache::forget($cacheKey);

        /** @var User|null $user */
        $user = User::with('tenant')->find($challenge['user_id']);
        if (! $user) {
            $this->resetEmailOtp();
            $this->throwFailureValidationException();
        }

        if ($user->role === 'agent' && $user->tenant && $user->tenant->status !== 'active') {
            $this->resetEmailOtp();
            throw ValidationException::withMessages([
                'data.email' => __('ui.suspended_message'),
            ]);
        }

        if (
            ($user instanceof FilamentUser) &&
            (! $user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            $this->resetEmailOtp();
            $this->throwFailureValidationException();
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        session()->forget(['password_hash_web', User::IMPERSONATED_TENANT_SESSION_KEY]);
        Filament::auth()->login($user, remember: (bool) ($challenge['remember'] ?? false));
        session()->put('password_hash_web', $user->getAuthPassword());
        session()->regenerate();

        $this->emailOtpSent = false;
        $this->emailChallengeId = '';
        $this->emailOtpCode = '';

        return app(LoginResponse::class);
    }

    private function emailChallengeCacheKey(string $challengeId): string
    {
        return 'email-login-challenge:' . $challengeId;
    }

    /**
     * @return class-string<LoginResponse>
     */
    protected function getRedirectUrl(): string
    {
        $user = auth()->user();

        if ($user->role === 'super_admin') {
            return '/';
        }

        if ($user->role === 'agent') {
            return '/agent';
        }

        return parent::getRedirectUrl();
    }

    private function findUserByPhone(string $normalizedPhone, InforuSmsService $smsService): ?User
    {
        $directUser = User::with('tenant')
            ->whereNotNull('phone')
            ->get()
            ->first(fn (User $user): bool => $smsService->normalizePhone($user->phone) === $normalizedPhone);

        if ($directUser) {
            return $directUser;
        }

        // Fallback: match tenant phone if tenant has a single agent user without personal phone
        $matchingTenant = Tenant::with('users')
            ->whereNotNull('phone')
            ->get()
            ->first(fn (Tenant $tenant): bool => $smsService->normalizePhone($tenant->phone) === $normalizedPhone);

        if ($matchingTenant) {
            $agentUsers = $matchingTenant->users->where('role', 'agent');
            if ($agentUsers->count() === 1) {
                return $agentUsers->first();
            }
        }

        return null;
    }

    private function otpCacheKey(string $normalizedPhone): string
    {
        return 'login-otp-code:' . $normalizedPhone;
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 6) {
            return $phone;
        }

        return substr($phone, 0, 3) . str_repeat('*', $len - 6) . substr($phone, -3);
    }
}
