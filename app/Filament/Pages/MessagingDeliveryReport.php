<?php

namespace App\Filament\Pages;

use App\Models\Reminder;
use App\Models\Tenant;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessagingDeliveryReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?int $navigationSort = 9;

    protected static string $view = 'filament.pages.messaging-delivery-report';

    public string $period = 'this_month';

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public string $tenantFilter = '';

    public string $channelFilter = '';

    public string $statusFilter = '';

    public int $logsLimit = 50;

    public static function getNavigationLabel(): string
    {
        return __('ui.delivery_report_nav');
    }

    public function getTitle(): string
    {
        return __('ui.delivery_report_title');
    }

    public function getSubheading(): ?string
    {
        return __('ui.delivery_report_subtitle');
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updatedPeriod(string $value): void
    {
        $this->logsLimit = 50;

        [$start, $end] = $this->resolvePeriodBounds($value);
        if ($start && $end) {
            $this->fromDate = $start->toDateString();
            $this->toDate = $end->toDateString();
        }
    }

    public function updatedTenantFilter(): void
    {
        $this->logsLimit = 50;
    }

    public function updatedChannelFilter(): void
    {
        $this->logsLimit = 50;
    }

    public function updatedStatusFilter(): void
    {
        $this->logsLimit = 50;
    }

    public function filterByTenant(int $tenantId): void
    {
        $this->tenantFilter = (string) $tenantId;
        $this->logsLimit = 50;
    }

    public function clearFilters(): void
    {
        $this->period = 'this_month';
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
        $this->tenantFilter = '';
        $this->channelFilter = '';
        $this->statusFilter = '';
        $this->logsLimit = 50;
    }

    public function loadMoreLogs(): void
    {
        $this->logsLimit += 50;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_summary_csv')
                ->label(__('ui.delivery_export_summary_csv'))
                ->icon('heroicon-o-table-cells')
                ->color('primary')
                ->action('downloadSummaryCsv'),

            Action::make('export_logs_csv')
                ->label(__('ui.delivery_export_logs_csv'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action('downloadLogsCsv'),
        ];
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolveDateBounds(): array
    {
        if ($this->period === 'all_time') {
            return [null, null];
        }

        if ($this->period === 'custom') {
            $start = filled($this->fromDate) ? Carbon::parse($this->fromDate)->startOfDay() : null;
            $end = filled($this->toDate) ? Carbon::parse($this->toDate)->endOfDay() : null;

            return [$start, $end];
        }

        return $this->resolvePeriodBounds($this->period);
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolvePeriodBounds(string $period): array
    {
        return match ($period) {
            'last_7_days' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'last_30_days' => [now()->subDays(29)->startOfDay(), now()->endOfDay()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'all_time' => [null, null],
            default => [now()->startOfMonth(), now()->endOfDay()],
        };
    }

    private function baseQuery(bool $applyChannel = true, bool $applyStatus = true): Builder
    {
        [$start, $end] = $this->resolveDateBounds();

        return Reminder::withoutGlobalScopes()
            ->when($start, fn (Builder $q) => $q->where('created_at', '>=', $start))
            ->when($end, fn (Builder $q) => $q->where('created_at', '<=', $end))
            ->when(filled($this->tenantFilter), fn (Builder $q) => $q->where('tenant_id', (int) $this->tenantFilter))
            ->when($applyChannel && filled($this->channelFilter), fn (Builder $q) => $q->where('channel', $this->channelFilter))
            ->when($applyStatus && filled($this->statusFilter), fn (Builder $q) => $q->where('status', $this->statusFilter));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTenantOptions(): array
    {
        return Tenant::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array{
     *     total_sent: int,
     *     total_failed: int,
     *     sms_sent: int,
     *     sms_failed: int,
     *     email_sent: int,
     *     email_failed: int,
     *     email_opened: int,
     *     email_open_rate: int,
     *     whatsapp_sent: int,
     *     push_sent: int
     * }
     */
    public function getKpiStats(): array
    {
        $rows = $this->baseQuery(applyChannel: false, applyStatus: false)
            ->select([
                'channel',
                'status',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened_total'),
            ])
            ->groupBy('channel', 'status')
            ->get();

        $stats = [
            'total_sent' => 0,
            'total_failed' => 0,
            'sms_sent' => 0,
            'sms_failed' => 0,
            'email_sent' => 0,
            'email_failed' => 0,
            'email_opened' => 0,
            'email_open_rate' => 0,
            'whatsapp_sent' => 0,
            'push_sent' => 0,
        ];

        foreach ($rows as $row) {
            $count = (int) $row->total;
            $channel = (string) $row->channel;
            $status = (string) $row->status;

            if ($status === 'sent') {
                $stats['total_sent'] += $count;
                if ($channel === 'sms') {
                    $stats['sms_sent'] += $count;
                } elseif ($channel === 'email') {
                    $stats['email_sent'] += $count;
                    $stats['email_opened'] += (int) $row->opened_total;
                } elseif ($channel === 'whatsapp') {
                    $stats['whatsapp_sent'] += $count;
                } elseif ($channel === 'push') {
                    $stats['push_sent'] += $count;
                }
            } elseif ($status === 'failed') {
                $stats['total_failed'] += $count;
                if ($channel === 'sms') {
                    $stats['sms_failed'] += $count;
                } elseif ($channel === 'email') {
                    $stats['email_failed'] += $count;
                }
            }
        }

        if ($stats['email_sent'] > 0) {
            $stats['email_open_rate'] = (int) round(($stats['email_opened'] / $stats['email_sent']) * 100);
        }

        return $stats;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getAgencySummaryRows(): Collection
    {
        $tenants = Tenant::query()
            ->with('plan')
            ->when(filled($this->tenantFilter), fn (Builder $q) => $q->where('id', (int) $this->tenantFilter))
            ->orderBy('name')
            ->get()
            ->keyBy('id');

        // Filtered-period stats grouped by tenant, channel, status
        $periodRows = $this->baseQuery(applyChannel: false, applyStatus: false)
            ->select([
                'tenant_id',
                'channel',
                'status',
                DB::raw('COUNT(*) as total'),
                DB::raw('MAX(COALESCE(sent_at, created_at)) as last_sent_at'),
            ])
            ->groupBy('tenant_id', 'channel', 'status')
            ->get();

        // Current-month sent usage (for "נוצל החודש: X מתוך Y")
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $monthlyUsageRows = Reminder::withoutGlobalScopes()
            ->where('status', 'sent')
            ->whereIn('channel', ['sms', 'email'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->when(filled($this->tenantFilter), fn (Builder $q) => $q->where('tenant_id', (int) $this->tenantFilter))
            ->select(['tenant_id', 'channel', DB::raw('COUNT(*) as total')])
            ->groupBy('tenant_id', 'channel')
            ->get();

        $monthlyMap = [];
        foreach ($monthlyUsageRows as $mr) {
            $monthlyMap[(int) $mr->tenant_id][(string) $mr->channel] = (int) $mr->total;
        }

        $periodMap = [];
        foreach ($periodRows as $pr) {
            $tid = (int) $pr->tenant_id;
            if (! isset($periodMap[$tid])) {
                $periodMap[$tid] = [
                    'sms' => 0,
                    'email' => 0,
                    'whatsapp' => 0,
                    'push' => 0,
                    'failed' => 0,
                    'total_sent' => 0,
                    'last_sent_at' => null,
                ];
            }

            $count = (int) $pr->total;
            if ($pr->status === 'sent') {
                $periodMap[$tid]['total_sent'] += $count;
                if (isset($periodMap[$tid][$pr->channel])) {
                    $periodMap[$tid][$pr->channel] += $count;
                }
                if ($pr->last_sent_at && (! $periodMap[$tid]['last_sent_at'] || $pr->last_sent_at > $periodMap[$tid]['last_sent_at'])) {
                    $periodMap[$tid]['last_sent_at'] = $pr->last_sent_at;
                }
            } elseif ($pr->status === 'failed') {
                $periodMap[$tid]['failed'] += $count;
            }
        }

        return $tenants->map(function (Tenant $tenant) use ($periodMap, $monthlyMap): array {
            $p = $periodMap[$tenant->id] ?? [
                'sms' => 0,
                'email' => 0,
                'whatsapp' => 0,
                'push' => 0,
                'failed' => 0,
                'total_sent' => 0,
                'last_sent_at' => null,
            ];

            $smsMonthUsed = $monthlyMap[$tenant->id]['sms'] ?? 0;
            $emailMonthUsed = $monthlyMap[$tenant->id]['email'] ?? 0;

            return [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'plan_name' => $tenant->plan?->getLocalizedName() ?? '-',
                'edit_url' => \App\Filament\Resources\TenantResource::getUrl('edit', ['record' => $tenant->id]),
                'sms' => $p['sms'],
                'email' => $p['email'],
                'whatsapp' => $p['whatsapp'],
                'push' => $p['push'],
                'failed' => $p['failed'],
                'total_sent' => $p['total_sent'],
                'sms_month_used' => $smsMonthUsed,
                'sms_month_limit' => $tenant->getMonthlySmsLimit(),
                'email_month_used' => $emailMonthUsed,
                'email_month_limit' => $tenant->getMonthlyEmailLimit(),
                'wa_month_used' => $tenant->getMonthlyWhatsAppCampaignSentCount(),
                'wa_month_limit' => $tenant->getMonthlyWhatsAppCampaignLimit(),
                'wa_enabled' => $tenant->hasWhatsAppAutomationEnabled(),
                'sms_enabled' => $tenant->canUseChannel('sms'),
                'email_enabled' => $tenant->canUseChannel('email'),
                'last_sent_at' => $p['last_sent_at'] ? Carbon::parse($p['last_sent_at']) : null,
            ];
        })->sortByDesc(fn (array $row) => [$row['total_sent'], $row['failed'], $row['last_sent_at']?->timestamp ?? 0])
            ->values();
    }

    /**
     * @return array{items: Collection<int, Reminder>, total: int}
     */
    public function getDetailedLogs(): array
    {
        $query = $this->baseQuery(applyChannel: true, applyStatus: true);
        $total = (clone $query)->count();

        $items = $query
            ->with([
                'tenant',
                'trip' => fn ($q) => $q->withoutGlobalScopes()->with([
                    'customer' => fn ($cq) => $cq->withoutGlobalScopes(),
                ]),
            ])
            ->orderByDesc(DB::raw('COALESCE(sent_at, created_at)'))
            ->orderByDesc('id')
            ->limit($this->logsLimit)
            ->get();

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    public function downloadSummaryCsv(): StreamedResponse
    {
        $rows = $this->getAgencySummaryRows();
        $filename = 'Delivery-Summary_' . now()->format('Y-m-d_Hi') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Hebrew/Arabic rendering in Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                __('ui.agency_name'),
                __('ui.plan'),
                __('ui.delivery_sms_sent'),
                'SMS (' . __('ui.delivery_period_this_month') . ')',
                __('ui.delivery_emails_sent'),
                __('ui.email') . ' (' . __('ui.delivery_period_this_month') . ')',
                'WhatsApp',
                'Push',
                __('ui.delivery_failed_col'),
                __('ui.delivery_total_sent'),
                __('ui.delivery_last_sent_at'),
            ]);

            foreach ($rows as $row) {
                $smsQuota = $row['sms_month_limit'] !== null
                    ? __('ui.current_usage_helper', ['used' => $row['sms_month_used'], 'limit' => $row['sms_month_limit']])
                    : $row['sms_month_used'] . ' (' . __('ui.delivery_unlimited_short') . ')';

                $emailQuota = $row['email_month_limit'] !== null
                    ? __('ui.current_usage_helper', ['used' => $row['email_month_used'], 'limit' => $row['email_month_limit']])
                    : $row['email_month_used'] . ' (' . __('ui.delivery_unlimited_short') . ')';

                fputcsv($out, [
                    $row['tenant_name'],
                    $row['plan_name'],
                    $row['sms'],
                    $smsQuota,
                    $row['email'],
                    $emailQuota,
                    $row['whatsapp'],
                    $row['push'],
                    $row['failed'],
                    $row['total_sent'],
                    $row['last_sent_at'] ? $row['last_sent_at']->format('d/m/Y H:i') : __('ui.delivery_never_sent'),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function downloadLogsCsv(): StreamedResponse
    {
        $items = $this->baseQuery(applyChannel: true, applyStatus: true)
            ->with([
                'tenant',
                'trip' => fn ($q) => $q->withoutGlobalScopes()->with([
                    'customer' => fn ($cq) => $cq->withoutGlobalScopes(),
                ]),
            ])
            ->orderByDesc(DB::raw('COALESCE(sent_at, created_at)'))
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        $filename = 'Delivery-Logs_' . now()->format('Y-m-d_Hi') . '.csv';

        return response()->streamDownload(function () use ($items): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                __('ui.delivery_sent_at_col'),
                __('ui.agency_name'),
                __('ui.channel'),
                __('ui.status'),
                __('ui.delivery_opened_badge'),
                __('ui.delivery_recipient_col'),
                __('ui.trip'),
                __('ui.delivery_message_col'),
                __('ui.notes'),
            ]);

            foreach ($items as $item) {
                $sentAt = ($item->sent_at ?? $item->created_at)?->format('d/m/Y H:i') ?? '';
                $customerName = $item->trip?->customer?->name ?? '';
                $contact = $item->channel === 'email'
                    ? ($item->recipient_email ?: ($item->trip?->customer?->email ?? ''))
                    : ($item->trip?->customer?->phone ?? '');
                $recipient = trim($customerName . ($contact ? " ({$contact})" : ''));

                fputcsv($out, [
                    $sentAt,
                    $item->tenant?->name ?? '-',
                    strtoupper((string) $item->channel),
                    (string) $item->status,
                    $item->opened_at ? $item->opened_at->format('d/m/Y H:i') : '-',
                    $recipient ?: '-',
                    $item->trip?->title ?? '-',
                    preg_replace('/\s+/u', ' ', (string) $item->message),
                    (string) ($item->error_message ?? ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
