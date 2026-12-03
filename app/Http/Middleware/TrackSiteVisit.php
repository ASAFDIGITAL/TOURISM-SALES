<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackSiteVisit
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|facebot|meta-externalagent|whatsapp|telegrambot|twitterbot|linkedinbot|pinterest|curl|wget|python-requests|go-http-client|headlesschrome|lighthouse|pingdom|uptime|monitor|scan|ahrefs|semrush|mj12bot|dotbot|yandex|bingpreview|google-inspectiontool/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->recordIfEligible($request, $response);
        } catch (\Throwable) {
            // Never interrupt public page rendering due to analytics logging
        }

        return $response;
    }

    protected function recordIfEligible(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return;
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 400) {
            return;
        }

        // Ignore authenticated super admins checking their own site
        $user = $request->user();
        if ($user && $user->isSuperAdmin()) {
            return;
        }

        $ua = trim((string) $request->userAgent());
        if ($ua !== '' && preg_match(self::BOT_PATTERN, $ua) === 1) {
            return;
        }

        if (! Schema::hasTable('site_visits')) {
            return;
        }

        $today = now()->toDateString();
        $ip = (string) $request->ip();
        $visitorHash = hash('sha256', $ip . '|' . mb_substr($ua, 0, 180) . '|' . $today);

        $rawPath = '/' . ltrim($request->path(), '/');
        if ($rawPath === '//') {
            $rawPath = '/';
        }
        $path = mb_substr($rawPath, 0, 120);

        $utmSource = $this->cleanParam($request->query('utm_source'), 80);
        $utmMedium = $this->cleanParam($request->query('utm_medium'), 80);
        $utmCampaign = $this->cleanParam($request->query('utm_campaign'), 120);
        $referrer = $this->cleanReferrer((string) $request->headers->get('referer', ''));

        $source = $this->detectSource($request, $utmSource, $referrer, $ua);
        $device = $this->detectDevice($ua);
        $locale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';

        SiteVisit::create([
            'visited_date' => $today,
            'visitor_hash' => $visitorHash,
            'path' => $path,
            'source' => $source,
            'utm_source' => $utmSource,
            'utm_medium' => $utmMedium,
            'utm_campaign' => $utmCampaign,
            'referrer' => $referrer,
            'device' => $device,
            'locale' => $locale,
            'ip' => mb_substr($ip, 0, 45),
            'created_at' => now(),
        ]);
    }

    protected function cleanParam(mixed $val, int $max): ?string
    {
        if (! is_string($val)) {
            return null;
        }
        $trimmed = trim($val);

        return $trimmed !== '' ? mb_substr($trimmed, 0, $max) : null;
    }

    protected function cleanReferrer(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $host = strtolower((string) parse_url($raw, PHP_URL_HOST));
        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($host !== '' && ($host === $appHost || $host === 'localhost' || $host === '127.0.0.1')) {
            return null;
        }

        return mb_substr($raw, 0, 255);
    }

    protected function detectSource(Request $request, ?string $utmSource, ?string $referrer, string $ua = ''): string
    {
        $utm = strtolower((string) $utmSource);
        $ref = strtolower((string) $referrer);
        $uaLower = strtolower($ua);

        // Check Instagram BEFORE fbclid because Instagram Ads also append fbclid!
        if (
            str_contains($utm, 'instagram')
            || $utm === 'ig'
            || str_contains($ref, 'instagram.com')
            || str_contains($uaLower, 'instagram')
        ) {
            return 'instagram';
        }
        if (
            $request->has('fbclid')
            || str_contains($utm, 'facebook')
            || $utm === 'fb'
            || str_contains($ref, 'facebook.com')
            || str_contains($ref, 'fb.com')
            || str_contains($ref, 'fb.me')
            || str_contains($uaLower, 'fban')
            || str_contains($uaLower, 'fbav')
        ) {
            return 'facebook';
        }
        if ($request->has('gclid') || str_contains($utm, 'google') || str_contains($ref, 'google.')) {
            return 'google';
        }
        if (str_contains($utm, 'whatsapp') || $utm === 'wa' || str_contains($ref, 'whatsapp') || str_contains($ref, 'wa.me')) {
            return 'whatsapp';
        }
        if ($request->has('ttclid') || str_contains($utm, 'tiktok') || str_contains($ref, 'tiktok.com') || str_contains($uaLower, 'tiktok')) {
            return 'tiktok';
        }
        if ($utm !== '' || $ref !== '') {
            return 'other';
        }

        return 'direct';
    }

    protected function detectDevice(string $ua): string
    {
        if ($ua === '') {
            return 'desktop';
        }
        if (preg_match('/ipad|tablet|playbook|silk/i', $ua) === 1) {
            return 'tablet';
        }
        if (preg_match('/mobile|iphone|ipod|android.*mobile|windows phone|blackberry/i', $ua) === 1) {
            return 'mobile';
        }

        return 'desktop';
    }
}
