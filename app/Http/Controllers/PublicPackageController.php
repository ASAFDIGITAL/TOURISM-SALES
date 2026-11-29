<?php

namespace App\Http\Controllers;

use App\Filament\Agent\Resources\TravelPackageResource;
use App\Mail\AdminAlertMail;
use App\Models\PackageLead;
use App\Models\TravelPackage;
use App\Models\User;
use App\Services\WebPushService;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicPackageController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $package = $this->findActivePackage($token);
        $locale = $this->resolveLocale($request, $package);
        App::setLocale($locale);

        $package->increment('views_count');

        return view('packages.show', [
            'package' => $package,
            'tenant' => $package->tenant,
            'locale' => $locale,
        ]);
    }

    public function image(string $token): BinaryFileResponse
    {
        $package = TravelPackage::withoutGlobalScopes()
            ->where('public_token', $token)
            ->firstOrFail();

        $path = ltrim((string) $package->image_path, '/');
        abort_if($path === '' || str_contains($path, '..'), 404);

        $candidates = [
            storage_path('app/public/' . $path),
            storage_path('app/private/' . $path),
            public_path('storage/' . $path),
        ];

        foreach ($candidates as $fullPath) {
            if (is_file($fullPath)) {
                return response()->file($fullPath, [
                    'Cache-Control' => 'public, max-age=86400',
                ]);
            }
        }

        abort(404);
    }

    public function register(Request $request, string $token, WebPushService $webPush): RedirectResponse
    {
        $package = $this->findActivePackage($token);
        $locale = $this->resolveLocale($request, $package);
        App::setLocale($locale);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'phone' => ['required', 'string', 'min:6', 'max:64'],
            'email' => ['nullable', 'email', 'max:160'],
            'passengers_count' => ['nullable', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $lead = PackageLead::withoutGlobalScopes()->create([
            'tenant_id' => $package->tenant_id,
            'travel_package_id' => $package->id,
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => filled($validated['email'] ?? null) ? trim((string) $validated['email']) : null,
            'passengers_count' => (int) ($validated['passengers_count'] ?? 2),
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
            'status' => PackageLead::STATUS_NEW,
        ]);

        $this->notifyAgencyOfNewLead($package, $lead, $webPush);

        return redirect()
            ->route('package.public.show', ['token' => $package->public_token, 'lang' => $locale])
            ->with('package_registered_success', true);
    }

    protected function findActivePackage(string $token): TravelPackage
    {
        return TravelPackage::withoutGlobalScopes()
            ->with('tenant')
            ->where('public_token', $token)
            ->where('is_active', true)
            ->firstOrFail();
    }

    protected function resolveLocale(Request $request, TravelPackage $package): string
    {
        $requested = (string) $request->query('lang', '');
        if (in_array($requested, ['he', 'ar', 'en'], true)) {
            return $requested;
        }

        $packageLang = (string) ($package->language ?? '');
        if (in_array($packageLang, ['he', 'ar', 'en'], true)) {
            return $packageLang;
        }

        $tenantLang = (string) ($package->tenant?->language ?? 'he');

        return in_array($tenantLang, ['he', 'ar', 'en'], true) ? $tenantLang : 'he';
    }

    protected function notifyAgencyOfNewLead(TravelPackage $package, PackageLead $lead, WebPushService $webPush): void
    {
        $agents = User::query()
            ->where('tenant_id', $package->tenant_id)
            ->where('role', 'agent')
            ->get();

        $title = __('ui.package_new_lead_notif_title');
        $body = __('ui.package_new_lead_notif_body', [
            'name' => $lead->name,
            'phone' => $lead->phone,
            'package' => $package->title,
            'count' => $lead->passengers_count,
        ]);

        try {
            $editUrl = TravelPackageResource::getUrl('edit', ['record' => $package->id], panel: 'agent');
        } catch (\Throwable) {
            $editUrl = url('/agent/travel-packages/' . $package->id . '/edit');
        }

        $tenant = $package->tenant;
        $emailedAddresses = [];

        foreach ($agents as $agent) {
            try {
                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->success()
                    ->actions([
                        Action::make('view')
                            ->label(__('ui.view'))
                            ->url($editUrl),
                    ])
                    ->sendToDatabase($agent);
            } catch (\Throwable) {
                // Non-fatal
            }

            try {
                $webPush->sendToUser($agent, $title, $body, $editUrl);
            } catch (\Throwable) {
                // Non-fatal
            }

            $agentEmail = strtolower(trim((string) $agent->email));
            if ($agentEmail !== '' && filter_var($agentEmail, FILTER_VALIDATE_EMAIL) && ! isset($emailedAddresses[$agentEmail])) {
                $emailedAddresses[$agentEmail] = in_array($agent->language, ['he', 'ar', 'en'], true)
                    ? $agent->language
                    : ($tenant?->language ?: 'he');
            }
        }

        // Also include the agency's primary email if different from agent user emails
        $tenantEmail = strtolower(trim((string) ($tenant?->email ?? '')));
        if ($tenantEmail !== '' && filter_var($tenantEmail, FILTER_VALIDATE_EMAIL) && ! isset($emailedAddresses[$tenantEmail])) {
            $emailedAddresses[$tenantEmail] = in_array($tenant?->language, ['he', 'ar', 'en'], true)
                ? (string) $tenant->language
                : 'he';
        }

        foreach ($emailedAddresses as $recipientEmail => $mailLang) {
            try {
                $mailTitle = __('ui.package_new_lead_notif_title', [], $mailLang);
                $mailBody = __('ui.package_new_lead_notif_body', [
                    'name' => $lead->name,
                    'phone' => $lead->phone,
                    'package' => $package->title,
                    'count' => $lead->passengers_count,
                ], $mailLang);

                $details = array_filter([
                    __('ui.travel_package', [], $mailLang) => $package->title . ' (' . $package->formatted_price . ')',
                    __('ui.name', [], $mailLang) => $lead->name,
                    __('ui.phone', [], $mailLang) => $lead->phone,
                    __('ui.email', [], $mailLang) => $lead->email,
                    __('ui.package_passengers_count', [], $mailLang) => (string) $lead->passengers_count,
                    __('ui.notes', [], $mailLang) => $lead->notes,
                ], fn ($v) => $v !== null && trim((string) $v) !== '');

                Mail::to($recipientEmail)->send(new AdminAlertMail(
                    alertSubject: $mailTitle . ' — ' . $package->title,
                    alertBody: $mailBody,
                    badgeText: __('ui.travel_package', [], $mailLang),
                    details: $details,
                    actionLabel: __('ui.package_leads_heading', [], $mailLang),
                    actionUrl: $editUrl,
                    tone: 'success',
                    lang: $mailLang,
                    headerSubtitle: $tenant?->name ?: 'CRM',
                ));
            } catch (\Throwable $e) {
                Log::warning('Failed to send package lead email to agency', [
                    'recipient' => $recipientEmail,
                    'package_id' => $package->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
