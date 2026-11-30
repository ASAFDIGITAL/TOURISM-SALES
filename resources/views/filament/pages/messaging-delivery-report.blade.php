<x-filament-panels::page>
    @php
        $kpis = $this->getKpiStats();
        $agencyRows = $this->getAgencySummaryRows();
        $logsData = $this->getDetailedLogs();
        $logs = $logsData['items'];
        $logsTotal = $logsData['total'];
        $tenantOptions = $this->getTenantOptions();
    @endphp

    <style>
        .dr-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
        .dr-filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 0.75rem;
            align-items: end;
        }
        .dr-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.15rem 1.25rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .dark .dr-card {
            background: #1e293b;
            border-color: #334155;
        }
        .dr-kpi-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        .dark .dr-kpi-label {
            color: #94a3b8;
        }
        .dr-kpi-value {
            font-size: 1.75rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }
        .dark .dr-kpi-value {
            color: #f8fafc;
        }
        .dr-kpi-sub {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 0.4rem;
        }
        .dark .dr-kpi-sub {
            color: #94a3b8;
        }
        .dr-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .dark .dr-section-head {
            border-bottom-color: #334155;
        }
        .dr-section-title {
            font-size: 1rem;
            font-weight: 800;
            color: #0f172a;
        }
        .dark .dr-section-title {
            color: #f8fafc;
        }
        .dr-table-wrap {
            overflow-x: auto;
        }
        .dr-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        .dr-table th {
            padding: 0.75rem 1rem;
            font-size: 0.75rem;
            font-weight: 700;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            text-align: start;
            white-space: nowrap;
        }
        .dark .dr-table th {
            background: #0f172a;
            color: #cbd5e1;
            border-bottom-color: #334155;
        }
        .dr-table td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #1e293b;
        }
        .dark .dr-table td {
            border-bottom-color: #334155;
            color: #e2e8f0;
        }
        .dr-table tr:last-child td {
            border-bottom: 0;
        }
        .dr-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .dr-badge-sms { background: rgba(245, 158, 11, 0.16); color: #b45309; }
        .dark .dr-badge-sms { background: rgba(245, 158, 11, 0.22); color: #fbbf24; }
        .dr-badge-email { background: rgba(14, 165, 233, 0.14); color: #0369a1; }
        .dark .dr-badge-email { background: rgba(14, 165, 233, 0.22); color: #38bdf8; }
        .dr-badge-whatsapp { background: rgba(16, 185, 129, 0.14); color: #047857; }
        .dark .dr-badge-whatsapp { background: rgba(16, 185, 129, 0.22); color: #34d399; }
        .dr-badge-push { background: rgba(139, 92, 246, 0.14); color: #6d28d9; }
        .dark .dr-badge-push { background: rgba(139, 92, 246, 0.22); color: #c4b5fd; }
        .dr-badge-sent { background: rgba(16, 185, 129, 0.14); color: #047857; }
        .dark .dr-badge-sent { background: rgba(16, 185, 129, 0.22); color: #34d399; }
        .dr-badge-failed { background: rgba(244, 63, 94, 0.15); color: #be123c; }
        .dark .dr-badge-failed { background: rgba(244, 63, 94, 0.24); color: #fda4af; }
        .dr-badge-pending { background: rgba(100, 116, 139, 0.16); color: #475569; }
        .dark .dr-badge-pending { background: rgba(100, 116, 139, 0.25); color: #cbd5e1; }
        .dr-select-wrap {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }
        .dr-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: none !important;
            background-color: #ffffff !important;
            width: 100%;
            height: 38px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            padding-inline-start: 12px !important;
            padding-inline-end: 34px !important;
            font-size: 0.85rem;
            font-weight: 600;
            line-height: 1.2;
            cursor: pointer;
        }
        .dr-select-chevron {
            position: absolute;
            inset-inline-end: 10px;
            width: 15px;
            height: 15px;
            color: #64748b;
            pointer-events: none;
        }
        .dr-input {
            width: 100%;
            height: 38px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            color: #0f172a;
            padding: 0 0.7rem;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .dark .dr-select, .dark .dr-input {
            background-color: #0f172a !important;
            border-color: #475569;
            color: #f8fafc;
        }
        .dr-quota-sub {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 2px;
            font-variant-numeric: tabular-nums;
        }
        .dark .dr-quota-sub {
            color: #94a3b8;
        }
        @media (max-width: 1024px) {
            .dr-grid-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 640px) {
            .dr-grid-4 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="space-y-6">
        {{-- FILTER BAR --}}
        <div class="dr-card">
            <div class="dr-filter-grid">
                <div>
                    <label class="dr-kpi-label" style="display:block;">{{ __('ui.date') }}</label>
                    <div class="dr-select-wrap">
                        <select wire:model.live="period" class="dr-select">
                            <option value="this_month">{{ __('ui.delivery_period_this_month') }}</option>
                            <option value="last_7_days">{{ __('ui.delivery_period_last_7_days') }}</option>
                            <option value="last_30_days">{{ __('ui.delivery_period_last_30_days') }}</option>
                            <option value="last_month">{{ __('ui.delivery_period_last_month') }}</option>
                            <option value="all_time">{{ __('ui.delivery_period_all_time') }}</option>
                            <option value="custom">{{ __('ui.delivery_period_custom') }}</option>
                        </select>
                        <svg class="dr-select-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </div>
                </div>

                @if ($period === 'custom')
                    <div>
                        <label class="dr-kpi-label" style="display:block;">{{ __('ui.from_date') }}</label>
                        <input type="date" wire:model.live="fromDate" class="dr-input" />
                    </div>
                    <div>
                        <label class="dr-kpi-label" style="display:block;">{{ __('ui.to_date') }}</label>
                        <input type="date" wire:model.live="toDate" class="dr-input" />
                    </div>
                @endif

                <div>
                    <label class="dr-kpi-label" style="display:block;">{{ __('ui.agency_name') }}</label>
                    <div class="dr-select-wrap">
                        <select wire:model.live="tenantFilter" class="dr-select">
                            <option value="">{{ __('ui.delivery_all_agencies') }}</option>
                            @foreach ($tenantOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <svg class="dr-select-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </div>
                </div>

                <div>
                    <label class="dr-kpi-label" style="display:block;">{{ __('ui.channel') }}</label>
                    <div class="dr-select-wrap">
                        <select wire:model.live="channelFilter" class="dr-select">
                            <option value="">{{ __('ui.delivery_all_channels') }}</option>
                            <option value="sms">SMS</option>
                            <option value="email">{{ __('ui.email') }}</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="push">{{ __('ui.channel_push') }}</option>
                        </select>
                        <svg class="dr-select-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </div>
                </div>

                <div>
                    <label class="dr-kpi-label" style="display:block;">{{ __('ui.status') }}</label>
                    <div class="dr-select-wrap">
                        <select wire:model.live="statusFilter" class="dr-select">
                            <option value="">{{ __('ui.delivery_all_statuses') }}</option>
                            <option value="sent">{{ __('ui.sent') }}</option>
                            <option value="failed">{{ __('ui.delivery_status_failed') }}</option>
                            <option value="pending">{{ __('ui.delivery_status_pending') }}</option>
                        </select>
                        <svg class="dr-select-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </div>
                </div>

                <div>
                    <x-filament::button wire:click="clearFilters" color="gray" size="sm" class="w-full" style="height: 38px;">
                        {{ __('ui.reset') }}
                    </x-filament::button>
                </div>
            </div>
        </div>

        {{-- KPI CARDS --}}
        <div class="dr-grid-4">
            <div class="dr-card" style="border-top: 3px solid #0f172a;">
                <div class="dr-kpi-label">{{ __('ui.delivery_total_sent') }}</div>
                <div class="dr-kpi-value">{{ number_format($kpis['total_sent']) }}</div>
                <div class="dr-kpi-sub">
                    @if ($kpis['total_failed'] > 0)
                        <span style="color: #e11d48; font-weight: 700;">{{ __('ui.delivery_failed_count', ['count' => $kpis['total_failed']]) }}</span>
                    @else
                        {{ __('ui.delivery_failed_count', ['count' => 0]) }}
                    @endif
                </div>
            </div>

            <div class="dr-card" style="border-top: 3px solid #f59e0b;">
                <div class="dr-kpi-label">{{ __('ui.delivery_sms_sent') }}</div>
                <div class="dr-kpi-value">{{ number_format($kpis['sms_sent']) }}</div>
                <div class="dr-kpi-sub">
                    {{ __('ui.delivery_failed_count', ['count' => $kpis['sms_failed']]) }}
                </div>
            </div>

            <div class="dr-card" style="border-top: 3px solid #0ea5e9;">
                <div class="dr-kpi-label">{{ __('ui.delivery_emails_sent') }}</div>
                <div class="dr-kpi-value">{{ number_format($kpis['email_sent']) }}</div>
                <div class="dr-kpi-sub">
                    {{ __('ui.delivery_opened_count', ['count' => $kpis['email_opened'], 'rate' => $kpis['email_open_rate']]) }}
                </div>
            </div>

            <div class="dr-card" style="border-top: 3px solid #10b981;">
                <div class="dr-kpi-label">{{ __('ui.delivery_wa_push_sent') }}</div>
                <div class="dr-kpi-value">{{ number_format($kpis['whatsapp_sent'] + $kpis['push_sent']) }}</div>
                <div class="dr-kpi-sub">
                    WhatsApp: {{ number_format($kpis['whatsapp_sent']) }} &bull; Push: {{ number_format($kpis['push_sent']) }}
                </div>
            </div>
        </div>

        {{-- AGENCY SUMMARY TABLE --}}
        <div class="dr-card" style="padding: 0; overflow: hidden;">
            <div class="dr-section-head">
                <div class="dr-section-title">{{ __('ui.delivery_by_agency_heading') }}</div>
                <x-filament::button wire:click="downloadSummaryCsv" color="gray" size="xs" icon="heroicon-o-arrow-down-tray">
                    {{ __('ui.delivery_export_summary_csv') }}
                </x-filament::button>
            </div>
            <div class="dr-table-wrap">
                <table class="dr-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.agency_name') }}</th>
                            <th>{{ __('ui.plan') }}</th>
                            <th>SMS</th>
                            <th>{{ __('ui.email') }}</th>
                            <th>WhatsApp</th>
                            <th>Push</th>
                            <th>{{ __('ui.delivery_failed_col') }}</th>
                            <th>{{ __('ui.delivery_total_sent') }}</th>
                            <th>{{ __('ui.delivery_last_sent_at') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($agencyRows as $row)
                            <tr>
                                <td>
                                    <a href="{{ $row['edit_url'] }}" class="font-bold text-primary-600 dark:text-primary-400 hover:underline">
                                        {{ $row['tenant_name'] }}
                                    </a>
                                </td>
                                <td>
                                    <span class="dr-badge dr-badge-pending">{{ $row['plan_name'] }}</span>
                                </td>
                                <td>
                                    <span class="font-bold">{{ number_format($row['sms']) }}</span>
                                    <span class="dr-quota-sub">
                                        @if ($row['sms_month_limit'] !== null)
                                            {{ __('ui.delivery_monthly_quota_short', ['used' => $row['sms_month_used'], 'limit' => $row['sms_month_limit']]) }}
                                        @else
                                            {{ __('ui.delivery_unlimited_short') }}
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <span class="font-bold">{{ number_format($row['email']) }}</span>
                                    <span class="dr-quota-sub">
                                        @if ($row['email_month_limit'] !== null)
                                            {{ __('ui.delivery_monthly_quota_short', ['used' => $row['email_month_used'], 'limit' => $row['email_month_limit']]) }}
                                        @else
                                            {{ __('ui.delivery_unlimited_short') }}
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <span class="font-bold">{{ number_format($row['whatsapp']) }}</span>
                                    @if ($row['wa_enabled'])
                                        <span class="dr-quota-sub">
                                            @if ($row['wa_month_limit'] !== null)
                                                {{ __('ui.delivery_monthly_quota_short', ['used' => $row['wa_month_used'], 'limit' => $row['wa_month_limit']]) }}
                                            @else
                                                {{ __('ui.delivery_unlimited_short') }}
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="font-semibold">{{ number_format($row['push']) }}</td>
                                <td>
                                    @if ($row['failed'] > 0)
                                        <span class="dr-badge dr-badge-failed">{{ number_format($row['failed']) }}</span>
                                    @else
                                        <span style="color: #94a3b8;">0</span>
                                    @endif
                                </td>
                                <td class="font-extrabold">{{ number_format($row['total_sent']) }}</td>
                                <td>
                                    @if ($row['last_sent_at'])
                                        <span dir="ltr" style="display:inline-block; font-variant-numeric: tabular-nums;">
                                            {{ $row['last_sent_at']->format('d/m/Y H:i') }}
                                        </span>
                                        <span class="dr-quota-sub">{{ $row['last_sent_at']->diffForHumans() }}</span>
                                    @else
                                        <span style="color: #94a3b8;">{{ __('ui.delivery_never_sent') }}</span>
                                    @endif
                                </td>
                                <td style="text-align: end;">
                                    <x-filament::button
                                        wire:click="filterByTenant({{ $row['tenant_id'] }})"
                                        color="gray"
                                        size="xs"
                                    >
                                        {{ __('ui.delivery_filter_agency_logs') }}
                                    </x-filament::button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 2rem; color: #64748b;">
                                    {{ __('ui.delivery_no_records') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- DETAILED LOGS TABLE --}}
        <div class="dr-card" style="padding: 0; overflow: hidden;">
            <div class="dr-section-head">
                <div>
                    <div class="dr-section-title">{{ __('ui.delivery_recent_logs_heading') }}</div>
                    <div class="dr-quota-sub">
                        {{ __('ui.delivery_showing_count', ['shown' => $logs->count(), 'total' => $logsTotal]) }}
                    </div>
                </div>
                <x-filament::button wire:click="downloadLogsCsv" color="gray" size="xs" icon="heroicon-o-arrow-down-tray">
                    {{ __('ui.delivery_export_logs_csv') }}
                </x-filament::button>
            </div>
            <div class="dr-table-wrap">
                <table class="dr-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.delivery_sent_at_col') }}</th>
                            <th>{{ __('ui.agency_name') }}</th>
                            <th>{{ __('ui.channel') }}</th>
                            <th>{{ __('ui.status') }}</th>
                            <th>{{ __('ui.delivery_recipient_col') }}</th>
                            <th>{{ __('ui.delivery_message_col') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $item)
                            @php
                                $sentTime = $item->sent_at ?? $item->created_at;
                                $channelClass = match ($item->channel) {
                                    'sms' => 'dr-badge-sms',
                                    'email' => 'dr-badge-email',
                                    'whatsapp' => 'dr-badge-whatsapp',
                                    'push' => 'dr-badge-push',
                                    default => 'dr-badge-pending',
                                };
                                $channelLabel = match ($item->channel) {
                                    'sms' => 'SMS',
                                    'email' => __('ui.email'),
                                    'whatsapp' => 'WhatsApp',
                                    'push' => __('ui.channel_push'),
                                    default => strtoupper((string) $item->channel),
                                };
                                $statusClass = match ($item->status) {
                                    'sent' => 'dr-badge-sent',
                                    'failed' => 'dr-badge-failed',
                                    default => 'dr-badge-pending',
                                };
                                $statusLabel = match ($item->status) {
                                    'sent' => __('ui.sent'),
                                    'failed' => __('ui.delivery_status_failed'),
                                    default => __('ui.delivery_status_pending'),
                                };
                                $customerName = $item->trip?->customer?->name;
                                $contact = $item->channel === 'email'
                                    ? ($item->recipient_email ?: $item->trip?->customer?->email)
                                    : $item->trip?->customer?->phone;
                            @endphp
                            <tr>
                                <td style="white-space: nowrap;">
                                    <span dir="ltr" style="display:inline-block; font-weight: 600; font-variant-numeric: tabular-nums;">
                                        {{ $sentTime ? $sentTime->format('d/m/Y H:i') : '-' }}
                                    </span>
                                </td>
                                <td class="font-semibold">{{ $item->tenant?->name ?? '-' }}</td>
                                <td>
                                    <span class="dr-badge {{ $channelClass }}">{{ $channelLabel }}</span>
                                </td>
                                <td>
                                    <span class="dr-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                    @if ($item->channel === 'email' && $item->opened_at)
                                        <span class="dr-badge dr-badge-email" style="margin-inline-start: 4px;" title="{{ $item->opened_at->format('d/m/Y H:i') }}">
                                            ✓ {{ __('ui.delivery_opened_badge') }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-semibold">{{ $customerName ?: '-' }}</div>
                                    @if ($contact)
                                        <span class="dr-quota-sub" dir="ltr" style="display:inline-block;">{{ $contact }}</span>
                                    @endif
                                    @if ($item->trip?->title)
                                        <span class="dr-quota-sub">{{ $item->trip->title }}</span>
                                    @endif
                                </td>
                                <td style="max-width: 340px;">
                                    <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item->message }}">
                                        {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', (string) $item->message), 95) }}
                                    </div>
                                    @if ($item->error_message)
                                        <div style="font-size: 0.72rem; color: #e11d48; margin-top: 2px;">
                                            {{ \Illuminate\Support\Str::limit($item->error_message, 100) }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                                    {{ __('ui.delivery_no_records') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->count() < $logsTotal)
                <div style="padding: 1rem; text-align: center; border-top: 1px solid #e2e8f0;">
                    <x-filament::button wire:click="loadMoreLogs" color="gray" size="sm">
                        {{ __('ui.delivery_load_more') }}
                    </x-filament::button>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
