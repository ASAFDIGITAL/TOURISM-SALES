<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EvolutionWhatsAppService;
use App\Services\WebPushService;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadWebhookController extends Controller
{
    public function ingest(Request $request, string $token, WebPushService $webPush, EvolutionWhatsAppService $evolution): JsonResponse
    {
        $token = trim($token);
        if ($token === '') {
            return response()->json(['ok' => false, 'error' => 'Invalid webhook token.'], 401);
        }

        $isAdminWebhook = false;
        $tenant = null;

        $adminToken = trim((string) SystemSetting::getValue('admin_leads_webhook_token', ''));
        if ($adminToken !== '' && hash_equals($adminToken, $token)) {
            $isAdminWebhook = true;
        } else {
            $tenant = Tenant::query()->where('leads_webhook_token', $token)->first();
            if (! $tenant) {
                return response()->json(['ok' => false, 'error' => 'Invalid webhook token.'], 401);
            }
            if ($tenant->status !== 'active') {
                return response()->json(['ok' => false, 'error' => 'Agency account is not active.'], 403);
            }
        }

        $raw = $request->all();
        $flat = $this->flattenPayload($raw);

        $firstName = $this->pick($flat, ['first_name', 'firstname', 'fname', 'שם פרטי']);
        $lastName = $this->pick($flat, ['last_name', 'lastname', 'lname', 'שם משפחה']);
        $name = $this->pick($flat, ['name', 'full_name', 'fullname', 'client_name', 'lead_name', 'customer_name', 'שם', 'שם מלא', 'الاسم', 'الاسم الكامل']);
        if ($name === '' && ($firstName !== '' || $lastName !== '')) {
            $name = trim($firstName . ' ' . $lastName);
        }

        $phone = $this->pick($flat, ['phone', 'phone_number', 'mobile', 'tel', 'telephone', 'whatsapp', 'cell', 'טלפון', 'נייד', 'פלאפון', 'الهاتف', 'رقم الهاتف', 'جوال']);
        $email = $this->pick($flat, ['email', 'mail', 'email_address', 'אימייל', 'מייל', 'דוא"ל', 'البريد', 'البريد الإلكتروني']);
        $agencyName = $this->pick($flat, ['agency_name', 'company', 'company_name', 'business', 'business_name', 'organization', 'שם סוכנות', 'שם העסק', 'اسم الوكالة']);
        $rawSource = $this->pick($flat, ['source', 'utm_source', 'lead_source', 'channel', 'platform', 'origin', 'מקור', 'מקור הגעה', 'المصدر']);
        $sourceDetail = $this->pick($flat, ['source_detail', 'utm_campaign', 'campaign', 'campaign_name', 'form_name', 'ad_name', 'adset_name', 'קמפיין']);
        $destination = $this->pick($flat, ['destination', 'dest', 'country', 'city', 'trip', 'יעד', 'الوجهة']);
        $notes = $this->pick($flat, ['notes', 'message', 'comment', 'comments', 'details', 'description', 'body', 'הערות', 'הודעה', 'ملاحظات']);
        $budgetRaw = $this->pick($flat, ['budget', 'price', 'amount', 'value', 'תקציב', 'الميزانية']);
        $passengersRaw = $this->pick($flat, ['passengers', 'passengers_count', 'guests', 'travelers', 'people', 'נוסעים', 'المسافرين']);

        if ($name === '' && $phone === '' && $email === '') {
            return response()->json([
                'ok' => false,
                'error' => 'At least one of name, phone, or email is required.',
            ], 422);
        }

        if ($name === '') {
            $name = $agencyName !== '' ? $agencyName : ($phone !== '' ? $phone : $email);
        }

        $source = Lead::normalizeSource($rawSource);
        $budget = $this->parseNumeric($budgetRaw);
        $passengers = $this->parseInt($passengersRaw);

        $lead = Lead::create([
            'tenant_id' => $isAdminWebhook ? null : $tenant->id,
            'name' => mb_substr($name, 0, 255),
            'agency_name' => $agencyName !== '' ? mb_substr($agencyName, 0, 255) : null,
            'phone' => $phone !== '' ? mb_substr($phone, 0, 60) : null,
            'email' => $email !== '' ? mb_substr(strtolower($email), 0, 255) : null,
            'status' => Lead::STATUS_NEW,
            'source' => $source,
            'source_detail' => $sourceDetail !== '' ? mb_substr($sourceDetail, 0, 255) : null,
            'destination' => $destination !== '' ? mb_substr($destination, 0, 255) : null,
            'budget' => $budget,
            'passengers_count' => $passengers,
            'notes' => $notes !== '' ? $notes : null,
            'raw_payload' => ! empty($raw) ? $raw : null,
        ]);

        $this->notifyRecipients($lead, $tenant, $isAdminWebhook, $webPush, $evolution);

        return response()->json([
            'ok' => true,
            'lead_id' => $lead->id,
            'scope' => $isAdminWebhook ? 'admin' : 'agency',
            'status' => $lead->status,
            'source' => $lead->source,
        ], 201);
    }

    /**
     * Flatten 1-2 levels of nested webhook objects (Elementor `fields`, Make/Zapier `data`, etc.).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    protected function flattenPayload(array $payload): array
    {
        $out = [];
        $push = function (string $key, mixed $val) use (&$out): void {
            $k = strtolower(trim($key));
            if ($k === '' || isset($out[$k])) {
                return;
            }
            if (is_scalar($val) && trim((string) $val) !== '') {
                $out[$k] = trim((string) $val);
            }
        };

        foreach ($payload as $k => $v) {
            if (is_scalar($v)) {
                $push((string) $k, $v);
            } elseif (is_array($v)) {
                // Elementor Pro sends fields => [ 'name' => ['value' => 'Dan', 'title' => 'Name'] ]
                if (isset($v['value']) && is_scalar($v['value'])) {
                    $push((string) $k, $v['value']);
                    if (isset($v['title']) && is_scalar($v['title'])) {
                        $push((string) $v['title'], $v['value']);
                    }
                    continue;
                }
                foreach ($v as $subK => $subV) {
                    if (is_scalar($subV)) {
                        $push((string) $subK, $subV);
                    } elseif (is_array($subV) && isset($subV['value']) && is_scalar($subV['value'])) {
                        $push((string) $subK, $subV['value']);
                        if (isset($subV['title']) && is_scalar($subV['title'])) {
                            $push((string) $subV['title'], $subV['value']);
                        }
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $flat
     * @param  array<int, string>  $aliases
     */
    protected function pick(array $flat, array $aliases): string
    {
        foreach ($aliases as $alias) {
            $key = strtolower($alias);
            if (isset($flat[$key]) && $flat[$key] !== '') {
                return $flat[$key];
            }
        }

        return '';
    }

    protected function parseNumeric(string $raw): ?float
    {
        if ($raw === '') {
            return null;
        }
        $clean = preg_replace('/[^0-9.]/', '', str_replace(',', '', $raw)) ?? '';

        return is_numeric($clean) ? round((float) $clean, 2) : null;
    }

    protected function parseInt(string $raw): ?int
    {
        if ($raw === '') {
            return null;
        }
        $clean = preg_replace('/\D+/', '', $raw) ?? '';

        return $clean !== '' ? max(1, min(500, (int) $clean)) : null;
    }

    protected function notifyRecipients(
        Lead $lead,
        ?Tenant $tenant,
        bool $isAdminWebhook,
        WebPushService $webPush,
        EvolutionWhatsAppService $evolution,
    ): void {
        $sourceLabel = Lead::sourceOptions()[$lead->source] ?? $lead->source;
        $title = __('ui.crm_lead_new_webhook_notif_title', ['source' => $sourceLabel]);
        $body = __('ui.crm_lead_new_webhook_notif_body', [
            'name' => $lead->name,
            'phone' => $lead->phone ?: ($lead->email ?: '-'),
            'source' => $sourceLabel,
        ]);

        if ($isAdminWebhook) {
            $url = '/admin/leads/' . $lead->id . '/edit';
            $admins = User::query()->where('role', 'super_admin')->get();
            foreach ($admins as $admin) {
                Notification::make()
                    ->title($title)
                    ->body($body)
                    ->icon('heroicon-o-funnel')
                    ->success()
                    ->actions([
                        NotificationAction::make('open_lead')
                            ->label(__('ui.crm_lead_singular'))
                            ->url($url)
                            ->button(),
                    ])
                    ->sendToDatabase($admin);

                try {
                    $webPush->sendToUser($admin, $title, $body, url: $url, tag: 'admin-lead-' . $lead->id);
                } catch (\Throwable) {
                }
            }

            // Also ping the business owner on WhatsApp if Admin WhatsApp is connected
            if ($evolution->isAdminConnected() && SystemSetting::getBool('admin_auto_notify_owner_signup_enabled', true)) {
                $ownerPhone = trim((string) SystemSetting::getValue('admin_owner_alert_phone', '0502311554')) ?: '0502311554';
                $fullUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/') . $url;
                $waLines = [
                    "🎯 *ליד חדש נכנס לאדמין! ({$sourceLabel})*",
                    '',
                    "👤 *שם:* {$lead->name}",
                ];
                if (filled($lead->agency_name)) {
                    $waLines[] = "🏢 *סוכנות:* {$lead->agency_name}";
                }
                if (filled($lead->phone)) {
                    $waLines[] = "📞 *טלפון:* {$lead->phone}";
                }
                if (filled($lead->email)) {
                    $waLines[] = "📧 *אימייל:* {$lead->email}";
                }
                if (filled($lead->notes)) {
                    $waLines[] = "📝 *הערות:* {$lead->notes}";
                }
                $waLines[] = '';
                $waLines[] = '🔗 ' . $fullUrl;

                try {
                    $evolution->sendAdminText($ownerPhone, implode("\n", $waLines));
                } catch (\Throwable) {
                }
            }

            return;
        }

        if (! $tenant) {
            return;
        }

        $url = '/agent/leads/' . $lead->id . '/edit';
        $agents = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', 'agent')
            ->get();

        foreach ($agents as $agent) {
            Notification::make()
                ->title($title)
                ->body($body)
                ->icon('heroicon-o-funnel')
                ->success()
                ->actions([
                    NotificationAction::make('open_lead')
                        ->label(__('ui.crm_lead_singular'))
                        ->url($url)
                        ->button(),
                ])
                ->sendToDatabase($agent);

            try {
                $webPush->sendToUser($agent, $title, $body, url: $url, tag: 'agent-lead-' . $lead->id);
            } catch (\Throwable) {
            }
        }
    }
}
