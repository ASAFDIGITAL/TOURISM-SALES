@php
    $isRtl = in_array($locale, ['he', 'ar'], true);
    $aviation = app(\App\Services\AviationDirectoryService::class);
    $localizedDest = $package->destination ? $aviation->localizeDestination($package->destination, $locale) : null;
    $flights = is_array($package->flights) ? $package->flights : [];
    $hotels = is_array($package->hotels) ? $package->hotels : [];
    $includes = array_values(array_filter(is_array($package->includes) ? $package->includes : []));
    $imageUrl = $package->getImageUrl();
    $logoUrl = ($tenant?->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($tenant->logo_path))
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($tenant->logo_path)
        : asset('images/logo-dark.png');
    $waPhone = $tenant?->phone ? app(\App\Services\TripMessageService::class)->normalizePhoneForWhatsApp($tenant->phone) : null;
    $datesLabel = null;
    if ($package->start_date && $package->end_date) {
        $datesLabel = $package->start_date->format('d/m/Y') . ' – ' . $package->end_date->format('d/m/Y');
    } elseif ($package->start_date) {
        $datesLabel = $package->start_date->format('d/m/Y');
    }
    $nights = $package->computed_nights;
    $waLines = array_filter([
        __('ui.package_wa_inquiry_greeting'),
        "✈️ {$package->title}",
        $localizedDest ? "📍 {$localizedDest}" : null,
        $datesLabel ? "📅 {$datesLabel}" : null,
        "💰 {$package->formatted_price}" . ($package->price_note ? " ({$package->price_note})" : ''),
        $package->getPublicUrl(),
    ]);
    $waUrl = $waPhone
        ? "https://api.whatsapp.com/send?phone={$waPhone}&text=" . rawurlencode(implode("\n", $waLines))
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $package->title }} — {{ $tenant?->name ?? 'TOURISM-SALES' }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) ($package->description ?: $package->title)), 155) }}">
    <meta property="og:title" content="{{ $package->title }} · {{ $package->formatted_price }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) ($package->description ?: ($localizedDest ?: $package->title))), 155) }}">
    @if ($imageUrl)
        <meta property="og:image" content="{{ $imageUrl }}">
    @endif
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
            background: #f1f5f9;
            color: #0f172a;
            @if ($locale === 'ar')
                font-family: 'Cairo', sans-serif;
            @else
                font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            @endif
            line-height: 1.6;
            padding-bottom: 84px;
        }
        .wrap { max-width: 1040px; margin: 0 auto; padding: 0 18px; }
        .topbar {
            background: #0f172a;
            color: #ffffff;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 14px 0;
        }
        .topbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .agency-brand { display: flex; align-items: center; gap: 12px; }
        .agency-brand img {
            height: 40px;
            max-width: 140px;
            object-fit: contain;
            background: rgba(255, 255, 255, 0.96);
            padding: 4px 8px;
            border-radius: 10px;
        }
        .lang-switch {
            display: inline-flex;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 9px;
            padding: 3px;
            gap: 2px;
        }
        .lang-switch a {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 4px 9px;
            border-radius: 7px;
        }
        .lang-switch a.active { background: #f59e0b; color: #0f172a; }

        .hero-card {
            margin-top: 22px;
            border-radius: 22px;
            overflow: hidden;
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            box-shadow: 0 22px 48px -20px rgba(15, 23, 42, 0.45);
            position: relative;
        }
        .hero-media {
            position: relative;
            width: 100%;
            height: 360px;
            background: #0f172a;
            overflow: hidden;
        }
        .hero-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .hero-media::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.12) 0%, rgba(15, 23, 42, 0.88) 100%);
        }
        .hero-content {
            padding: 26px 28px 28px;
            position: relative;
        }
        .hero-with-img .hero-content {
            margin-top: -110px;
            z-index: 2;
        }
        .hero-top-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .hero-title {
            margin: 0;
            font-size: clamp(1.5rem, 3.2vw, 2.25rem);
            font-weight: 800;
            line-height: 1.2;
        }
        .hero-meta {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            font-size: 0.9rem;
            color: #e2e8f0;
            font-weight: 600;
        }
        .price-pill {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            padding: 12px 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 12px 28px -8px rgba(245, 158, 11, 0.6);
            min-width: 150px;
        }
        .price-pill strong {
            display: block;
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1.05;
            font-variant-numeric: tabular-nums;
        }
        .price-pill small {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            margin-top: 2px;
            opacity: 0.9;
        }

        .layout-grid {
            margin-top: 22px;
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 0.85fr);
            gap: 22px;
            align-items: start;
        }
        .stack { display: flex; flex-direction: column; gap: 18px; }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 22px 24px;
            box-shadow: 0 8px 22px -14px rgba(15, 23, 42, 0.14);
        }
        .card h2 {
            margin: 0 0 14px;
            font-size: 1.08rem;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .includes-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        .include-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 0.82rem;
            font-weight: 700;
        }
        .item-row {
            padding: 13px 15px;
            border-radius: 13px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            margin-bottom: 10px;
        }
        .item-row:last-child { margin-bottom: 0; }
        .badge-amber {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .form-card {
            position: sticky;
            top: 18px;
            background: #ffffff;
            border: 2px solid #f59e0b;
            border-radius: 20px;
            padding: 24px 22px;
            box-shadow: 0 18px 36px -18px rgba(15, 23, 42, 0.22);
        }
        .field { margin-bottom: 13px; }
        .field label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
        }
        .field input, .field textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 11px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-size: 0.9rem;
            font-family: inherit;
            outline: none;
        }
        .field input:focus, .field textarea:focus {
            border-color: #f59e0b;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.16);
        }
        .btn-gold {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 18px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            font-size: 0.96rem;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 10px 20px -8px rgba(245, 158, 11, 0.6);
        }
        .btn-wa {
            width: 100%;
            margin-top: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 12px;
            background: #16a34a;
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 10px 20px -10px rgba(22, 163, 74, 0.55);
        }
        .success-banner {
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            border-radius: 14px;
            padding: 14px 16px;
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 16px;
        }
        .error-banner {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 0.84rem;
            margin-bottom: 14px;
        }
        .wa-fab {
            position: fixed;
            bottom: 18px;
            left: 18px;
            z-index: 40;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 999px;
            background: #16a34a;
            color: #ffffff;
            font-weight: 800;
            font-size: 0.88rem;
            text-decoration: none;
            box-shadow: 0 12px 26px -6px rgba(22, 163, 74, 0.55);
        }
        .credit {
            text-align: center;
            margin-top: 28px;
            font-size: 0.78rem;
            color: #64748b;
        }
        @media (max-width: 820px) {
            .layout-grid { grid-template-columns: minmax(0, 1fr); }
            .form-card { position: static; }
            .hero-media { height: 240px; }
            .hero-content { padding: 20px 18px 22px; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="wrap topbar-inner">
            <div class="agency-brand">
                <img src="{{ $logoUrl }}" alt="{{ $tenant?->name ?? 'TOURISM-SALES' }}">
                <div>
                    <div style="font-weight: 800; font-size: 1rem;">{{ $tenant?->name }}</div>
                    @if ($tenant?->phone || $tenant?->email)
                        <div style="font-size: 0.78rem; color: #94a3b8;" dir="ltr">
                            {{ implode(' · ', array_filter([$tenant?->phone, $tenant?->email])) }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="lang-switch notranslate" translate="no">
                @foreach (['he' => 'עב', 'ar' => 'عربي', 'en' => 'EN'] as $code => $label)
                    <a
                        href="{{ route('package.public.show', ['token' => $package->public_token, 'lang' => $code]) }}"
                        class="{{ $locale === $code ? 'active' : '' }}"
                    >{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </header>

    <main class="wrap">
        {{-- Hero Card --}}
        <section class="hero-card {{ $imageUrl ? 'hero-with-img' : '' }}">
            @if ($imageUrl)
                <div class="hero-media">
                    <img src="{{ $imageUrl }}" alt="{{ $package->title }}">
                </div>
            @endif

            <div class="hero-content">
                <div class="hero-top-row">
                    <div>
                        <h1 class="hero-title">{{ $package->title }}</h1>
                        <div class="hero-meta">
                            @if ($localizedDest)
                                <span>📍 {{ $localizedDest }}</span>
                            @endif
                            @if ($datesLabel)
                                <span>📅 {{ $datesLabel }}</span>
                            @endif
                            @if ($nights)
                                <span>🌙 {{ $nights }} {{ __('ui.package_nights') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="price-pill">
                        <strong dir="ltr">{{ $package->formatted_price }}</strong>
                        @if ($package->price_note)
                            <small>{{ $package->price_note }}</small>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <div class="layout-grid">
            {{-- Left / Main Column: Details, Flights, Hotels --}}
            <div class="stack">
                @if (filled($package->description) || count($includes) > 0)
                    <section class="card">
                        <h2>✨ {{ __('ui.package_about_heading') }}</h2>
                        @if (filled($package->description))
                            <div style="font-size: 0.94rem; color: #334155;">
                                {!! nl2br(e((string) $package->description)) !!}
                            </div>
                        @endif

                        @if (count($includes) > 0)
                            <div class="includes-grid">
                                @foreach ($includes as $inc)
                                    <span class="include-chip">✓ {{ $inc }}</span>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                @if (count($flights) > 0)
                    <section class="card">
                        <h2>✈️ {{ __('ui.flights') }}</h2>
                        @foreach ($flights as $flight)
                            @php
                                $fromAp = ! empty($flight['from_airport']) ? $aviation->localizeAirport($flight['from_airport'], $locale) : null;
                                $toAp = ! empty($flight['to_airport']) ? $aviation->localizeAirport($flight['to_airport'], $locale) : null;
                                $typeKey = $flight['type'] ?? 'outbound';
                            @endphp
                            <div class="item-row">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                    <span class="badge-amber">{{ __('ui.' . $typeKey) }}</span>
                                    @if (! empty($flight['airline']) || ! empty($flight['flight_number']))
                                        <span style="font-size: 0.84rem; font-weight: 700; color: #334155;">
                                            {{ trim(($flight['airline'] ?? '') . ' ' . ($flight['flight_number'] ?? '')) }}
                                        </span>
                                    @endif
                                </div>
                                @if ($fromAp || $toAp)
                                    <div style="font-weight: 800; font-size: 0.94rem; margin-top: 6px; color: #0f172a;">
                                        {{ $fromAp ?: '–' }} ➔ {{ $toAp ?: '–' }}
                                    </div>
                                @endif
                                @if (! empty($flight['departure_time']) || ! empty($flight['arrival_time']))
                                    <div style="font-size: 0.82rem; color: #475569; margin-top: 4px;" dir="ltr">
                                        @if (! empty($flight['departure_time']))
                                            🛫 {{ \Carbon\Carbon::parse($flight['departure_time'])->format('d/m/Y H:i') }}
                                        @endif
                                        @if (! empty($flight['arrival_time']))
                                            &nbsp;·&nbsp; 🛬 {{ \Carbon\Carbon::parse($flight['arrival_time'])->format('d/m/Y H:i') }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endif

                @if (count($hotels) > 0)
                    @php
                        $stayTypes = collect($hotels)->map(fn ($h) => ($h['type'] ?? 'hotel') === 'apartment' ? 'apartment' : 'hotel')->unique();
                        $stayHeading = match (true) {
                            $stayTypes->contains('apartment') && $stayTypes->contains('hotel') => __('ui.hotel_and_apartment_stay_heading'),
                            $stayTypes->contains('apartment') => __('ui.apartment_stay_heading'),
                            default => __('ui.hotel_stay_heading'),
                        };
                    @endphp
                    <section class="card">
                        <h2>{{ $stayTypes->contains('apartment') && ! $stayTypes->contains('hotel') ? '🏠' : '🏨' }} {{ $stayHeading }}</h2>
                        @foreach ($hotels as $hotel)
                            @php
                                $isApt = ($hotel['type'] ?? 'hotel') === 'apartment';
                            @endphp
                            <div class="item-row">
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span class="badge-amber">
                                        {{ $isApt ? __('ui.accommodation_type_apartment') : __('ui.accommodation_type_hotel') }}
                                    </span>
                                    <span style="font-weight: 800; font-size: 0.96rem;">{{ $hotel['name'] ?? '–' }}</span>
                                </div>
                                @if (! empty($hotel['address']))
                                    <div style="font-size: 0.84rem; color: #334155; margin-top: 4px;">
                                        📍 {{ $hotel['address'] }}
                                    </div>
                                @endif
                                @if (! empty($hotel['from']) || ! empty($hotel['rooms']))
                                    <div style="font-size: 0.83rem; color: #475569; margin-top: 4px; display: flex; gap: 14px; flex-wrap: wrap;">
                                        @if (! empty($hotel['from']))
                                            <span>📅 {{ \Carbon\Carbon::parse($hotel['from'])->format('d/m/Y') }}@if (! empty($hotel['until'])) – {{ \Carbon\Carbon::parse($hotel['until'])->format('d/m/Y') }}@endif</span>
                                        @endif
                                        @if (! empty($hotel['rooms']))
                                            <span>🛏 {{ $hotel['rooms'] }} {{ __('ui.rooms') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endif
            </div>

            {{-- Right Column: Registration Form + WhatsApp Button --}}
            <aside class="form-card" id="register-form">
                <h2 style="margin: 0 0 4px; font-size: 1.15rem; font-weight: 800;">
                    📝 {{ __('ui.package_register_heading') }}
                </h2>
                <p style="margin: 0 0 16px; font-size: 0.84rem; color: #64748b;">
                    {{ __('ui.package_register_subtitle') }}
                </p>

                @if (session('package_registered_success'))
                    <div class="success-banner">
                        ✓ {{ __('ui.package_register_success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="error-banner">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('package.public.register', ['token' => $package->public_token, 'lang' => $locale]) }}">
                    @csrf

                    <div class="field">
                        <label for="lead_name">{{ __('ui.name') }} *</label>
                        <input id="lead_name" type="text" name="name" value="{{ old('name') }}" required maxlength="160">
                    </div>

                    <div class="field">
                        <label for="lead_phone">{{ __('ui.phone') }} *</label>
                        <input id="lead_phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="64" dir="ltr">
                    </div>

                    <div class="field">
                        <label for="lead_email">{{ __('ui.email') }}</label>
                        <input id="lead_email" type="email" name="email" value="{{ old('email') }}" maxlength="160" dir="ltr">
                    </div>

                    <div class="field">
                        <label for="lead_passengers">{{ __('ui.package_passengers_count') }}</label>
                        <input id="lead_passengers" type="number" name="passengers_count" value="{{ old('passengers_count', 2) }}" min="1" max="30" dir="ltr">
                    </div>

                    <div class="field">
                        <label for="lead_notes">{{ __('ui.notes') }}</label>
                        <textarea id="lead_notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="btn-gold">
                        ✨ {{ __('ui.package_register_submit_btn') }}
                    </button>
                </form>

                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn-wa">
                        💬 {{ __('ui.package_whatsapp_btn') }}
                    </a>
                @endif
            </aside>
        </div>

        <div class="credit">
            {{ $tenant?->name }} · Powered by <strong>TOURISM-SALES</strong>
        </div>
    </main>

    @if ($waUrl)
        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="wa-fab">
            <span>💬</span>
            <span>{{ __('ui.package_whatsapp_btn') }}</span>
        </a>
    @endif
</body>
</html>
