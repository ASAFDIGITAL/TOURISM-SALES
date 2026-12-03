<x-filament-panels::page>
    @php
        $connected = $this->isAdminConnected();
        $phone = $this->getAdminPhone();
        $connectedAt = $this->getAdminConnectedAt();
    @endphp

    <style>
        .awa-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .dark .awa-card {
            background: #1e293b;
            border-color: #334155;
        }
        .awa-hero {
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
        .awa-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 0.82rem;
            font-weight: 700;
        }
        .awa-badge-on {
            background: rgba(16, 185, 129, 0.2);
            color: #34d399;
            border: 1px solid rgba(52, 211, 153, 0.45);
        }
        .awa-badge-off {
            background: rgba(245, 158, 11, 0.18);
            color: #fbbf24;
            border: 1px solid rgba(251, 191, 36, 0.4);
        }
        .awa-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: currentColor;
        }
        .awa-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
        }
        .awa-qr-box {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            padding: 1.25rem;
            background: #ffffff;
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
        }
        .awa-input {
            width: 100%;
            height: 40px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            padding: 0 0.85rem;
            font-size: 0.9rem;
        }
        .dark .awa-input {
            background: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }
        .awa-toggle-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .dark .awa-toggle-row {
            background: #0f172a;
            border-color: #334155;
        }
        @media (max-width: 900px) {
            .awa-grid-2 { grid-template-columns: 1fr; }
        }
    </style>

    <div class="space-y-6" @if($isScanning) wire:poll.4s="pollConnectionStatus" @endif>
        {{-- HERO --}}
        <div class="awa-hero">
            <div>
                <div style="margin-bottom: 10px;">
                    @if ($connected)
                        <span class="awa-badge awa-badge-on">
                            <span class="awa-dot"></span>
                            {{ __('ui.wa_status_connected') }}
                        </span>
                    @else
                        <span class="awa-badge awa-badge-off">
                            <span class="awa-dot"></span>
                            {{ $isScanning ? __('ui.wa_status_waiting_scan') : __('ui.wa_status_disconnected') }}
                        </span>
                    @endif
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0 0 4px 0;">
                    TOURISM-SALES — {{ __('ui.admin_wa_master_label') }}
                </h2>
                @if ($connected)
                    <p style="color: #cbd5e1; font-size: 0.88rem; margin: 0;">
                        {{ __('ui.wa_connected_as', ['phone' => $phone ?: '-']) }}
                        @if ($connectedAt)
                            &bull; <span dir="ltr">{{ $connectedAt }}</span>
                        @endif
                    </p>
                @else
                    <p style="color: #cbd5e1; font-size: 0.88rem; margin: 0;">
                        {{ __('ui.admin_wa_connect_hint') }}
                    </p>
                @endif
            </div>

            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                @if ($connected)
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

        <div class="awa-grid-2">
            {{-- LEFT: QR / TEST --}}
            @if (! $connected)
                <div class="awa-card" style="text-align: center;">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">
                        {{ __('ui.wa_scan_qr_heading') }}
                    </h3>
                    @if ($qrBase64)
                        <div class="awa-qr-box">
                            <img src="{{ $qrBase64 }}" alt="Admin WhatsApp QR Code" style="width: 230px; height: 230px; display: block;" />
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
                        <div class="mt-4 text-sm font-semibold text-rose-600">{{ $errorMessage }}</div>
                    @endif
                </div>
            @else
                <div class="awa-card">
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
                            <input type="tel" wire:model="testPhone" dir="ltr" class="awa-input" placeholder="050-1234567" />
                        </div>
                        <x-filament::button wire:click="sendTestMessage" wire:loading.attr="disabled" color="primary" icon="heroicon-o-paper-airplane">
                            {{ __('ui.wa_send_test_btn') }}
                        </x-filament::button>
                    </div>
                </div>
            @endif

            {{-- RIGHT: AUTOMATED ALERTS TO AGENCIES --}}
            <div class="awa-card">
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-1">
                    ⚡ {{ __('ui.admin_wa_automations_title') }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                    {{ __('ui.admin_wa_automations_desc') }}
                </p>

                <div class="space-y-3">
                    <label class="awa-toggle-row cursor-pointer">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">
                                🎉 {{ __('ui.admin_auto_welcome_signup_title') }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('ui.admin_auto_welcome_signup_desc') }}
                            </div>
                        </div>
                        <input type="checkbox" wire:model="autoWelcomeSignup" class="h-5 w-5 rounded border-slate-300 text-amber-500 focus:ring-amber-500" />
                    </label>

                    <label class="awa-toggle-row cursor-pointer">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">
                                ⏰ {{ __('ui.admin_auto_inactive_24h_title') }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('ui.admin_auto_inactive_24h_desc') }}
                            </div>
                        </div>
                        <input type="checkbox" wire:model="autoInactive24h" class="h-5 w-5 rounded border-slate-300 text-amber-500 focus:ring-amber-500" />
                    </label>

                    <div class="awa-toggle-row" style="flex-direction: column; align-items: stretch; gap: 10px;">
                        <label class="flex items-center justify-between gap-3 cursor-pointer">
                            <div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white">
                                    🔔 {{ __('ui.admin_auto_owner_signup_title') }}
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    {{ __('ui.admin_auto_owner_signup_desc') }}
                                </div>
                            </div>
                            <input type="checkbox" wire:model="autoNotifyOwnerSignup" class="h-5 w-5 rounded border-slate-300 text-amber-500 focus:ring-amber-500" />
                        </label>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                {{ __('ui.admin_owner_alert_phone_label') }}
                            </label>
                            <input type="tel" wire:model="ownerAlertPhone" dir="ltr" class="awa-input" placeholder="0502311554" />
                        </div>
                    </div>

                    <label class="awa-toggle-row cursor-pointer">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">
                                💳 {{ __('ui.admin_auto_payment_failed_title') }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('ui.admin_auto_payment_failed_desc') }}
                            </div>
                        </div>
                        <input type="checkbox" wire:model="autoPaymentFailed" class="h-5 w-5 rounded border-slate-300 text-amber-500 focus:ring-amber-500" />
                    </label>

                    <label class="awa-toggle-row cursor-pointer">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">
                                📊 {{ __('ui.admin_auto_quota_reached_title') }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('ui.admin_auto_quota_reached_desc') }}
                            </div>
                        </div>
                        <input type="checkbox" wire:model="autoQuotaReached" class="h-5 w-5 rounded border-slate-300 text-amber-500 focus:ring-amber-500" />
                    </label>

                    <label class="awa-toggle-row cursor-pointer">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">
                                🔄 {{ __('ui.admin_auto_sub_cancelled_title') }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('ui.admin_auto_sub_cancelled_desc') }}
                            </div>
                        </div>
                        <input type="checkbox" wire:model="autoSubscriptionCancelled" class="h-5 w-5 rounded border-slate-300 text-amber-500 focus:ring-amber-500" />
                    </label>

                    <div class="pt-2">
                        <x-filament::button wire:click="saveAutomationSettings" color="primary" icon="heroicon-o-check">
                            {{ __('ui.save_changes') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>

        {{-- PENDING WELCOME WHATSAPP LIST (Manual Send for Anyone Who Didn't Receive It Yet) --}}
        @php
            $pendingTenants = $this->getPendingWelcomeTenants();
            $automationSvc = app(\App\Services\AdminTenantAutomationService::class);
        @endphp
        <div class="awa-card">
            <div class="flex items-center justify-between flex-wrap gap-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        🎁 {{ __('ui.welcome_wa_pending_title') }}
                        @if ($pendingTenants->count() > 0)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-amber-500/20 text-amber-600 dark:text-amber-400 ms-2">
                                {{ $pendingTenants->count() }}
                            </span>
                        @endif
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ __('ui.welcome_wa_pending_desc') }}
                    </p>
                </div>

                @if ($connected && $pendingTenants->count() > 0)
                    <x-filament::button
                        wire:click="sendWelcomeToAllPending"
                        wire:loading.attr="disabled"
                        color="success"
                        icon="heroicon-o-paper-airplane"
                    >
                        {{ __('ui.welcome_wa_send_all_pending', ['count' => $pendingTenants->count()]) }}
                    </x-filament::button>
                @endif
            </div>

            @if ($pendingTenants->isEmpty())
                <div class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 py-3">
                    ✅ {{ __('ui.welcome_wa_all_sent_empty') }}
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($pendingTenants as $pt)
                        @php
                            $ptLang = in_array($pt->language, ['he', 'ar', 'en'], true) ? $pt->language : 'he';
                            $langBadge = match ($ptLang) {
                                'ar' => 'عربي',
                                'en' => 'EN',
                                default => 'עברית',
                            };
                            $ptPhone = $automationSvc->resolveAgencyPhone($pt);
                        @endphp
                        <div class="awa-toggle-row">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-bold text-slate-900 dark:text-white">{{ $pt->name }}</span>
                                    @if (filled($pt->owner_name) && $pt->owner_name !== $pt->name)
                                        <span class="text-xs text-slate-500 dark:text-slate-400">({{ $pt->owner_name }})</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                                        {{ $langBadge }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" dir="ltr">
                                    📞 {{ $ptPhone }} · 📅 {{ $pt->created_at?->format('d/m/Y') }}
                                </div>
                            </div>
                            <x-filament::button
                                wire:click="sendWelcomeToTenant({{ $pt->id }})"
                                wire:loading.attr="disabled"
                                :disabled="! $connected"
                                size="sm"
                                color="primary"
                                icon="heroicon-o-paper-airplane"
                            >
                                {{ __('ui.send_welcome_wa_btn') }}
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
