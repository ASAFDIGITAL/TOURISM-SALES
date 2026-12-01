<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.email_otp_register_heading') }} — TOURISM-SALES</title>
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
        .form-wrap { max-width: 480px; width: 100%; margin: 0 auto; }
        .top-bar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; gap: 12px; }
        .top-bar img { height: 34px; }
        .back-link { font-size: 0.82rem; font-weight: 700; color: #475569; text-decoration: none; }
        .back-link:hover { color: #d97706; }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 9999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 0.78rem;
            font-weight: 800;
            margin-bottom: 12px;
        }
        h1 { margin: 0 0 8px; font-size: 1.6rem; font-weight: 800; color: #0f172a; }
        .sub { margin: 0 0 18px; font-size: 0.9rem; color: #64748b; line-height: 1.55; }
        .info-box {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.86rem;
            font-weight: 600;
            margin-bottom: 16px;
            line-height: 1.5;
        }
        .success-box {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 0.84rem;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .field { margin-bottom: 16px; }
        .field label { display: block; font-size: 0.84rem; font-weight: 700; color: #334155; margin-bottom: 7px; }
        .otp-input {
            width: 100%;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: 0.45em;
            text-align: center;
            font-family: inherit;
            color: #0f172a;
        }
        .otp-input:focus {
            outline: none;
            border-color: #f59e0b;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.22);
        }
        .err { color: #e11d48; font-size: 0.8rem; margin-top: 6px; font-weight: 700; }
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
        }
        .submit-btn:hover { opacity: 0.95; }
        .actions-row {
            margin-top: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .link-btn {
            border: none;
            background: transparent;
            color: #d97706;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            padding: 4px 0;
            font-family: inherit;
            text-decoration: none;
        }
        .link-btn:hover { text-decoration: underline; }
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
        }
    </style>
</head>
<body>
    <div class="split">
        <div class="form-pane">
            <div class="form-wrap">
                <div class="top-bar">
                    <a href="{{ route('landing') }}"><img src="{{ asset('images/logo-light.png') }}" alt="TOURISM-SALES"></a>
                    <a href="{{ route('register.show') }}" class="back-link">← {{ __('ui.email_otp_back_to_register') }}</a>
                </div>

                <span class="badge">🔐 {{ __('ui.email_otp_mail_badge_register') }}</span>
                <h1>{{ __('ui.email_otp_register_heading') }}</h1>
                <p class="sub">{{ __('ui.email_otp_register_subheading') }}</p>

                <div class="info-box">
                    {{ __('ui.email_otp_sent_to', ['email' => $maskedEmail]) }}
                </div>

                @if (session('otp_resent'))
                    <div class="success-box">✓ {{ session('otp_resent') }}</div>
                @endif

                <form method="POST" action="{{ route('register.verify.store') }}">
                    @csrf
                    <div class="field">
                        <label for="register-otp">{{ __('ui.email_otp_code_label') }}</label>
                        <input
                            id="register-otp"
                            type="text"
                            name="code"
                            dir="ltr"
                            inputmode="numeric"
                            maxlength="6"
                            placeholder="000000"
                            autocomplete="one-time-code"
                            required
                            autofocus
                            class="otp-input"
                        />
                        @error('code') <div class="err">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="submit-btn">
                        {{ __('ui.email_otp_verify_register_btn') }}
                    </button>
                </form>

                <div class="actions-row">
                    <form method="POST" action="{{ route('register.verify.resend') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="link-btn">{{ __('ui.resend_otp') }}</button>
                    </form>
                    <a href="{{ route('register.show') }}" class="link-btn">{{ __('ui.email_otp_back_to_register') }}</a>
                </div>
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
