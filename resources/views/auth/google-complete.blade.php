<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.google_complete_title') }} — TOURISM-SALES</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if ($locale === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            @if ($locale === 'ar')
                font-family: 'Cairo', sans-serif;
            @else
                font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            @endif
            background: #f4f6fa;
            color: #0f172a;
            min-height: 100vh;
        }
        .split { display: grid; grid-template-columns: 1.05fr 0.95fr; min-height: 100vh; }
        .form-pane {
            padding: 32px clamp(20px, 5vw, 60px);
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
        }
        .form-wrap { max-width: 520px; width: 100%; margin: 0 auto; }
        .top-bar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; gap: 12px; }
        .top-bar img { height: 34px; }
        .back-link { font-size: 0.82rem; font-weight: 700; color: #475569; text-decoration: none; }
        .back-link:hover { color: #d97706; }
        .google-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 9999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 0.8rem;
            font-weight: 700;
            margin-bottom: 12px;
        }
        h1 { margin: 0 0 6px; font-size: 1.6rem; font-weight: 800; color: #0f172a; }
        .sub { margin: 0 0 20px; font-size: 0.9rem; color: #64748b; line-height: 1.5; }
        .plan-picker { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 16px; }
        .plan-opt { position: relative; cursor: pointer; }
        .plan-opt input { position: absolute; opacity: 0; pointer-events: none; }
        .plan-opt-box {
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            padding: 10px 8px;
            text-align: center;
            background: #f8fafc;
            transition: all 0.15s ease;
        }
        .plan-opt input:checked + .plan-opt-box {
            border-color: #f59e0b;
            background: #fffbeb;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
        }
        .plan-opt-name { font-size: 0.8rem; font-weight: 800; color: #0f172a; }
        .plan-opt-price { font-size: 0.78rem; font-weight: 700; color: #d97706; margin-top: 2px; }
        .plan-opt-seats { font-size: 0.69rem; color: #64748b; margin-top: 2px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .field { margin-bottom: 13px; }
        .field label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
        }
        .opt-badge {
            font-size: 0.7rem;
            font-weight: 600;
            color: #64748b;
        }
        .field input, .field select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 0.9rem;
            font-family: inherit;
            color: #0f172a;
        }
        .field input:focus, .field select:focus {
            outline: none;
            border-color: #f59e0b;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.18);
        }
        .err { color: #e11d48; font-size: 0.76rem; margin-top: 4px; font-weight: 600; }
        .submit-btn {
            width: 100%;
            padding: 13px 18px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            font-size: 0.96rem;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
            box-shadow: 0 8px 20px -6px rgba(245, 158, 11, 0.5);
            margin-top: 6px;
        }
        .submit-btn:hover { opacity: 0.95; }
        .hero-pane {
            position: relative;
            background: linear-gradient(155deg, rgba(15, 23, 42, 0.88), rgba(11, 19, 32, 0.92)),
                        url('{{ asset('images/login-hero.jpg') }}') center/cover no-repeat;
            color: #ffffff;
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .hero-list { list-style: none; padding: 0; margin: 24px 0 0; display: flex; flex-direction: column; gap: 14px; }
        .hero-list li { display: flex; align-items: center; gap: 10px; font-size: 0.95rem; color: #e2e8f0; }
        .hero-list b { color: #f59e0b; }
        @media (max-width: 900px) {
            .split { grid-template-columns: 1fr; }
            .hero-pane { display: none; }
            .grid-2, .plan-picker { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="split">
        <div class="form-pane">
            <div class="form-wrap">
                <div class="top-bar">
                    <a href="{{ route('landing') }}"><img src="{{ asset('images/logo-light.png') }}" alt="TOURISM-SALES"></a>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div class="notranslate" translate="no" style="display:inline-flex; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; padding:2px; gap:2px;">
                            @foreach (['he' => 'עב', 'ar' => 'عربي', 'en' => 'EN'] as $code => $label)
                                <form method="POST" action="{{ route('locale.switch', $code) }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" translate="no" style="border:none; padding:4px 8px; border-radius:6px; font-size:0.74rem; font-weight:700; cursor:pointer; font-family:inherit; {{ $locale === $code ? 'background:#f59e0b; color:#0f172a;' : 'background:transparent; color:#475569;' }}">{{ $label }}</button>
                                </form>
                            @endforeach
                        </div>
                        <a href="{{ route('landing') }}" class="back-link">← {{ __('ui.back_to_home') }}</a>
                    </div>
                </div>

                <div class="google-pill">
                    <span>✓</span>
                    <span>{{ __('ui.google_verified_email_badge') }}:</span>
                    <span dir="ltr" style="font-weight:800;">{{ $pending['email'] }}</span>
                </div>

                <h1>{{ __('ui.google_complete_heading') }}</h1>
                <p class="sub">{{ __('ui.google_complete_subheading') }}</p>

                <form method="POST" action="{{ route('auth.google.complete.store') }}">
                    @csrf

                    <label style="display:block; font-size:0.8rem; font-weight:700; color:#334155; margin-bottom:7px;">
                        {{ __('ui.select_your_plan') }}
                    </label>
                    <div class="plan-picker">
                        @foreach ($plans as $plan)
                            @php
                                $checked = old('plan_id', $selectedPlan?->id) == $plan->id;
                                $sym = $plan->getCurrencySymbol();
                                $priceVal = (int) round((float) $plan->monthly_price);
                            @endphp
                            <label class="plan-opt">
                                <input type="radio" name="plan_id" value="{{ $plan->id }}" {{ $checked ? 'checked' : '' }} required>
                                <div class="plan-opt-box">
                                    <div class="plan-opt-name">{{ $plan->getLocalizedName($locale) }}</div>
                                    <div class="plan-opt-price">{{ $sym }}{{ number_format($priceVal) }}/{{ __('ui.month_short') }} {{ __('ui.plus_vat') }}</div>
                                    <div class="plan-opt-seats">{{ __('ui.plan_seats_short', ['count' => $plan->included_users]) }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label>{{ __('ui.owner_name_label') }} *</label>
                            <input type="text" name="owner_name" value="{{ old('owner_name', $pending['name'] ?? '') }}" required autofocus>
                            @error('owner_name') <div class="err">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label>{{ __('ui.agency_name_label') }} *</label>
                            <input type="text" name="agency_name" value="{{ old('agency_name', $pending['name'] ?? '') }}" placeholder="{{ __('ui.agency_name_placeholder') }}" required>
                            @error('agency_name') <div class="err">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label>{{ __('ui.phone') }} *</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="050-0000000" dir="ltr" required>
                            @error('phone') <div class="err">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label>{{ __('ui.currency') }}</label>
                            <select name="currency">
                                <option value="ILS" {{ old('currency', 'ILS') === 'ILS' ? 'selected' : '' }}>₪ ILS</option>
                                <option value="USD" {{ old('currency') === 'USD' ? 'selected' : '' }}>$ USD</option>
                                <option value="EUR" {{ old('currency') === 'EUR' ? 'selected' : '' }}>€ EUR</option>
                                <option value="GBP" {{ old('currency') === 'GBP' ? 'selected' : '' }}>£ GBP</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label>
                                <span>{{ __('ui.address') }}</span>
                                <span class="opt-badge">({{ __('ui.optional_tag') }})</span>
                            </label>
                            <input type="text" name="address" value="{{ old('address') }}" placeholder="{{ __('ui.address_placeholder') }}">
                            @error('address') <div class="err">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label>
                                <span>{{ __('ui.business_id_label') }}</span>
                                <span class="opt-badge">({{ __('ui.optional_tag') }})</span>
                            </label>
                            <input type="text" name="business_id" value="{{ old('business_id') }}" placeholder="{{ __('ui.business_id_placeholder') }}" dir="ltr">
                            @error('business_id') <div class="err">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div style="margin: 12px 0 14px; padding: 12px 14px; border-radius: 12px; background: #fffbeb; border: 1px solid #fde68a;">
                        <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-size: 0.8rem; color: #1e293b; line-height: 1.55;">
                            <input
                                type="checkbox"
                                name="accept_terms"
                                value="1"
                                {{ old('accept_terms') ? 'checked' : '' }}
                                required
                                style="width: 18px; height: 18px; margin-top: 2px; flex-shrink: 0; accent-color: #d97706; cursor: pointer;"
                            >
                            <span>
                                {{ __('ui.register_accept_terms_prefix') }}
                                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" style="color:#b45309; font-weight:800; text-decoration:underline;">{{ __('ui.terms_of_service') }}</a>
                                {{ __('ui.and_word') }}
                                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" style="color:#b45309; font-weight:800; text-decoration:underline;">{{ __('ui.privacy_policy') }}</a>.
                                <strong style="display:block; margin-top:4px; color:#92400e;">{{ __('ui.register_accept_terms_summary') }}</strong>
                            </span>
                        </label>
                        @error('accept_terms') <div class="err" style="margin-top:6px;">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="submit-btn">
                        {{ __('ui.google_complete_submit_btn') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="hero-pane">
            <div>
                <img src="{{ asset('images/logo-dark.png') }}" alt="TOURISM-SALES" style="height: 40px;">
            </div>
            <div>
                <h2 style="font-size: 2rem; font-weight: 800; line-height: 1.25; margin: 0;">
                    {{ __('ui.register_side_title') }}
                </h2>
                <ul class="hero-list">
                    <li><b>✓</b> {{ __('ui.register_perk_1') }}</li>
                    <li><b>✓</b> {{ __('ui.register_perk_2') }}</li>
                    <li><b>✓</b> {{ __('ui.register_perk_3') }}</li>
                    <li><b>✓</b> {{ __('ui.register_perk_4') }}</li>
                </ul>
            </div>
            <div style="font-size: 0.85rem; color: #94a3b8;">
                {{ __('ui.need_help_whatsapp') }}
                <a href="https://api.whatsapp.com/send?phone={{ $contactPhoneIntl }}" target="_blank" rel="noopener" style="color: #fbbf24; font-weight: 700;" dir="ltr">{{ $contactPhoneDisplay }}</a>
            </div>
        </div>
    </div>
</body>
</html>
