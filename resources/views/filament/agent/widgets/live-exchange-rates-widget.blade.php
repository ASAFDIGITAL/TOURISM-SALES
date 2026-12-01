<x-filament-widgets::widget>
    <style>
        .ts-fx-card {
            border-radius: 18px;
            border: 1px solid rgba(148, 163, 184, 0.22);
            background: #ffffff;
            padding: 18px 20px;
            box-shadow: 0 6px 22px -10px rgba(15, 23, 42, 0.08);
        }
        .dark .ts-fx-card {
            background: rgb(15, 23, 42);
            border-color: rgba(148, 163, 184, 0.16);
        }
        .ts-fx-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }
        .ts-fx-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .ts-fx-title-icon {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            background: rgba(245, 158, 11, 0.15);
            color: #d97706;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            font-weight: 800;
        }
        .ts-fx-title {
            font-size: 1rem;
            font-weight: 800;
            margin: 0;
            line-height: 1.25;
        }
        .ts-fx-sub {
            font-size: 0.76rem;
            color: #64748b;
            margin: 2px 0 0;
        }
        .dark .ts-fx-sub {
            color: #94a3b8;
        }
        .ts-fx-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ts-fx-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9px;
            font-size: 0.78rem;
            font-weight: 700;
            border: 1px solid rgba(148, 163, 184, 0.3);
            background: rgba(148, 163, 184, 0.07);
            color: inherit;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .ts-fx-btn:hover {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.12);
        }

        /* Currency ticker cards with sparklines */
        .ts-fx-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }
        .ts-fx-tile {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            text-align: start;
            padding: 10px 12px;
            border-radius: 13px;
            border: 1px solid rgba(148, 163, 184, 0.22);
            background: rgba(248, 250, 252, 0.9);
            cursor: pointer;
            transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .dark .ts-fx-tile {
            background: rgba(30, 41, 59, 0.65);
            border-color: rgba(148, 163, 184, 0.14);
        }
        .ts-fx-tile:hover {
            transform: translateY(-1px);
            border-color: rgba(245, 158, 11, 0.55);
        }
        .ts-fx-tile.is-active {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.08);
            box-shadow: 0 0 0 1px rgba(245, 158, 11, 0.35);
        }
        .dark .ts-fx-tile.is-active {
            background: rgba(245, 158, 11, 0.14);
        }
        .ts-fx-badge {
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            border-radius: 11px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            line-height: 1;
            gap: 2px;
        }
        .ts-fx-flag {
            font-size: 1rem;
            line-height: 1;
        }
        .ts-fx-sym {
            font-size: 0.68rem;
            font-weight: 800;
            line-height: 1;
        }
        .ts-fx-info {
            min-width: 0;
            flex: 1;
        }
        .ts-fx-code-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 6px;
        }
        .ts-fx-code {
            font-size: 0.84rem;
            font-weight: 800;
            letter-spacing: 0.02em;
        }
        .ts-fx-rate {
            font-size: 0.98rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #059669;
            white-space: nowrap;
        }
        .dark .ts-fx-rate {
            color: #34d399;
        }
        .ts-fx-tile-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-top: 3px;
        }
        .ts-fx-name {
            font-size: 0.72rem;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .dark .ts-fx-name {
            color: #94a3b8;
        }
        .ts-fx-spark-wrap {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }
        .ts-fx-pill-trend {
            font-size: 0.68rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            padding: 1px 6px;
            border-radius: 9999px;
            white-space: nowrap;
        }
        .ts-fx-pill-up {
            background: rgba(16, 185, 129, 0.14);
            color: #059669;
        }
        .dark .ts-fx-pill-up {
            color: #34d399;
        }
        .ts-fx-pill-down {
            background: rgba(244, 63, 94, 0.14);
            color: #e11d48;
        }
        .dark .ts-fx-pill-down {
            color: #fb7185;
        }
        .ts-fx-pill-flat {
            background: rgba(148, 163, 184, 0.18);
            color: #64748b;
        }
        .dark .ts-fx-pill-flat {
            color: #cbd5e1;
        }

        /* 2-Column Calculator + Chart Workspace */
        .ts-fx-workspace {
            display: grid;
            grid-template-columns: minmax(290px, 1fr) minmax(320px, 1.32fr);
            gap: 16px;
            padding-top: 16px;
            border-top: 1px solid rgba(148, 163, 184, 0.18);
        }
        .ts-fx-calc-box,
        .ts-fx-chart-box {
            border-radius: 15px;
            border: 1px solid rgba(148, 163, 184, 0.22);
            background: #f8fafc;
            padding: 15px 16px;
            display: flex;
            flex-direction: column;
            gap: 11px;
        }
        .dark .ts-fx-calc-box,
        .dark .ts-fx-chart-box {
            background: rgba(30, 41, 59, 0.55);
            border-color: rgba(148, 163, 184, 0.15);
        }
        .ts-fx-box-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ts-fx-box-title {
            font-size: 0.86rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .ts-fx-field {
            background: #ffffff;
            border: 1px solid rgba(148, 163, 184, 0.3);
            border-radius: 12px;
            padding: 10px 12px;
        }
        .dark .ts-fx-field {
            background: rgb(15, 23, 42);
            border-color: rgba(148, 163, 184, 0.2);
        }
        .ts-fx-field-result {
            border-color: rgba(245, 158, 11, 0.45);
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, #ffffff 70%);
        }
        .dark .ts-fx-field-result {
            border-color: rgba(245, 158, 11, 0.4);
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.14) 0%, rgb(15, 23, 42) 70%);
        }
        .ts-fx-field-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 6px;
        }
        .dark .ts-fx-field-label {
            color: #94a3b8;
        }
        .ts-fx-field-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ts-fx-amount-input {
            flex: 1;
            min-width: 0;
            height: 40px;
            padding: 0 10px;
            border-radius: 9px;
            border: 1px solid rgba(148, 163, 184, 0.3);
            background: #f8fafc;
            font-size: 1.15rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #0f172a;
        }
        .dark .ts-fx-amount-input {
            background: rgb(30, 41, 59);
            border-color: rgba(148, 163, 184, 0.22);
            color: #f8fafc;
        }
        .ts-fx-amount-input:focus {
            outline: none;
            border-color: #f59e0b;
            box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.22);
        }
        .ts-fx-result-big {
            flex: 1;
            min-width: 0;
            font-size: 1.32rem;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
            color: #b45309;
            overflow-x: auto;
            white-space: nowrap;
            scrollbar-width: none;
        }
        .dark .ts-fx-result-big {
            color: #fbbf24;
        }
        .ts-fx-select-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
        }
        .ts-fx-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: none !important;
            height: 40px;
            width: 170px;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            padding-inline-start: 10px !important;
            padding-inline-end: 30px !important;
            border-radius: 9px;
            border: 1px solid rgba(148, 163, 184, 0.35);
            background-color: #ffffff !important;
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
        }
        .dark .ts-fx-select {
            background-color: rgb(30, 41, 59) !important;
            border-color: rgba(148, 163, 184, 0.25);
            color: #f8fafc;
        }
        .ts-fx-select-chevron {
            position: absolute;
            inset-inline-end: 9px;
            width: 15px;
            height: 15px;
            color: #64748b;
            pointer-events: none;
        }
        .ts-fx-presets {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .ts-fx-preset-btn {
            padding: 3px 9px;
            border-radius: 9999px;
            border: 1px solid rgba(148, 163, 184, 0.32);
            background: rgba(148, 163, 184, 0.08);
            font-size: 0.72rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .ts-fx-preset-btn:hover {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.16);
            color: #b45309;
        }
        .dark .ts-fx-preset-btn:hover {
            color: #fbbf24;
        }
        .ts-fx-mid-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ts-fx-swap-btn {
            height: 34px;
            padding: 0 12px;
            border-radius: 9999px;
            border: 1px solid rgba(245, 158, 11, 0.45);
            background: rgba(245, 158, 11, 0.12);
            color: #b45309;
            font-size: 0.84rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .ts-fx-swap-btn {
            color: #fbbf24;
        }
        .ts-fx-swap-btn:hover {
            background: #f59e0b;
            color: #0f172a;
        }
        .ts-fx-rate-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            font-size: 0.73rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #475569;
            line-height: 1.3;
        }
        .dark .ts-fx-rate-meta {
            color: #cbd5e1;
        }
        .ts-fx-rate-inv {
            font-size: 0.68rem;
            font-weight: 600;
            color: #94a3b8;
        }
        .ts-fx-copy-btn {
            padding: 2px 9px;
            border-radius: 9999px;
            border: 1px solid rgba(245, 158, 11, 0.45);
            background: rgba(245, 158, 11, 0.14);
            color: #b45309;
            font-size: 0.7rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .dark .ts-fx-copy-btn {
            color: #fde68a;
        }
        .ts-fx-copy-btn:hover {
            background: #f59e0b;
            color: #0f172a;
        }

        /* Chart Area */
        .ts-fx-range-tabs {
            display: inline-flex;
            align-items: center;
            background: rgba(148, 163, 184, 0.14);
            padding: 3px;
            border-radius: 10px;
            gap: 2px;
        }
        .ts-fx-range-btn {
            padding: 4px 10px;
            border-radius: 7px;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 0.73rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .ts-fx-range-btn {
            color: #94a3b8;
        }
        .ts-fx-range-btn.is-active {
            background: #0f172a;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.22);
        }
        .dark .ts-fx-range-btn.is-active {
            background: #f59e0b;
            color: #0f172a;
        }
        .ts-fx-chart-hero {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ts-fx-chart-rate-big {
            font-size: 1.35rem;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
            line-height: 1.1;
        }
        .ts-fx-chart-hover-bar {
            min-height: 22px;
            font-size: 0.74rem;
            font-weight: 700;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .dark .ts-fx-chart-hover-bar {
            color: #94a3b8;
        }
        .ts-fx-svg-shell {
            position: relative;
            background: #ffffff;
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 12px;
            padding: 8px 8px 6px;
        }
        .dark .ts-fx-svg-shell {
            background: rgb(15, 23, 42);
            border-color: rgba(148, 163, 184, 0.18);
        }
        .ts-fx-svg-inner {
            display: flex;
            align-items: stretch;
            gap: 6px;
        }
        .ts-fx-yaxis {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 12px 0;
            font-size: 0.67rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #64748b;
            text-align: right;
            flex-shrink: 0;
        }
        .dark .ts-fx-yaxis {
            color: #94a3b8;
        }
        .ts-fx-xaxis {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 4px 8px 0 46px;
            font-size: 0.68rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #64748b;
        }
        .dark .ts-fx-xaxis {
            color: #94a3b8;
        }
        .ts-fx-stats-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }
        .ts-fx-stat-pill {
            background: #ffffff;
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 10px;
            padding: 7px 10px;
            text-align: center;
        }
        .dark .ts-fx-stat-pill {
            background: rgb(15, 23, 42);
            border-color: rgba(148, 163, 184, 0.16);
        }
        .ts-fx-stat-k {
            font-size: 0.67rem;
            font-weight: 700;
            color: #64748b;
        }
        .dark .ts-fx-stat-k {
            color: #94a3b8;
        }
        .ts-fx-stat-v {
            font-size: 0.84rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            margin-top: 2px;
        }

        @media (max-width: 960px) {
            .ts-fx-workspace {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 640px) {
            .ts-fx-field-row {
                flex-direction: column;
                align-items: stretch;
            }
            .ts-fx-select-wrap,
            .ts-fx-select {
                width: 100%;
            }
            .ts-fx-xaxis {
                padding-left: 38px;
            }
        }
    </style>

    <div class="ts-fx-card">
        {{-- Widget Header --}}
        <div class="ts-fx-header">
            <div class="ts-fx-title-wrap">
                <span class="ts-fx-title-icon">{{ $baseMeta['flag'] }}</span>
                <div>
                    <h3 class="ts-fx-title">{{ __('ui.live_exchange_rates_widget_title') }}</h3>
                    <p class="ts-fx-sub">
                        {{ __('ui.base_currency_label', ['currency' => $baseMeta['code'] . ' (' . $baseMeta['symbol'] . ')']) }}
                        @if (count($cards) > 0)
                            · {{ __('ui.fx_click_card_hint') }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="ts-fx-actions">
                <button type="button" wire:click="refreshRates" class="ts-fx-btn">
                    <x-heroicon-m-arrow-path class="w-4 h-4" />
                    <span>{{ __('ui.refresh_exchange_rates_btn') }}</span>
                </button>
                @if ($canManageSettings)
                    <a href="{{ $settingsUrl }}" class="ts-fx-btn">
                        <x-heroicon-m-cog-6-tooth class="w-4 h-4" />
                        <span>{{ __('ui.manage_currencies_btn') }}</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Clickable Live Currency Ticker Cards with 7D Sparklines --}}
        @if (count($cards) > 0)
            <div class="ts-fx-grid">
                @foreach ($cards as $card)
                    @php
                        $sparkStroke = $card['trend'] === 'up' ? '#10b981' : ($card['trend'] === 'down' ? '#f43f5e' : '#f59e0b');
                        $pillClass = $card['trend'] === 'up' ? 'ts-fx-pill-up' : ($card['trend'] === 'down' ? 'ts-fx-pill-down' : 'ts-fx-pill-flat');
                        $arrow = $card['trend'] === 'up' ? '▲' : ($card['trend'] === 'down' ? '▼' : '•');
                    @endphp
                    <button
                        type="button"
                        wire:click="selectCurrencyCard('{{ $card['code'] }}')"
                        class="ts-fx-tile {{ $card['is_active'] ? 'is-active' : '' }}"
                        title="{{ $card['unit_pair'] }}"
                    >
                        <div class="ts-fx-badge" style="background: {{ $card['color'] }}18; color: {{ $card['color'] }}; border: 1px solid {{ $card['color'] }}35;">
                            <span class="ts-fx-flag">{{ $card['flag'] }}</span>
                            <span class="ts-fx-sym" dir="ltr">{{ $card['symbol'] }}</span>
                        </div>
                        <div class="ts-fx-info">
                            <div class="ts-fx-code-row">
                                <span class="ts-fx-code">{{ $card['code'] }}</span>
                                <span class="ts-fx-rate" dir="ltr">{{ $card['rate_formatted'] }}</span>
                            </div>
                            <div class="ts-fx-tile-bottom">
                                <span class="ts-fx-name">{{ $card['name'] }}</span>
                                <span class="ts-fx-spark-wrap" dir="ltr">
                                    <svg width="46" height="18" viewBox="0 0 72 24" fill="none" aria-hidden="true">
                                        <path d="{{ $card['spark_path'] }}" stroke="{{ $sparkStroke }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <span class="ts-fx-pill-trend {{ $pillClass }}">
                                        {{ $arrow }} {{ $card['change_pct'] >= 0 ? '+' : '' }}{{ number_format($card['change_pct'], 1) }}%
                                    </span>
                                </span>
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>
        @else
            <p style="font-size: 0.84rem; color: #64748b; margin: 0 0 12px;">
                {{ __('ui.select_extra_currencies_fx_hint') }}
            </p>
        @endif

        {{-- Interactive Calculator + Historical Trend Chart --}}
        <div class="ts-fx-workspace">
            {{-- Left Column: Currency Converter Calculator --}}
            <div
                class="ts-fx-calc-box"
                wire:key="fx-calc-{{ $fromMeta['code'] }}-{{ $toMeta['code'] }}"
                x-data="{
                    amount: @js($convertAmount),
                    rate: @js($unitRate),
                    toSymbol: @js($toMeta['symbol']),
                    copied: false,
                    numericAmount() {
                        const n = parseFloat(String(this.amount || '0').replace(/,/g, ''));
                        return Number.isFinite(n) && n >= 0 ? n : 0;
                    },
                    convertedRaw() {
                        return (this.numericAmount() * Number(this.rate || 0)).toFixed(2);
                    },
                    convertedDisplay() {
                        const val = Number(this.convertedRaw());
                        return this.toSymbol + val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    },
                    applyPreset(val) {
                        this.amount = String(val);
                        $wire.set('convertAmount', String(val));
                    },
                    copyConverted() {
                        const txt = this.convertedRaw();
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(txt).then(() => {
                                this.copied = true;
                                setTimeout(() => { this.copied = false; }, 1600);
                            }).catch(() => {});
                        }
                    }
                }"
            >
                <div class="ts-fx-box-head">
                    <span class="ts-fx-box-title">
                        <span>💱</span>
                        <span>{{ __('ui.quick_currency_converter') }}</span>
                    </span>
                </div>

                {{-- Source Amount & Currency --}}
                <div class="ts-fx-field">
                    <div class="ts-fx-field-label">
                        <span>{{ __('ui.fx_amount_label') }}</span>
                        <span dir="ltr">{{ $fromMeta['flag'] }} {{ $fromMeta['code'] }}</span>
                    </div>
                    <div class="ts-fx-field-row">
                        <input
                            type="number"
                            step="any"
                            min="0"
                            x-model="amount"
                            wire:model.live.debounce.350ms="convertAmount"
                            class="ts-fx-amount-input"
                            dir="ltr"
                        />
                        <div class="ts-fx-select-wrap">
                            <select wire:model.live="convertFrom" class="ts-fx-select">
                                @foreach ($converterOptions as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <svg class="ts-fx-select-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                    <div class="ts-fx-presets" dir="ltr">
                        @foreach ([100, 500, 1000, 2500, 5000] as $preset)
                            <button type="button" @click="applyPreset({{ $preset }})" class="ts-fx-preset-btn">
                                {{ number_format($preset) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Swap Button + Unit Rate Details --}}
                <div class="ts-fx-mid-bar">
                    <button type="button" wire:click="swapCurrencies" class="ts-fx-swap-btn" title="Swap">
                        <span>⇅</span>
                        <span dir="ltr">{{ $fromMeta['code'] }} ⇄ {{ $toMeta['code'] }}</span>
                    </button>
                    <div class="ts-fx-rate-meta" dir="ltr">
                        <span>{{ $unitRateFormatted }}</span>
                        <span class="ts-fx-rate-inv">{{ $inverseRateFormatted }}</span>
                    </div>
                </div>

                {{-- Target Result & Currency --}}
                <div class="ts-fx-field ts-fx-field-result">
                    <div class="ts-fx-field-label">
                        <span>{{ __('ui.fx_converted_label') }}</span>
                        <button type="button" @click="copyConverted()" class="ts-fx-copy-btn">
                            <span x-show="!copied">{{ __('ui.calculator_copy') }}</span>
                            <span x-show="copied" x-cloak>{{ __('ui.calculator_copied') }}</span>
                        </button>
                    </div>
                    <div class="ts-fx-field-row">
                        <div class="ts-fx-result-big" dir="ltr" x-text="convertedDisplay()">{{ $convertedFormatted }}</div>
                        <div class="ts-fx-select-wrap">
                            <select wire:model.live="convertTo" class="ts-fx-select">
                                @foreach ($converterOptions as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <svg class="ts-fx-select-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Interactive SVG Area/Line Chart --}}
            @php
                $gradId = 'fxGrad_' . $fromMeta['code'] . '_' . $toMeta['code'] . '_' . $chartRange;
                $chartPillClass = $chart['trend'] === 'up' ? 'ts-fx-pill-up' : ($chart['trend'] === 'down' ? 'ts-fx-pill-down' : 'ts-fx-pill-flat');
                $chartArrow = $chart['trend'] === 'up' ? '▲' : ($chart['trend'] === 'down' ? '▼' : '•');
            @endphp
            <div
                class="ts-fx-chart-box"
                wire:key="fx-chart-{{ $fromMeta['code'] }}-{{ $toMeta['code'] }}-{{ $chartRange }}"
                x-data="{
                    pts: @js($chart['points']),
                    activeIdx: null,
                    pickFromEvent(evt) {
                        if (!this.pts.length) return;
                        const rect = this.$refs.svgBox.getBoundingClientRect();
                        const clientX = evt.touches ? evt.touches[0].clientX : evt.clientX;
                        const relX = ((clientX - rect.left) / Math.max(1, rect.width)) * 560;
                        let best = 0;
                        let bestDist = Infinity;
                        for (let i = 0; i < this.pts.length; i++) {
                            const d = Math.abs(this.pts[i].x - relX);
                            if (d < bestDist) { bestDist = d; best = i; }
                        }
                        this.activeIdx = best;
                    }
                }"
            >
                <div class="ts-fx-box-head">
                    <span class="ts-fx-box-title">
                        <span>📈</span>
                        <span>{{ __('ui.fx_chart_title') }}</span>
                        <span dir="ltr" style="font-size: 0.78rem; color: #64748b;">({{ $fromMeta['flag'] }} {{ $fromMeta['code'] }} → {{ $toMeta['flag'] }} {{ $toMeta['code'] }})</span>
                    </span>

                    <div class="ts-fx-range-tabs">
                        <button type="button" wire:click="setChartRange(7)" class="ts-fx-range-btn {{ $chartRange === 7 ? 'is-active' : '' }}">
                            {{ __('ui.fx_range_7d') }}
                        </button>
                        <button type="button" wire:click="setChartRange(30)" class="ts-fx-range-btn {{ $chartRange === 30 ? 'is-active' : '' }}">
                            {{ __('ui.fx_range_30d') }}
                        </button>
                        <button type="button" wire:click="setChartRange(90)" class="ts-fx-range-btn {{ $chartRange === 90 ? 'is-active' : '' }}">
                            {{ __('ui.fx_range_90d') }}
                        </button>
                    </div>
                </div>

                <div class="ts-fx-chart-hero">
                    <div style="display: flex; align-items: center; gap: 8px;" dir="ltr">
                        <span class="ts-fx-chart-rate-big">{{ $chart['current_formatted'] }}</span>
                        <span class="ts-fx-pill-trend {{ $chartPillClass }}" style="font-size: 0.76rem; padding: 3px 8px;">
                            {{ $chartArrow }} {{ $chart['change_signed'] }}
                        </span>
                    </div>

                    <div class="ts-fx-chart-hover-bar">
                        <template x-if="activeIdx !== null && pts[activeIdx]">
                            <span dir="ltr" style="color: {{ $chart['strokeColor'] }};">
                                <span x-text="pts[activeIdx].date"></span>
                                ·
                                <strong x-text="pts[activeIdx].rate_formatted"></strong>
                            </span>
                        </template>
                        <template x-if="activeIdx === null">
                            <span>{{ __('ui.fx_hover_chart_hint') }}</span>
                        </template>
                    </div>
                </div>

                <div class="ts-fx-svg-shell" dir="ltr">
                    <div class="ts-fx-svg-inner">
                        <div class="ts-fx-yaxis">
                            <span>{{ $chart['y_top'] }}</span>
                            <span>{{ $chart['y_mid'] }}</span>
                            <span>{{ $chart['y_low'] }}</span>
                        </div>

                        <svg
                            x-ref="svgBox"
                            viewBox="0 0 560 172"
                            preserveAspectRatio="xMidYMid meet"
                            style="width: 100%; height: auto; aspect-ratio: 560 / 172; max-height: 176px; display: block; cursor: crosshair; touch-action: pan-y;"
                            @mousemove="pickFromEvent($event)"
                            @touchmove.passive="pickFromEvent($event)"
                            @mouseleave="activeIdx = null"
                            @touchend="activeIdx = null"
                        >
                            <defs>
                                <linearGradient id="{{ $gradId }}" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="{{ $chart['strokeColor'] }}" stop-opacity="0.30" />
                                    <stop offset="100%" stop-color="{{ $chart['strokeColor'] }}" stop-opacity="0.01" />
                                </linearGradient>
                            </defs>

                            {{-- Horizontal Gridlines --}}
                            <line x1="14" y1="16" x2="546" y2="16" stroke="currentColor" stroke-opacity="0.1" stroke-dasharray="4 4" />
                            <line x1="14" y1="86" x2="546" y2="86" stroke="currentColor" stroke-opacity="0.1" stroke-dasharray="4 4" />
                            <line x1="14" y1="156" x2="546" y2="156" stroke="currentColor" stroke-opacity="0.1" stroke-dasharray="4 4" />

                            {{-- Gradient Area + Trend Curve --}}
                            @if ($chart['areaPath'] !== '')
                                <path d="{{ $chart['areaPath'] }}" fill="url(#{{ $gradId }})" />
                            @endif
                            @if ($chart['linePath'] !== '')
                                <path d="{{ $chart['linePath'] }}" fill="none" stroke="{{ $chart['strokeColor'] }}" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />
                            @endif

                            {{-- Terminal live dot when not hovering --}}
                            @if (count($chart['points']) > 0)
                                @php $lastPt = $chart['points'][count($chart['points']) - 1]; @endphp
                                <circle
                                    x-show="activeIdx === null"
                                    cx="{{ $lastPt['x'] }}"
                                    cy="{{ $lastPt['y'] }}"
                                    r="4.5"
                                    fill="{{ $chart['strokeColor'] }}"
                                    stroke="#ffffff"
                                    stroke-width="2"
                                />
                            @endif

                            {{-- Interactive Hover Crosshair + Active Point --}}
                            <template x-if="activeIdx !== null && pts[activeIdx]">
                                <g>
                                    <line
                                        :x1="pts[activeIdx].x"
                                        y1="14"
                                        :x2="pts[activeIdx].x"
                                        y2="158"
                                        stroke="{{ $chart['strokeColor'] }}"
                                        stroke-width="1.5"
                                        stroke-dasharray="3 3"
                                        stroke-opacity="0.7"
                                    />
                                    <circle
                                        :cx="pts[activeIdx].x"
                                        :cy="pts[activeIdx].y"
                                        r="5.5"
                                        fill="{{ $chart['strokeColor'] }}"
                                        stroke="#ffffff"
                                        stroke-width="2.2"
                                    />
                                </g>
                            </template>
                        </svg>
                    </div>

                    <div class="ts-fx-xaxis">
                        <span>{{ $chart['x_start'] }}</span>
                        <span>{{ $chart['x_mid'] }}</span>
                        <span>{{ $chart['x_end'] }}</span>
                    </div>
                </div>

                {{-- Period Low / Average / High Stats --}}
                <div class="ts-fx-stats-row">
                    <div class="ts-fx-stat-pill">
                        <div class="ts-fx-stat-k">{{ __('ui.fx_stat_low') }}</div>
                        <div class="ts-fx-stat-v" dir="ltr">{{ $chart['min_formatted'] }}</div>
                    </div>
                    <div class="ts-fx-stat-pill">
                        <div class="ts-fx-stat-k">{{ __('ui.fx_stat_avg') }}</div>
                        <div class="ts-fx-stat-v" dir="ltr">{{ $chart['avg_formatted'] }}</div>
                    </div>
                    <div class="ts-fx-stat-pill">
                        <div class="ts-fx-stat-k">{{ __('ui.fx_stat_high') }}</div>
                        <div class="ts-fx-stat-v" dir="ltr">{{ $chart['max_formatted'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
