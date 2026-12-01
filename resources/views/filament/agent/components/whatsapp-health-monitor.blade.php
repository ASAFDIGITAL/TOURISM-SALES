@php
    $user = auth()->user();
    $tenant = $user?->getActiveTenant();
    $shouldMonitor = $tenant
        && $tenant->hasWhatsAppAutomationEnabled()
        && filled($tenant->whatsapp_instance_name)
        && ! request()->is('agent/whats-app-connect*');
@endphp

@if ($shouldMonitor)
    @php
        $initiallyDisconnected = $tenant->whatsapp_status !== 'connected';
        $reconnectUrl = \App\Filament\Agent\Pages\WhatsAppConnect::getUrl(panel: 'agent');
        $healthUrl = route('agent.whatsapp.health');
    @endphp

    <div
        wire:ignore
        x-data="{
            disconnected: @js($initiallyDisconnected),
            popupOpen: false,
            reconnectUrl: @js($reconnectUrl),
            healthUrl: @js($healthUrl),
            tenantId: @js($tenant->id),
            snoozeKey() {
                return 'ts_wa_disconnect_snooze_' + this.tenantId;
            },
            isSnoozed() {
                try {
                    const until = parseInt(sessionStorage.getItem(this.snoozeKey()) || '0', 10);
                    return until > Date.now();
                } catch (e) {
                    return false;
                }
            },
            dismissPopup() {
                this.popupOpen = false;
                try {
                    sessionStorage.setItem(this.snoozeKey(), String(Date.now() + 10 * 60 * 1000));
                } catch (e) {}
            },
            init() {
                if (this.disconnected && !this.isSnoozed()) {
                    this.popupOpen = true;
                }
                fetch(this.healthUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    if (!data) return;
                    if (data.reconnect_url) {
                        this.reconnectUrl = data.reconnect_url;
                    }
                    if (data.disconnected_alert) {
                        this.disconnected = true;
                        if (!this.isSnoozed()) {
                            this.popupOpen = true;
                        }
                    } else if (data.status === 'connected') {
                        this.disconnected = false;
                        this.popupOpen = false;
                    }
                })
                .catch(() => {});
            }
        }"
    >
        {{-- Persistent Inline Top Warning Banner when disconnected --}}
        <div
            x-show="disconnected"
            x-cloak
            style="margin-bottom: 14px; border-radius: 14px; padding: 12px 16px; background: linear-gradient(135deg, rgba(225, 29, 72, 0.12) 0%, rgba(245, 158, 11, 0.1) 100%); border: 1px solid rgba(225, 29, 72, 0.4); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;"
        >
            <div style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                <span style="width: 34px; height: 34px; border-radius: 10px; background: rgba(225, 29, 72, 0.16); color: #e11d48; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.05rem;">
                    ⚠️
                </span>
                <div style="min-width: 0;">
                    <div style="font-size: 0.88rem; font-weight: 800; color: #be123c;" class="dark:text-rose-400">
                        {{ __('ui.wa_disconnected_alert_title') }}
                    </div>
                    <div style="font-size: 0.78rem; color: #475569; margin-top: 2px;" class="dark:text-slate-300">
                        {{ __('ui.wa_disconnected_alert_body') }}
                    </div>
                </div>
            </div>

            <a
                :href="reconnectUrl"
                style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; background: linear-gradient(135deg, #e11d48 0%, #be123c 100%); color: #ffffff; font-size: 0.8rem; font-weight: 800; text-decoration: none; white-space: nowrap; box-shadow: 0 6px 14px -6px rgba(225, 29, 72, 0.55);"
            >
                <span>📲</span>
                <span>{{ __('ui.wa_reconnect_now_btn') }}</span>
            </a>
        </div>

        {{-- High-Visibility Popup Alert Card on Disconnect Detection --}}
        <div
            x-show="popupOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            style="position: fixed; top: 76px; inset-inline-end: 20px; z-index: 65; width: 340px; max-width: calc(100vw - 24px); border-radius: 16px; background: #0f172a; color: #ffffff; border: 1.5px solid #e11d48; box-shadow: 0 22px 48px -12px rgba(2, 6, 23, 0.65); padding: 15px 16px;"
            role="alert"
        >
            <div style="display: flex; align-items: flex-start; gap: 10px;">
                <span style="width: 34px; height: 34px; border-radius: 10px; background: rgba(225, 29, 72, 0.22); color: #fb7185; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.1rem;">
                    ⚠️
                </span>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-size: 0.9rem; font-weight: 800; color: #fda4af; line-height: 1.3;">
                        {{ __('ui.wa_disconnected_alert_title') }}
                    </div>
                    <div style="font-size: 0.78rem; color: #cbd5e1; margin-top: 4px; line-height: 1.45;">
                        {{ __('ui.wa_disconnected_alert_body') }}
                    </div>
                    <div style="margin-top: 11px; display: flex; align-items: center; gap: 8px;">
                        <a
                            :href="reconnectUrl"
                            style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 9px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #0f172a; font-size: 0.78rem; font-weight: 800; text-decoration: none;"
                        >
                            <span>📲</span>
                            <span>{{ __('ui.wa_reconnect_now_btn') }}</span>
                        </a>
                        <button
                            type="button"
                            @click="dismissPopup()"
                            style="border: 1px solid rgba(148, 163, 184, 0.3); background: transparent; color: #cbd5e1; padding: 6px 10px; border-radius: 9px; font-size: 0.75rem; font-weight: 700; cursor: pointer;"
                        >
                            ×
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
