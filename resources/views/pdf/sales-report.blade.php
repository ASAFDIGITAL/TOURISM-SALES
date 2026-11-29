@php
    $lang = in_array($overrideLang ?? null, ['he', 'ar', 'en'], true)
        ? $overrideLang
        : ($tenant->language ?: 'he');
    $isRtl = $lang !== 'en';
    $useOpenSans = $lang !== 'ar'
        && file_exists(storage_path('fonts/OpenSans-Regular.ttf'))
        && file_exists(storage_path('fonts/OpenSans-Bold.ttf'));
    $align = $isRtl ? 'right' : 'left';
    $oppAlign = $isRtl ? 'left' : 'right';

    $t = function (string $key, array $replace = []) use ($lang): string {
        return __($key, $replace, $lang);
    };

    $f = function (?string $text) use ($isRtl): string {
        if ($text === null || $text === '') {
            return '';
        }

        return \App\Helpers\PdfHelper::fixForPdf($text, $isRtl);
    };

    $logoFullPath = null;
    if (!empty($tenant->logo_path)) {
        $publicCandidate = storage_path('app/public/' . $tenant->logo_path);
        $privateCandidate = storage_path('app/private/' . $tenant->logo_path);
        if (file_exists($publicCandidate)) {
            $logoFullPath = $publicCandidate;
        } elseif (file_exists($privateCandidate)) {
            $logoFullPath = $privateCandidate;
        }
    }

    $summaryCurrency = strtoupper((string) ($reportCurrency ?? ($tenant->currency ?? 'ILS')));
    $currencySymbol = \App\Models\Trip::symbolForCurrency($summaryCurrency);
    $aviationService = app(\App\Services\AviationDirectoryService::class);

    $totalSupplierCostVal = isset($totalSupplierCost) ? (float) $totalSupplierCost : 0.0;
    $netProfitVal = isset($netProfit) ? (float) $netProfit : round((float) $totalSales - $totalSupplierCostVal, 2);
    $profitMarginVal = isset($profitMargin) ? (float) $profitMargin : ((float) $totalSales > 0 ? round(($netProfitVal / (float) $totalSales) * 100, 1) : 0.0);

    $issueDateLabel = match ($lang) {
        'ar' => 'تاريخ الإصدار',
        'en' => 'Generated On',
        default => 'תאריך הפקה',
    };
    $periodLabel = match ($lang) {
        'ar' => 'فترة التقرير',
        'en' => 'Report Period',
        default => 'תקופת הדוח',
    };
    $currencyBadgeLabel = match ($lang) {
        'ar' => 'العملة',
        'en' => 'Currency',
        default => 'מטבע סיכום',
    };
    $emptyTripsLabel = match ($lang) {
        'ar' => 'لا توجد رحلات في الفترة المحددة.',
        'en' => 'No trips found in the selected period.',
        default => 'לא נמצאו טיולים בטווח התאריכים שנבחר.',
    };
    $totalRowLabel = match ($lang) {
        'ar' => 'الإجمالي',
        'en' => 'Total',
        default => 'סה"כ',
    };

    $periodText = trim(
        ($fromDate ? \Carbon\Carbon::parse($fromDate)->format('d/m/Y') : '') .
        ($fromDate && $toDate ? ' – ' : '') .
        ($toDate ? \Carbon\Carbon::parse($toDate)->format('d/m/Y') : '')
    );

    $contactLine = implode(' · ', array_filter([$tenant->phone, $tenant->email]));

    $kpis = [
        [
            'label' => $t('ui.total_collected'),
            'value' => $currencySymbol . number_format((float) $totalRevenue, 2),
            'sub' => $t('ui.payments'),
            'accent' => '#059669',
            'val_color' => '#059669',
        ],
        [
            'label' => $t('ui.total_sales_volume'),
            'value' => $currencySymbol . number_format((float) $totalSales, 2),
            'sub' => $t('ui.supplier_cost') . ': ' . $currencySymbol . number_format($totalSupplierCostVal, 0),
            'accent' => '#c29340',
            'val_color' => '#192b3c',
        ],
        [
            'label' => $t('ui.net_profit'),
            'value' => $currencySymbol . number_format($netProfitVal, 2),
            'sub' => $t('ui.profit_margin_label', ['pct' => $profitMarginVal]),
            'accent' => $netProfitVal >= 0 ? '#10b981' : '#dc2626',
            'val_color' => $netProfitVal >= 0 ? '#059669' : '#b91c1c',
        ],
        [
            'label' => $t('ui.open_balances'),
            'value' => $currencySymbol . number_format((float) $totalBalance, 2),
            'sub' => $t('ui.total_trips_count') . ': ' . (int) $tripsCount,
            'accent' => (float) $totalBalance > 0 ? '#dc2626' : '#059669',
            'val_color' => (float) $totalBalance > 0 ? '#b91c1c' : '#059669',
        ],
    ];
    if ($isRtl) {
        $kpis = array_reverse($kpis);
    }

    $methodsList = is_array($methodBreakdown ?? null) ? $methodBreakdown : [];
    if ($isRtl && count($methodsList) > 0) {
        $methodsList = array_reverse($methodsList);
    }
@endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $f($t('ui.sales_report')) }}</title>
    <style>
        @if($useOpenSans)
        @font-face {
            font-family: 'OpenSans';
            src: url("{{ storage_path('fonts/OpenSans-Regular.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'OpenSans';
            src: url("{{ storage_path('fonts/OpenSans-Bold.ttf') }}") format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        @endif
        @page {
            size: A4;
            margin: 12mm 12mm 14mm 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            @if($useOpenSans)
            font-family: 'OpenSans', 'DejaVu Sans', sans-serif;
            @else
            font-family: 'DejaVu Sans', sans-serif;
            @endif
            margin: 0;
            padding: 0;
            color: #192b3c;
            font-size: 10.5px;
            line-height: 1.45;
            background: #ffffff;
        }
        .header-bar, .hero-table, .kpi-table, .methods-table, .tx-table, .foot-table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Top Agency Strip */
        .header-bar {
            margin-bottom: 10px;
        }
        .header-bar td {
            vertical-align: middle;
        }
        .agency-logo {
            max-width: 135px;
            max-height: 40px;
            vertical-align: middle;
        }
        .agency-name {
            font-size: 13px;
            font-weight: bold;
            color: #192b3c;
        }
        .agency-contact {
            font-size: 9px;
            color: #586978;
            margin-top: 2px;
        }
        .meta-pill {
            display: inline-block;
            background: #fbf1dc;
            color: #8c5e12;
            border: 1px solid #e8cfa0;
            border-radius: 12px;
            padding: 3px 10px;
            font-size: 9px;
            font-weight: bold;
        }

        /* Editorial Navy Hero Banner */
        .hero {
            background: #0f172a;
            color: #ffffff;
            border-radius: 12px;
            border-bottom: 4px solid #c29340;
            padding: 16px 20px;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }
        .hero-kicker {
            color: #f59e0b;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin-bottom: 3px;
        }
        .hero-title {
            font-size: 22px;
            font-weight: bold;
            color: #ffffff;
            margin: 0;
            line-height: 1.2;
        }
        .hero-period {
            font-size: 10.5px;
            color: #cbd5e1;
            margin-top: 5px;
        }
        .hero-stat-box {
            background: #1b2a44;
            border: 1px solid #304569;
            border-radius: 9px;
            padding: 8px 13px;
            display: inline-block;
        }
        .hero-stat-label {
            display: block;
            font-size: 8.5px;
            color: #94a3b8;
        }
        .hero-stat-val {
            display: block;
            font-size: 15px;
            font-weight: bold;
            color: #fbbf24;
            margin-top: 2px;
        }

        /* 4-Column Executive KPI Cards */
        .kpi-table {
            margin-bottom: 14px;
            border-spacing: 6px 0;
            border-collapse: separate;
            margin-left: -6px;
            margin-right: -6px;
            width: calc(100% + 12px);
            page-break-inside: avoid;
        }
        .kpi-cell {
            width: 25%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            padding: 10px 10px;
            vertical-align: top;
            text-align: {{ $align }};
        }
        .kpi-label {
            display: block;
            font-size: 8.8px;
            color: #64748b;
            font-weight: bold;
        }
        .kpi-value {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-top: 4px;
            white-space: nowrap;
        }
        .kpi-sub {
            display: block;
            font-size: 8.2px;
            color: #64748b;
            margin-top: 3px;
        }

        /* Section Title Row */
        .section-bar {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 8px 0;
            page-break-after: avoid;
        }
        .section-bar td {
            vertical-align: middle;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #192b3c;
            white-space: nowrap;
        }
        .section-count {
            display: inline-block;
            background: #fbf1dc;
            color: #976919;
            font-size: 9.5px;
            font-weight: bold;
            padding: 1px 8px;
            border-radius: 10px;
            vertical-align: middle;
        }
        .section-line {
            border-top: 1px solid #dce2e4;
            height: 1px;
            width: 100%;
        }

        /* Payment Methods Mini Strip */
        .methods-table {
            margin-bottom: 12px;
            border-spacing: 6px 0;
            border-collapse: separate;
            margin-left: -6px;
            margin-right: -6px;
            width: calc(100% + 12px);
            page-break-inside: avoid;
        }
        .method-cell {
            background: #f7f6f2;
            border: 1px solid #e5e0d4;
            border-radius: 8px;
            padding: 7px 10px;
            text-align: {{ $align }};
            width: 25%;
        }
        .method-name {
            display: block;
            font-size: 8.5px;
            color: #64748b;
            font-weight: bold;
        }
        .method-amt {
            display: block;
            font-size: 11.5px;
            font-weight: bold;
            color: #192b3c;
            margin-top: 2px;
        }
        .method-cnt {
            display: block;
            font-size: 8px;
            color: #64748b;
        }

        /* Luxury Transactions Table */
        .tx-table {
            border: 1px solid #dce2e4;
            border-radius: 8px;
            overflow: hidden;
        }
        .tx-table thead {
            display: table-header-group;
        }
        .tx-table th {
            background: #192b3c;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            padding: 8px 6px;
            text-align: {{ $align }};
        }
        .tx-table td {
            padding: 7px 6px;
            border-bottom: 1px solid #e6ecee;
            font-size: 9.8px;
            color: #192b3c;
            text-align: {{ $align }};
            vertical-align: middle;
        }
        .tx-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }
        .tx-table tr {
            page-break-inside: avoid;
        }
        .tx-total-row td {
            background: #fbf1dc !important;
            border-top: 2px solid #c29340;
            border-bottom: none;
            font-weight: bold;
            font-size: 10.5px;
            color: #192b3c;
            padding: 9px 6px;
        }
        .nowrap {
            white-space: nowrap;
        }
        .amt-paid {
            color: #059669;
            font-weight: bold;
        }
        .bal-due {
            color: #b91c1c;
            font-weight: bold;
        }
        .bal-paid {
            color: #059669;
            font-weight: bold;
        }
        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 8px;
            font-size: 8.5px;
            font-weight: bold;
            white-space: nowrap;
        }
        .st-confirmed { background: #e0f2fe; color: #0369a1; }
        .st-completed { background: #dcfce7; color: #15803d; }
        .st-quote { background: #fef3c7; color: #b45309; }
        .st-draft { background: #f1f5f9; color: #475569; }
        .st-cancelled { background: #fee2e2; color: #b91c1c; }

        .empty-box {
            padding: 22px;
            text-align: center;
            color: #64748b;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            font-size: 11px;
        }

        /* Editorial Footer */
        .foot-table {
            border-top: 1px solid #d6dde0;
            margin-top: 18px;
            padding-top: 8px;
            font-size: 8.8px;
            color: #64748b;
            page-break-inside: avoid;
        }
        .foot-table td {
            padding-top: 8px;
            vertical-align: middle;
        }
    </style>
</head>
<body>

    {{-- Top Agency Bar --}}
    <table class="header-bar">
        <tr>
            @if($isRtl)
                <td style="text-align: left; width: 42%;">
                    <span class="meta-pill">{{ $summaryCurrency }} ({{ $currencySymbol }}) · {{ $f($currencyBadgeLabel) }}</span>
                    @if($contactLine !== '')
                        <div class="agency-contact" style="margin-top: 4px;">{{ $contactLine }}</div>
                    @endif
                </td>
                <td style="text-align: right; width: 58%;">
                    @if($logoFullPath)
                        <div style="margin-bottom: 3px;">
                            <img src="{{ $logoFullPath }}" class="agency-logo" alt="">
                        </div>
                    @endif
                    <div class="agency-name">{{ $f($tenant->name) }}</div>
                </td>
            @else
                <td style="text-align: left; width: 58%;">
                    @if($logoFullPath)
                        <div style="margin-bottom: 3px;">
                            <img src="{{ $logoFullPath }}" class="agency-logo" alt="">
                        </div>
                    @endif
                    <div class="agency-name">{{ $f($tenant->name) }}</div>
                </td>
                <td style="text-align: right; width: 42%;">
                    <span class="meta-pill">{{ $currencyBadgeLabel }}: {{ $summaryCurrency }} ({{ $currencySymbol }})</span>
                    @if($contactLine !== '')
                        <div class="agency-contact" style="margin-top: 4px;">{{ $contactLine }}</div>
                    @endif
                </td>
            @endif
        </tr>
    </table>

    {{-- Deep Navy Hero Banner --}}
    <div class="hero">
        <table class="hero-table">
            <tr>
                @if($isRtl)
                    <td style="width: 34%; text-align: left; vertical-align: middle;">
                        <div class="hero-stat-box">
                            <span class="hero-stat-label">{{ $f($t('ui.total_collected')) }}</span>
                            <span class="hero-stat-val">{{ $currencySymbol }}{{ number_format((float) $totalRevenue, 2) }}</span>
                        </div>
                    </td>
                    <td style="width: 66%; text-align: right; vertical-align: middle;">
                        <div class="hero-kicker">{{ $f($tenant->name) }}</div>
                        <div class="hero-title">{{ $f($t('ui.sales_report')) }}</div>
                        @if($periodText !== '')
                            <div class="hero-period">{{ $periodText }} &nbsp;·&nbsp; {{ $f($periodLabel) }}</div>
                        @endif
                    </td>
                @else
                    <td style="width: 66%; text-align: left; vertical-align: middle;">
                        <div class="hero-kicker">{{ $f($tenant->name) }}</div>
                        <div class="hero-title">{{ $t('ui.sales_report') }}</div>
                        @if($periodText !== '')
                            <div class="hero-period">{{ $periodLabel }}: {{ $periodText }}</div>
                        @endif
                    </td>
                    <td style="width: 34%; text-align: right; vertical-align: middle;">
                        <div class="hero-stat-box">
                            <span class="hero-stat-label">{{ $t('ui.total_collected') }}</span>
                            <span class="hero-stat-val">{{ $currencySymbol }}{{ number_format((float) $totalRevenue, 2) }}</span>
                        </div>
                    </td>
                @endif
            </tr>
        </table>
    </div>

    {{-- 4 Executive KPI Cards --}}
    <table class="kpi-table">
        <tr>
            @foreach($kpis as $kpi)
                <td class="kpi-cell" style="border-top: 3px solid {{ $kpi['accent'] }};">
                    <span class="kpi-label">{{ $f($kpi['label']) }}</span>
                    <span class="kpi-value" style="color: {{ $kpi['val_color'] }};">{{ $kpi['value'] }}</span>
                    <span class="kpi-sub">{{ $f($kpi['sub']) }}</span>
                </td>
            @endforeach
        </tr>
    </table>

    {{-- Payment Methods Breakdown --}}
    @if(count($methodsList) > 0)
        <table class="section-bar">
            <tr>
                @if($isRtl)
                    <td style="width: 100%; padding-right: 10px;"><div class="section-line"></div></td>
                    <td><div class="section-title">{{ $f($t('ui.breakdown_by_payment_method')) }}</div></td>
                @else
                    <td><div class="section-title">{{ $t('ui.breakdown_by_payment_method') }}</div></td>
                    <td style="width: 100%; padding-left: 10px;"><div class="section-line"></div></td>
                @endif
            </tr>
        </table>

        <table class="methods-table">
            <tr>
                @foreach($methodsList as $mb)
                    <td class="method-cell">
                        <span class="method-name">{{ $f($t('ui.' . $mb['key'])) }}</span>
                        <span class="method-amt">{{ $mb['amount'] }}</span>
                        <span class="method-cnt">{{ $f($t('ui.payments_count_short', ['count' => $mb['count']])) }}</span>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    {{-- Transactions Section --}}
    <table class="section-bar">
        <tr>
            @if($isRtl)
                <td style="width: 100%; padding-right: 10px;"><div class="section-line"></div></td>
                <td style="white-space: nowrap;">
                    <span class="section-count">{{ $trips->count() }}</span>&nbsp;
                    <span class="section-title">{{ $f($t('ui.transactions_list')) }}</span>
                </td>
            @else
                <td style="white-space: nowrap;">
                    <span class="section-title">{{ $t('ui.transactions_list') }}</span>&nbsp;
                    <span class="section-count">{{ $trips->count() }}</span>
                </td>
                <td style="width: 100%; padding-left: 10px;"><div class="section-line"></div></td>
            @endif
        </tr>
    </table>

    @if($trips->isEmpty())
        <div class="empty-box">{{ $f($emptyTripsLabel) }}</div>
    @else
        <table class="tx-table">
            <thead>
                <tr>
                    @if($isRtl)
                        <th style="width: 11%;">{{ $f($t('ui.status')) }}</th>
                        <th style="width: 13%;">{{ $f($t('ui.balance')) }}</th>
                        <th style="width: 13%;">{{ $f($t('ui.paid')) }}</th>
                        <th style="width: 13%;">{{ $f($t('ui.total_amount')) }}</th>
                        <th style="width: 11%;">{{ $f($t('ui.start_date')) }}</th>
                        <th style="width: 19%;">{{ $f($t('ui.destination')) }}</th>
                        <th style="width: 20%;">{{ $f($t('ui.customer')) }}</th>
                    @else
                        <th style="width: 20%;">{{ $t('ui.customer') }}</th>
                        <th style="width: 19%;">{{ $t('ui.destination') }}</th>
                        <th style="width: 11%;">{{ $t('ui.start_date') }}</th>
                        <th style="width: 13%;">{{ $t('ui.total_amount') }}</th>
                        <th style="width: 13%;">{{ $t('ui.paid') }}</th>
                        <th style="width: 13%;">{{ $t('ui.balance') }}</th>
                        <th style="width: 11%;">{{ $t('ui.status') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($trips as $trip)
                    @php
                        $paid = $trip->paid_amount;
                        $total = (float) $trip->total_amount;
                        $balance = max(0, round($total - $paid, 2));
                        $rowSym = $trip->currency_symbol;
                        $startDate = $trip->start_date ? $trip->start_date->format('d/m/Y') : '–';
                        $statusKey = in_array($trip->status, ['confirmed', 'completed', 'quote', 'draft', 'cancelled'], true) ? $trip->status : 'draft';
                        $statusLabel = $f($t("ui.{$statusKey}"));
                        $destText = $trip->destination
                            ? $aviationService->localizeDestination($trip->destination, $lang)
                            : $trip->title;
                    @endphp
                    <tr>
                        @if($isRtl)
                            <td><span class="status-pill st-{{ $statusKey }}">{{ $statusLabel }}</span></td>
                            <td class="nowrap {{ $balance > 0 ? 'bal-due' : 'bal-paid' }}">{{ $rowSym }}{{ number_format($balance, 2) }}</td>
                            <td class="nowrap amt-paid">{{ $rowSym }}{{ number_format($paid, 2) }}</td>
                            <td class="nowrap"><strong>{{ $rowSym }}{{ number_format($total, 2) }}</strong></td>
                            <td class="nowrap">{{ $startDate }}</td>
                            <td>{{ $f($destText) }}</td>
                            <td><strong>{{ $f($trip->customer?->name ?? '–') }}</strong></td>
                        @else
                            <td><strong>{{ $f($trip->customer?->name ?? '–') }}</strong></td>
                            <td>{{ $f($destText) }}</td>
                            <td class="nowrap">{{ $startDate }}</td>
                            <td class="nowrap"><strong>{{ $rowSym }}{{ number_format($total, 2) }}</strong></td>
                            <td class="nowrap amt-paid">{{ $rowSym }}{{ number_format($paid, 2) }}</td>
                            <td class="nowrap {{ $balance > 0 ? 'bal-due' : 'bal-paid' }}">{{ $rowSym }}{{ number_format($balance, 2) }}</td>
                            <td><span class="status-pill st-{{ $statusKey }}">{{ $statusLabel }}</span></td>
                        @endif
                    </tr>
                @endforeach

                {{-- Grand Summary Row --}}
                <tr class="tx-total-row">
                    @if($isRtl)
                        <td></td>
                        <td class="nowrap {{ (float) $totalBalance > 0 ? 'bal-due' : 'bal-paid' }}">{{ $currencySymbol }}{{ number_format((float) $totalBalance, 2) }}</td>
                        <td class="nowrap amt-paid">{{ $currencySymbol }}{{ number_format((float) $totalRevenue, 2) }}</td>
                        <td class="nowrap">{{ $currencySymbol }}{{ number_format((float) $totalSales, 2) }}</td>
                        <td colspan="3">{{ $f($totalRowLabel) }} ({{ $summaryCurrency }})</td>
                    @else
                        <td colspan="3">{{ $totalRowLabel }} ({{ $summaryCurrency }})</td>
                        <td class="nowrap">{{ $currencySymbol }}{{ number_format((float) $totalSales, 2) }}</td>
                        <td class="nowrap amt-paid">{{ $currencySymbol }}{{ number_format((float) $totalRevenue, 2) }}</td>
                        <td class="nowrap {{ (float) $totalBalance > 0 ? 'bal-due' : 'bal-paid' }}">{{ $currencySymbol }}{{ number_format((float) $totalBalance, 2) }}</td>
                        <td></td>
                    @endif
                </tr>
            </tbody>
        </table>
    @endif

    {{-- Footer --}}
    <table class="foot-table">
        <tr>
            @if($isRtl)
                <td style="text-align: left; width: 42%;">
                    TOURISM-SALES · by ASAF DIGITAL
                </td>
                <td style="text-align: right; width: 58%;">
                    {{ now()->format('d/m/Y H:i') }} {{ $f($issueDateLabel) }} &nbsp;|&nbsp; {{ $f($tenant->name) }}
                </td>
            @else
                <td style="text-align: left; width: 58%;">
                    {{ $f($tenant->name) }} &nbsp;|&nbsp; {{ $issueDateLabel }}: {{ now()->format('d/m/Y H:i') }}
                </td>
                <td style="text-align: right; width: 42%;">
                    TOURISM-SALES · by ASAF DIGITAL
                </td>
            @endif
        </tr>
    </table>

</body>
</html>
