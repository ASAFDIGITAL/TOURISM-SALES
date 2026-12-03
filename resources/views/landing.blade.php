<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TOURISM-SALES — {{ __('ui.landing_meta_title') }}</title>
    <meta name="description" content="{{ __('ui.landing_meta_desc') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#F59E0B">
    <meta name="apple-mobile-web-app-title" content="TOURISM-SALES">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <script>
        if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
            window.location.replace('/agent');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if ($locale === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 84px; overflow-x: clip; }
        body {
            margin: 0;
            overflow-x: clip;
            width: 100%;
            @if ($locale === 'ar')
                font-family: 'Cairo', sans-serif;
            @else
                font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            @endif
            background: #f8fafc;
            color: #0f172a;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        .container { max-width: 1180px; margin: 0 auto; padding: 0 20px; width: 100%; }

        /* Navbar */
        .nav {
            position: sticky;
            top: 0;
            z-index: 60;
            background: rgba(15, 23, 42, 0.94);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 8px 24px -12px rgba(15, 23, 42, 0.55);
        }
        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            height: 72px;
        }
        .nav-logo img { height: 36px; display: block; }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 24px;
            font-size: 0.9rem;
            font-weight: 600;
            color: #cbd5e1;
        }
        .nav-links a:hover { color: #fbbf24; }
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .lang-group {
            display: inline-flex;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 9px;
            padding: 3px;
            gap: 2px;
        }
        .lang-btn {
            border: none;
            background: transparent;
            color: #cbd5e1;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 7px;
            cursor: pointer;
            font-family: inherit;
        }
        .lang-btn.active {
            background: #f59e0b;
            color: #0f172a;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 11px;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            border: none;
            transition: transform 0.16s ease, box-shadow 0.16s ease, background 0.16s ease;
            font-family: inherit;
            white-space: nowrap;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn-primary {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            box-shadow: 0 8px 20px -6px rgba(245, 158, 11, 0.55);
        }
        .btn-outline-light {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        .btn-outline-light:hover { background: rgba(255, 255, 255, 0.15); }
        .btn-dark {
            background: #0f172a;
            color: #ffffff;
        }
        .btn-lg { padding: 14px 26px; font-size: 0.96rem; border-radius: 13px; }

        /* Hero */
        .hero {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 20% 20%, rgba(245, 158, 11, 0.22), transparent 48%),
                linear-gradient(155deg, rgba(11, 19, 32, 0.88) 0%, rgba(15, 23, 42, 0.72) 52%, rgba(15, 23, 42, 0.90) 100%),
                url('{{ asset('images/hero-tourism-bg.jpg') }}') center center / cover no-repeat;
            color: #ffffff;
            padding: 72px 0 84px;
        }
        .hero .container {
            position: relative;
            z-index: 2;
        }
        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(0, 0.92fr);
            gap: 44px;
            align-items: center;
        }
        .hero-grid > * { min-width: 0; }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 9999px;
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.35);
            color: #fbbf24;
            font-size: 0.8rem;
            font-weight: 700;
            margin-bottom: 18px;
        }
        .hero h1 {
            margin: 0;
            font-size: clamp(2rem, 4vw, 3.05rem);
            line-height: 1.18;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .hero h1 span { color: #f59e0b; }
        .hero p {
            margin: 18px 0 28px;
            font-size: 1.05rem;
            color: #cbd5e1;
            max-width: 560px;
        }
        .hero-ctas {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .hero-trust {
            margin-top: 26px;
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
            font-size: 0.82rem;
            color: #94a3b8;
            font-weight: 600;
        }
        .hero-trust span { display: inline-flex; align-items: center; gap: 6px; }
        .hero-trust b { color: #34d399; }

        /* Mockup Card */
        .mockup {
            position: relative;
            background: #131f33;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 30px 65px -15px rgba(0, 0, 0, 0.55);
        }
        .mockup-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .mockup-dots { display: flex; gap: 6px; }
        .mockup-dots i { width: 10px; height: 10px; border-radius: 9999px; display: block; }
        .mockup-kpis {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }
        .mockup-kpi {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-top: 3px solid #f59e0b;
            border-radius: 12px;
            padding: 12px;
        }
        .mockup-kpi small { color: #94a3b8; font-size: 0.7rem; display: block; }
        .mockup-kpi strong { font-size: 1.15rem; color: #ffffff; display: block; margin-top: 3px; }
        .mockup-chart {
            background: rgba(255, 255, 255, 0.04);
            border-radius: 12px;
            padding: 14px;
            display: flex;
            align-items: flex-end;
            gap: 10px;
            height: 118px;
            margin-bottom: 14px;
        }
        .mockup-chart span {
            flex: 1;
            border-radius: 6px 6px 2px 2px;
            background: linear-gradient(180deg, #f59e0b 0%, rgba(245, 158, 11, 0.3) 100%);
        }
        .mockup-push {
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(245, 158, 11, 0.4);
            border-radius: 14px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .mockup-push-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #f59e0b;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            flex-shrink: 0;
        }

        /* Sections */
        .section { padding: 76px 0; }
        .section-alt { background: #ffffff; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
        .section-head { text-align: center; max-width: 680px; margin: 0 auto 48px; }
        .section-eyebrow {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 800;
            color: #d97706;
            background: #fef3c7;
            padding: 4px 12px;
            border-radius: 9999px;
            margin-bottom: 10px;
        }
        .section-head h2 {
            margin: 0;
            font-size: clamp(1.6rem, 3vw, 2.3rem);
            font-weight: 800;
            color: #0f172a;
        }
        .section-head p { margin: 10px 0 0; color: #64748b; font-size: 0.98rem; }

        /* Features Grid */
        .fx-live-strip {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 12px;
            font-size: 0.78rem;
            font-weight: 700;
            color: #059669;
        }
        .fx-live-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #10b981;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.18);
            display: inline-block;
        }
        .fx-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .fx-rate-card {
            display: flex;
            align-items: center;
            gap: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px 18px;
            cursor: pointer;
            text-align: inherit;
            font-family: inherit;
            width: 100%;
            transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }
        .fx-rate-card:hover,
        .fx-rate-card.is-active {
            transform: translateY(-2px);
            background: #ffffff;
            border-color: #f59e0b;
            box-shadow: 0 12px 26px -12px rgba(15, 23, 42, 0.16);
        }
        .fx-icon-box {
            flex-shrink: 0;
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            line-height: 1;
        }
        .fx-icon-flag { font-size: 1.2rem; line-height: 1; }
        .fx-icon-sym { font-size: 0.74rem; font-weight: 800; line-height: 1; }
        .fx-card-body { min-width: 0; flex: 1; }
        .fx-card-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
        }
        .fx-card-code { font-size: 0.96rem; font-weight: 800; color: #0f172a; letter-spacing: 0.02em; }
        .fx-card-rate { font-size: 1.18rem; font-weight: 800; color: #059669; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .fx-card-sub {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 3px;
            font-size: 0.76rem;
            color: #64748b;
        }
        .fx-card-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .fx-spark-wrap {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }
        .fx-trend-pill {
            font-size: 0.68rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            padding: 2px 7px;
            border-radius: 9999px;
            white-space: nowrap;
        }
        .fx-trend-up { background: rgba(16, 185, 129, 0.15); color: #059669; }
        .fx-trend-down { background: rgba(244, 63, 94, 0.14); color: #e11d48; }
        .fx-trend-flat { background: rgba(148, 163, 184, 0.18); color: #64748b; }

        .fx-pro-shell {
            background: linear-gradient(135deg, #0f172a 0%, #16243d 100%);
            border: 1px solid rgba(245, 158, 11, 0.35);
            border-radius: 22px;
            padding: 22px;
            color: #ffffff;
            display: grid;
            grid-template-columns: minmax(290px, 1fr) minmax(330px, 1.32fr);
            gap: 20px;
            box-shadow: 0 22px 48px -20px rgba(15, 23, 42, 0.55);
        }
        .fx-pro-calc,
        .fx-pro-chart {
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .fx-pro-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .fx-conv-heading {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            font-weight: 800;
            color: #fbbf24;
            white-space: nowrap;
        }
        .fx-field-card {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 13px;
            padding: 11px 13px;
        }
        .fx-field-card-result {
            border-color: rgba(245, 158, 11, 0.5);
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.14) 0%, rgba(15, 23, 42, 0.78) 70%);
        }
        .fx-field-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.74rem;
            font-weight: 700;
            color: #94a3b8;
            margin-bottom: 7px;
        }
        .fx-field-row {
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .fx-conv-input {
            flex: 1;
            min-width: 0;
            height: 44px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-size: 1.18rem;
            font-weight: 800;
            font-family: inherit;
            font-variant-numeric: tabular-nums;
            outline: none;
        }
        .fx-conv-input:focus { border-color: #f59e0b; background: rgba(255, 255, 255, 0.13); }
        .fx-select-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
        }
        .fx-conv-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            height: 44px;
            width: 180px;
            padding-inline-start: 11px;
            padding-inline-end: 32px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            outline: none;
        }
        .fx-conv-select option {
            background: #0f172a;
            color: #ffffff;
        }
        .fx-conv-select:focus { border-color: #f59e0b; }
        .fx-select-chevron {
            position: absolute;
            inset-inline-end: 10px;
            width: 16px;
            height: 16px;
            color: #cbd5e1;
            pointer-events: none;
        }
        .fx-presets {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 9px;
        }
        .fx-preset-btn {
            padding: 3px 10px;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.06);
            color: #e2e8f0;
            font-size: 0.72rem;
            font-weight: 700;
            font-family: inherit;
            font-variant-numeric: tabular-nums;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .fx-preset-btn:hover {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.22);
            color: #fde68a;
        }
        .fx-mid-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .fx-swap-btn {
            height: 36px;
            padding: 0 13px;
            border-radius: 9999px;
            border: 1px solid rgba(245, 158, 11, 0.5);
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            font-size: 0.84rem;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .fx-swap-btn:hover { background: #f59e0b; color: #0f172a; }
        .fx-unit-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            font-size: 0.75rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #e2e8f0;
            line-height: 1.35;
        }
        .fx-unit-inv {
            font-size: 0.69rem;
            color: #94a3b8;
        }
        .fx-conv-result {
            flex: 1;
            min-width: 0;
            font-size: 1.42rem;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
            color: #fbbf24;
            overflow-x: auto;
            white-space: nowrap;
            scrollbar-width: none;
        }
        .fx-copy-btn {
            padding: 2px 10px;
            border-radius: 9999px;
            border: 1px solid rgba(245, 158, 11, 0.5);
            background: rgba(245, 158, 11, 0.16);
            color: #fde68a;
            font-size: 0.71rem;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .fx-copy-btn:hover { background: #f59e0b; color: #0f172a; }

        .fx-range-tabs {
            display: inline-flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.08);
            padding: 3px;
            border-radius: 10px;
            gap: 3px;
        }
        .fx-range-btn {
            padding: 4px 10px;
            border-radius: 7px;
            border: none;
            background: transparent;
            color: #cbd5e1;
            font-size: 0.74rem;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .fx-range-btn.is-active {
            background: #f59e0b;
            color: #0f172a;
        }
        .fx-chart-hero {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .fx-chart-big-rate {
            font-size: 1.45rem;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
            color: #ffffff;
        }
        .fx-chart-hover {
            font-size: 0.75rem;
            font-weight: 700;
            color: #94a3b8;
            min-height: 20px;
        }
        .fx-svg-box {
            background: rgba(2, 6, 23, 0.55);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 13px;
            padding: 10px 10px 7px;
        }
        .fx-svg-row {
            display: flex;
            align-items: stretch;
            gap: 6px;
        }
        .fx-yaxis {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 12px 0;
            font-size: 0.68rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #94a3b8;
            text-align: right;
            flex-shrink: 0;
        }
        .fx-xaxis {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 5px 8px 0 46px;
            font-size: 0.69rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #94a3b8;
        }
        .fx-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .fx-stat-box {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 11px;
            padding: 8px 10px;
            text-align: center;
        }
        .fx-stat-k { font-size: 0.68rem; font-weight: 700; color: #94a3b8; }
        .fx-stat-v { font-size: 0.86rem; font-weight: 800; color: #f8fafc; font-variant-numeric: tabular-nums; margin-top: 2px; }
        .fx-extra-wrap {
            margin-top: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .fx-extra-label {
            width: 100%;
            text-align: center;
            font-size: 0.78rem;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 4px;
        }
        .fx-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 9999px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
            font-size: 0.76rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease, color 0.15s ease;
        }
        .fx-pill:hover {
            border-color: #f59e0b;
            background: #fffbeb;
            color: #0f172a;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .feature-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }
        .feature-card:hover {
            transform: translateY(-3px);
            border-color: rgba(245, 158, 11, 0.5);
            box-shadow: 0 14px 30px -12px rgba(15, 23, 42, 0.12);
        }
        .feature-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #0f172a;
            color: #f59e0b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }
        .feature-card h3 { margin: 0 0 8px; font-size: 1.05rem; font-weight: 800; color: #0f172a; }
        .feature-card p { margin: 0; font-size: 0.88rem; color: #64748b; }

        /* Pricing */
        .billing-toggle-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 36px;
        }
        .billing-toggle {
            display: inline-flex;
            background: #e2e8f0;
            border-radius: 12px;
            padding: 4px;
            gap: 4px;
        }
        .billing-opt {
            border: none;
            background: transparent;
            padding: 9px 18px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 0.88rem;
            color: #475569;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .billing-opt.active {
            background: #0f172a;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }
        .save-pill {
            background: #10b981;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 9999px;
        }
        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            align-items: stretch;
        }
        .plan-card.custom-plan {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border: 1.5px dashed #cbd5e1;
        }
        .btn-whatsapp-cta {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: #ffffff;
            box-shadow: 0 8px 20px -6px rgba(22, 163, 74, 0.5);
        }
        .btn-whatsapp-cta:hover {
            filter: brightness(1.05);
            transform: translateY(-1px);
        }
        @media (max-width: 1120px) {
            .pricing-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .plan-card {
            position: relative;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 28px 24px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.06);
        }
        .plan-card.featured {
            background: linear-gradient(180deg, #0f172a 0%, #162238 100%);
            color: #ffffff;
            border: 2px solid #f59e0b;
            box-shadow: 0 24px 50px -15px rgba(15, 23, 42, 0.38);
            transform: translateY(-6px);
        }
        .plan-ribbon {
            position: absolute;
            top: -13px;
            inset-inline-start: 24px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #0f172a;
            font-size: 0.74rem;
            font-weight: 800;
            padding: 4px 12px;
            border-radius: 9999px;
        }
        .plan-name { font-size: 1.25rem; font-weight: 800; margin: 0 0 6px; }
        .plan-desc { font-size: 0.85rem; color: #64748b; margin: 0 0 18px; min-height: 44px; }
        .plan-card.featured .plan-desc { color: #cbd5e1; }
        .plan-price-row { display: flex; align-items: baseline; gap: 6px; margin-bottom: 4px; }
        .plan-price { font-size: 2.4rem; font-weight: 800; line-height: 1; }
        .plan-period { font-size: 0.86rem; color: #64748b; font-weight: 600; }
        .plan-card.featured .plan-period { color: #94a3b8; }
        .plan-annual-note { font-size: 0.78rem; color: #10b981; font-weight: 700; min-height: 20px; margin-bottom: 18px; }
        .plan-list {
            list-style: none;
            padding: 18px 0;
            margin: 0 0 20px;
            border-top: 1px solid #e2e8f0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 0.86rem;
        }
        .plan-card.featured .plan-list { border-top-color: rgba(255, 255, 255, 0.12); }
        .plan-list li { display: flex; align-items: flex-start; gap: 9px; }
        .plan-check { color: #10b981; font-weight: 800; flex-shrink: 0; }
        .plan-addons {
            margin-top: 28px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 16px;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        /* FAQ */
        .faq-list { max-width: 780px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }
        .faq-item {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 22px;
        }
        .faq-item summary {
            font-weight: 700;
            font-size: 0.98rem;
            cursor: pointer;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .faq-item p { margin: 10px 0 0; font-size: 0.9rem; color: #475569; }

        /* CTA Banner & Footer */
        .cta-box {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border-radius: 22px;
            padding: 48px 32px;
            text-align: center;
            color: #ffffff;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .cta-box h2 { margin: 0 0 10px; font-size: clamp(1.5rem, 3vw, 2.1rem); font-weight: 800; }
        .cta-box p { margin: 0 auto 24px; color: #cbd5e1; max-width: 560px; }
        .footer {
            background: #0b1320;
            color: #94a3b8;
            padding: 36px 0;
            font-size: 0.85rem;
        }
        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .wa-float {
            position: fixed;
            bottom: 22px;
            left: 22px;
            z-index: 45;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 9999px;
            background: #16a34a;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.86rem;
            box-shadow: 0 12px 26px -6px rgba(22, 163, 74, 0.55);
        }
        .wa-float:hover { transform: translateY(-2px); }

        /* Interactive WhatsApp Automation Showcase */
        .wa-showcase {
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 55%, #0f172a 100%);
            border-radius: 24px;
            padding: 36px;
            color: #ffffff;
            border: 1px solid rgba(245, 158, 11, 0.28);
            box-shadow: 0 28px 60px -24px rgba(15, 23, 42, 0.55);
        }
        .wa-showcase-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
            gap: 32px;
            align-items: center;
        }
        .wa-flow-steps {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .wa-flow-step {
            text-align: start;
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 16px;
            padding: 16px 18px;
            color: #cbd5e1;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            font-family: inherit;
        }
        .wa-flow-step:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(245, 158, 11, 0.45);
        }
        .wa-flow-step.is-active {
            background: rgba(245, 158, 11, 0.12);
            border-color: #f59e0b;
            color: #ffffff;
            box-shadow: 0 12px 28px -14px rgba(245, 158, 11, 0.55);
        }
        .wa-flow-num {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(148, 163, 184, 0.18);
            color: #e2e8f0;
            font-weight: 800;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.25s ease;
        }
        .wa-flow-step.is-active .wa-flow-num {
            background: #f59e0b;
            color: #0f172a;
        }
        .wa-flow-step h4 {
            margin: 0 0 4px;
            font-size: 0.98rem;
            font-weight: 800;
            color: #ffffff;
        }
        .wa-flow-step p {
            margin: 0;
            font-size: 0.84rem;
            line-height: 1.5;
            color: #cbd5e1;
        }
        .wa-stage {
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 20px;
            padding: 24px;
            min-height: 360px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .wa-scene {
            display: none;
            width: 100%;
            animation: waSceneFade 0.4s ease;
        }
        .wa-scene.is-active {
            display: block;
        }
        @keyframes waSceneFade {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Scene 1: Animated QR Scanner */
        .wa-qr-demo {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }
        .wa-qr-frame {
            width: 186px;
            height: 186px;
            background: #ffffff;
            border-radius: 18px;
            padding: 16px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 18px 40px -12px rgba(0, 0, 0, 0.5);
        }
        .wa-qr-grid {
            width: 100%;
            height: 100%;
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
        }
        .wa-qr-cell {
            background: #0f172a;
            border-radius: 2px;
        }
        .wa-qr-cell.w { background: transparent; }
        .wa-qr-laser {
            position: absolute;
            left: 10px;
            right: 10px;
            height: 3px;
            background: linear-gradient(90deg, transparent, #10b981, #34d399, #10b981, transparent);
            box-shadow: 0 0 14px 3px rgba(16, 185, 129, 0.75);
            animation: waScanBeam 2.2s ease-in-out infinite;
        }
        @keyframes waScanBeam {
            0%, 100% { top: 14px; }
            50% { top: 168px; }
        }
        .wa-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 9999px;
            background: rgba(16, 185, 129, 0.16);
            border: 1px solid rgba(52, 211, 153, 0.45);
            color: #6ee7b7;
            font-size: 0.84rem;
            font-weight: 700;
        }
        .wa-pulse-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: waPulseRing 1.6s infinite;
        }
        @keyframes waPulseRing {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        /* Scene 2: Campaign Builder & Anti-Ban Pacing */
        .wa-camp-card {
            background: #1e293b;
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 16px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .wa-camp-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            background: rgba(15, 23, 42, 0.65);
            border-radius: 11px;
            font-size: 0.84rem;
        }
        .wa-camp-bar {
            width: 100%;
            height: 10px;
            border-radius: 9999px;
            background: rgba(148, 163, 184, 0.2);
            overflow: hidden;
        }
        .wa-camp-bar-fill {
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, #f59e0b, #10b981);
            animation: waProgressFlow 3s ease-in-out infinite;
        }
        @keyframes waProgressFlow {
            0% { width: 22%; }
            55% { width: 88%; }
            100% { width: 100%; }
        }
        /* Scene 3: Animated WhatsApp Phone Mockup */
        .wa-phone {
            max-width: 310px;
            margin: 0 auto;
            background: #0b141a;
            border: 3px solid #334155;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 44px -12px rgba(0, 0, 0, 0.65);
        }
        .wa-phone-head {
            background: #1f2c34;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .wa-phone-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #0f172a;
            font-weight: 800;
            font-size: 0.78rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .wa-phone-body {
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background-image: radial-gradient(rgba(255,255,255,0.04) 1px, transparent 1px);
            background-size: 16px 16px;
        }
        .wa-bubble {
            background: #005c4b;
            color: #e9edef;
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 0.78rem;
            line-height: 1.48;
            animation: waPopIn 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .wa-bubble.b2 { animation-delay: 0.45s; }
        .wa-bubble-img {
            height: 76px;
            border-radius: 8px;
            background: linear-gradient(135deg, #f59e0b 0%, #ea580c 48%, #0f172a 100%);
            margin-bottom: 8px;
            display: flex;
            align-items: flex-end;
            padding: 8px 10px;
            font-weight: 800;
            font-size: 0.8rem;
            color: #ffffff;
        }
        .wa-bubble-pdf {
            display: flex;
            align-items: center;
            gap: 9px;
            background: rgba(0, 0, 0, 0.25);
            border-radius: 8px;
            padding: 8px 10px;
        }
        .wa-bubble-meta {
            display: flex;
            justify-content: flex-end;
            gap: 4px;
            font-size: 0.65rem;
            color: #99d5c9;
            margin-top: 4px;
        }
        @keyframes waPopIn {
            from { opacity: 0; transform: scale(0.92) translateY(8px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        /* Animated Counters & Why Choose Us */
        .counters-band {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            padding: 58px 0;
            color: #ffffff;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .counters-head {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 32px;
        }
        .counters-head h2 {
            font-size: clamp(1.45rem, 2.6vw, 2.05rem);
            font-weight: 800;
            margin: 10px 0 10px;
            color: #ffffff;
        }
        .counters-head p {
            margin: 0;
            font-size: 0.94rem;
            color: #cbd5e1;
        }
        .counters-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .counter-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(245, 158, 11, 0.25);
            border-radius: 16px;
            padding: 22px 16px;
            text-align: center;
            backdrop-filter: blur(6px);
        }
        .counter-val {
            font-size: clamp(1.85rem, 3vw, 2.4rem);
            font-weight: 900;
            color: #fbbf24;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
            direction: ltr;
            display: inline-block;
        }
        .counter-label {
            margin-top: 8px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #e2e8f0;
        }
        .why-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }
        .why-card {
            background: rgba(15, 23, 42, 0.55);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 14px;
            padding: 18px 16px;
        }
        .why-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            margin-bottom: 10px;
        }
        .why-card h3 {
            margin: 0 0 6px;
            font-size: 0.94rem;
            font-weight: 800;
            color: #ffffff;
        }
        .why-card p {
            margin: 0;
            font-size: 0.8rem;
            line-height: 1.55;
            color: #94a3b8;
        }

        /* Testimonials Carousel */
        .reviews-wrap {
            position: relative;
        }
        .reviews-viewport {
            overflow: hidden;
            border-radius: 18px;
        }
        .reviews-track {
            display: flex;
            transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
            direction: ltr;
        }
        .review-slide {
            flex: 0 0 33.3333%;
            padding: 0 10px;
            box-sizing: border-box;
        }
        .review-card {
            height: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 10px 26px -16px rgba(15, 23, 42, 0.18);
            direction: {{ $isRtl ? 'rtl' : 'ltr' }};
            text-align: {{ $isRtl ? 'right' : 'left' }};
        }
        .review-stars {
            color: #f59e0b;
            font-size: 0.95rem;
            letter-spacing: 2px;
        }
        .review-quote {
            margin: 0;
            font-size: 0.88rem;
            line-height: 1.65;
            color: #334155;
        }
        .review-author {
            display: flex;
            align-items: center;
            gap: 11px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
        }
        .review-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: #fbbf24;
            font-weight: 800;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .review-author strong {
            display: block;
            font-size: 0.88rem;
            color: #0f172a;
        }
        .review-author span {
            font-size: 0.76rem;
            color: #64748b;
        }
        .reviews-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 22px;
        }
        .rev-nav-btn {
            width: 38px;
            height: 38px;
            border-radius: 9999px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-weight: 800;
            font-size: 1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .rev-nav-btn:hover {
            background: #0f172a;
            color: #fbbf24;
            border-color: #0f172a;
        }
        .rev-dots {
            display: flex;
            gap: 7px;
        }
        .rev-dot {
            width: 9px;
            height: 9px;
            border-radius: 9999px;
            border: 0;
            background: #cbd5e1;
            cursor: pointer;
            padding: 0;
            transition: all 0.25s ease;
        }
        .rev-dot.is-active {
            width: 24px;
            background: #f59e0b;
        }

        @media (max-width: 960px) {
            .hero-grid, .features-grid, .pricing-grid, .wa-showcase-grid { grid-template-columns: minmax(0, 1fr); }
            .counters-grid, .why-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .review-slide { flex: 0 0 50%; }
            .fx-cards-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .fx-pro-shell { grid-template-columns: minmax(0, 1fr); padding: 16px; gap: 14px; }
            .plan-card.featured { transform: none; }
            .nav-links { display: none; }
        }

        @media (max-width: 640px) {
            .container { padding: 0 16px; }
            .nav-inner { height: 62px; gap: 8px; }
            .nav-logo img { height: 26px; }
            .nav-actions { gap: 6px; }
            .nav-cta-trial { display: none; }
            .lang-btn { padding: 4px 6px; font-size: 0.7rem; }
            .nav-actions .btn { padding: 7px 11px; font-size: 0.78rem; border-radius: 9px; }
            .hero { padding: 36px 0 48px; }
            .hero-badge { font-size: 0.74rem; padding: 5px 11px; max-width: 100%; }
            .hero h1 { font-size: 1.75rem; }
            .hero p { font-size: 0.94rem; margin: 14px 0 22px; }
            .hero-ctas { flex-direction: column; align-items: stretch; }
            .hero-ctas .btn-lg { width: 100%; padding: 13px 18px; }
            .mockup { padding: 14px; border-radius: 16px; }
            .mockup-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
            .mockup-kpi { padding: 8px 6px; }
            .mockup-kpi small { font-size: 0.62rem; }
            .mockup-kpi strong { font-size: 0.86rem; }
            .mockup-chart { height: 90px; padding: 10px; gap: 6px; }
            .section { padding: 48px 0; }
            .fx-cards-grid { grid-template-columns: minmax(0, 1fr); gap: 10px; }
            .fx-pro-shell { padding: 14px; }
            .fx-pro-calc, .fx-pro-chart { padding: 14px; }
            .fx-field-row { flex-direction: column; align-items: stretch; }
            .fx-select-wrap, .fx-conv-select { width: 100%; }
            .fx-xaxis { padding-left: 38px; }
            .billing-toggle { flex-wrap: wrap; justify-content: center; }
            .billing-opt { padding: 8px 12px; font-size: 0.8rem; }
            .plan-card { padding: 22px 18px; }
            .plan-addons { padding: 16px; }
            .plan-addons .btn { width: 100%; }
            .cta-box { padding: 32px 18px; }
            .counters-grid, .why-grid { grid-template-columns: 1fr; }
            .review-slide { flex: 0 0 100%; }
            .wa-float { bottom: 14px; left: 14px; padding: 9px 14px; font-size: 0.8rem; }
        }
    </style>
</head>
<body>
    {{-- Sticky Navbar --}}
    <header class="nav">
        <div class="container nav-inner">
            <a href="{{ route('landing') }}" class="nav-logo">
                <img src="{{ asset('images/logo-dark.png') }}" alt="TOURISM-SALES">
            </a>

            <nav class="nav-links">
                <a href="#features">{{ __('ui.landing_nav_features') }}</a>
                <a href="#pricing">{{ __('ui.landing_nav_pricing') }}</a>
                <a href="#faq">{{ __('ui.landing_nav_faq') }}</a>
                <a href="#currencies">{{ __('ui.landing_nav_currencies') }}</a>
            </nav>

            <div class="nav-actions">
                <div class="lang-group notranslate" translate="no">
                    @foreach (['he' => 'עב', 'ar' => 'عربي', 'en' => 'EN'] as $code => $label)
                        <form method="POST" action="{{ route('locale.switch', $code) }}" style="margin:0;">
                            @csrf
                            <button type="submit" translate="no" class="lang-btn notranslate {{ $locale === $code ? 'active' : '' }}">{{ $label }}</button>
                        </form>
                    @endforeach
                </div>
                <a href="/agent/login" class="btn btn-outline-light">{{ __('ui.login_btn') }}</a>
                <a href="{{ route('register.show') }}" class="btn btn-primary nav-cta-trial">{{ __('ui.start_free_trial_short') }}</a>
            </div>
        </div>
    </header>

    {{-- Hero --}}
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <div class="hero-badge">✦ {{ __('ui.landing_hero_badge') }}</div>
                <h1>{{ __('ui.landing_hero_title_1') }} <span>{{ __('ui.landing_hero_title_highlight') }}</span></h1>
                <p>{{ __('ui.landing_hero_desc') }}</p>

                <div class="hero-ctas">
                    <a href="{{ route('register.show') }}" class="btn btn-primary btn-lg">
                        {{ __('ui.start_14_day_trial') }}
                    </a>
                    <a href="#pricing" class="btn btn-outline-light btn-lg">
                        {{ __('ui.view_packages') }}
                    </a>
                </div>

                <div class="hero-trust">
                    <span><b>✓</b> {{ __('ui.no_credit_card_required') }}</span>
                    <span><b>✓</b> {{ __('ui.instant_setup') }}</span>
                    <span><b>✓</b> {{ __('ui.he_ar_en_support') }}</span>
                </div>
            </div>

            <div class="mockup">
                <div class="mockup-bar">
                    <div class="mockup-dots">
                        <i style="background:#f43f5e;"></i>
                        <i style="background:#f59e0b;"></i>
                        <i style="background:#10b981;"></i>
                    </div>
                    <span class="notranslate" translate="no" style="font-size: 0.78rem; color: #94a3b8; font-weight: 700;">TOURISM-SALES CRM</span>
                </div>
                <div class="mockup-kpis">
                    <div class="mockup-kpi">
                        <small>{{ __('ui.active_trips') }}</small>
                        <strong>148</strong>
                    </div>
                    <div class="mockup-kpi" style="border-top-color:#10b981;">
                        <small>{{ __('ui.monthly_revenue') }}</small>
                        <strong style="color:#34d399;">₪184,500</strong>
                    </div>
                    <div class="mockup-kpi" style="border-top-color:#0ea5e9;">
                        <small>{{ __('ui.collection_rate') }}</small>
                        <strong style="color:#38bdf8;">94%</strong>
                    </div>
                </div>
                <div class="mockup-chart">
                    <span style="height: 42%;"></span>
                    <span style="height: 58%;"></span>
                    <span style="height: 51%;"></span>
                    <span style="height: 76%;"></span>
                    <span style="height: 84%;"></span>
                    <span style="height: 98%;"></span>
                </div>
                <div class="mockup-push">
                    <div class="mockup-push-icon">🔔</div>
                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: #ffffff;">{{ __('ui.landing_mockup_push_title') }}</div>
                        <div style="font-size: 0.74rem; color: #94a3b8;">{{ __('ui.landing_mockup_push_body') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Animated Social Proof Counters & Why Choose Us --}}
    <section id="why-us" class="counters-band">
        <div class="container">
            <div class="counters-head">
                <span class="section-eyebrow" style="background: rgba(245, 158, 11, 0.16); color: #fbbf24;">★ {{ __('ui.landing_counters_eyebrow') }}</span>
                <h2>{{ __('ui.landing_counters_title') }}</h2>
                <p>{{ __('ui.landing_counters_subtitle') }}</p>
            </div>

            <div class="counters-grid" id="landingCounters">
                <div class="counter-card">
                    <div class="counter-val js-counter" data-target="350" data-suffix="+">350+</div>
                    <div class="counter-label">{{ __('ui.counter_agencies_label') }}</div>
                </div>
                <div class="counter-card">
                    <div class="counter-val js-counter" data-target="48000" data-suffix="+">48,000+</div>
                    <div class="counter-label">{{ __('ui.counter_trips_label') }}</div>
                </div>
                <div class="counter-card">
                    <div class="counter-val js-counter" data-target="120000" data-suffix="+">120,000+</div>
                    <div class="counter-label">{{ __('ui.counter_messages_label') }}</div>
                </div>
                <div class="counter-card">
                    <div class="counter-val">4.9 / 5 ★</div>
                    <div class="counter-label">{{ __('ui.counter_rating_label') }}</div>
                </div>
            </div>

            <div class="why-grid">
                <div class="why-card">
                    <div class="why-icon">⏱️</div>
                    <h3>{{ __('ui.why_1_title') }}</h3>
                    <p>{{ __('ui.why_1_desc') }}</p>
                </div>
                <div class="why-card">
                    <div class="why-icon">🚀</div>
                    <h3>{{ __('ui.why_2_title') }}</h3>
                    <p>{{ __('ui.why_2_desc') }}</p>
                </div>
                <div class="why-card">
                    <div class="why-icon">🎯</div>
                    <h3>{{ __('ui.why_3_title') }}</h3>
                    <p>{{ __('ui.why_3_desc') }}</p>
                </div>
                <div class="why-card">
                    <div class="why-icon">🤝</div>
                    <h3>{{ __('ui.why_4_title') }}</h3>
                    <p>{{ __('ui.why_4_desc') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('ui.landing_features_eyebrow') }}</span>
                <h2>{{ __('ui.landing_features_title') }}</h2>
                <p>{{ __('ui.landing_features_desc') }}</p>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">✈</div>
                    <h3>{{ __('ui.feat_trips_title') }}</h3>
                    <p>{{ __('ui.feat_trips_desc') }}</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📄</div>
                    <h3>{{ __('ui.feat_pdf_title') }}</h3>
                    <p>{{ __('ui.feat_pdf_desc') }}</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <h3>{{ __('ui.feat_team_title') }}</h3>
                    <p>{{ __('ui.feat_team_desc') }}</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔔</div>
                    <h3>{{ __('ui.feat_push_title') }}</h3>
                    <p>{{ __('ui.feat_push_desc') }}</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💬</div>
                    <h3>{{ __('ui.feat_messaging_title') }}</h3>
                    <p>{{ __('ui.feat_messaging_desc') }}</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>{{ __('ui.feat_analytics_title') }}</h3>
                    <p>{{ __('ui.feat_analytics_desc') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive Animated WhatsApp Automation & Campaigns Showcase --}}
    <section id="whatsapp-automation" class="section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">⚡ {{ __('ui.landing_wa_eyebrow') }}</span>
                <h2>{{ __('ui.landing_wa_title') }}</h2>
                <p>{{ __('ui.landing_wa_subtitle') }}</p>
            </div>

            <div class="wa-showcase">
                <div class="wa-showcase-grid">
                    <div class="wa-flow-steps" id="waFlowSteps">
                        <button type="button" class="wa-flow-step is-active" onclick="setWaScene(0)">
                            <span class="wa-flow-num">1</span>
                            <div>
                                <h4>{{ __('ui.landing_wa_step1_title') }}</h4>
                                <p>{{ __('ui.landing_wa_step1_desc') }}</p>
                            </div>
                        </button>
                        <button type="button" class="wa-flow-step" onclick="setWaScene(1)">
                            <span class="wa-flow-num">2</span>
                            <div>
                                <h4>{{ __('ui.landing_wa_step2_title') }}</h4>
                                <p>{{ __('ui.landing_wa_step2_desc') }}</p>
                            </div>
                        </button>
                        <button type="button" class="wa-flow-step" onclick="setWaScene(2)">
                            <span class="wa-flow-num">3</span>
                            <div>
                                <h4>{{ __('ui.landing_wa_step3_title') }}</h4>
                                <p>{{ __('ui.landing_wa_step3_desc') }}</p>
                            </div>
                        </button>
                    </div>

                    <div class="wa-stage">
                        {{-- Scene 0: QR Scan --}}
                        <div class="wa-scene is-active" id="waScene0">
                            <div class="wa-qr-demo">
                                <div class="wa-qr-frame" aria-hidden="true">
                                    <div class="wa-qr-grid">
                                        @foreach ([1,1,1,0,1,1,1, 1,0,1,1,1,0,1, 1,1,1,0,1,1,1, 0,1,0,1,0,1,0, 1,1,1,1,0,1,1, 1,0,1,0,1,0,1, 1,1,1,0,1,1,0] as $bit)
                                            <div class="wa-qr-cell {{ $bit ? '' : 'w' }}"></div>
                                        @endforeach
                                    </div>
                                    <div class="wa-qr-laser"></div>
                                </div>
                                <div class="wa-live-pill">
                                    <span class="wa-pulse-dot"></span>
                                    <span>{{ __('ui.landing_wa_scene1_badge') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 1: Campaign & Safe Pacing --}}
                        <div class="wa-scene" id="waScene1">
                            <div class="wa-camp-card">
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                    <strong style="color:#fbbf24; font-size:0.9rem;">📣 {{ __('ui.landing_wa_scene2_title') }}</strong>
                                    <span style="font-size:0.74rem; color:#6ee7b7; font-weight:700;">{{ __('ui.landing_wa_scene2_safe') }}</span>
                                </div>
                                <div class="wa-camp-row">
                                    <span>✈️ {{ __('ui.landing_wa_scene2_pkg') }}</span>
                                    <strong style="color:#fbbf24;">₪2,490</strong>
                                </div>
                                <div class="wa-camp-row">
                                    <span>👥 {{ __('ui.landing_wa_scene2_audience') }}</span>
                                    <strong style="color:#38bdf8;">480</strong>
                                </div>
                                <div>
                                    <div style="display:flex; justify-content:space-between; font-size:0.76rem; color:#94a3b8; margin-bottom:6px;">
                                        <span>{{ __('ui.landing_wa_scene2_sending') }}</span>
                                        <strong style="color:#34d399;">422 / 480</strong>
                                    </div>
                                    <div class="wa-camp-bar">
                                        <div class="wa-camp-bar-fill"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 2: Animated Customer Phone --}}
                        <div class="wa-scene" id="waScene2">
                            <div class="wa-phone">
                                <div class="wa-phone-head">
                                    <span class="wa-phone-avatar">TS</span>
                                    <div>
                                        <div style="font-size:0.84rem; font-weight:800; color:#ffffff;">{{ __('ui.landing_wa_scene3_agency') }}</div>
                                        <div style="font-size:0.68rem; color:#34d399;">online</div>
                                    </div>
                                </div>
                                <div class="wa-phone-body">
                                    <div class="wa-bubble">
                                        <div class="wa-bubble-img">✈️ {{ __('ui.landing_wa_scene2_pkg') }}</div>
                                        <div>{{ __('ui.landing_wa_scene3_msg') }}</div>
                                        <div class="wa-bubble-meta"><span>19:42</span><span style="color:#38bdf8;">✓✓</span></div>
                                    </div>
                                    <div class="wa-bubble b2">
                                        <div class="wa-bubble-pdf">
                                            <span style="font-size:1.2rem;">📄</span>
                                            <div style="text-align:start;">
                                                <div style="font-weight:700; font-size:0.76rem;">Trip_Dubai_Itinerary.pdf</div>
                                                <div style="font-size:0.66rem; color:#94a3b8;">PDF &bull; 340 KB</div>
                                            </div>
                                        </div>
                                        <div class="wa-bubble-meta"><span>19:42</span><span style="color:#38bdf8;">✓✓</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Pricing --}}
    <section id="pricing" class="section section-alt">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('ui.plans_and_pricing') }}</span>
                <h2>{{ __('ui.landing_pricing_title') }}</h2>
                <p>{{ __('ui.landing_pricing_desc') }}</p>
            </div>

            <div class="billing-toggle-wrap">
                <div class="billing-toggle" role="group">
                    <button type="button" id="btnMonthly" class="billing-opt active" onclick="setBilling('monthly')">
                        {{ __('ui.billing_monthly') }}
                    </button>
                    <button type="button" id="btnYearly" class="billing-opt" onclick="setBilling('yearly')">
                        <span>{{ __('ui.billing_yearly') }}</span>
                        <span class="save-pill">{{ __('ui.save_12_percent') }}</span>
                    </button>
                </div>
            </div>

            <div class="pricing-grid">
                @foreach ($plans as $plan)
                    @php
                        $sym = $plan->getCurrencySymbol();
                        $monthly = (int) round((float) $plan->monthly_price);
                        $yearlyTotal = (int) round((float) $plan->yearly_price);
                        $yearlyPerMonth = (int) round($yearlyTotal / 12);
                        $channels = $plan->getAllowedChannels();
                        $hasSms = in_array('sms', $channels, true);
                    @endphp
                    <div class="plan-card {{ $plan->is_featured ? 'featured' : '' }}">
                        @if ($plan->is_featured)
                            <div class="plan-ribbon">{{ __('ui.most_popular') }}</div>
                        @endif

                        <h3 class="plan-name">{{ $plan->getLocalizedName($locale) }}</h3>
                        <p class="plan-desc">{{ $plan->getLocalizedDescription($locale) }}</p>

                        <div class="plan-price-row">
                            <span
                                class="plan-price js-plan-price"
                                data-monthly="{{ $sym }}{{ number_format($monthly) }}"
                                data-yearly="{{ $sym }}{{ number_format($yearlyPerMonth) }}"
                            >{{ $sym }}{{ number_format($monthly) }}</span>
                            <span class="plan-period">/ {{ __('ui.month_short') }} {{ __('ui.plus_vat') }}</span>
                        </div>
                        <div
                            class="plan-annual-note js-plan-note"
                            data-monthly="{{ __('ui.trial_days_included', ['days' => $plan->trial_days]) }}"
                            data-yearly="{{ __('ui.billed_yearly_total', ['total' => $sym . number_format($yearlyTotal)]) }}"
                        >{{ __('ui.trial_days_included', ['days' => $plan->trial_days]) }}</div>

                        <ul class="plan-list">
                            <li>
                                <span class="plan-check">✓</span>
                                <span>{{ __('ui.plan_feat_users', ['count' => $plan->included_users]) }}</span>
                            </li>
                            <li>
                                <span class="plan-check">✓</span>
                                <span>{{ __('ui.plan_feat_extra_user', ['price' => $sym . number_format((float) $plan->extra_user_price, 0)]) }}</span>
                            </li>
                            <li>
                                <span class="plan-check">✓</span>
                                <span>{{ __('ui.plan_feat_unlimited_crm') }}</span>
                            </li>
                            <li>
                                <span class="plan-check">✓</span>
                                <span style="font-weight: 700;">{{ __('ui.plan_feat_leads_webhook') }}</span>
                            </li>
                            <li>
                                <span class="plan-check">✓</span>
                                <span>{{ __('ui.plan_feat_pdf_whatsapp') }}</span>
                            </li>
                            <li>
                                <span class="plan-check">✓</span>
                                <span>{{ __('ui.plan_feat_push_app') }}</span>
                            </li>
                            @if ($plan->monthly_email_limit !== null)
                                <li>
                                    <span class="plan-check">✓</span>
                                    <span>{{ __('ui.plan_feat_monthly_emails', ['count' => $plan->monthly_email_limit]) }}</span>
                                </li>
                            @endif
                            @if ($plan->monthly_sms_limit !== null)
                                <li>
                                    <span class="plan-check">✓</span>
                                    <span>{{ __('ui.plan_feat_monthly_sms', ['count' => $plan->monthly_sms_limit]) }}</span>
                                </li>
                            @endif
                            <li>
                                <span class="plan-check">✓</span>
                                <span>
                                    @if ($plan->monthly_package_limit === null)
                                        {{ __('ui.plan_feat_packages_unlimited') }}
                                    @elseif ((int) $plan->monthly_package_limit === 1)
                                        {{ __('ui.plan_feat_packages_single') }}
                                    @else
                                        {{ __('ui.plan_feat_packages_limited', ['count' => $plan->monthly_package_limit]) }}
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span class="plan-check">{{ $plan->whatsapp_automation_enabled ? '✓' : '•' }}</span>
                                <span style="{{ $plan->whatsapp_automation_enabled ? 'font-weight:700;' : 'opacity:0.65;' }}">
                                    @if ($plan->whatsapp_automation_enabled)
                                        @if ($plan->monthly_whatsapp_campaign_limit !== null)
                                            {{ __('ui.plan_feat_wa_campaigns_limited', ['count' => number_format((int) $plan->monthly_whatsapp_campaign_limit)]) }}
                                        @else
                                            {{ __('ui.plan_feat_wa_campaigns_unlimited') }}
                                        @endif
                                    @else
                                        {{ __('ui.plan_feat_wa_campaigns_no') }}
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span class="plan-check">{{ $plan->can_use_employee_reports ? '✓' : '•' }}</span>
                                <span style="{{ $plan->can_use_employee_reports ? '' : 'opacity:0.65;' }}">
                                    {{ $plan->can_use_employee_reports ? __('ui.plan_feat_emp_reports_yes') : __('ui.plan_feat_emp_reports_no') }}
                                </span>
                            </li>
                        </ul>

                        <a
                            href="{{ route('register.show', ['plan' => $plan->slug]) }}"
                            data-base-href="{{ route('register.show', ['plan' => $plan->slug]) }}"
                            class="btn js-plan-cta {{ $plan->is_featured ? 'btn-primary' : 'btn-dark' }}"
                            style="width: 100%; padding: 12px 16px;"
                        >
                            {{ __('ui.choose_plan_trial', ['days' => $plan->trial_days]) }}
                        </a>
                    </div>
                @endforeach

                {{-- Custom / Enterprise Plan Card with Direct WhatsApp CTA --}}
                <div class="plan-card custom-plan">
                    <div class="plan-ribbon" style="background: #0f172a; color: #fbbf24;">{{ __('ui.plan_custom_ribbon') }}</div>

                    <h3 class="plan-name">{{ __('ui.plan_custom_name') }}</h3>
                    <p class="plan-desc">{{ __('ui.plan_custom_desc') }}</p>

                    <div class="plan-price-row">
                        <span class="plan-price" style="font-size: 1.75rem;">{{ __('ui.plan_custom_price') }}</span>
                    </div>
                    <div class="plan-annual-note" style="color: #0369a1;">{{ __('ui.plan_custom_note') }}</div>

                    <ul class="plan-list">
                        <li>
                            <span class="plan-check">✓</span>
                            <span>{{ __('ui.plan_custom_f1') }}</span>
                        </li>
                        <li>
                            <span class="plan-check">✓</span>
                            <span>{{ __('ui.plan_custom_f2') }}</span>
                        </li>
                        <li>
                            <span class="plan-check">✓</span>
                            <span>{{ __('ui.plan_custom_f3') }}</span>
                        </li>
                        <li>
                            <span class="plan-check">✓</span>
                            <span>{{ __('ui.plan_custom_f4') }}</span>
                        </li>
                        <li>
                            <span class="plan-check">✓</span>
                            <span style="font-weight: 700;">{{ __('ui.plan_feat_leads_webhook') }}</span>
                        </li>
                    </ul>

                    <a
                        href="https://api.whatsapp.com/send?phone={{ $contactPhoneIntl }}&text={{ rawurlencode(__('ui.plan_custom_wa_prefill')) }}"
                        target="_blank"
                        rel="noopener"
                        class="btn btn-whatsapp-cta"
                        style="width: 100%; padding: 12px 16px;"
                    >
                        💬 {{ __('ui.plan_custom_cta') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Customer Reviews Carousel --}}
    <section id="reviews" class="section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">★★★★★ {{ __('ui.landing_reviews_eyebrow') }}</span>
                <h2>{{ __('ui.landing_reviews_title') }}</h2>
                <p>{{ __('ui.landing_reviews_subtitle') }}</p>
            </div>

            @php
                $dbReviews = isset($approvedReviews) && $approvedReviews->isNotEmpty()
                    ? $approvedReviews->map(fn ($r) => [
                        'initials' => $r->getInitials(),
                        'name' => $r->author_name,
                        'agency' => $r->getSubtitle(),
                        'stars' => str_repeat('★', max(1, min(5, (int) $r->rating))),
                        'text' => $r->review_text,
                    ])->all()
                    : [
                        ['initials' => mb_strtoupper(mb_substr(__('ui.rev_1_name'), 0, 1)), 'name' => __('ui.rev_1_name'), 'agency' => __('ui.rev_1_agency'), 'stars' => '★★★★★', 'text' => __('ui.rev_1_text')],
                        ['initials' => mb_strtoupper(mb_substr(__('ui.rev_2_name'), 0, 1)), 'name' => __('ui.rev_2_name'), 'agency' => __('ui.rev_2_agency'), 'stars' => '★★★★★', 'text' => __('ui.rev_2_text')],
                        ['initials' => mb_strtoupper(mb_substr(__('ui.rev_3_name'), 0, 1)), 'name' => __('ui.rev_3_name'), 'agency' => __('ui.rev_3_agency'), 'stars' => '★★★★★', 'text' => __('ui.rev_3_text')],
                        ['initials' => mb_strtoupper(mb_substr(__('ui.rev_4_name'), 0, 1)), 'name' => __('ui.rev_4_name'), 'agency' => __('ui.rev_4_agency'), 'stars' => '★★★★★', 'text' => __('ui.rev_4_text')],
                        ['initials' => mb_strtoupper(mb_substr(__('ui.rev_5_name'), 0, 1)), 'name' => __('ui.rev_5_name'), 'agency' => __('ui.rev_5_agency'), 'stars' => '★★★★★', 'text' => __('ui.rev_5_text')],
                        ['initials' => mb_strtoupper(mb_substr(__('ui.rev_6_name'), 0, 1)), 'name' => __('ui.rev_6_name'), 'agency' => __('ui.rev_6_agency'), 'stars' => '★★★★★', 'text' => __('ui.rev_6_text')],
                    ];
                $reviews = $dbReviews;
            @endphp

            <div class="reviews-wrap" id="reviewsCarousel">
                <div class="reviews-viewport">
                    <div class="reviews-track" id="reviewsTrack">
                        @foreach ($reviews as $rev)
                            <div class="review-slide">
                                <article class="review-card">
                                    <div>
                                        <div class="review-stars" aria-label="Rating">{{ $rev['stars'] }}</div>
                                        <p class="review-quote" style="margin-top: 10px;">"{{ $rev['text'] }}"</p>
                                    </div>
                                    <div class="review-author">
                                        <span class="review-avatar">{{ $rev['initials'] }}</span>
                                        <div>
                                            <strong>{{ $rev['name'] }}</strong>
                                            @if (! empty($rev['agency']))
                                                <span>{{ $rev['agency'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="reviews-controls">
                    <button type="button" class="rev-nav-btn" onclick="stepReviews(-1)" aria-label="Previous">&#8249;</button>
                    <div class="rev-dots" id="reviewsDots"></div>
                    <button type="button" class="rev-nav-btn" onclick="stepReviews(1)" aria-label="Next">&#8250;</button>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('ui.landing_nav_faq') }}</span>
                <h2>{{ __('ui.landing_faq_title') }}</h2>
            </div>

            <div class="faq-list">
                <details class="faq-item" open>
                    <summary>{{ __('ui.faq_q1') }} <span>+</span></summary>
                    <p>{{ __('ui.faq_a1') }}</p>
                </details>
                <details class="faq-item">
                    <summary>{{ __('ui.faq_q2') }} <span>+</span></summary>
                    <p>{{ __('ui.faq_a2') }}</p>
                </details>
                <details class="faq-item">
                    <summary>{{ __('ui.faq_q3') }} <span>+</span></summary>
                    <p>{{ __('ui.faq_a3') }}</p>
                </details>
                <details class="faq-item">
                    <summary>{{ __('ui.faq_q4') }} <span>+</span></summary>
                    <p>{{ __('ui.faq_a4') }}</p>
                </details>
            </div>
        </div>
    </section>

    {{-- Final CTA --}}
    <section class="section" style="padding-top: 10px;">
        <div class="container">
            <div class="cta-box">
                <h2>{{ __('ui.landing_final_cta_title') }}</h2>
                <p>{{ __('ui.landing_final_cta_desc') }}</p>
                <div class="hero-ctas" style="justify-content: center;">
                    <a href="{{ route('register.show') }}" class="btn btn-primary btn-lg">{{ __('ui.start_14_day_trial') }}</a>
                    <a href="tel:+{{ $contactPhoneIntl }}" class="btn btn-outline-light btn-lg" dir="ltr">📞 {{ $contactPhoneDisplay }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Live Currencies & Instant Converter --}}
    <section id="currencies" class="section section-alt">
        <div class="container">
            <div class="section-head" style="margin-bottom: 34px;">
                <span class="section-eyebrow">💱 {{ __('ui.landing_currencies_eyebrow') }}</span>
                <h2>{{ __('ui.landing_currencies_title') }}</h2>
                <p>{{ __('ui.landing_currencies_desc') }}</p>
                <div class="fx-live-strip">
                    <span class="fx-live-dot"></span>
                    <span>{{ __('ui.landing_currencies_live_badge') }}</span>
                </div>
            </div>

            <div class="fx-cards-grid">
                @foreach ($featuredCurrencies as $card)
                    @php
                        $sparkStroke = ($card['trend'] ?? 'flat') === 'up' ? '#10b981' : (($card['trend'] ?? 'flat') === 'down' ? '#f43f5e' : '#f59e0b');
                        $trendClass = ($card['trend'] ?? 'flat') === 'up' ? 'fx-trend-up' : (($card['trend'] ?? 'flat') === 'down' ? 'fx-trend-down' : 'fx-trend-flat');
                        $trendArrow = ($card['trend'] ?? 'flat') === 'up' ? '▲' : (($card['trend'] ?? 'flat') === 'down' ? '▼' : '•');
                        $pctVal = (float) ($card['change_pct'] ?? 0);
                    @endphp
                    <button
                        type="button"
                        class="fx-rate-card js-fx-card {{ $card['code'] === 'USD' ? 'is-active' : '' }}"
                        data-code="{{ $card['code'] }}"
                        onclick="selectLandingCurrency('{{ $card['code'] }}')"
                        title="{{ $card['pair_label'] }}"
                    >
                        <div
                            class="fx-icon-box"
                            style="background: {{ $card['color'] }}18; color: {{ $card['color'] }}; border: 1px solid {{ $card['color'] }}35;"
                        >
                            <span class="fx-icon-flag">{{ $card['flag'] }}</span>
                            <span class="fx-icon-sym" dir="ltr">{{ $card['symbol'] }}</span>
                        </div>
                        <div class="fx-card-body">
                            <div class="fx-card-top">
                                <span class="fx-card-code">{{ $card['code'] }}</span>
                                <span class="fx-card-rate" dir="ltr">{{ $card['rate_formatted'] }}</span>
                            </div>
                            <div class="fx-card-sub">
                                <span class="fx-card-name">{{ $card['name'] }}</span>
                                <span class="fx-spark-wrap" dir="ltr">
                                    <svg width="46" height="18" viewBox="0 0 72 24" fill="none" aria-hidden="true">
                                        <path d="{{ $card['spark_path'] ?? 'M 2 12 L 70 12' }}" stroke="{{ $sparkStroke }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <span class="fx-trend-pill {{ $trendClass }}">
                                        {{ $trendArrow }} {{ $pctVal >= 0 ? '+' : '' }}{{ number_format($pctVal, 1) }}%
                                    </span>
                                </span>
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>

            {{-- Interactive Calculator + Historical Trend Chart --}}
            <div class="fx-pro-shell">
                {{-- Calculator Column --}}
                <div class="fx-pro-calc">
                    <div class="fx-pro-head">
                        <div class="fx-conv-heading">
                            <span>💱</span>
                            <span>{{ __('ui.quick_currency_converter') }}</span>
                        </div>
                    </div>

                    <div class="fx-field-card">
                        <div class="fx-field-top">
                            <span>{{ __('ui.fx_amount_label') }}</span>
                            <span id="landingFxFromBadge" dir="ltr">🇺🇸 USD</span>
                        </div>
                        <div class="fx-field-row">
                            <input
                                type="number"
                                id="landingFxAmount"
                                value="100"
                                min="0"
                                step="any"
                                class="fx-conv-input"
                                dir="ltr"
                                oninput="recalcLandingFx()"
                            />
                            <div class="fx-select-wrap">
                                <select id="landingFxFrom" class="fx-conv-select" onchange="recalcLandingFx()">
                                    @foreach ($allCurrencies as $code => $item)
                                        <option value="{{ $code }}" @selected($code === 'USD')>{{ $item['flag'] }} {{ $code }} — {{ $item['name'] }}</option>
                                    @endforeach
                                </select>
                                <svg class="fx-select-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                        <div class="fx-presets" dir="ltr">
                            @foreach ([100, 500, 1000, 2500, 5000] as $preset)
                                <button type="button" class="fx-preset-btn" onclick="setLandingFxPreset({{ $preset }})">
                                    {{ number_format($preset) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="fx-mid-bar">
                        <button type="button" class="fx-swap-btn" onclick="swapLandingFx()" title="Swap">
                            <span>⇅</span>
                            <span id="landingFxSwapPair" dir="ltr">USD ⇄ ILS</span>
                        </button>
                        <div class="fx-unit-meta" dir="ltr">
                            <span id="landingFxUnitRate">1 USD = ₪3.6500</span>
                            <span id="landingFxInvRate" class="fx-unit-inv">1 ILS = $0.2740</span>
                        </div>
                    </div>

                    <div class="fx-field-card fx-field-card-result">
                        <div class="fx-field-top">
                            <span>{{ __('ui.fx_converted_label') }}</span>
                            <button type="button" id="landingFxCopyBtn" class="fx-copy-btn" onclick="copyLandingFxResult()">
                                {{ __('ui.calculator_copy') }}
                            </button>
                        </div>
                        <div class="fx-field-row">
                            <div id="landingFxResult" class="fx-conv-result" dir="ltr">₪0.00</div>
                            <div class="fx-select-wrap">
                                <select id="landingFxTo" class="fx-conv-select" onchange="recalcLandingFx()">
                                    @foreach ($allCurrencies as $code => $item)
                                        <option value="{{ $code }}" @selected($code === 'ILS')>{{ $item['flag'] }} {{ $code }} — {{ $item['name'] }}</option>
                                    @endforeach
                                </select>
                                <svg class="fx-select-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Interactive Trend Chart Column --}}
                <div class="fx-pro-chart">
                    <div class="fx-pro-head">
                        <div class="fx-conv-heading">
                            <span>📈</span>
                            <span>{{ __('ui.fx_chart_title') }}</span>
                            <span id="landingFxChartPair" dir="ltr" style="font-size: 0.78rem; color: #cbd5e1; font-weight: 700;">(🇺🇸 USD → 🇮🇱 ILS)</span>
                        </div>
                        <div class="fx-range-tabs">
                            <button type="button" class="fx-range-btn js-fx-range" data-days="7" onclick="setLandingFxRange(7)">{{ __('ui.fx_range_7d') }}</button>
                            <button type="button" class="fx-range-btn js-fx-range is-active" data-days="30" onclick="setLandingFxRange(30)">{{ __('ui.fx_range_30d') }}</button>
                            <button type="button" class="fx-range-btn js-fx-range" data-days="90" onclick="setLandingFxRange(90)">{{ __('ui.fx_range_90d') }}</button>
                        </div>
                    </div>

                    <div class="fx-chart-hero">
                        <div style="display: flex; align-items: center; gap: 9px;" dir="ltr">
                            <span id="landingFxChartRate" class="fx-chart-big-rate">₪0.00</span>
                            <span id="landingFxChartChange" class="fx-trend-pill fx-trend-flat" style="font-size: 0.78rem; padding: 3px 9px;">• 0.00%</span>
                        </div>
                        <div id="landingFxChartHover" class="fx-chart-hover">
                            {{ __('ui.fx_hover_chart_hint') }}
                        </div>
                    </div>

                    <div class="fx-svg-box" dir="ltr">
                        <div class="fx-svg-row">
                            <div class="fx-yaxis">
                                <span id="landingFxYTop">—</span>
                                <span id="landingFxYMid">—</span>
                                <span id="landingFxYLow">—</span>
                            </div>
                            <svg
                                id="landingFxSvg"
                                viewBox="0 0 560 172"
                                preserveAspectRatio="xMidYMid meet"
                                style="width: 100%; height: auto; aspect-ratio: 560 / 172; max-height: 178px; display: block; cursor: crosshair; touch-action: pan-y;"
                            >
                                <defs>
                                    <linearGradient id="landingFxAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                        <stop id="landingFxGradStart" offset="0%" stop-color="#10b981" stop-opacity="0.34" />
                                        <stop id="landingFxGradEnd" offset="100%" stop-color="#10b981" stop-opacity="0.01" />
                                    </linearGradient>
                                </defs>
                                <line x1="14" y1="16" x2="546" y2="16" stroke="#94a3b8" stroke-opacity="0.16" stroke-dasharray="4 4" />
                                <line x1="14" y1="86" x2="546" y2="86" stroke="#94a3b8" stroke-opacity="0.16" stroke-dasharray="4 4" />
                                <line x1="14" y1="156" x2="546" y2="156" stroke="#94a3b8" stroke-opacity="0.16" stroke-dasharray="4 4" />
                                <path id="landingFxArea" d="" fill="url(#landingFxAreaGrad)" />
                                <path id="landingFxLine" d="" fill="none" stroke="#10b981" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />
                                <line id="landingFxCrosshair" x1="0" y1="14" x2="0" y2="158" stroke="#10b981" stroke-width="1.5" stroke-dasharray="3 3" stroke-opacity="0.75" style="display:none;" />
                                <circle id="landingFxDot" cx="0" cy="0" r="5" fill="#10b981" stroke="#ffffff" stroke-width="2.2" style="display:none;" />
                            </svg>
                        </div>
                        <div class="fx-xaxis">
                            <span id="landingFxXStart">—</span>
                            <span id="landingFxXMid">—</span>
                            <span id="landingFxXEnd">—</span>
                        </div>
                    </div>

                    <div class="fx-stats-grid">
                        <div class="fx-stat-box">
                            <div class="fx-stat-k">{{ __('ui.fx_stat_low') }}</div>
                            <div id="landingFxStatLow" class="fx-stat-v" dir="ltr">—</div>
                        </div>
                        <div class="fx-stat-box">
                            <div class="fx-stat-k">{{ __('ui.fx_stat_avg') }}</div>
                            <div id="landingFxStatAvg" class="fx-stat-v" dir="ltr">—</div>
                        </div>
                        <div class="fx-stat-box">
                            <div class="fx-stat-k">{{ __('ui.fx_stat_high') }}</div>
                            <div id="landingFxStatHigh" class="fx-stat-v" dir="ltr">—</div>
                        </div>
                    </div>
                </div>
            </div>

            @if (count($extraCurrencies) > 0)
                <div class="fx-extra-wrap">
                    <span class="fx-extra-label">{{ __('ui.landing_currencies_more_supported') }}</span>
                    @foreach ($extraCurrencies as $extra)
                        <button
                            type="button"
                            class="fx-pill"
                            title="{{ $extra['name'] }}"
                            onclick="selectLandingCurrency('{{ $extra['code'] }}')"
                        >
                            <span>{{ $extra['flag'] }}</span>
                            <span>{{ $extra['code'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Footer --}}
    <footer class="footer">
        <div class="container">
            <div class="footer-inner">
                <div style="display:flex; align-items:center; gap:12px;">
                    <img src="{{ asset('images/logo-dark.png') }}" alt="TOURISM-SALES" style="height:28px;">
                    <span>© {{ date('Y') }} TOURISM-SALES by ASAF DIGITAL</span>
                </div>
                <div style="display:flex; align-items:center; gap:18px; flex-wrap:wrap;">
                    <a href="/agent/login">{{ __('ui.agent_login_link') }}</a>
                    <a href="{{ route('register.show') }}">{{ __('ui.start_free_trial_short') }}</a>
                    <a href="{{ route('legal.privacy') }}">{{ __('ui.privacy_policy') }}</a>
                    <a href="{{ route('legal.accessibility') }}">{{ __('ui.accessibility_statement') }}</a>
                    <a href="{{ route('legal.terms') }}">{{ __('ui.terms_of_service') }}</a>
                    <a href="https://api.whatsapp.com/send?phone={{ $contactPhoneIntl }}" target="_blank" rel="noopener" dir="ltr">{{ $contactPhoneDisplay }}</a>
                </div>
            </div>
            <div style="margin-top:22px; padding-top:18px; border-top:1px solid rgba(148, 163, 184, 0.16); display:flex; align-items:center; justify-content:center;">
                <img
                    src="{{ asset('images/payment-methods-strip.png') }}"
                    alt="Apple Pay, Google Pay, Isracard, Mastercard, Visa"
                    loading="lazy"
                    style="height:30px; max-width:100%; width:auto; object-fit:contain; opacity:0.95;"
                >
            </div>
        </div>
    </footer>

    <a
        href="https://api.whatsapp.com/send?phone={{ $contactPhoneIntl }}&text={{ rawurlencode(__('ui.wa_sales_prefill')) }}"
        target="_blank"
        rel="noopener"
        class="wa-float"
    >
        <span>💬</span>
        <span>{{ __('ui.whatsapp_contact_float') }}</span>
    </a>

    @include('components.site-compliance')

    <script>
        function setBilling(mode) {
            document.getElementById('btnMonthly').classList.toggle('active', mode === 'monthly');
            document.getElementById('btnYearly').classList.toggle('active', mode === 'yearly');

            document.querySelectorAll('.js-plan-price').forEach(el => {
                el.textContent = mode === 'yearly' ? el.dataset.yearly : el.dataset.monthly;
            });

            document.querySelectorAll('.js-plan-note').forEach(el => {
                el.textContent = mode === 'yearly' ? el.dataset.yearly : el.dataset.monthly;
            });

            document.querySelectorAll('.js-plan-cta').forEach(el => {
                const base = el.dataset.baseHref;
                el.setAttribute('href', base + (base.includes('?') ? '&' : '?') + 'billing=' + mode);
            });
        }

        const landingCurrencies = @json($allCurrencies);
        const landingFxHistoryRows = @json($fxHistoryRows ?? []);
        const landingFxLabels = {
            copy: @json(__('ui.calculator_copy')),
            copied: @json(__('ui.calculator_copied')),
            hoverHint: @json(__('ui.fx_hover_chart_hint')),
        };
        let landingFxRangeDays = 30;
        let landingFxPoints = [];
        let landingFxLastRawResult = '0.00';
        let landingFxActiveStroke = '#10b981';

        function resolveLandingRatePerEur(code, eurRates) {
            if (code === 'EUR') return 1.0;
            if (eurRates && eurRates[code] > 0) return Number(eurRates[code]);
            const usdPerEur = eurRates && eurRates['USD'] > 0 ? Number(eurRates['USD']) : 0;
            const liveUsd = landingCurrencies['USD'] ? Number(landingCurrencies['USD'].rate_from_ils) : 0;
            const liveCode = landingCurrencies[code] ? Number(landingCurrencies[code].rate_from_ils) : 0;
            if (usdPerEur > 0 && liveUsd > 0 && liveCode > 0) {
                return usdPerEur * (liveCode / liveUsd);
            }
            return 0;
        }

        function formatFxRate(val, sym) {
            const dec = val < 0.2 ? 4 : (val < 10 ? 4 : 2);
            return sym + val.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        }

        function renderLandingFxChart(fromCode, toCode, liveUnitRate) {
            const from = landingCurrencies[fromCode];
            const to = landingCurrencies[toCode];
            if (!from || !to) return;

            const pairEl = document.getElementById('landingFxChartPair');
            if (pairEl) pairEl.textContent = `(${from.flag} ${from.code} → ${to.flag} ${to.code})`;

            const cutoff = new Date();
            cutoff.setDate(cutoff.getDate() - landingFxRangeDays);
            const cutoffStr = cutoff.toISOString().slice(0, 10);
            const todayStr = new Date().toISOString().slice(0, 10);
            const todayLabel = String(new Date().getDate()).padStart(2, '0') + '/' + String(new Date().getMonth() + 1).padStart(2, '0');

            let pts = [];
            if (fromCode !== toCode && Array.isArray(landingFxHistoryRows) && landingFxHistoryRows.length >= 2) {
                for (const row of landingFxHistoryRows) {
                    if (row.date < cutoffStr) continue;
                    const f = resolveLandingRatePerEur(fromCode, row.rates);
                    const t = resolveLandingRatePerEur(toCode, row.rates);
                    if (f > 0 && t > 0) {
                        pts.push({ date: row.date, label: row.label, rate: t / f });
                    }
                }
                if (pts.length > 0) {
                    if (pts[pts.length - 1].date !== todayStr) {
                        pts.push({ date: todayStr, label: todayLabel, rate: liveUnitRate });
                    } else {
                        pts[pts.length - 1].rate = liveUnitRate;
                    }
                }
            }

            if (pts.length < 2) {
                pts = [];
                const steps = 8;
                for (let i = steps - 1; i >= 0; i--) {
                    const d = new Date();
                    d.setDate(d.getDate() - Math.round((i / (steps - 1)) * landingFxRangeDays));
                    pts.push({
                        date: d.toISOString().slice(0, 10),
                        label: String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0'),
                        rate: liveUnitRate,
                    });
                }
            }

            const rates = pts.map(p => p.rate);
            const min = Math.min(...rates);
            const max = Math.max(...rates);
            const avg = rates.reduce((a, b) => a + b, 0) / rates.length;
            const first = rates[0] || liveUnitRate;
            const last = rates[rates.length - 1] || liveUnitRate;
            const changePct = first > 0 ? ((last - first) / first) * 100 : 0;

            const trend = changePct > 0.05 ? 'up' : (changePct < -0.05 ? 'down' : 'flat');
            const stroke = trend === 'up' ? '#10b981' : (trend === 'down' ? '#f43f5e' : '#f59e0b');
            landingFxActiveStroke = stroke;

            const isFlat = (max - min) < Math.max(0.00001, max * 0.0005);
            const yMin = isFlat ? min * 0.995 : min - (max - min) * 0.12;
            const yMax = isFlat ? max * 1.005 : max + (max - min) * 0.12;
            const ySpan = Math.max(0.000001, yMax - yMin);

            const padL = 14, padR = 14, padT = 16, padB = 16, w = 560, h = 172;
            const plotW = w - padL - padR;
            const plotH = h - padT - padB;

            landingFxPoints = pts.map((p, idx) => {
                const x = pts.length > 1 ? +(padL + (idx / (pts.length - 1)) * plotW).toFixed(2) : (padL + plotW / 2);
                const y = isFlat ? +(padT + plotH * 0.5).toFixed(2) : +(padT + plotH - ((p.rate - yMin) / ySpan) * plotH).toFixed(2);
                return {
                    ...p,
                    x,
                    y,
                    formatted: formatFxRate(p.rate, to.symbol),
                };
            });

            const lineD = landingFxPoints.map((p, i) => (i === 0 ? 'M ' : 'L ') + p.x + ' ' + p.y).join(' ');
            const firstX = landingFxPoints[0].x;
            const lastPt = landingFxPoints[landingFxPoints.length - 1];
            const areaD = `${lineD} L ${lastPt.x} ${h - padB} L ${firstX} ${h - padB} Z`;

            const lineEl = document.getElementById('landingFxLine');
            const areaEl = document.getElementById('landingFxArea');
            const gStart = document.getElementById('landingFxGradStart');
            const gEnd = document.getElementById('landingFxGradEnd');
            const dotEl = document.getElementById('landingFxDot');
            const crossEl = document.getElementById('landingFxCrosshair');

            if (lineEl) { lineEl.setAttribute('d', lineD); lineEl.setAttribute('stroke', stroke); }
            if (areaEl) areaEl.setAttribute('d', areaD);
            if (gStart) gStart.setAttribute('stop-color', stroke);
            if (gEnd) gEnd.setAttribute('stop-color', stroke);
            if (crossEl) { crossEl.setAttribute('stroke', stroke); crossEl.style.display = 'none'; }
            if (dotEl) {
                dotEl.setAttribute('cx', lastPt.x);
                dotEl.setAttribute('cy', lastPt.y);
                dotEl.setAttribute('fill', stroke);
                dotEl.style.display = '';
            }

            const rateEl = document.getElementById('landingFxChartRate');
            const chgEl = document.getElementById('landingFxChartChange');
            if (rateEl) rateEl.textContent = formatFxRate(last, to.symbol);
            if (chgEl) {
                const arrow = trend === 'up' ? '▲' : (trend === 'down' ? '▼' : '•');
                chgEl.textContent = `${arrow} ${changePct >= 0 ? '+' : ''}${changePct.toFixed(2)}%`;
                chgEl.className = 'fx-trend-pill ' + (trend === 'up' ? 'fx-trend-up' : (trend === 'down' ? 'fx-trend-down' : 'fx-trend-flat'));
            }

            const hoverEl = document.getElementById('landingFxChartHover');
            if (hoverEl) {
                hoverEl.textContent = landingFxLabels.hoverHint;
                hoverEl.style.color = '#94a3b8';
            }

            const setText = (id, txt) => { const el = document.getElementById(id); if (el) el.textContent = txt; };
            setText('landingFxYTop', formatFxRate(yMax, to.symbol));
            setText('landingFxYMid', formatFxRate((yMax + yMin) / 2, to.symbol));
            setText('landingFxYLow', formatFxRate(yMin, to.symbol));
            setText('landingFxXStart', landingFxPoints[0].label);
            setText('landingFxXMid', landingFxPoints[Math.floor((landingFxPoints.length - 1) / 2)].label);
            setText('landingFxXEnd', lastPt.label);
            setText('landingFxStatLow', formatFxRate(min, to.symbol));
            setText('landingFxStatAvg', formatFxRate(avg, to.symbol));
            setText('landingFxStatHigh', formatFxRate(max, to.symbol));
        }

        function bindLandingFxChartHover() {
            const svg = document.getElementById('landingFxSvg');
            if (!svg || svg.dataset.bound === '1') return;
            svg.dataset.bound = '1';

            const handleMove = (evt) => {
                if (!landingFxPoints.length) return;
                const rect = svg.getBoundingClientRect();
                const clientX = evt.touches ? evt.touches[0].clientX : evt.clientX;
                const relX = ((clientX - rect.left) / Math.max(1, rect.width)) * 560;
                let best = landingFxPoints[0];
                let bestDist = Infinity;
                for (const pt of landingFxPoints) {
                    const d = Math.abs(pt.x - relX);
                    if (d < bestDist) { bestDist = d; best = pt; }
                }
                const crossEl = document.getElementById('landingFxCrosshair');
                const dotEl = document.getElementById('landingFxDot');
                const hoverEl = document.getElementById('landingFxChartHover');
                if (crossEl) {
                    crossEl.setAttribute('x1', best.x);
                    crossEl.setAttribute('x2', best.x);
                    crossEl.style.display = '';
                }
                if (dotEl) {
                    dotEl.setAttribute('cx', best.x);
                    dotEl.setAttribute('cy', best.y);
                    dotEl.style.display = '';
                }
                if (hoverEl) {
                    hoverEl.textContent = `${best.date} · ${best.formatted}`;
                    hoverEl.style.color = landingFxActiveStroke;
                }
            };

            const handleLeave = () => {
                if (!landingFxPoints.length) return;
                const lastPt = landingFxPoints[landingFxPoints.length - 1];
                const crossEl = document.getElementById('landingFxCrosshair');
                const dotEl = document.getElementById('landingFxDot');
                const hoverEl = document.getElementById('landingFxChartHover');
                if (crossEl) crossEl.style.display = 'none';
                if (dotEl) {
                    dotEl.setAttribute('cx', lastPt.x);
                    dotEl.setAttribute('cy', lastPt.y);
                }
                if (hoverEl) {
                    hoverEl.textContent = landingFxLabels.hoverHint;
                    hoverEl.style.color = '#94a3b8';
                }
            };

            svg.addEventListener('mousemove', handleMove);
            svg.addEventListener('touchmove', handleMove, { passive: true });
            svg.addEventListener('mouseleave', handleLeave);
            svg.addEventListener('touchend', handleLeave);
        }

        function recalcLandingFx() {
            const amountEl = document.getElementById('landingFxAmount');
            const fromEl = document.getElementById('landingFxFrom');
            const toEl = document.getElementById('landingFxTo');
            const resEl = document.getElementById('landingFxResult');
            if (!amountEl || !fromEl || !toEl || !resEl) return;

            const amount = Math.max(0, parseFloat(amountEl.value) || 0);
            const from = landingCurrencies[fromEl.value];
            const to = landingCurrencies[toEl.value];
            if (!from || !to) return;

            const unitRate = (from.rate_from_ils > 0 && to.rate_from_ils > 0)
                ? (to.rate_from_ils / from.rate_from_ils)
                : 1;
            const invRate = unitRate > 0 ? (1 / unitRate) : 0;
            const converted = amount * unitRate;

            landingFxLastRawResult = converted.toFixed(2);
            const formatted = converted.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
            resEl.textContent = to.symbol + formatted;

            const fromBadge = document.getElementById('landingFxFromBadge');
            const swapPair = document.getElementById('landingFxSwapPair');
            const unitEl = document.getElementById('landingFxUnitRate');
            const invEl = document.getElementById('landingFxInvRate');
            if (fromBadge) fromBadge.textContent = `${from.flag} ${from.code}`;
            if (swapPair) swapPair.textContent = `${from.code} ⇄ ${to.code}`;
            if (unitEl) unitEl.textContent = `1 ${from.code} = ${formatFxRate(unitRate, to.symbol)}`;
            if (invEl) invEl.textContent = `1 ${to.code} = ${formatFxRate(invRate, from.symbol)}`;

            document.querySelectorAll('.js-fx-card').forEach(card => {
                card.classList.toggle('is-active', card.dataset.code === fromEl.value || (fromEl.value === 'ILS' && card.dataset.code === toEl.value));
            });

            renderLandingFxChart(fromEl.value, toEl.value, unitRate);
            bindLandingFxChartHover();
        }

        function setLandingFxPreset(val) {
            const amountEl = document.getElementById('landingFxAmount');
            if (!amountEl) return;
            amountEl.value = String(val);
            recalcLandingFx();
        }

        function setLandingFxRange(days) {
            landingFxRangeDays = days;
            document.querySelectorAll('.js-fx-range').forEach(btn => {
                btn.classList.toggle('is-active', Number(btn.dataset.days) === days);
            });
            recalcLandingFx();
        }

        function copyLandingFxResult() {
            const btn = document.getElementById('landingFxCopyBtn');
            if (!navigator.clipboard || !navigator.clipboard.writeText) return;
            navigator.clipboard.writeText(landingFxLastRawResult).then(() => {
                if (btn) {
                    btn.textContent = landingFxLabels.copied;
                    setTimeout(() => { btn.textContent = landingFxLabels.copy; }, 1600);
                }
            }).catch(() => {});
        }

        function swapLandingFx() {
            const fromEl = document.getElementById('landingFxFrom');
            const toEl = document.getElementById('landingFxTo');
            if (!fromEl || !toEl) return;
            const prev = fromEl.value;
            fromEl.value = toEl.value;
            toEl.value = prev;
            recalcLandingFx();
        }

        function selectLandingCurrency(code) {
            const fromEl = document.getElementById('landingFxFrom');
            const toEl = document.getElementById('landingFxTo');
            if (!fromEl || !toEl || !landingCurrencies[code]) return;
            fromEl.value = code;
            if (toEl.value === code) {
                toEl.value = code === 'ILS' ? 'USD' : 'ILS';
            }
            recalcLandingFx();
        }

        let waSceneIdx = 0;
        let waSceneTimer = null;

        function setWaScene(idx, userClicked = true) {
            waSceneIdx = idx;
            document.querySelectorAll('#waFlowSteps .wa-flow-step').forEach((btn, i) => {
                btn.classList.toggle('is-active', i === idx);
            });
            for (let i = 0; i < 3; i++) {
                const scene = document.getElementById('waScene' + i);
                if (scene) {
                    scene.classList.toggle('is-active', i === idx);
                }
            }
            if (userClicked && waSceneTimer) {
                clearInterval(waSceneTimer);
                waSceneTimer = setInterval(() => setWaScene((waSceneIdx + 1) % 3, false), 4200);
            }
        }

        let revIndex = 0;
        let revTimer = null;

        function getReviewsPerView() {
            if (window.innerWidth <= 640) return 1;
            if (window.innerWidth <= 960) return 2;
            return 3;
        }

        function renderReviewsCarousel() {
            const track = document.getElementById('reviewsTrack');
            const dotsWrap = document.getElementById('reviewsDots');
            if (!track || !dotsWrap) return;

            const totalSlides = track.children.length;
            const perView = getReviewsPerView();
            const maxIdx = Math.max(0, totalSlides - perView);
            if (revIndex > maxIdx) revIndex = 0;
            if (revIndex < 0) revIndex = maxIdx;

            const pct = (100 / perView) * revIndex;
            track.style.transform = 'translateX(-' + pct + '%)';

            dotsWrap.innerHTML = '';
            for (let i = 0; i <= maxIdx; i++) {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'rev-dot' + (i === revIndex ? ' is-active' : '');
                dot.onclick = () => {
                    revIndex = i;
                    renderReviewsCarousel();
                    resetReviewsAutoplay();
                };
                dotsWrap.appendChild(dot);
            }
        }

        function stepReviews(delta) {
            const track = document.getElementById('reviewsTrack');
            if (!track) return;
            const maxIdx = Math.max(0, track.children.length - getReviewsPerView());
            revIndex = revIndex + delta;
            if (revIndex > maxIdx) revIndex = 0;
            if (revIndex < 0) revIndex = maxIdx;
            renderReviewsCarousel();
            resetReviewsAutoplay();
        }

        function resetReviewsAutoplay() {
            if (revTimer) clearInterval(revTimer);
            revTimer = setInterval(() => {
                const track = document.getElementById('reviewsTrack');
                if (!track) return;
                const maxIdx = Math.max(0, track.children.length - getReviewsPerView());
                revIndex = revIndex >= maxIdx ? 0 : revIndex + 1;
                renderReviewsCarousel();
            }, 5000);
        }

        function initLandingCounters() {
            const box = document.getElementById('landingCounters');
            if (!box) return;
            const counters = box.querySelectorAll('.js-counter');
            let started = false;

            const animate = () => {
                if (started) return;
                started = true;
                counters.forEach(el => {
                    const target = parseInt(el.dataset.target || '0', 10);
                    const suffix = el.dataset.suffix || '';
                    const duration = 1200;
                    const startTime = performance.now();

                    const tick = (now) => {
                        const progress = Math.min(1, (now - startTime) / duration);
                        const eased = 1 - Math.pow(1 - progress, 3);
                        const current = Math.floor(target * eased);
                        el.textContent = current.toLocaleString('en-US') + suffix;
                        if (progress < 1) {
                            requestAnimationFrame(tick);
                        } else {
                            el.textContent = target.toLocaleString('en-US') + suffix;
                        }
                    };
                    requestAnimationFrame(tick);
                });
            };

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    if (entries.some(e => e.isIntersecting)) {
                        animate();
                        observer.disconnect();
                    }
                }, { threshold: 0.25 });
                observer.observe(box);
            } else {
                animate();
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            recalcLandingFx();
            if (document.getElementById('waFlowSteps')) {
                waSceneTimer = setInterval(() => setWaScene((waSceneIdx + 1) % 3, false), 4200);
            }
            initLandingCounters();
            renderReviewsCarousel();
            resetReviewsAutoplay();
            window.addEventListener('resize', renderReviewsCarousel);
        });
    </script>
</body>
</html>
