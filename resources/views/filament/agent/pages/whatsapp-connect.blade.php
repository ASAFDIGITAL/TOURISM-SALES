<x-filament-panels::page>
    @php
        $tenant = $this->getTenant();
        $enabled = $tenant?->hasWhatsAppAutomationEnabled() ?? false;
        $connected = $tenant?->isWhatsAppConnected() ?? false;
        $limit = $tenant?->getMonthlyWhatsAppCampaignLimit();
        $used = $tenant?->getMonthlyWhatsAppCampaignSentCount() ?? 0;
        $pct = ($limit !== null && $limit > 0) ? min(100, (int) round(($used / $limit) * 100)) : 0;
    @endphp

    <style>
        .wa-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .dark .wa-card {
            background: #1e293b;
            border-color: #334155;
        }
        .wa-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border-radius: 16px;
            padding: 1.65rem 1.75rem;
            color: #ffffff;
            border-bottom: 4px solid #f59e0b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            flex-wrap: wrap;
        }
        .wa-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 0.82rem;
            font-weight: 700;
        }
        .wa-badge-on {
            background: rgba(16, 185, 129, 0.2);
            color: #34d399;
            border: 1px solid rgba(52, 211, 153, 0.45);
        }
        .wa-badge-off {
            background: rgba(245, 158, 11, 0.18);
            color: #fbbf24;
            border: 1px solid rgba(251, 191, 36, 0.4);
        }
        .wa-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: currentColor;
        }
        .wa-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
        }
        .wa-qr-box {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            padding: 1.25rem;
            background: #ffffff;
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
        }
        .wa-steps {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 0.75rem;
        }
        .wa-step {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            font-size: 0.9rem;
            color: #334155;
        }
        .dark .wa-step {
            color: #cbd5e1;
        }
        .wa-step-num {
            width: 26px;
            height: 26px;
            flex-shrink: 0;
            border-radius: 9999px;
            background: #f59e0b;
            color: #0f172a;
            font-weight: 800;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .wa-input {
            width: 100%;
            height: 40px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            padding: 0 0.85rem;
            font-size: 0.9rem;
        }
        .dark .wa-input {
            background: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }
        .wa-bar-track {
            width: 100%;
            height: 8px;
            border-radius: 9999px;
            background: #e2e8f0;
            overflow: hidden;
            margin-top: 8px;
        }
        .dark .wa-bar-track {
            background: #334155;
        }
        .wa-bar-fill {
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, #f59e0b, #10b981);
        }
        @media (max-width: 900px) {
            .wa-grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="space-y-6" @if($isScanning) wire:poll.4s="pollConnectionStatus" @endif>
        @if (! $enabled)
            {{-- UPGRADE PAYWALL CARD FOR START PLAN --}}
            <div class="wa-hero">
                <div>
                    <div style="color: #fbbf24; font-size: 0.8rem; font-weight: 700; margin-bottom: 6px;">
                        {{ __('ui.wa_pro_feature_badge') }}
                    </div>
                    <h2 style="font-size: 1.45rem; font-weight: 800; margin: 0 0 8px 0;">
                        {{ __('ui.wa_upgrade_heading') }}
                    </h2>
                    <p style="color: #cbd5e1; font-size: 0.92rem; margin: 0; max-width: 620px; line-height: 1.6;">
                        {{ __('ui.wa_upgrade_desc') }}
                    </p>
                </div>
                <div>
                    <x-filament::button wire:click="requestUpgrade" color="primary" size="lg" icon="heroicon-o-sparkles">
                        {{ __('ui.wa_upgrade_cta') }}
                    </x-filament::button>
                </div>
            </div>

            <div class="wa-grid-2">
                <div class="wa-card">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">
                        ⚡ {{ __('ui.wa_benefit_direct_title') }}
                    </h3>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        {{ __('ui.wa_benefit_direct_desc') }}
                    </p>
                </div>
                <div class="wa-card">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">
                        📣 {{ __('ui.wa_benefit_campaigns_title') }}
                    </h3>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        {{ __('ui.wa_benefit_campaigns_desc') }}
                    </p>
                </div>
            </div>
        @else
            {{-- HERO STATUS BANNER --}}
            <div class="wa-hero">
                <div>
                    <div style="margin-bottom: 10px;">
                        @if ($connected)
                            <span class="wa-badge wa-badge-on">
                                <span class="wa-dot"></span>
                                {{ __('ui.wa_status_connected') }}
                            </span>
                        @else
                            <span class="wa-badge wa-badge-off">
                                <span class="wa-dot"></span>
                                {{ $isScanning ? __('ui.wa_status_waiting_scan') : __('ui.wa_status_disconnected') }}
                            </span>
                        @endif
                    </div>
                    <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0 0 4px 0;">
                        {{ $tenant->name }}
                    </h2>
                    @if ($connected)
                        <p style="color: #cbd5e1; font-size: 0.88rem; margin: 0;">
                            {{ __('ui.wa_connected_as', ['phone' => $tenant->whatsapp_phone ?: '-']) }}
                            @if ($tenant->whatsapp_connected_at)
                                &bull; <span dir="ltr">{{ $tenant->whatsapp_connected_at->format('d/m/Y H:i') }}</span>
                            @endif
                        </p>
                    @else
                        <p style="color: #cbd5e1; font-size: 0.88rem; margin: 0;">
                            {{ __('ui.wa_connect_ready_hint') }}
                        </p>
                    @endif
                </div>

                <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                    @if ($connected)
                        <x-filament::button
                            tag="a"
                            :href="\App\Filament\Agent\Resources\WhatsAppCampaignResource::getUrl('create')"
                            color="primary"
                            icon="heroicon-o-megaphone"
                        >
                            {{ __('ui.wa_new_campaign_btn') }}
                        </x-filament::button>
                        <x-filament::button wire:click="refreshConnection" color="gray" icon="heroicon-o-arrow-path">
                            {{ __('ui.wa_refresh_status') }}
                        </x-filament::button>
                        <x-filament::button
                            wire:click="disconnect"
                            wire:confirm="{{ __('ui.wa_disconnect_confirm') }}"
                            color="danger"
                            icon="heroicon-o-power"
                        >
                            {{ __('ui.wa_disconnect_btn') }}
                        </x-filament::button>
                    @else
                        <x-filament::button wire:click="startConnect" wire:loading.attr="disabled" color="primary" size="lg" icon="heroicon-o-qr-code">
                            <span wire:loading.remove wire:target="startConnect">{{ $qrBase64 ? __('ui.wa_refresh_qr_btn') : __('ui.wa_show_qr_btn') }}</span>
                            <span wire:loading wire:target="startConnect">{{ __('ui.wa_generating_qr') }}</span>
                        </x-filament::button>
                    @endif
                </div>
            </div>

            {{-- MONTHLY QUOTA CARD --}}
            <div class="wa-card">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                    <div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ __('ui.wa_campaign_quota_card_title') }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ __('ui.wa_campaign_quota_card_desc') }} &bull; <strong class="text-amber-600 dark:text-amber-400">{{ __('ui.wa_addon_500_price_note') }}</strong>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <div class="text-lg font-extrabold text-slate-900 dark:text-white" style="font-variant-numeric: tabular-nums;">
                            @if ($limit === null)
                                {{ number_format($used) }} / ∞ <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">({{ __('ui.delivery_unlimited_short') }})</span>
                            @else
                                {{ number_format($used) }} / {{ number_format($limit) }}
                            @endif
                        </div>
                        @if (app(\App\Services\PayPlusService::class)->isConfigured() && (auth()->user()?->isAgencyOwner() || auth()->user()?->isSuperAdmin()))
                            <form method="POST" action="{{ route('payplus.addon') }}" style="margin: 0;">
                                @csrf
                                <input type="hidden" name="packs" value="1">
                                <button
                                    type="submit"
                                    style="display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 8px; border: none; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #0f172a; font-size: 0.76rem; font-weight: 800; cursor: pointer;"
                                >
                                    💳 {{ __('ui.wa_buy_extra_quota_btn') }}
                                </button>
                            </form>
                        @else
                            <x-filament::button wire:click="requestExtraWhatsAppQuotaTicket" wire:loading.attr="disabled" color="gray" size="xs" icon="heroicon-o-ticket">
                                {{ __('ui.wa_buy_extra_quota_btn') }}
                            </x-filament::button>
                        @endif
                    </div>
                </div>
                @if ($limit !== null && $limit > 0)
                    <div class="wa-bar-track">
                        <div class="wa-bar-fill" style="width: {{ $pct }}%;"></div>
                    </div>
                @endif
            </div>

            <div class="wa-grid-2">
                @if (! $connected)
                    {{-- QR CODE AREA --}}
                    <div class="wa-card" style="text-align: center;">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">
                            {{ __('ui.wa_scan_qr_heading') }}
                        </h3>

                        @if ($qrBase64)
                            <div class="wa-qr-box">
                                <img src="{{ $qrBase64 }}" alt="WhatsApp QR Code" style="width: 240px; height: 240px; display: block;" />
                                <div class="text-xs font-semibold text-amber-600 mt-3">
                                    {{ __('ui.wa_waiting_auto_detect') }}
                                </div>
                            </div>
                        @else
                            <div class="py-10 text-slate-500 dark:text-slate-400 text-sm">
                                {{ __('ui.wa_click_button_for_qr') }}
                            </div>
                        @endif

                        @if ($errorMessage)
                            <div class="mt-4 text-sm font-semibold text-rose-600">
                                {{ $errorMessage }}
                            </div>
                        @endif
                    </div>

                    {{-- 3 SIMPLE STEPS GUIDE --}}
                    <div class="wa-card">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">
                            {{ __('ui.wa_how_to_connect_title') }}
                        </h3>
                        <ul class="wa-steps">
                            <li class="wa-step">
                                <span class="wa-step-num">1</span>
                                <span>{{ __('ui.wa_step_1') }}</span>
                            </li>
                            <li class="wa-step">
                                <span class="wa-step-num">2</span>
                                <span>{{ __('ui.wa_step_2') }}</span>
                            </li>
                            <li class="wa-step">
                                <span class="wa-step-num">3</span>
                                <span>{{ __('ui.wa_step_3') }}</span>
                            </li>
                        </ul>
                    </div>
                @else
                    {{-- TEST MESSAGE CARD --}}
                    <div class="wa-card">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">
                            {{ __('ui.wa_test_card_title') }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                            {{ __('ui.wa_test_card_desc') }}
                        </p>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                    {{ __('ui.phone') }}
                                </label>
                                <input type="tel" wire:model="testPhone" dir="ltr" class="wa-input" placeholder="050-1234567" />
                            </div>
                            <x-filament::button wire:click="sendTestMessage" wire:loading.attr="disabled" color="primary" icon="heroicon-o-paper-airplane">
                                {{ __('ui.wa_send_test_btn') }}
                            </x-filament::button>
                        </div>
                    </div>

                    {{-- QUICK FEATURES OVERVIEW --}}
                    <div class="wa-card">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white mb-3">
                            {{ __('ui.wa_active_capabilities_title') }}
                        </h3>
                        <ul class="wa-steps">
                            <li class="wa-step">
                                <span class="wa-step-num">✓</span>
                                <span>{{ __('ui.wa_cap_1') }}</span>
                            </li>
                            <li class="wa-step">
                                <span class="wa-step-num">✓</span>
                                <span>{{ __('ui.wa_cap_2') }}</span>
                            </li>
                            <li class="wa-step">
                                <span class="wa-step-num">✓</span>
                                <span>{{ __('ui.wa_cap_3') }}</span>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
