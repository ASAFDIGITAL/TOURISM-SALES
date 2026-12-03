<x-filament-panels::page>
    @if (! $tableReady)
        <x-filament::section>
            <div style="padding: 20px; text-align: center; color: #64748b;">
                {{ __('ui.admin_traffic_run_migration') }}
            </div>
        </x-filament::section>
    @else
        <div style="display: flex; flex-direction: column; gap: 20px;">
            {{-- Range Selector --}}
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="display: inline-flex; gap: 6px; padding: 4px; border-radius: 12px; background: rgba(148, 163, 184, 0.18);">
                    @foreach ([
                        'today' => __('ui.traffic_range_today'),
                        '7d' => __('ui.traffic_range_7d'),
                        '30d' => __('ui.traffic_range_30d'),
                        'all' => __('ui.traffic_range_all'),
                    ] as $key => $label)
                        <button
                            type="button"
                            wire:click="setRange('{{ $key }}')"
                            style="border: none; padding: 7px 14px; border-radius: 9px; font-size: 0.82rem; font-weight: 800; cursor: pointer; {{ $range === $key ? 'background:#0f172a; color:#fbbf24;' : 'background:transparent; color:inherit;' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div style="font-size: 0.78rem; color: #64748b; font-weight: 600;">
                    🤖 {{ __('ui.traffic_bots_filtered_note') }}
                </div>
            </div>

            {{-- Top KPI Cards --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 14px;">
                <div class="bg-white dark:bg-gray-900" style="padding: 16px 18px; border-radius: 16px; border: 1px solid rgba(148, 163, 184, 0.25);">
                    <div style="font-size: 0.76rem; color: #64748b; font-weight: 700;">👁️ {{ __('ui.traffic_unique_visitors') }}</div>
                    <div style="font-size: 1.75rem; font-weight: 900; margin-top: 6px; font-variant-numeric: tabular-nums;">
                        {{ number_format($uniqueVisitors) }}
                    </div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 4px;">
                        {{ __('ui.traffic_total_views_sub', ['count' => number_format($totalViews)]) }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900" style="padding: 16px 18px; border-radius: 16px; border: 1px solid rgba(59, 130, 246, 0.35);">
                    <div style="font-size: 0.76rem; color: #2563eb; font-weight: 800;">📣 {{ __('ui.traffic_meta_visitors') }}</div>
                    <div style="font-size: 1.75rem; font-weight: 900; margin-top: 6px; color: #2563eb; font-variant-numeric: tabular-nums;">
                        {{ number_format($metaUnique) }}
                    </div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 4px;">
                        {{ __('ui.traffic_total_views_sub', ['count' => number_format($metaViews)]) }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900" style="padding: 16px 18px; border-radius: 16px; border: 1px solid rgba(245, 158, 11, 0.35);">
                    <div style="font-size: 0.76rem; color: #d97706; font-weight: 800;">📝 {{ __('ui.traffic_register_page_visits') }}</div>
                    <div style="font-size: 1.75rem; font-weight: 900; margin-top: 6px; color: #d97706; font-variant-numeric: tabular-nums;">
                        {{ number_format($registerUnique) }}
                    </div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 4px;">
                        {{ __('ui.traffic_pct_of_visitors', ['pct' => $registerRate]) }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900" style="padding: 16px 18px; border-radius: 16px; border: 1px solid rgba(16, 185, 129, 0.35);">
                    <div style="font-size: 0.76rem; color: #059669; font-weight: 800;">🎉 {{ __('ui.traffic_actual_signups') }}</div>
                    <div style="font-size: 1.75rem; font-weight: 900; margin-top: 6px; color: #059669; font-variant-numeric: tabular-nums;">
                        {{ number_format($signupsCount) }}
                    </div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 4px;">
                        {{ __('ui.traffic_conversion_rate_sub', ['pct' => $conversionRate]) }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900" style="padding: 16px 18px; border-radius: 16px; border: 1px solid rgba(148, 163, 184, 0.25);">
                    <div style="font-size: 0.76rem; color: #64748b; font-weight: 700;">📱 {{ __('ui.traffic_devices_label') }}</div>
                    <div style="font-size: 1.5rem; font-weight: 900; margin-top: 8px; font-variant-numeric: tabular-nums;">
                        {{ $mobilePct }}% <span style="font-size: 0.8rem; font-weight: 700; color: #64748b;">{{ __('ui.traffic_mobile') }}</span>
                    </div>
                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 4px;">
                        📱 {{ number_format($mobileCount) }} · 💻 {{ number_format($desktopCount) }}
                    </div>
                </div>
            </div>

            {{-- 14-Day Daily Visitors Bar Chart --}}
            <x-filament::section>
                <x-slot name="heading">{{ __('ui.traffic_daily_chart_title') }}</x-slot>
                <x-slot name="description">{{ __('ui.traffic_daily_chart_desc') }}</x-slot>

                <div style="display: flex; align-items: flex-end; gap: 8px; height: 170px; padding: 14px 4px 4px; overflow-x: auto;">
                    @foreach ($dailyChart as $day)
                        @php
                            $totalHeight = $maxDaily > 0 ? max(4, (int) round(($day['uniques'] / $maxDaily) * 125)) : 4;
                            $metaHeight = ($day['uniques'] > 0 && $day['meta_uniques'] > 0)
                                ? max(3, (int) round(($day['meta_uniques'] / $day['uniques']) * $totalHeight))
                                : 0;
                        @endphp
                        <div style="flex: 1; min-width: 38px; display: flex; flex-direction: column; align-items: center; gap: 6px;" title="{{ $day['date'] }}: {{ $day['uniques'] }} ({{ $day['views'] }} views, Meta: {{ $day['meta_uniques'] }})">
                            <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; font-variant-numeric: tabular-nums;">
                                {{ $day['uniques'] }}
                            </div>
                            <div style="width: 100%; max-width: 32px; height: {{ $day['uniques'] > 0 ? $totalHeight : 4 }}px; border-radius: 7px 7px 3px 3px; background: {{ $day['uniques'] > 0 ? 'rgba(245, 158, 11, 0.85)' : 'rgba(148, 163, 184, 0.25)' }}; position: relative; overflow: hidden; display: flex; align-items: flex-end;">
                                @if ($metaHeight > 0)
                                    <div style="width: 100%; height: {{ $metaHeight }}px; background: #2563eb; border-radius: 3px 3px 0 0;"></div>
                                @endif
                            </div>
                            <div style="font-size: 0.7rem; color: #64748b; font-weight: 600; font-variant-numeric: tabular-nums;">
                                {{ $day['date'] }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="display: flex; align-items: center; gap: 16px; margin-top: 10px; font-size: 0.76rem; color: #64748b; font-weight: 700;">
                    <span style="display: inline-flex; align-items: center; gap: 6px;">
                        <span style="width: 11px; height: 11px; border-radius: 3px; background: #f59e0b; display: inline-block;"></span>
                        {{ __('ui.traffic_legend_all') }}
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 6px;">
                        <span style="width: 11px; height: 11px; border-radius: 3px; background: #2563eb; display: inline-block;"></span>
                        {{ __('ui.traffic_legend_meta') }}
                    </span>
                </div>
            </x-filament::section>

            {{-- Sources + Campaigns & Top Pages --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px;">
                {{-- Traffic Sources --}}
                <x-filament::section>
                    <x-slot name="heading">{{ __('ui.traffic_sources_heading') }}</x-slot>

                    @if ($sources->isEmpty())
                        <div style="padding: 18px; text-align: center; color: #64748b; font-size: 0.86rem;">
                            {{ __('ui.traffic_no_data_yet') }}
                        </div>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            @foreach ($sources as $src)
                                @php
                                    [$srcIcon, $srcColor] = match ($src['source']) {
                                        'facebook' => ['📘 Facebook', '#2563eb'],
                                        'instagram' => ['📸 Instagram', '#db2777'],
                                        'google' => ['🔍 Google', '#16a34a'],
                                        'whatsapp' => ['💬 WhatsApp', '#059669'],
                                        'tiktok' => ['🎵 TikTok', '#0f172a'],
                                        'other' => ['🌐 ' . __('ui.traffic_source_other'), '#64748b'],
                                        default => ['🔗 ' . __('ui.traffic_source_direct'), '#f59e0b'],
                                    };
                                @endphp
                                <div>
                                    <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.84rem; font-weight: 700; margin-bottom: 5px;">
                                        <span>{{ $srcIcon }}</span>
                                        <span style="font-variant-numeric: tabular-nums;">
                                            {{ number_format($src['uniques']) }} ({{ $src['pct'] }}%)
                                            <span style="color: #94a3b8; font-weight: 500; font-size: 0.76rem;">· {{ number_format($src['views']) }} {{ __('ui.traffic_views_short') }}</span>
                                        </span>
                                    </div>
                                    <div style="width: 100%; height: 8px; border-radius: 9999px; background: rgba(148, 163, 184, 0.2); overflow: hidden;">
                                        <div style="width: {{ max(3, $src['pct']) }}%; height: 100%; background: {{ $srcColor }}; border-radius: 9999px;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>

                {{-- Top Pages & Active Campaigns --}}
                <x-filament::section>
                    <x-slot name="heading">{{ __('ui.traffic_pages_and_campaigns') }}</x-slot>

                    @if ($campaigns->isNotEmpty())
                        <div style="margin-bottom: 16px;">
                            <div style="font-size: 0.78rem; font-weight: 800; color: #2563eb; margin-bottom: 8px;">
                                🎯 {{ __('ui.traffic_utm_campaigns_sub') }}
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                @foreach ($campaigns as $camp)
                                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 7px 10px; border-radius: 9px; background: rgba(37, 99, 235, 0.08); font-size: 0.82rem;">
                                        <span style="font-weight: 800;" dir="ltr">{{ $camp->utm_campaign }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ number_format($camp->uniques) }} / {{ number_format($camp->views) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div style="font-size: 0.78rem; font-weight: 800; color: #64748b; margin-bottom: 8px;">
                        📄 {{ __('ui.traffic_top_pages_sub') }}
                    </div>
                    @if ($topPages->isEmpty())
                        <div style="padding: 12px; text-align: center; color: #64748b; font-size: 0.84rem;">
                            {{ __('ui.traffic_no_data_yet') }}
                        </div>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            @foreach ($topPages as $pg)
                                <div style="display: flex; align-items: center; justify-content: space-between; padding: 7px 10px; border-radius: 9px; background: rgba(148, 163, 184, 0.1); font-size: 0.82rem;">
                                    <code style="font-weight: 700;" dir="ltr">{{ $pg->path }}</code>
                                    <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                        {{ number_format($pg->uniques) }} <span style="color:#94a3b8; font-weight:500;">({{ number_format($pg->views) }})</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>

            {{-- Ready-to-Use Facebook Ad Tracking Links --}}
            <x-filament::section>
                <x-slot name="heading">📣 {{ __('ui.traffic_fb_links_heading') }}</x-slot>
                <x-slot name="description">{{ __('ui.traffic_fb_links_desc') }}</x-slot>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px;" x-data="{ copied: '' }">
                    <div style="padding: 12px 14px; border-radius: 12px; background: rgba(37, 99, 235, 0.07); border: 1px solid rgba(37, 99, 235, 0.25);">
                        <div style="font-size: 0.78rem; font-weight: 800; color: #2563eb; margin-bottom: 6px;">
                            {{ __('ui.traffic_fb_landing_link') }}
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <input type="text" readonly value="{{ $fbLandingUrl }}" dir="ltr" class="ts-support-input" style="flex:1; padding:6px 10px; font-size:0.76rem;">
                            <button
                                type="button"
                                @click="navigator.clipboard.writeText('{{ $fbLandingUrl }}'); copied='landing'; setTimeout(() => copied='', 1800)"
                                style="border:none; padding:7px 12px; border-radius:8px; background:#2563eb; color:#ffffff; font-size:0.76rem; font-weight:800; cursor:pointer; white-space:nowrap;"
                                x-text="copied === 'landing' ? '✓ {{ __('ui.copied') }}' : '{{ __('ui.copy') }}'"
                            ></button>
                        </div>
                    </div>

                    <div style="padding: 12px 14px; border-radius: 12px; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3);">
                        <div style="font-size: 0.78rem; font-weight: 800; color: #b45309; margin-bottom: 6px;">
                            {{ __('ui.traffic_fb_register_link') }}
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <input type="text" readonly value="{{ $fbRegisterUrl }}" dir="ltr" class="ts-support-input" style="flex:1; padding:6px 10px; font-size:0.76rem;">
                            <button
                                type="button"
                                @click="navigator.clipboard.writeText('{{ $fbRegisterUrl }}'); copied='register'; setTimeout(() => copied='', 1800)"
                                style="border:none; padding:7px 12px; border-radius:8px; background:#d97706; color:#0f172a; font-size:0.76rem; font-weight:800; cursor:pointer; white-space:nowrap;"
                                x-text="copied === 'register' ? '✓ {{ __('ui.copied') }}' : '{{ __('ui.copy') }}'"
                            ></button>
                        </div>
                    </div>
                </div>
            </x-filament::section>

            {{-- Recent Visits Table --}}
            <x-filament::section>
                <x-slot name="heading">{{ __('ui.traffic_recent_visits_heading') }}</x-slot>

                @if ($recentVisits->isEmpty())
                    <div style="padding: 20px; text-align: center; color: #64748b; font-size: 0.86rem;">
                        {{ __('ui.traffic_no_data_yet') }}
                    </div>
                @else
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.82rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.3); text-align: start;">
                                    <th style="padding: 9px 10px; text-align: start;">{{ __('ui.date') }}</th>
                                    <th style="padding: 9px 10px; text-align: start;">{{ __('ui.traffic_col_page') }}</th>
                                    <th style="padding: 9px 10px; text-align: start;">{{ __('ui.traffic_col_source') }}</th>
                                    <th style="padding: 9px 10px; text-align: start;">{{ __('ui.traffic_col_campaign') }}</th>
                                    <th style="padding: 9px 10px; text-align: start;">{{ __('ui.traffic_col_device') }}</th>
                                    <th style="padding: 9px 10px; text-align: start;">{{ __('ui.language') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentVisits as $visit)
                                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.14);">
                                        <td style="padding: 8px 10px; font-variant-numeric: tabular-nums;">{{ $visit->created_at?->format('d/m H:i') }}</td>
                                        <td style="padding: 8px 10px;"><code dir="ltr">{{ $visit->path }}</code></td>
                                        <td style="padding: 8px 10px; font-weight: 700;">{{ ucfirst($visit->source) }}</td>
                                        <td style="padding: 8px 10px;" dir="ltr">{{ $visit->utm_campaign ?: '—' }}</td>
                                        <td style="padding: 8px 10px;">{{ $visit->device === 'mobile' ? '📱 Mobile' : ($visit->device === 'tablet' ? '📟 Tablet' : '💻 Desktop') }}</td>
                                        <td style="padding: 8px 10px; text-transform: uppercase;">{{ $visit->locale ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
