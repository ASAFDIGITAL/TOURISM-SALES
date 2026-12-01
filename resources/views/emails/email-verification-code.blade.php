@php
    $isRtl = in_array($lang, ['he', 'ar'], true);
    $dir = $isRtl ? 'rtl' : 'ltr';
    $align = $isRtl ? 'right' : 'left';
    $isRegister = $purpose === 'register';

    $badge = __($isRegister ? 'ui.email_otp_mail_badge_register' : 'ui.email_otp_mail_badge_login', [], $lang);
    $heading = __($isRegister ? 'ui.email_otp_mail_heading_register' : 'ui.email_otp_mail_heading_login', [], $lang);
    $intro = __($isRegister ? 'ui.email_otp_mail_intro_register' : 'ui.email_otp_mail_intro_login', [], $lang);
    $expiry = __('ui.email_otp_mail_expiry', ['minutes' => $expiresMinutes], $lang);
    $securityNote = __('ui.email_otp_mail_security_note', [], $lang);
@endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;direction:{{ $dir }};">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                {{-- Navy Brand Header --}}
                <tr>
                    <td style="background-color:#0f172a;padding:22px 28px;border-bottom:4px solid #f59e0b;text-align:{{ $align }};">
                        <div style="font-size:18px;font-weight:bold;color:#ffffff;letter-spacing:0.4px;" dir="ltr">
                            TOURISM-SALES <span style="color:#f59e0b;font-size:12px;font-weight:normal;">· {{ $badge }}</span>
                        </div>
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:28px 28px 22px;text-align:{{ $align }};">
                        <div style="margin-bottom:12px;">
                            <span style="display:inline-block;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:bold;background-color:#fef3c7;color:#92400e;">
                                🔐 {{ $badge }}
                            </span>
                        </div>

                        <h1 style="margin:0 0 12px 0;font-size:20px;line-height:1.35;color:#0f172a;">
                            {{ $heading }}
                        </h1>

                        <p style="margin:0 0 22px 0;font-size:14px;line-height:1.65;color:#334155;">
                            {{ $intro }}
                        </p>

                        {{-- 6-Digit Verification Code Box --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px 0;">
                            <tr>
                                <td align="center" style="background-color:#0f172a;border:2px solid #f59e0b;border-radius:14px;padding:20px 16px;">
                                    <div dir="ltr" style="font-size:34px;font-weight:800;letter-spacing:10px;color:#fbbf24;font-family:'Courier New',Courier,monospace;line-height:1.1;">
                                        {{ $code }}
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0 0 14px 0;font-size:13px;font-weight:bold;color:#d97706;">
                            ⏱ {{ $expiry }}
                        </p>

                        <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;padding-top:14px;border-top:1px solid #e2e8f0;">
                            {{ $securityNote }}
                        </p>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="background-color:#f8fafc;padding:14px 28px;border-top:1px solid #e2e8f0;text-align:center;font-size:11px;color:#94a3b8;">
                        © {{ date('Y') }} TOURISM-SALES · ASAF DIGITAL
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
