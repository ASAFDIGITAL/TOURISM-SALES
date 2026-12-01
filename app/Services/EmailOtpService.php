<?php

namespace App\Services;

use App\Mail\EmailVerificationCodeMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class EmailOtpService
{
    public const PURPOSE_LOGIN = 'login';
    public const PURPOSE_REGISTER = 'register';

    public const EXPIRY_MINUTES = 10;
    public const COOLDOWN_SECONDS = 45;
    public const MAX_SEND_ATTEMPTS = 6;
    public const MAX_VERIFY_ATTEMPTS = 5;

    /**
     * Generate and send a 6-digit verification code to the given email address.
     *
     * @return array{success: bool, error?: string, masked_email?: string, retry_after?: int}
     */
    public function send(string $email, string $purpose, ?string $locale = null, ?string $ip = null): array
    {
        $normalized = $this->normalizeEmail($email);
        $lang = in_array($locale, ['he', 'ar', 'en'], true)
            ? $locale
            : (in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he');

        $rateKey = $this->rateLimitKey($purpose, $normalized, $ip ?: request()->ip());
        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_SEND_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return [
                'success' => false,
                'error' => __('ui.otp_rate_limited', ['seconds' => $seconds], $lang),
                'retry_after' => $seconds,
            ];
        }

        $cooldownKey = $this->cooldownCacheKey($purpose, $normalized);
        if (Cache::has($cooldownKey)) {
            $seconds = max(1, (int) Cache::get($cooldownKey) - time());

            return [
                'success' => false,
                'error' => __('ui.otp_rate_limited', ['seconds' => $seconds], $lang),
                'retry_after' => $seconds,
            ];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($normalized)->send(new EmailVerificationCodeMail(
                code: $code,
                purpose: $purpose,
                lang: $lang,
                expiresMinutes: self::EXPIRY_MINUTES,
            ));
        } catch (\Throwable $e) {
            Log::error('Email OTP send failed', [
                'purpose' => $purpose,
                'email' => $this->maskEmail($normalized),
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => __('ui.email_otp_send_failed', [], $lang),
            ];
        }

        RateLimiter::hit($rateKey, 900);
        Cache::put($cooldownKey, time() + self::COOLDOWN_SECONDS, now()->addSeconds(self::COOLDOWN_SECONDS));
        Cache::put($this->codeCacheKey($purpose, $normalized), [
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES)->timestamp,
        ], now()->addMinutes(self::EXPIRY_MINUTES));

        return [
            'success' => true,
            'masked_email' => $this->maskEmail($normalized),
        ];
    }

    /**
     * Verify a 6-digit code for the given email + purpose.
     *
     * @return array{valid: bool, expired?: bool, error?: string}
     */
    public function verify(string $email, string $purpose, string $submittedCode, ?string $locale = null): array
    {
        $normalized = $this->normalizeEmail($email);
        $lang = in_array($locale, ['he', 'ar', 'en'], true)
            ? $locale
            : (in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he');

        $cacheKey = $this->codeCacheKey($purpose, $normalized);
        $stored = Cache::get($cacheKey);

        if (! is_array($stored) || empty($stored['code_hash'])) {
            return [
                'valid' => false,
                'expired' => true,
                'error' => __('ui.otp_expired', [], $lang),
            ];
        }

        $digits = preg_replace('/\D+/', '', $submittedCode) ?? '';
        if ($digits === '' || ! Hash::check($digits, $stored['code_hash'])) {
            $attempts = ((int) ($stored['attempts'] ?? 0)) + 1;
            if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
                Cache::forget($cacheKey);

                return [
                    'valid' => false,
                    'expired' => true,
                    'error' => __('ui.otp_expired', [], $lang),
                ];
            }

            $stored['attempts'] = $attempts;
            $remainingSeconds = max(30, ((int) ($stored['expires_at'] ?? time())) - time());
            Cache::put($cacheKey, $stored, now()->addSeconds($remainingSeconds));

            return [
                'valid' => false,
                'expired' => false,
                'error' => __('ui.otp_invalid', [], $lang),
            ];
        }

        Cache::forget($cacheKey);
        Cache::forget($this->cooldownCacheKey($purpose, $normalized));

        return ['valid' => true];
    }

    public function forget(string $email, string $purpose): void
    {
        $normalized = $this->normalizeEmail($email);
        Cache::forget($this->codeCacheKey($purpose, $normalized));
    }

    public function maskEmail(string $email): string
    {
        $normalized = $this->normalizeEmail($email);
        if (! str_contains($normalized, '@')) {
            return $normalized;
        }

        [$local, $domain] = explode('@', $normalized, 2);
        $len = strlen($local);
        if ($len <= 2) {
            $maskedLocal = substr($local, 0, 1) . '***';
        } else {
            $maskedLocal = substr($local, 0, 2) . str_repeat('*', min(5, max(2, $len - 3))) . substr($local, -1);
        }

        return $maskedLocal . '@' . $domain;
    }

    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    protected function codeCacheKey(string $purpose, string $normalizedEmail): string
    {
        return "email-otp-code:{$purpose}:" . sha1($normalizedEmail);
    }

    protected function cooldownCacheKey(string $purpose, string $normalizedEmail): string
    {
        return "email-otp-cooldown:{$purpose}:" . sha1($normalizedEmail);
    }

    protected function rateLimitKey(string $purpose, string $normalizedEmail, ?string $ip): string
    {
        return "email-otp-send:{$purpose}:" . sha1($normalizedEmail) . ':' . ($ip ?: 'unknown');
    }
}
