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

        // Always allow logout, language switch, locked paywall page, and PayPlus checkout/return routes
        if (
            $request->routeIs(
                'filament.agent.auth.logout',
                'agent.subscription.locked',
                'payplus.checkout',
                'payplus.success',
                'payplus.failure',
                'locale.switch',
            )
            || $request->is('agent/logout')
            || $request->is('agent/subscription-required')
        ) {
            return $next($request);
        }

        $tenant = $user->getActiveTenant();
        if (! $tenant) {
            return $next($request);
        }

        $isLocked = $tenant->needsPaymentPaywall() || $tenant->status !== 'active';

        if (! $isLocked) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('agent/whatsapp-health-check') || $request->is('aviation/*') || $request->is('push/*')) {
            return response()->json([
                'message' => __('ui.trial_locked_server_error'),
                'locked' => true,
            ], 403);
        }

        return redirect()->route('agent.subscription.locked');
    }
}
