<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Reminder;
use App\Models\Tenant;
use App\Models\TravelPackage;
use App\Models\Trip;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppCampaignRecipient;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class WhatsAppCampaignService
{
    public function __construct(
        private EvolutionWhatsAppService $evolution,
    ) {}

    /**
     * Resolve eligible customers for a campaign (always excluding opt-out and missing phones, deduplicated by normalized phone).
     *
     * @return Collection<int, Customer>
     */
    public function resolveAudience(Tenant $tenant, string $audienceType, array $filter = []): Collection
    {
        $query = Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where(function ($q): void {
                $q->whereNull('whatsapp_opt_out')->orWhere('whatsapp_opt_out', false);
            })
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($audienceType === WhatsAppCampaign::AUDIENCE_MANUAL) {
            $ids = array_values(array_filter(array_map('intval', (array) ($filter['customer_ids'] ?? []))));
            if (empty($ids)) {
                return collect();
            }
            $query->whereIn('id', $ids);
        } elseif ($audienceType === WhatsAppCampaign::AUDIENCE_GROUPS) {
            $groupIds = array_values(array_filter(array_map('intval', (array) ($filter['group_ids'] ?? []))));
            if (empty($groupIds)) {
                return collect();
            }
            $query->whereHas('groups', function ($gq) use ($tenant, $groupIds): void {
                $gq->where('customer_groups.tenant_id', $tenant->id)
                    ->whereIn('customer_groups.id', $groupIds);
            });
        } elseif ($audienceType === WhatsAppCampaign::AUDIENCE_DESTINATION) {
            $dest = trim((string) ($filter['destination'] ?? ''));
            if ($dest === '') {
                return collect();
            }
            $customerIds = Trip::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('destination', 'like', '%' . $dest . '%')
                ->pluck('customer_id')
                ->unique()
                ->filter()
                ->all();

            if (empty($customerIds)) {
                return collect();
            }
            $query->whereIn('id', $customerIds);
        }

        $customers = $query->orderBy('name')->get();

        // Deduplicate by normalized phone so the same person never receives duplicates
        $seen = [];

        return $customers->filter(function (Customer $customer) use (&$seen): bool {
            $norm = $this->evolution->normalizePhone((string) $customer->phone);
            if (strlen($norm) < 8 || isset($seen[$norm])) {
                return false;
            }
            $seen[$norm] = true;

            return true;
        })->values();
    }

    /**
     * Build a promotional WhatsApp message from an existing TravelPackage.
     */
    public function buildPackagePromoMessage(TravelPackage $package, ?string $locale = null): string
    {
        $lang = $locale ?: ($package->language ?: (app()->getLocale() ?: ($package->tenant?->language ?: 'he')));
        if (! in_array($lang, ['he', 'ar', 'en'], true)) {
            $lang = 'he';
        }

        $price = $package->price_per_person !== null
            ? ExchangeRateService::getSymbol($package->currency ?: 'ILS') . number_format((float) $package->price_per_person, 0)
            : null;
        $dates = ($package->start_date && $package->end_date)
            ? $package->start_date->format('d/m/Y') . ' - ' . $package->end_date->format('d/m/Y')
            : '';
        $localizedDest = $package->destination
            ? app(AviationDirectoryService::class)->localizeDestination($package->destination, $lang)
            : null;
        $url = $package->getPublicUrl();
        if ($package->language && $lang !== $package->language) {
            $url .= '?lang=' . $lang;
        }
        $agency = $package->tenant?->name ?? '';

        if ($lang === 'ar') {
            $lines = [
                'مرحباً {name}، ✨',
                "*{$package->title}*",
            ];
            if ($localizedDest) {
                $lines[] = "📍 الوجهة: {$localizedDest}";
            }
            if ($dates !== '') {
                $lines[] = "📅 التواريخ: {$dates}";
            }
            if ($price) {
                $lines[] = "💰 ابتداءً من: {$price}";
            }
            if ($package->description) {
                $lines[] = '';
                $lines[] = Str::limit(trim(strip_tags((string) $package->description)), 220);
            }
            $lines[] = '';
            $lines[] = "للتفاصيل والتسجيل: {$url}";
            if ($agency !== '') {
                $lines[] = $agency;
            }

            return implode("\n", $lines);
        }

        if ($lang === 'en') {
            $lines = [
                'Hello {name}, ✨',
                "*{$package->title}*",
            ];
            if ($localizedDest) {
                $lines[] = "📍 Destination: {$localizedDest}";
            }
            if ($dates !== '') {
                $lines[] = "📅 Dates: {$dates}";
            }
            if ($price) {
                $lines[] = "💰 Starting from: {$price}";
            }
            if ($package->description) {
                $lines[] = '';
                $lines[] = Str::limit(trim(strip_tags((string) $package->description)), 220);
            }
            $lines[] = '';
            $lines[] = "Full details & booking: {$url}";
            if ($agency !== '') {
                $lines[] = $agency;
            }

            return implode("\n", $lines);
        }

        // Hebrew default
        $lines = [
            'שלום {name}, ✨',
            "*{$package->title}*",
        ];
        if ($localizedDest) {
            $lines[] = "📍 יעד: {$localizedDest}";
        }
        if ($dates !== '') {
            $lines[] = "📅 תאריכים: {$dates}";
        }
        if ($price) {
            $lines[] = "💰 החל מ־{$price}";
        }
        if ($package->description) {
            $lines[] = '';
            $lines[] = Str::limit(trim(strip_tags((string) $package->description)), 220);
        }
        $lines[] = '';
        $lines[] = "לכל הפרטים ולהרשמה: {$url}";
        if ($agency !== '') {
            $lines[] = $agency;
        }

        return implode("\n", $lines);
    }

    /**
     * Prepare recipients snapshot and mark the campaign as SENDING.
     *
     * @return array{ok: bool, error: ?string, count: int}
     */
    public function launchCampaign(WhatsAppCampaign $campaign): array
    {
        $tenant = $campaign->tenant;
        if (! $tenant || ! $tenant->hasWhatsAppAutomationEnabled()) {
            return ['ok' => false, 'error' => __('ui.wa_not_enabled_for_plan'), 'count' => 0];
        }

        if (! $tenant->isWhatsAppConnected()) {
            return ['ok' => false, 'error' => __('ui.wa_connect_first_error'), 'count' => 0];
        }

        $customers = $this->resolveAudience(
            $tenant,
            $campaign->audience_type ?: WhatsAppCampaign::AUDIENCE_ALL,
            (array) ($campaign->audience_filter ?? []),
        );

        if ($customers->isEmpty()) {
            return ['ok' => false, 'error' => __('ui.wa_campaign_no_recipients'), 'count' => 0];
        }

        $remaining = $tenant->getRemainingMonthlyWhatsAppCampaigns();
        if ($remaining !== null && $remaining < $customers->count()) {
            try {
                app(AdminTenantAutomationService::class)->notifyQuotaReached(
                    $tenant,
                    'whatsapp_campaigns',
                    $tenant->getMonthlyWhatsAppCampaignSentCount(),
                    (int) $tenant->getMonthlyWhatsAppCampaignLimit(),
                );
            } catch (\Throwable) {
            }

            return [
                'ok' => false,
                'error' => __('ui.wa_campaign_quota_exceeded', [
                    'needed' => $customers->count(),
                    'remaining' => $remaining,
                    'limit' => $tenant->getMonthlyWhatsAppCampaignLimit(),
                ]),
                'count' => 0,
            ];
        }

        // Clear previous pending/failed recipients when launching/retrying a draft or failed campaign
        $campaign->recipients()->whereIn('status', [
            WhatsAppCampaignRecipient::STATUS_PENDING,
            WhatsAppCampaignRecipient::STATUS_FAILED,
        ])->delete();

        $now = now();
        $rows = [];
        foreach ($customers as $customer) {
            $rendered = str_replace(
                ['{name}', '{שם}', '{الاسم}'],
                (string) $customer->name,
                (string) $campaign->message,
            );

            $rows[] = [
                'campaign_id' => $campaign->id,
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'phone' => $this->evolution->normalizePhone((string) $customer->phone),
                'rendered_message' => mb_scrub($rendered, 'UTF-8'),
                'status' => WhatsAppCampaignRecipient::STATUS_PENDING,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            WhatsAppCampaignRecipient::withoutGlobalScopes()->insert($chunk);
        }

        $campaign->forceFill([
            'status' => WhatsAppCampaign::STATUS_SENDING,
            'total_recipients' => count($rows),
            'sent_count' => 0,
            'failed_count' => 0,
            'started_at' => $now,
            'completed_at' => null,
            'last_dispatched_at' => null,
        ])->save();

        return ['ok' => true, 'error' => null, 'count' => count($rows)];
    }

    /**
     * Dispatch up to $batchSize pending messages for a campaign (anti-ban throttled).
     * When $respectDelay is true (cron mode), sends at most 1 message if enough seconds elapsed since last_dispatched_at,
     * or sleeps small randomized intervals up to $batchSize inside the CLI command.
     *
     * @return array{sent: int, failed: int, remaining: int}
     */
    public function dispatchBatch(WhatsAppCampaign $campaign, int $batchSize = 1, bool $sleepBetween = false): array
    {
        $campaign->refresh();
        if ($campaign->status !== WhatsAppCampaign::STATUS_SENDING) {
            return ['sent' => 0, 'failed' => 0, 'remaining' => 0];
        }

        $tenant = $campaign->tenant;
        if (! $tenant || ! $tenant->isWhatsAppConnected()) {
            $campaign->forceFill(['status' => WhatsAppCampaign::STATUS_PAUSED])->save();

            return ['sent' => 0, 'failed' => 0, 'remaining' => $campaign->recipients()->where('status', 'pending')->count()];
        }

        $pending = $campaign->recipients()
            ->withoutGlobalScopes()
            ->where('campaign_id', $campaign->id)
            ->where('status', WhatsAppCampaignRecipient::STATUS_PENDING)
            ->orderBy('id')
            ->limit($batchSize)
            ->get();

        if ($pending->isEmpty()) {
            $campaign->forceFill([
                'status' => WhatsAppCampaign::STATUS_COMPLETED,
                'completed_at' => now(),
            ])->save();

            return ['sent' => 0, 'failed' => 0, 'remaining' => 0];
        }

        $imagePath = $campaign->resolveImageAbsolutePath();
        $sent = 0;
        $failed = 0;

        foreach ($pending as $index => $recipient) {
            // Check quota before every single message
            if (! $tenant->hasMonthlyWhatsAppCampaignQuota(1)) {
                $campaign->forceFill(['status' => WhatsAppCampaign::STATUS_PAUSED])->save();
                break;
            }

            if ($index > 0 && $sleepBetween) {
                $min = max(3, (int) $campaign->min_delay_seconds);
                $max = max($min, (int) $campaign->max_delay_seconds);
                sleep(random_int($min, $max));
            }

            $result = $imagePath
                ? $this->evolution->sendImage($tenant, $recipient->phone, $imagePath, $recipient->rendered_message)
                : $this->evolution->sendText($tenant, $recipient->phone, $recipient->rendered_message);

            if ($result['success']) {
                $recipient->forceFill([
                    'status' => WhatsAppCampaignRecipient::STATUS_SENT,
                    'sent_at' => now(),
                    'error_message' => null,
                ])->save();
                $sent++;

                // Also log into reminders so Admin Delivery Report tracks all campaign WhatsApp messages
                Reminder::withoutGlobalScopes()->create([
                    'tenant_id' => $tenant->id,
                    'trip_id' => null,
                    'category' => 'campaign',
                    'recipient_type' => 'customer',
                    'channel' => 'whatsapp',
                    'scheduled_at' => now(),
                    'sent_at' => now(),
                    'status' => 'sent',
                    'message' => "[{$campaign->name}] " . Str::limit($recipient->rendered_message, 300),
                ]);
            } else {
                $recipient->forceFill([
                    'status' => WhatsAppCampaignRecipient::STATUS_FAILED,
                    'error_message' => Str::limit((string) ($result['error'] ?? 'Unknown error'), 500),
                ])->save();
                $failed++;

                Reminder::withoutGlobalScopes()->create([
                    'tenant_id' => $tenant->id,
                    'trip_id' => null,
                    'category' => 'campaign',
                    'recipient_type' => 'customer',
                    'channel' => 'whatsapp',
                    'scheduled_at' => now(),
                    'status' => 'failed',
                    'error_message' => Str::limit((string) ($result['error'] ?? 'Unknown error'), 500),
                    'message' => "[{$campaign->name}] " . Str::limit($recipient->rendered_message, 300),
                ]);
            }

            $campaign->forceFill(['last_dispatched_at' => now()])->save();
        }

        // Recount totals accurately from DB
        $sentTotal = WhatsAppCampaignRecipient::withoutGlobalScopes()
            ->where('campaign_id', $campaign->id)
            ->where('status', WhatsAppCampaignRecipient::STATUS_SENT)
            ->count();
        $failedTotal = WhatsAppCampaignRecipient::withoutGlobalScopes()
            ->where('campaign_id', $campaign->id)
            ->where('status', WhatsAppCampaignRecipient::STATUS_FAILED)
            ->count();
        $remainingCount = WhatsAppCampaignRecipient::withoutGlobalScopes()
            ->where('campaign_id', $campaign->id)
            ->where('status', WhatsAppCampaignRecipient::STATUS_PENDING)
            ->count();

        $updates = [
            'sent_count' => $sentTotal,
            'failed_count' => $failedTotal,
        ];

        if ($remainingCount === 0 && $campaign->status === WhatsAppCampaign::STATUS_SENDING) {
            $updates['status'] = $sentTotal === 0 && $failedTotal > 0
                ? WhatsAppCampaign::STATUS_FAILED
                : WhatsAppCampaign::STATUS_COMPLETED;
            $updates['completed_at'] = now();
        }

        $campaign->forceFill($updates)->save();

        return [
            'sent' => $sent,
            'failed' => $failed,
            'remaining' => $remainingCount,
        ];
    }
}
