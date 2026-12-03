<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.trial_paywall_title') }} — TOURISM-SALES</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if ($locale === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            @if ($locale === 'ar')
                font-family: 'Cairo', sans-serif;
            @else
                font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            @endif
            background: radial-gradient(circle at top, #1e293b 0%, #0b1320 65%, #020617 100%);
            color: #f8fafc;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 14px 40px;
        }
        .lock-topbar {
            width: 100%;
            max-width: 960px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }
        .lock-topbar img { height: 34px; display: block; }
        .lang-group {
            display: inline-flex;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 9px;
            padding: 3px;
            gap: 2px;
        }
        .lang-btn {
            border: none;
            background: transparent;
            color: #cbd5e1;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 7px;
            cursor: pointer;
            font-family: inherit;
        }
        .lang-btn.active { background: #f59e0b; color: #0f172a; }
        .lock-card {
            width: 100%;
            max-width: 960px;
            background: #ffffff;
            color: #0f172a;
            border-radius: 22px;
            box-shadow: 0 32px 80px -16px rgba(0, 0, 0, 0.65);
            border: 1px solid rgba(245, 158, 11, 0.4);
            overflow: hidden;
        }
        .lock-head {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            padding: 26px 28px;
            border-bottom: 3px solid #f59e0b;
            text-align: center;
        }
        .lock-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 9999px;
            background: rgba(244, 63, 94, 0.22);
            border: 1px solid rgba(251, 113, 133, 0.55);
            color: #fecdd3;
            font-size: 0.78rem;
            font-weight: 800;
            margin-bottom: 10px;
        }
        .lock-head h1 { margin: 0 0 8px; font-size: 1.5rem; font-weight: 800; }
        .lock-head p { margin: 0 auto; max-width: 680px; color: #cbd5e1; font-size: 0.92rem; line-height: 1.6; }
        .lock-strict-note {
            margin: 14px auto 0;
            max-width: 680px;
            padding: 10px 14px;
            border-radius: 12px;
            background: rgba(245, 158, 11, 0.14);
            border: 1px solid rgba(251, 191, 36, 0.45);
            color: #fde68a;
            font-size: 0.82rem;
            font-weight: 700;
            line-height: 1.55;
        }
        .lock-body { padding: 24px 26px 26px; }
        .toggle-wrap { display: flex; justify-content: center; margin-bottom: 18px; }
        .toggle-bar {
            display: inline-flex;
            gap: 4px;
            padding: 4px;
            border-radius: 12px;
            background: #e2e8f0;
        }
        .toggle-bar button {
            border: none;
            background: transparent;
            color: #475569;
            padding: 8px 18px;
            border-radius: 9px;
            font-weight: 800;
            font-size: 0.84rem;
            cursor: pointer;
            font-family: inherit;
        }
        .toggle-bar button.is-active {
            background: #0f172a;
            color: #fbbf24;
        }
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 14px;
        }
        .plan-box {
            border-radius: 16px;
            padding: 18px;
            border: 1px solid #cbd5e1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
            background: #f8fafc;
        }
        .plan-box.is-featured {
            border: 2px solid #f59e0b;
            background: #fffbeb;
        }
        .cta-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            padding: 11px 14px;
            border-radius: 11px;
            border: none;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            font-size: 0.88rem;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            box-shadow: 0 8px 18px -6px rgba(245, 158, 11, 0.55);
        }
        .cta-dark {
            background: #0f172a;
            color: #fbbf24;
            box-shadow: none;
        }
        .terms-strip {
            margin-top: 16px;
            padding: 11px 14px;
            border-radius: 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 0.8rem;
            font-weight: 700;
            text-align: center;
            line-height: 1.55;
        }
        .lock-foot {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 0.82rem;
        }
    </style>
</head>
<body>
    <div class="lock-topbar">
        <img src="{{ asset('images/logo-dark.png') }}" alt="TOURISM-SALES">
        <div class="lang-group notranslate" translate="no">
            @foreach (['he' => 'עב', 'ar' => 'عربي', 'en' => 'EN'] as $code => $label)
                <form method="POST" action="{{ route('locale.switch', $code) }}" style="margin:0;">
                    @csrf
                    <button type="submit" translate="no" class="lang-btn notranslate {{ $locale === $code ? 'active' : '' }}">{{ $label }}</button>
                </form>
            @endforeach
        </div>
    </div>

    <div class="lock-card" id="tsTrialPaywallModal">
        <div class="lock-head">
            <div class="lock-pill">
                🔒 {{ $isTrialEnded ? __('ui.trial_paywall_badge') : __('ui.subscription_paywall_badge') }}
            </div>
            <h1>{{ $isTrialEnded ? __('ui.trial_paywall_title') : __('ui.subscription_paywall_title') }}</h1>
            <p>
                @if ($isTrialEnded)
                    {{ $isOwner ? __('ui.trial_paywall_desc_owner') : __('ui.trial_paywall_desc_staff') }}
                @else
                    {{ $isOwner ? __('ui.subscription_paywall_desc_owner') : __('ui.subscription_paywall_desc_staff') }}
                @endif
            </p>
            <div class="lock-strict-note">
                🔐 {{ __('ui.trial_locked_data_notice') }}
            </div>
        </div>

        <div class="lock-body">
            @if ($isOwner)
                <div class="toggle-wrap">
                    <div class="toggle-bar">
                        <button type="button" id="lockBtnMonthly" class="is-active" onclick="setLockCycle('monthly')">
                            {{ __('ui.billing_monthly') }}
                        </button>
                        <button type="button" id="lockBtnYearly" onclick="setLockCycle('yearly')">
                            {{ __('ui.billing_yearly') }} ({{ __('ui.save_12_percent') }})
                        </button>
                    </div>
                </div>

                <div class="plans-grid">
                    @foreach ($plans as $plan)
                        @php
                            $monthlyTotals = $payPlus->calculateTotals($plan, 0, 'monthly');
                            $yearlyTotals = $payPlus->calculateTotals($plan, 0, 'yearly');
                            $sym = $plan->getCurrencySymbol();
                            $isCurrent = $tenant->plan_id === $plan->id;
                            $waText = rawurlencode('שלום, תקופת הניסיון/המנוי של ' . $tenant->name . ' הסתיימה ואני מעוניין להפעיל מנוי בחבילת ' . $plan->getLocalizedName('he'));
                            $waUrl = 'https://api.whatsapp.com/send?phone=972502311554&text=' . $waText;
                        @endphp
                        <div class="plan-box {{ ($isCurrent || $plan->is_featured) ? 'is-featured' : '' }}">
                            <div>
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                                    <strong style="font-size:1.02rem;">{{ $plan->getLocalizedName($locale) }}</strong>
                                    @if ($plan->is_featured)
                                        <span style="padding:2px 8px; border-radius:9999px; background:#fef3c7; color:#b45309; font-size:0.7rem; font-weight:800;">
                                            {{ __('ui.most_popular') }}
                                        </span>
                                    @endif
                                </div>

                                <div class="js-lock-monthly" style="margin-top:10px;">
                                    <span style="font-size:1.55rem; font-weight:900;">{{ $sym }}{{ number_format($monthlyTotals['subtotal'], 0) }}</span>
                                    <span style="font-size:0.78rem; color:#64748b;">/ {{ __('ui.month_short') }} {{ __('ui.plus_vat') }}</span>
                                    <div style="font-size:0.76rem; color:#059669; font-weight:700; margin-top:2px;">
                                        {{ __('ui.total_incl_vat_short', ['total' => $sym . number_format($monthlyTotals['total'], 2), 'vat' => $vatRate]) }}
                                    </div>
                                </div>

                                <div class="js-lock-yearly" style="display:none; margin-top:10px;">
                                    <span style="font-size:1.55rem; font-weight:900;">{{ $sym }}{{ number_format($yearlyTotals['subtotal'], 0) }}</span>
                                    <span style="font-size:0.78rem; color:#64748b;">/ {{ __('ui.year_short') }} {{ __('ui.plus_vat') }}</span>
                                    <div style="font-size:0.76rem; color:#059669; font-weight:700; margin-top:2px;">
                                        {{ __('ui.total_incl_vat_short', ['total' => $sym . number_format($yearlyTotals['total'], 2), 'vat' => $vatRate]) }}
                                    </div>
                                </div>

                                <ul style="margin:12px 0 0; padding:0; list-style:none; display:flex; flex-direction:column; gap:5px; font-size:0.78rem; color:#475569;">
                                    <li>• {{ __('ui.plan_seats_desc', ['count' => $plan->included_users]) }}</li>
                                    <li style="color:#0284c7; font-weight:700;">• {{ __('ui.plan_feat_leads_webhook') }}</li>
                                    <li>• {{ $plan->monthly_email_limit ? __('ui.plan_email_limit', ['count' => number_format($plan->monthly_email_limit)]) : __('ui.plan_email_unlimited') }}</li>
                                    <li>• {{ $plan->monthly_sms_limit ? __('ui.plan_sms_limit', ['count' => number_format($plan->monthly_sms_limit)]) : __('ui.plan_sms_unlimited') }}</li>
                                </ul>
                            </div>

                            <div class="js-lock-monthly">
                                @if ($payPlusConfigured)
                                    <form method="POST" action="{{ route('payplus.checkout') }}" style="margin:0;">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                        <input type="hidden" name="cycle" value="monthly">
                                        <input type="hidden" name="extra_seats" value="{{ (int) $tenant->extra_seats }}">
                                        <button type="submit" class="cta-btn">💳 {{ __('ui.payplus_start_standing_order_btn') }}</button>
                                    </form>
                                @elseif ($plan->upay_monthly_url)
                                    <a href="{{ $plan->upay_monthly_url }}" target="_blank" rel="noopener" class="cta-btn">
                                        💳 {{ __('ui.payplus_start_standing_order_btn') }}
                                    </a>
                                @else
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="cta-btn cta-dark">
                                        {{ __('ui.payplus_arrange_via_whatsapp') }}
                                    </a>
                                @endif
                            </div>

                            <div class="js-lock-yearly" style="display:none;">
                                @if ($payPlusConfigured)
                                    <form method="POST" action="{{ route('payplus.checkout') }}" style="margin:0;">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                        <input type="hidden" name="cycle" value="yearly">
                                        <input type="hidden" name="extra_seats" value="{{ (int) $tenant->extra_seats }}">
                                        <button type="submit" class="cta-btn">💳 {{ __('ui.payplus_start_standing_order_btn') }}</button>
                                    </form>
                                @elseif ($plan->upay_yearly_url)
                                    <a href="{{ $plan->upay_yearly_url }}" target="_blank" rel="noopener" class="cta-btn">
                                        💳 {{ __('ui.payplus_start_standing_order_btn') }}
                                    </a>
                                @else
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="cta-btn cta-dark">
                                        {{ __('ui.payplus_arrange_via_whatsapp') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="terms-strip">
                    ⚠️ {{ __('ui.billing_non_refundable_notice') }}
                    <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" style="color:#991b1b; text-decoration:underline; margin-inline-start:6px;">{{ __('ui.terms_of_service') }}</a>
                </div>
            @else
                <div style="text-align:center; padding:26px 16px;">
                    <div style="font-size:2.4rem; margin-bottom:10px;">⏳</div>
                    <div style="font-size:1.05rem; font-weight:800; margin-bottom:6px;">
                        {{ __('ui.trial_paywall_staff_contact_owner') }}
                    </div>
                </div>
            @endif

            <div class="lock-foot">
                <a
                    href="https://api.whatsapp.com/send?phone=972502311554&text={{ rawurlencode('שלום, אני צריך עזרה בהפעלת המנוי עבור ' . $tenant->name) }}"
                    target="_blank"
                    rel="noopener"
                    style="color:#059669; font-weight:700; text-decoration:none;"
                >
                    💬 {{ __('ui.trial_paywall_need_help') }} (050-231-1554)
                </a>

                <div style="display:flex; align-items:center; gap:10px;">
                    <a
                        href="/agent"
                        style="padding:7px 14px; border-radius:9px; border:1px solid #cbd5e1; color:#0f172a; font-weight:700; text-decoration:none;"
                    >
                        ↻ {{ __('ui.trial_paywall_already_paid_refresh') }}
                    </a>

                    <form method="POST" action="{{ route('filament.agent.auth.logout') }}" style="margin:0;">
                        @csrf
                        <button
                            type="submit"
                            style="padding:7px 14px; border-radius:9px; border:1px solid rgba(239, 68, 68, 0.45); background:rgba(239, 68, 68, 0.08); color:#dc2626; font-weight:700; cursor:pointer; font-family:inherit;"
                        >
                            {{ __('ui.trial_paywall_logout') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function setLockCycle(mode) {
            var isYearly = mode === 'yearly';
            document.getElementById('lockBtnMonthly')?.classList.toggle('is-active', !isYearly);
            document.getElementById('lockBtnYearly')?.classList.toggle('is-active', isYearly);
            document.querySelectorAll('.js-lock-monthly').forEach(function (el) { el.style.display = isYearly ? 'none' : ''; });
            document.querySelectorAll('.js-lock-yearly').forEach(function (el) { el.style.display = isYearly ? '' : 'none'; });
        }
    </script>
</body>
</html>
