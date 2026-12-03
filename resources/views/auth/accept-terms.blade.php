<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.terms_gate_title') }} — TOURISM-SALES</title>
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
        .topbar {
            width: 100%;
            max-width: 820px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .topbar img { height: 34px; display: block; }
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
        .card {
            width: 100%;
            max-width: 820px;
            background: #ffffff;
            color: #0f172a;
            border-radius: 22px;
            box-shadow: 0 32px 80px -16px rgba(0, 0, 0, 0.65);
            border: 1px solid rgba(245, 158, 11, 0.4);
            overflow: hidden;
        }
        .card-head {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            padding: 24px 28px;
            border-bottom: 3px solid #f59e0b;
            text-align: center;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 13px;
            border-radius: 9999px;
            background: rgba(245, 158, 11, 0.18);
            border: 1px solid rgba(251, 191, 36, 0.5);
            color: #fde68a;
            font-size: 0.76rem;
            font-weight: 800;
            margin-bottom: 10px;
        }
        .card-head h1 { margin: 0 0 6px; font-size: 1.42rem; font-weight: 800; }
        .card-head p { margin: 0 auto; max-width: 620px; color: #cbd5e1; font-size: 0.88rem; line-height: 1.55; }
        .card-body { padding: 22px 26px 24px; }
        .warn-box {
            margin-bottom: 16px;
            padding: 13px 16px;
            border-radius: 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 0.84rem;
            font-weight: 700;
            line-height: 1.6;
        }
        .terms-scroll {
            max-height: 290px;
            overflow-y: auto;
            padding: 16px 18px;
            border-radius: 14px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            margin-bottom: 16px;
            font-size: 0.85rem;
            color: #334155;
            line-height: 1.65;
        }
        .terms-scroll h3 {
            margin: 14px 0 4px;
            font-size: 0.92rem;
            font-weight: 800;
            color: #0f172a;
        }
        .terms-scroll h3:first-child { margin-top: 0; }
        .terms-scroll p { margin: 0 0 8px; }
        .check-box {
            padding: 13px 15px;
            border-radius: 12px;
            background: #fffbeb;
            border: 1.5px solid #fcd34d;
            margin-bottom: 16px;
        }
        .err { color: #dc2626; font-size: 0.8rem; font-weight: 700; margin-top: 6px; }
        .submit-btn {
            width: 100%;
            padding: 13px 18px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            font-size: 0.95rem;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
            box-shadow: 0 8px 20px -6px rgba(245, 158, 11, 0.55);
        }
        .foot {
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="topbar">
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

    <div class="card">
        <div class="card-head">
            <div class="pill">📜 {{ __('ui.terms_gate_badge') }}</div>
            <h1>{{ __('ui.terms_gate_title') }}</h1>
            <p>{{ __('ui.terms_gate_subtitle', ['agency' => $tenant->name]) }}</p>
        </div>

        <div class="card-body">
            <div class="warn-box">
                ⚠️ {{ __('ui.legal_terms_important_banner') }}
            </div>

            <div class="terms-scroll">
                <h3>{{ __('ui.legal_terms_h1') }}</h3>
                <p>{{ __('ui.legal_terms_p1') }}</p>

                <h3>{{ __('ui.legal_terms_h2') }}</h3>
                <p>{{ __('ui.legal_terms_p2') }}</p>

                <h3>{{ __('ui.legal_terms_h3') }}</h3>
                <p>{{ __('ui.legal_terms_p3') }}</p>

                <h3>{{ __('ui.legal_terms_h4') }}</h3>
                <p>{{ __('ui.legal_terms_p4') }}</p>

                <h3>{{ __('ui.legal_terms_h5') }}</h3>
                <p>{{ __('ui.legal_terms_p5') }}</p>

                <h3>{{ __('ui.legal_terms_h6') }}</h3>
                <p>{{ __('ui.legal_terms_p6') }}</p>

                <h3>{{ __('ui.legal_terms_h7') }}</h3>
                <p>{{ __('ui.legal_terms_p7') }}</p>
            </div>

            @if ($isOwner)
                <form method="POST" action="{{ route('agent.terms.accept.store') }}">
                    @csrf
                    <div class="check-box">
                        <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; font-size:0.84rem; color:#0f172a; line-height:1.55;">
                            <input
                                type="checkbox"
                                name="accept_terms"
                                value="1"
                                required
                                style="width:19px; height:19px; margin-top:2px; flex-shrink:0; accent-color:#d97706; cursor:pointer;"
                            >
                            <span>
                                <strong>{{ __('ui.register_accept_terms_prefix') }}
                                    <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" style="color:#b45309; text-decoration:underline;">{{ __('ui.terms_of_service') }}</a>
                                    {{ __('ui.and_word') }}
                                    <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" style="color:#b45309; text-decoration:underline;">{{ __('ui.privacy_policy') }}</a>.</strong>
                                <span style="display:block; margin-top:4px; color:#92400e;">{{ __('ui.register_accept_terms_summary') }}</span>
                            </span>
                        </label>
                        @error('accept_terms')
                            <div class="err">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="submit-btn">
                        ✓ {{ __('ui.terms_gate_submit_btn') }}
                    </button>
                </form>
            @else
                <div style="text-align:center; padding:18px; border-radius:12px; background:#fef3c7; border:1px solid #fcd34d; color:#92400e; font-size:0.9rem; font-weight:800;">
                    🔒 {{ __('ui.terms_gate_owner_only_notice') }}
                </div>
            @endif

            <div class="foot">
                <div style="display:flex; gap:14px; flex-wrap:wrap;">
                    <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" style="color:#64748b; font-weight:700;">{{ __('ui.terms_of_service') }}</a>
                    <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" style="color:#64748b; font-weight:700;">{{ __('ui.privacy_policy') }}</a>
                </div>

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
</body>
</html>
