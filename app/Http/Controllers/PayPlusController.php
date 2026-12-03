<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Plan;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Services\AdminTenantAutomationService;
use App\Services\PayPlusService;
use App\Services\SupportTicketService;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PayPlusController extends Controller
{
    public function checkout(Request $request, PayPlusService $payPlus): RedirectResponse
    {
        $user = $request->user();
        $tenant = $user?->getActiveTenant();

        abort_unless($user && $tenant && $user->isAgencyOwner(), 403);

        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'cycle' => ['nullable', 'in:monthly,yearly'],
            'extra_seats' => ['nullable', 'integer', 'min:0', 'max:50'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $cycle = (string) ($validated['cycle'] ?? 'monthly');
        $extraSeats = (int) ($validated['extra_seats'] ?? $tenant->extra_seats ?? 0);
        $coupon = Coupon::findValidByCode($validated['coupon_code'] ?? $tenant->coupon?->code, $plan, $cycle);

        $result = $payPlus->createRecurringPaymentLink($tenant, $plan, $cycle, $extraSeats, $coupon);

        if (! ($result['ok'] ?? false) || empty($result['payment_url'])) {
            $body = (string) ($result['error'] ?? __('ui.payplus_not_configured'));
            if ($user->isSuperAdmin() && filled($result['debug_error'] ?? null)) {
                $body .= ' [' . $result['debug_error'] . ']';
            }

            Notification::make()
                ->title(__('ui.payplus_checkout_unavailable_title'))
                ->body($body)
                ->warning()
                ->send();

            return redirect('/agent/billing-and-invoices');
        }

        return redirect()->away($result['payment_url']);
    }

    public function checkoutAddon(Request $request, PayPlusService $payPlus): RedirectResponse
    {
        $user = $request->user();
        $tenant = $user?->getActiveTenant();

        abort_unless($user && $tenant && ($user->isAgencyOwner() || $user->isSuperAdmin()), 403);

        $validated = $request->validate([
            'packs' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $packs = (int) ($validated['packs'] ?? 1);
        $result = $payPlus->createWhatsAppAddonPaymentLink($tenant, $packs);

        if (! ($result['ok'] ?? false) || empty($result['payment_url'])) {
            $body = (string) ($result['error'] ?? __('ui.payplus_not_configured'));
            if ($user->isSuperAdmin() && filled($result['debug_error'] ?? null)) {
                $body .= ' [' . $result['debug_error'] . ']';
            }

            Notification::make()
                ->title(__('ui.payplus_checkout_unavailable_title'))
                ->body($body)
                ->warning()
                ->send();

            return redirect('/agent/billing-and-invoices');
        }

        return redirect()->away((string) $result['payment_url']);
    }

    public function updateCard(Request $request, PayPlusService $payPlus): RedirectResponse
    {
        $user = $request->user();
        $tenant = $user?->getActiveTenant();

        abort_unless($user && $tenant && $user->isAgencyOwner(), 403);

        if ($payPlus->canManageRecurringDirectly($tenant)) {
            $result = $payPlus->createUpdateCardLink($tenant);

            if (($result['ok'] ?? false) && ($result['mode'] ?? '') === 'redirect' && filled($result['payment_url'] ?? null)) {
                return redirect()->away((string) $result['payment_url']);
            }

            if (($result['ok'] ?? false) && ($result['mode'] ?? '') === 'emailed') {
                Notification::make()
                    ->title(__('ui.update_card_emailed_title'))
                    ->body(__('ui.update_card_emailed_body'))
                    ->success()
                    ->send();

                return redirect('/agent/billing-and-invoices');
            }
        }

        // Graceful fallback: open urgent billing support ticket + immediately notify platform owner
        $ticket = app(SupportTicketService::class)->createTicket(
            tenant: $tenant,
            creator: $user,
            subject: __('ui.update_card_ticket_subject'),
            body: __('ui.update_card_ticket_body', [
                'agency' => $tenant->name,
                'plan' => $tenant->plan?->getLocalizedName() ?? '-',
                'last4' => $tenant->payplus_card_last4 ? ('•••• ' . $tenant->payplus_card_last4) : '-',
            ]),
            category: SupportTicket::CATEGORY_BILLING,
            priority: SupportTicket::PRIORITY_URGENT,
            senderType: SupportMessage::SENDER_AGENT,
        );

        app(AdminTenantAutomationService::class)->notifyAdminsBillingAction(
            tenant: $tenant,
            actionType: 'card_update_request',
            actor: $user,
            ticketId: $ticket->id,
        );

        Notification::make()
            ->title(__('ui.update_card_request_sent_title'))
            ->body(__('ui.update_card_request_sent_body'))
            ->success()
            ->send();

        return redirect('/agent/billing-and-invoices');
    }

    public function webhook(Request $request, PayPlusService $payPlus): JsonResponse
    {
        $rawBody = $request->getContent();
        $hash = $request->header('hash');
        $userAgent = $request->header('user-agent');

        if (! $payPlus->verifyWebhookSignature($rawBody, $hash, $userAgent)) {
            return response()->json(['ok' => false, 'error' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['ok' => false, 'error' => 'Invalid JSON'], 400);
        }

        $invoice = $payPlus->handleWebhookPayload($payload);

        return response()->json([
            'ok' => $invoice !== null,
            'invoice_id' => $invoice?->id,
        ]);
    }

    public function success(Request $request): RedirectResponse
    {
        $isAddon = (bool) $request->query('addon');

        Notification::make()
            ->title($isAddon ? __('ui.wa_addon_return_success_title') : __('ui.payplus_return_success_title'))
            ->body($isAddon ? __('ui.wa_addon_return_success_body') : __('ui.payplus_return_success_body'))
            ->success()
            ->send();

        return redirect('/agent/billing-and-invoices');
    }

    public function failure(): RedirectResponse
    {
        Notification::make()
            ->title(__('ui.payplus_return_failure_title'))
            ->body(__('ui.payplus_return_failure_body'))
            ->danger()
            ->send();

        return redirect('/agent/billing-and-invoices');
    }
}
