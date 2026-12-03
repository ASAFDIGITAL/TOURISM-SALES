<?php

use App\Http\Controllers\AgencyRegistrationController;
use App\Http\Controllers\AviationSearchController;
use App\Http\Controllers\EmailTrackingController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\PayPlusController;
use App\Http\Controllers\PublicPackageController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\TenantImpersonationController;
use App\Http\Controllers\TripPortalController;
use App\Http\Controllers\UPayController;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/leads/{token}', [\App\Http\Controllers\LeadWebhookController::class, 'ingest'])
    ->where('token', '[A-Za-z0-9_\-]+')
    ->middleware('throttle:120,1')
    ->name('webhooks.leads.ingest');

// Public Marketing Landing Page, Self-Registration & Legal Pages
Route::middleware([SetLocaleMiddleware::class, \App\Http\Middleware\TrackSiteVisit::class])->group(function () {
    Route::get('/', [LandingController::class, 'index'])->name('landing');
    Route::get('/register', [AgencyRegistrationController::class, 'show'])->name('register.show');
    Route::post('/register', [AgencyRegistrationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');
    Route::get('/register/verify', [AgencyRegistrationController::class, 'showVerify'])->name('register.verify.show');
    Route::post('/register/verify', [AgencyRegistrationController::class, 'verify'])
        ->middleware('throttle:15,1')
        ->name('register.verify.store');
    Route::post('/register/verify/resend', [AgencyRegistrationController::class, 'resendCode'])
        ->middleware('throttle:6,1')
        ->name('register.verify.resend');
    Route::get('/privacy-policy', [LegalPageController::class, 'privacy'])->name('legal.privacy');
    Route::get('/accessibility', [LegalPageController::class, 'accessibility'])->name('legal.accessibility');
    Route::get('/terms', [LegalPageController::class, 'terms'])->name('legal.terms');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/auth/google/complete', [GoogleAuthController::class, 'showComplete'])->name('auth.google.complete.show');
    Route::post('/auth/google/complete', [GoogleAuthController::class, 'storeComplete'])
        ->middleware('throttle:10,1')
        ->name('auth.google.complete.store');
});

// Convenient fallback redirect for legacy /login bookmarks
Route::redirect('/login', '/agent/login')->name('login');

Route::post('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['he', 'ar', 'en'], true), 404);
    session()->put('locale', $locale);

    if (auth()->check()) {
        auth()->user()->forceFill(['language' => $locale])->save();
    }

    return back();
})->name('locale.switch');

Route::middleware(['auth'])->prefix('admin/impersonate')->name('admin.impersonate.')->group(function () {
    Route::post('/tenant/{tenant}', [TenantImpersonationController::class, 'enter'])
        ->name('enter');
    Route::post('/switch', [TenantImpersonationController::class, 'switchTenant'])
        ->name('switch');
    Route::post('/leave', [TenantImpersonationController::class, 'leave'])
        ->name('leave');
});

Route::middleware(['auth', \App\Http\Middleware\EnsureTenantSubscriptionActive::class])->prefix('push')->name('push.')->group(function () {
    Route::post('/subscribe', [PushSubscriptionController::class, 'subscribe'])->name('subscribe');
    Route::post('/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('unsubscribe');
    Route::post('/test', [PushSubscriptionController::class, 'sendTest'])->name('test');
});

Route::middleware(['auth', \App\Http\Middleware\EnsureTenantSubscriptionActive::class])->prefix('aviation')->name('aviation.')->group(function () {
    Route::get('/airports', [AviationSearchController::class, 'airports'])->name('airports');
    Route::get('/airlines', [AviationSearchController::class, 'airlines'])->name('airlines');
    Route::get('/destinations', [AviationSearchController::class, 'destinations'])->name('destinations');
});

// PayPlus Recurring Standing Order & Digital Invoices (IPN Webhook + Checkout Return)
Route::post('/webhooks/payplus', [PayPlusController::class, 'webhook'])->name('payplus.webhook');

// UPay Recurring Standing Order (Server Update Webhook + Return Page)
Route::match(['get', 'post'], '/webhooks/upay', [UPayController::class, 'webhook'])->name('upay.webhook');
Route::get('/billing/upay/return', [UPayController::class, 'returnPage'])->name('upay.return');

// Email Open Tracking Pixel (1x1 transparent GIF)
Route::get('/email-track/{token}/open.gif', [EmailTrackingController::class, 'open'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('email.track.open');

// Public Branded Customer Trip Portal & 1-Click Quote Approval
Route::prefix('t/{token}')->where(['token' => '[A-Za-z0-9]+'])->name('trip.portal.')->group(function () {
    Route::get('/', [TripPortalController::class, 'show'])->name('show');
    Route::get('/itinerary', [TripPortalController::class, 'downloadItinerary'])->name('itinerary');
    Route::get('/attachment/{attachment}', [TripPortalController::class, 'downloadAttachment'])->name('attachment');
    Route::post('/approve-quote', [TripPortalController::class, 'approveQuote'])
        ->middleware('throttle:10,1')
        ->name('approve-quote');
});

// Public Branded Travel Package Showcase & Lead Registration
Route::prefix('p/{token}')->where(['token' => '[A-Za-z0-9]+'])->name('package.public.')->group(function () {
    Route::get('/', [PublicPackageController::class, 'show'])->name('show');
    Route::get('/image', [PublicPackageController::class, 'image'])->name('image');
    Route::post('/register', [PublicPackageController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register');
});

Route::middleware(['auth'])->prefix('billing/payplus')->name('payplus.')->group(function () {
    Route::post('/checkout', [PayPlusController::class, 'checkout'])->name('checkout');
    Route::post('/addon', [PayPlusController::class, 'checkoutAddon'])->name('addon');
    Route::post('/update-card', [PayPlusController::class, 'updateCard'])->name('update-card');
    Route::get('/success', [PayPlusController::class, 'success'])->name('success');
    Route::get('/failure', [PayPlusController::class, 'failure'])->name('failure');
});

Route::middleware(['auth', SetLocaleMiddleware::class])->get('/agent/subscription-required', function () {
    $user = auth()->user();
    if (! $user) {
        return redirect('/agent/login');
    }
    if ($user->isSuperAdmin()) {
        return redirect('/agent');
    }

    $tenant = $user->getActiveTenant()?->load('plan');
    if (! $tenant || (! $tenant->needsPaymentPaywall() && $tenant->status === 'active')) {
        return redirect('/agent');
    }

    \App\Models\Plan::ensureDefaultPlansExist();
    $plans = \App\Models\Plan::where('is_active', true)->orderBy('sort_order')->get();
    $payPlus = app(\App\Services\PayPlusService::class);
    $locale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';

    return view('auth.subscription-locked', [
        'tenant' => $tenant,
        'plans' => $plans,
        'payPlus' => $payPlus,
        'payPlusConfigured' => $payPlus->isConfigured(),
        'vatRate' => $payPlus->getVatRate(),
        'isOwner' => $user->isAgencyOwner(),
        'isTrialEnded' => $tenant->isTrialExpired(),
        'locale' => $locale,
        'isRtl' => in_array($locale, ['he', 'ar'], true),
    ]);
})->name('agent.subscription.locked');

Route::middleware(['auth', SetLocaleMiddleware::class])->group(function () {
    Route::get('/agent/accept-terms', function () {
        $user = auth()->user();
        if (! $user) {
            return redirect('/agent/login');
        }
        if ($user->isSuperAdmin()) {
            return redirect('/agent');
        }

        $tenant = $user->getActiveTenant();
        if (! $tenant || $tenant->hasAcceptedTerms()) {
            return redirect('/agent');
        }

        if ($tenant->needsPaymentPaywall() || $tenant->status !== 'active') {
            return redirect()->route('agent.subscription.locked');
        }

        $locale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';

        return view('auth.accept-terms', [
            'tenant' => $tenant,
            'isOwner' => $user->isAgencyOwner(),
            'locale' => $locale,
            'isRtl' => in_array($locale, ['he', 'ar'], true),
        ]);
    })->name('agent.terms.accept.show');

    Route::post('/agent/accept-terms', function (\Illuminate\Http\Request $request) {
        $user = $request->user();
        $tenant = $user?->getActiveTenant();

        abort_unless($user && $tenant && $user->isAgencyOwner(), 403);

        $request->validate([
            'accept_terms' => ['accepted'],
        ], [
            'accept_terms.accepted' => __('ui.must_accept_terms_error'),
        ]);

        $tenant->update([
            'terms_accepted_at' => now(),
            'terms_accepted_ip' => (string) $request->ip(),
        ]);

        return redirect('/agent');
    })->name('agent.terms.accept.store');
});

Route::middleware(['auth', \App\Http\Middleware\EnsureTenantSubscriptionActive::class])->get('/agent/whatsapp-health-check', function (\App\Services\EvolutionWhatsAppService $wa) {
    $tenant = auth()->user()?->getActiveTenant();
    if (! $tenant) {
        return response()->json(['checked' => false, 'status' => 'none', 'disconnected_alert' => false]);
    }

    $result = $wa->backgroundHealthCheck($tenant);
    $result['reconnect_url'] = \App\Filament\Agent\Pages\WhatsAppConnect::getUrl(panel: 'agent');

    return response()->json($result);
})->name('agent.whatsapp.health');
