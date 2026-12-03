<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 20px;">
        {{-- Current Subscription Status Card --}}
        <x-filament::section>
            <x-slot name="heading">{{ __('ui.current_subscription_status') }}</x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px;">
                <div style="padding: 14px; border-radius: 12px; background: rgba(15, 23, 42, 0.04); border: 1px solid rgba(148, 163, 184, 0.25);">
                    <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">{{ __('ui.plan') }}</div>
                    <div style="font-size: 1.05rem; font-weight: 800; margin-top: 4px;">
                        {{ $tenant?->plan?->getLocalizedName() ?? __('ui.default_plan_name') }}
                    </div>
                </div>

                <div style="padding: 14px; border-radius: 12px; background: rgba(15, 23, 42, 0.04); border: 1px solid rgba(148, 163, 184, 0.25);">
                    <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">{{ __('ui.team_seats') }}</div>
                    <div style="font-size: 1.05rem; font-weight: 800; margin-top: 4px;">
                        {{ $tenant?->getActiveUsersCount() ?? 1 }} / {{ $tenant?->getMaxUsers() ?? 1 }}
                    </div>
                </div>

                @php
                    $pkgUsed = $tenant ? $tenant->getMonthlyPackageCreatedCount() : 0;
                    $pkgLimit = $tenant ? $tenant->getMonthlyPackageLimit() : 1;
                @endphp
                <div style="padding: 14px; border-radius: 12px; background: rgba(15, 23, 42, 0.04); border: 1px solid rgba(148, 163, 184, 0.25);">
                    <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">{{ __('ui.travel_packages') }}</div>
                    <div style="font-size: 1.05rem; font-weight: 800; margin-top: 4px; color: {{ ($pkgLimit !== null && $pkgUsed >= $pkgLimit) ? '#d97706' : 'inherit' }};">
                        @if ($pkgLimit === null)
                            ∞ ({{ $pkgUsed }})
                        @else
                            {{ $pkgUsed }} / {{ $pkgLimit }}
                        @endif
                    </div>
                </div>

                <div style="padding: 14px; border-radius: 12px; background: rgba(15, 23, 42, 0.04); border: 1px solid rgba(148, 163, 184, 0.25);">
                    <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">{{ __('ui.payplus_standing_order') }}</div>
                    @php
                        $ppStatus = $tenant?->payplus_status;
                        $statusColor = match (true) {
                            $tenant?->hasActivePayPlusStandingOrder() => '#10b981',
                            $ppStatus === 'past_due' || $ppStatus === 'cancelled' => '#ef4444',
                            default => '#d97706',
                        };
                    @endphp
                    <div style="font-size: 0.95rem; font-weight: 800; margin-top: 4px; color: {{ $statusColor }};">
                        @if ($tenant?->hasActivePayPlusStandingOrder())
                            ✓ {{ __('ui.payplus_active_standing_order') }}
                            @if ($tenant->payplus_card_last4)
                                (•••• {{ $tenant->payplus_card_last4 }})
                            @endif
                        @elseif ($ppStatus === 'cancel_requested')
                            ⏳ {{ __('ui.payplus_status_cancel_requested') }}
                        @elseif ($ppStatus === 'cancelled')
                            ✕ {{ __('ui.payplus_status_cancelled') }}
                        @elseif ($ppStatus === 'past_due')
                            ⚠ {{ __('ui.payplus_status_past_due') }}
                        @elseif ($tenant?->isLifetime())
                            ∞ {{ __('ui.subscription_lifetime_short') }}
                        @elseif ($tenant?->isOnTrial())
                            ★ {{ __('ui.trial_days_left_short', ['days' => $tenant->getTrialDaysLeft()]) }}
                        @else
                            {{ __('ui.payplus_not_active_yet') }}
                        @endif
                    </div>
                </div>

                <div style="padding: 14px; border-radius: 12px; background: rgba(15, 23, 42, 0.04); border: 1px solid rgba(148, 163, 184, 0.25);">
                    <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">{{ __('ui.expires_at') }}</div>
                    <div style="font-size: 1.05rem; font-weight: 800; margin-top: 4px;">
                        {{ $tenant?->isLifetime() ? '∞' : ($tenant?->expires_at ? \Carbon\Carbon::parse($tenant->expires_at)->format('d/m/Y') : '-') }}
                    </div>
                </div>
            </div>

            @php
                $canShowManageBar = $tenant && ! $tenant->isLifetime() && (
                    $tenant->hasActivePayPlusStandingOrder()
                    || in_array($tenant->payplus_status, ['past_due', 'cancel_requested', 'cancelled'], true)
                    || (! $tenant->isOnTrial() && $tenant->expires_at)
                );
                $canUpdateCard = $tenant && ! $tenant->isLifetime() && (
                    $tenant->hasActivePayPlusStandingOrder()
                    || $tenant->payplus_status === 'past_due'
                    || ! $tenant->isOnTrial()
                );
                $canRequestStop = $tenant && ! $tenant->isLifetime()
                    && ! in_array($tenant->payplus_status, ['cancelled', 'cancel_requested'], true)
                    && ($tenant->hasActivePayPlusStandingOrder() || ! $tenant->isOnTrial());
            @endphp

            @if ($canShowManageBar)
                <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid rgba(148, 163, 184, 0.22); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <div style="font-size: 0.82rem; color: #64748b; font-weight: 600;">
                        @if ($tenant->payplus_status === 'cancel_requested')
                            <span style="color: #d97706; font-weight: 700;">⏳ {{ __('ui.sub_cancel_requested_banner') }}</span>
                        @elseif ($tenant->payplus_status === 'cancelled')
                            <span style="color: #64748b; font-weight: 700;">
                                ✓ {{ __('ui.sub_cancelled_banner', ['date' => $tenant->expires_at ? \Carbon\Carbon::parse($tenant->expires_at)->format('d/m/Y') : '-']) }}
                            </span>
                        @else
                            {{ __('ui.manage_subscription_hint') }}
                        @endif
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        @if ($canUpdateCard)
                            <form method="POST" action="{{ route('payplus.update-card') }}" style="margin: 0;">
                                @csrf
                                <button
                                    type="submit"
                                    style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; border: 1px solid rgba(245, 158, 11, 0.45); background: rgba(245, 158, 11, 0.12); color: #b45309; font-size: 0.82rem; font-weight: 800; cursor: pointer;"
                                >
                                    💳 {{ __('ui.update_payment_method_btn') }}
                                </button>
                            </form>
                        @endif

                        @if ($canRequestStop)
                            @if ($cancelLockedFirstMonth)
                                <span
                                    style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; border: 1px solid rgba(148, 163, 184, 0.35); background: rgba(148, 163, 184, 0.12); color: #64748b; font-size: 0.78rem; font-weight: 700;"
                                    title="{{ __('ui.cancel_locked_first_month_body', ['date' => $cancelUnlockDate ?? '-']) }}"
                                >
                                    🔒 {{ __('ui.cancel_locked_until_short', ['date' => $cancelUnlockDate ?? '-']) }}
                                </span>
                            @else
                                <button
                                    type="button"
                                    wire:click="openCancelModal"
                                    style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; border: 1px solid rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.09); color: #dc2626; font-size: 0.82rem; font-weight: 800; cursor: pointer;"
                                >
                                    ⏸ {{ __('ui.stop_or_cancel_subscription_btn') }}
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
                @if ($canRequestStop && $cancelLockedFirstMonth)
                    <div style="margin-top: 10px; padding: 9px 12px; border-radius: 10px; background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); color: #b91c1c; font-size: 0.78rem; font-weight: 700;">
                        🔒 {{ __('ui.cancel_locked_first_month_body', ['date' => $cancelUnlockDate ?? '-']) }}
                    </div>
                @endif
            @endif
        </x-filament::section>

        {{-- Choose Plan & Activate Subscription --}}
        <x-filament::section>
            <x-slot name="heading">{{ __('ui.payplus_activate_standing_order_heading') }}</x-slot>
            <x-slot name="description">
                {{ __('ui.payplus_activate_standing_order_desc', ['vat' => $vatRate]) }}
            </x-slot>

            <div style="margin-bottom: 14px; padding: 10px 14px; border-radius: 11px; background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.28); color: #991b1b; font-size: 0.8rem; font-weight: 700; line-height: 1.5;">
                ⚠️ {{ __('ui.billing_non_refundable_notice') }}
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" style="color: #991b1b; text-decoration: underline; margin-inline-start: 6px;">{{ __('ui.terms_of_service') }}</a>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 18px;">
                <div style="display: inline-flex; gap: 6px; padding: 4px; border-radius: 11px; background: rgba(148, 163, 184, 0.2);">
                    <button
                        type="button"
                        wire:click="setCycle('monthly')"
                        style="border: none; padding: 7px 14px; border-radius: 8px; font-weight: 700; font-size: 0.82rem; cursor: pointer; {{ $cycle === 'monthly' ? 'background:#0f172a; color:#ffffff;' : 'background:transparent; color:inherit;' }}"
                    >
                        {{ __('ui.billing_monthly') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setCycle('yearly')"
                        style="border: none; padding: 7px 14px; border-radius: 8px; font-weight: 700; font-size: 0.82rem; cursor: pointer; {{ $cycle === 'yearly' ? 'background:#0f172a; color:#fbbf24;' : 'background:transparent; color:inherit;' }}"
                    >
                        {{ __('ui.billing_yearly') }} ({{ __('ui.save_12_percent') }})
                    </button>
                </div>

                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                    <form wire:submit.prevent="applyCoupon" style="display: flex; align-items: center; gap: 6px;">
                        <input
                            type="text"
                            wire:model="couponCodeInput"
                            placeholder="{{ __('ui.coupon_code_placeholder') }}"
                            class="ts-support-input"
                            style="width: 155px; padding: 6px 10px; text-transform: uppercase; font-weight: 700;"
                        >
                        <button
                            type="submit"
                            style="border: none; padding: 7px 12px; border-radius: 9px; background: #0f172a; color: #fbbf24; font-size: 0.8rem; font-weight: 700; cursor: pointer;"
                        >
                            {{ __('ui.apply_coupon_btn') }}
                        </button>
                        @if ($activeCoupon)
                            <button
                                type="button"
                                wire:click="removeCoupon"
                                style="border: none; padding: 6px 8px; border-radius: 8px; background: rgba(239, 68, 68, 0.14); color: #ef4444; font-size: 0.78rem; font-weight: 700; cursor: pointer;"
                            >
                                ✕
                            </button>
                        @endif
                    </form>

                    <div style="display: flex; align-items: center; gap: 8px;">
                        <label style="font-size: 0.82rem; font-weight: 700;">{{ __('ui.extra_seats_label') }}:</label>
                        <input
                            type="number"
                            min="0"
                            max="50"
                            wire:model.live="extraSeats"
                            class="ts-support-input"
                            style="width: 82px; padding: 6px 10px; text-align: center;"
                        >
                    </div>
                </div>
            </div>

            @if ($activeCoupon)
                <div style="margin-bottom: 16px; padding: 10px 14px; border-radius: 11px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); color: #059669; font-size: 0.85rem; font-weight: 700;">
                    🎟️ {{ __('ui.coupon_applied_banner', ['code' => $activeCoupon->code, 'discount' => $activeCoupon->getFormattedValue()]) }}
                </div>
            @elseif ($couponError)
                <div style="margin-bottom: 16px; padding: 10px 14px; border-radius: 11px; background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.35); color: #dc2626; font-size: 0.85rem; font-weight: 700;">
                    ⚠ {{ $couponError }}
                </div>
            @endif

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px;">
                @foreach ($planSummaries as $item)
                    @php
                        $plan = $item['plan'];
                        $totals = $item['totals'];
                        $sym = $plan->getCurrencySymbol();
                        $isCurrent = $tenant?->plan_id === $plan->id;
                    @endphp
                    <div style="border-radius: 16px; padding: 20px; border: {{ $plan->is_featured ? '2px solid #f59e0b' : '1px solid rgba(148, 163, 184, 0.3)' }}; display: flex; flex-direction: column; justify-content: space-between; gap: 14px;">
                        <div>
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                <strong style="font-size: 1.05rem;">{{ $plan->getLocalizedName() }}</strong>
                                @if ($isCurrent)
                                    <span class="ts-support-badge ts-badge-closed">{{ __('ui.current_plan_badge') }}</span>
                                @elseif ($plan->is_featured)
                                    <span class="ts-support-badge ts-badge-waiting_agent">{{ __('ui.most_popular') }}</span>
                                @endif
                            </div>

                            <div style="margin-top: 10px;">
                                @if (! empty($totals['coupon_applied']) && $totals['discount'] > 0)
                                    <span style="font-size: 0.98rem; color: #94a3b8; text-decoration: line-through; margin-inline-end: 6px;">
                                        {{ $sym }}{{ number_format($totals['original_subtotal'], 0) }}
                                    </span>
                                @endif
                                <span style="font-size: 1.7rem; font-weight: 800;">{{ $sym }}{{ number_format($totals['subtotal'], 0) }}</span>
                                <span style="font-size: 0.8rem; color: #64748b;">
                                    / {{ $cycle === 'yearly' ? __('ui.year_short') : __('ui.month_short') }} {{ __('ui.plus_vat') }}
                                </span>
                            </div>
                            <div style="font-size: 0.78rem; color: #10b981; font-weight: 700; margin-top: 2px;">
                                {{ __('ui.total_including_vat', ['total' => $sym . number_format($totals['total'], 2), 'vat' => $totals['vat_rate']]) }}
                            </div>

                            <div style="margin-top: 10px; font-size: 0.82rem; color: #64748b; display: flex; flex-direction: column; gap: 4px;">
                                <div>• {{ __('ui.plan_feat_users', ['count' => $plan->included_users + $extraSeats]) }}</div>
                                <div style="color:#0284c7; font-weight:700;">• {{ __('ui.plan_feat_leads_webhook') }}</div>
                                @if ($plan->monthly_email_limit !== null)
                                    <div>• {{ __('ui.plan_feat_monthly_emails', ['count' => $plan->monthly_email_limit]) }}</div>
                                @endif
                                @if ($plan->monthly_sms_limit !== null)
                                    <div>• {{ __('ui.plan_feat_monthly_sms', ['count' => $plan->monthly_sms_limit]) }}</div>
                                @endif
                                <div>
                                    •
                                    @if ($plan->monthly_package_limit === null)
                                        {{ __('ui.plan_feat_packages_unlimited') }}
                                    @elseif ((int) $plan->monthly_package_limit === 1)
                                        {{ __('ui.plan_feat_packages_single') }}
                                    @else
                                        {{ __('ui.plan_feat_packages_limited', ['count' => $plan->monthly_package_limit]) }}
                                    @endif
                                </div>
                                <div style="{{ $plan->whatsapp_automation_enabled ? 'color:#059669; font-weight:700;' : 'opacity:0.65;' }}">
                                    •
                                    @if ($plan->whatsapp_automation_enabled)
                                        @if ($plan->monthly_whatsapp_campaign_limit !== null)
                                            {{ __('ui.plan_feat_wa_campaigns_limited', ['count' => number_format((int) $plan->monthly_whatsapp_campaign_limit)]) }}
                                        @else
                                            {{ __('ui.plan_feat_wa_campaigns_unlimited') }}
                                        @endif
                                    @else
                                        {{ __('ui.plan_feat_wa_campaigns_no') }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        @php
                            $hasDiscount = ! empty($totals['coupon_applied']) && $totals['discount'] > 0;
                            $couponUpayUrl = ($hasDiscount && $activeCoupon?->upay_override_url) ? trim($activeCoupon->upay_override_url) : null;
                            $upayUrl = $couponUpayUrl ?: ($hasDiscount ? null : $plan->getUpayUrl($cycle));
                        @endphp

                        @if ($payPlusConfigured)
                            <form method="POST" action="{{ route('payplus.checkout') }}">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <input type="hidden" name="cycle" value="{{ $cycle }}">
                                <input type="hidden" name="extra_seats" value="{{ $extraSeats }}">
                                @if ($hasDiscount && $activeCoupon)
                                    <input type="hidden" name="coupon_code" value="{{ $activeCoupon->code }}">
                                @endif
                                <x-filament::button type="submit" color="primary" icon="heroicon-o-credit-card" style="width: 100%;">
                                    {{ __('ui.payplus_start_standing_order_btn') }}
                                </x-filament::button>
                            </form>
                        @elseif ($upayUrl && (int) $extraSeats === 0)
                            <a
                                href="{{ $upayUrl }}"
                                target="_blank"
                                rel="noopener"
                                style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 14px; border-radius: 10px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #0f172a; font-size: 0.86rem; font-weight: 800; text-decoration: none; box-shadow: 0 6px 16px -6px rgba(245, 158, 11, 0.55);"
                            >
                                💳 {{ __('ui.payplus_start_standing_order_btn') }}
                            </a>
                        @else
                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <a
                                    href="https://api.whatsapp.com/send?phone=972502311554&text={{ rawurlencode('שלום, אני מעוניין להפעיל מנוי עבור ' . ($tenant?->name ?? '') . ' בחבילת ' . $plan->getLocalizedName('he') . ($extraSeats > 0 ? ' + ' . $extraSeats . ' עובדים נוספים' : '') . ($hasDiscount && $activeCoupon ? ' עם קוד קופון ' . $activeCoupon->code . ' (סה"כ אחרי הנחה כולל מע"מ: ' . $sym . number_format($totals['total'], 2) . ')' : '')) }}"
                                    target="_blank"
                                    rel="noopener"
                                    style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 9px 14px; border-radius: 10px; background: #0f172a; color: #fbbf24; font-size: 0.84rem; font-weight: 700; text-decoration: none;"
                                >
                                    {{ __('ui.payplus_arrange_via_whatsapp') }}
                                </a>
                                @if ($upayUrl && (int) $extraSeats > 0)
                                    <button
                                        type="button"
                                        wire:click="$set('extraSeats', 0)"
                                        style="background: none; border: none; padding: 2px; font-size: 0.74rem; color: #d97706; font-weight: 700; cursor: pointer; text-decoration: underline;"
                                    >
                                        {{ __('ui.reset_extra_seats_for_card_payment') }}
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div style="margin-top: 16px; padding: 14px 18px; border-radius: 14px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div>
                    <div style="font-size: 0.9rem; font-weight: 800; color: #b45309;">
                        📣 {{ __('ui.wa_addon_banner_title') }}
                    </div>
                    <div style="font-size: 0.8rem; color: #78350f; margin-top: 2px;">
                        {{ __('ui.wa_addon_banner_desc') }}
                    </div>
                </div>
                @if ($payPlusConfigured)
                    <form method="POST" action="{{ route('payplus.addon') }}" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin: 0;">
                        @csrf
                        <select
                            name="packs"
                            class="ts-support-input"
                            style="padding: 7px 10px; border-radius: 9px; font-size: 0.8rem; font-weight: 700; min-width: 170px;"
                        >
                            <option value="1">+500 {{ __('ui.wa_addon_messages_unit') }} — ₪50 + {{ __('ui.vat_label') }}</option>
                            <option value="2">+1,000 {{ __('ui.wa_addon_messages_unit') }} — ₪100 + {{ __('ui.vat_label') }}</option>
                            <option value="4">+2,000 {{ __('ui.wa_addon_messages_unit') }} — ₪200 + {{ __('ui.vat_label') }}</option>
                        </select>
                        <button
                            type="submit"
                            style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 14px; border-radius: 10px; border: none; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #0f172a; font-size: 0.82rem; font-weight: 800; cursor: pointer; box-shadow: 0 6px 14px -6px rgba(245, 158, 11, 0.6);"
                        >
                            💳 {{ __('ui.wa_addon_pay_onetime_btn') }}
                        </button>
                    </form>
                @else
                    <x-filament::button
                        wire:click="requestExtraWhatsAppQuotaTicket"
                        wire:loading.attr="disabled"
                        color="primary"
                        size="sm"
                        icon="heroicon-o-ticket"
                    >
                        {{ __('ui.wa_buy_extra_quota_btn') }}
                    </x-filament::button>
                @endif
            </div>
        </x-filament::section>

        {{-- Digital Subscription Invoices (PayPlus Invoice+) --}}
        <x-filament::section>
            <x-slot name="heading">{{ __('ui.subscription_invoices') }}</x-slot>
            <x-slot name="description">{{ __('ui.subscription_invoices_desc') }}</x-slot>

            @if ($invoices->isEmpty())
                <div style="padding: 24px; text-align: center; color: #64748b; font-size: 0.88rem;">
                    {{ __('ui.no_subscription_invoices_yet') }}
                </div>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.86rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid #e2e8f0; text-align: start;">
                                <th style="padding: 10px 12px; text-align: start;">{{ __('ui.date') }}</th>
                                <th style="padding: 10px 12px; text-align: start;">{{ __('ui.description') }}</th>
                                <th style="padding: 10px 12px; text-align: start;">{{ __('ui.subtotal_before_vat') }}</th>
                                <th style="padding: 10px 12px; text-align: start;">{{ __('ui.vat_label') }}</th>
                                <th style="padding: 10px 12px; text-align: start;">{{ __('ui.total_amount') }}</th>
                                <th style="padding: 10px 12px; text-align: start;">{{ __('ui.status') }}</th>
                                <th style="padding: 10px 12px; text-align: start;">{{ __('ui.invoice_document') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $inv)
                                @php $sym = $inv->getCurrencySymbol(); @endphp
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.18);">
                                    <td style="padding: 10px 12px;">{{ ($inv->paid_at ?? $inv->created_at)->format('d/m/Y') }}</td>
                                    <td style="padding: 10px 12px; font-weight: 600;">{{ $inv->description ?: ($inv->plan?->getLocalizedName() ?? '-') }}</td>
                                    <td style="padding: 10px 12px;">{{ $sym }}{{ number_format((float) $inv->subtotal_amount, 2) }}</td>
                                    <td style="padding: 10px 12px;">{{ $sym }}{{ number_format((float) $inv->vat_amount, 2) }}</td>
                                    <td style="padding: 10px 12px; font-weight: 800;">{{ $sym }}{{ number_format((float) $inv->total_amount, 2) }}</td>
                                    <td style="padding: 10px 12px;">
                                        <span class="ts-support-badge {{ $inv->status === 'paid' ? 'ts-badge-closed' : ($inv->status === 'failed' ? 'ts-badge-open' : 'ts-badge-waiting_agent') }}">
                                            {{ __('ui.invoice_status_' . $inv->status) }}
                                        </span>
                                    </td>
                                    <td style="padding: 10px 12px;">
                                        @if ($inv->payplus_invoice_url)
                                            <a href="{{ $inv->payplus_invoice_url }}" target="_blank" rel="noopener" style="color: #d97706; font-weight: 700; text-decoration: underline;">
                                                {{ __('ui.download_invoice_pdf') }} {{ $inv->payplus_invoice_number ? '#' . $inv->payplus_invoice_number : '' }}
                                            </a>
                                        @else
                                            <span style="color: #94a3b8;">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>

    {{-- Stop / Request Cancellation Modal --}}
    @if ($showCancelModal)
        <div
            style="position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(3px);"
            wire:keydown.escape.window="closeCancelModal"
        >
            <div
                class="bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100"
                style="width: 100%; max-width: 500px; border-radius: 18px; padding: 22px 24px; border: 1px solid rgba(148, 163, 184, 0.3); box-shadow: 0 24px 60px -12px rgba(0, 0, 0, 0.45);"
            >
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px;">
                    <h3 style="margin: 0; font-size: 1.08rem; font-weight: 800;">
                        ⏸ {{ __('ui.cancel_sub_modal_title') }}
                    </h3>
                    <button
                        type="button"
                        wire:click="closeCancelModal"
                        style="border: none; background: transparent; color: #94a3b8; font-size: 1.2rem; cursor: pointer; line-height: 1;"
                    >✕</button>
                </div>

                <p style="margin: 0 0 14px; font-size: 0.85rem; color: #64748b; line-height: 1.55;">
                    {{ __('ui.cancel_sub_modal_desc', ['date' => $tenant?->expires_at ? \Carbon\Carbon::parse($tenant->expires_at)->format('d/m/Y') : '-']) }}
                </p>

                @if ($canManageRecurringDirectly)
                    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 14px;">
                        <label style="display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border-radius: 12px; border: 1.5px solid {{ $cancelMode === 'stop_now' ? '#ef4444' : 'rgba(148, 163, 184, 0.35)' }}; cursor: pointer;">
                            <input type="radio" wire:model.live="cancelMode" value="stop_now" style="margin-top: 3px;">
                            <div>
                                <div style="font-size: 0.86rem; font-weight: 800;">{{ __('ui.cancel_mode_stop_now_title') }}</div>
                                <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">{{ __('ui.cancel_mode_stop_now_desc') }}</div>
                            </div>
                        </label>
                        <label style="display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border-radius: 12px; border: 1.5px solid {{ $cancelMode === 'request' ? '#f59e0b' : 'rgba(148, 163, 184, 0.35)' }}; cursor: pointer;">
                            <input type="radio" wire:model.live="cancelMode" value="request" style="margin-top: 3px;">
                            <div>
                                <div style="font-size: 0.86rem; font-weight: 800;">{{ __('ui.cancel_mode_request_title') }}</div>
                                <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">{{ __('ui.cancel_mode_request_desc') }}</div>
                            </div>
                        </label>
                    </div>
                @endif

                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 6px;">
                        {{ __('ui.cancel_reason_label') }}
                    </label>
                    <textarea
                        wire:model="cancelReason"
                        rows="3"
                        placeholder="{{ __('ui.cancel_reason_placeholder') }}"
                        class="ts-support-input"
                        style="width: 100%; padding: 10px 12px; border-radius: 10px; font-size: 0.85rem;"
                    ></textarea>
                </div>

                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px;">
                    <button
                        type="button"
                        wire:click="closeCancelModal"
                        style="padding: 9px 16px; border-radius: 10px; border: 1px solid rgba(148, 163, 184, 0.35); background: transparent; color: inherit; font-size: 0.84rem; font-weight: 700; cursor: pointer;"
                    >
                        {{ __('ui.cancel') }}
                    </button>
                    <button
                        type="button"
                        wire:click="submitSubscriptionStop"
                        wire:loading.attr="disabled"
                        style="padding: 9px 18px; border-radius: 10px; border: none; background: #dc2626; color: #ffffff; font-size: 0.84rem; font-weight: 800; cursor: pointer;"
                    >
                        {{ ($canManageRecurringDirectly && $cancelMode === 'stop_now') ? __('ui.confirm_stop_now_btn') : __('ui.confirm_send_cancel_request_btn') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
