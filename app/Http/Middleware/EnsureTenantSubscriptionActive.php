<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Allow unauthenticated requests (handled by auth middleware) and platform super admins
        if (! $user || $user->isSuperAdmin()) {
            return $next($request);
        }

        // Always allow logout, language switch, locked paywall page, terms gate, and PayPlus checkout/return routes
        if (
            $request->routeIs(
                'filament.agent.auth.logout',
                'agent.subscription.locked',
                'agent.terms.accept.show',
                'agent.terms.accept.store',
                'payplus.checkout',
                'payplus.success',
                'payplus.failure',
                'locale.switch',
                'legal.terms',
                'legal.privacy',
            )
            || $request->is('agent/logout')
            || $request->is('agent/subscription-required')
            || $request->is('agent/accept-terms')
        ) {
            return $next($request);
        }

        $tenant = $user->getActiveTenant();
        if (! $tenant) {
            return $next($request);
        }

        $isLocked = $tenant->needsPaymentPaywall() || $tenant->status !== 'active';

        if ($isLocked) {
            if ($request->expectsJson() || $request->is('agent/whatsapp-health-check') || $request->is('aviation/*') || $request->is('push/*')) {
                return response()->json([
                    'message' => __('ui.trial_locked_server_error'),
                    'locked' => true,
                ], 403);
            }

            return redirect()->route('agent.subscription.locked');
        }

        // One-time mandatory Terms of Service gate for existing agencies who registered before terms enforcement
        if (config('app.enforce_terms_gate', true) && ! $tenant->hasAcceptedTerms()) {
            if ($request->expectsJson() || $request->is('agent/whatsapp-health-check') || $request->is('aviation/*') || $request->is('push/*')) {
                return response()->json([
                    'message' => __('ui.must_accept_terms_error'),
                    'terms_required' => true,
                ], 403);
            }

            return redirect()->route('agent.terms.accept.show');
        }

        return $next($request);
    }
}
