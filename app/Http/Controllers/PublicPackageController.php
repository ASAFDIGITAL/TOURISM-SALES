<?php

namespace App\Http\Controllers;

use App\Filament\Agent\Resources\TravelPackageResource;
use App\Models\PackageLead;
use App\Models\TravelPackage;
use App\Models\User;
use App\Services\WebPushService;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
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
        }
    }
}
