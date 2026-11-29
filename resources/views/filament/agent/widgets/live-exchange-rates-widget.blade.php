<x-filament-widgets::widget>
    <style>
        .ts-fx-card {
            border-radius: 16px;
            border: 1px solid rgba(148, 163, 184, 0.22);
            background: #ffffff;
            padding: 18px 20px;
            box-shadow: 0 4px 16px -8px rgba(15, 23, 42, 0.08);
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
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(245, 158, 11, 0.15);
            color: #d97706;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            font-weight: 800;
        }
        .ts-fx-title {
            font-size: 0.98rem;
            font-weight: 800;
            margin: 0;
            line-height: 1.25;
        }
        .ts-fx-sub {
            font-size: 0.76rem;
            color: #64748b;
            margin: 2px 0 0;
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
        .ts-fx-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 12px;
        }
        .ts-fx-tile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 13px;
            border: 1px solid rgba(148, 163, 184, 0.2);
            background: rgba(248, 250, 252, 0.85);
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .dark .ts-fx-tile {
            background: rgba(30, 41, 59, 0.65);
            border-color: rgba(148, 163, 184, 0.14);
        }
        .ts-fx-tile:hover {
            transform: translateY(-1px);
            border-color: rgba(245, 158, 11, 0.5);
        }
        .ts-fx-badge {
            flex-shrink: 0;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            line-height: 1;
            gap: 2px;
        }
        .ts-fx-flag {
            font-size: 1.05rem;
            line-height: 1;
        }
        .ts-fx-sym {
            font-size: 0.72rem;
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
            font-size: 1.05rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #059669;
            white-space: nowrap;
        }
        .dark .ts-fx-rate {
            color: #34d399;
        }
        .ts-fx-name {
            font-size: 0.73rem;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }
        .ts-fx-converter {
            margin-top: 14px;
            padding-top: 13px;
            border-top: 1px solid rgba(148, 163, 184, 0.18);
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .ts-fx-conv-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: #64748b;
        }
        .ts-fx-input {
            width: 112px;
            height: 38px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid rgba(148, 163, 184, 0.35);
            background: #ffffff;
            font-size: 0.86rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1;
        }
        .ts-fx-select-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .ts-fx-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: none !important;
            height: 38px;
            min-width: 185px;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            padding-inline-start: 12px !important;
            padding-inline-end: 34px !important;
            border-radius: 10px;
            border: 1px solid rgba(148, 163, 184, 0.35);
            background-color: #ffffff !important;
            font-size: 0.83rem;
            font-weight: 600;
            line-height: 1.2;
            cursor: pointer;
        }
        .ts-fx-select-chevron {
            position: absolute;
            inset-inline-end: 10px;
            width: 15px;
            height: 15px;
            color: #64748b;
            pointer-events: none;
        }
        .dark .ts-fx-select, .dark .ts-fx-input {
            background-color: rgb(30, 41, 59) !important;
            border-color: rgba(148, 163, 184, 0.25);
            color: #f8fafc;
        }
        .ts-fx-swap-btn {
            height: 38px;
            width: 38px;
            padding: 0;
            justify-content: center;
            border-radius: 10px;
        }
        .ts-fx-result {
            height: 38px;
            display: inline-flex;
            align-items: center;
            padding: 0 14px;
            border-radius: 10px;
            background: rgba(245, 158, 11, 0.14);
            border: 1px solid rgba(245, 158, 11, 0.38);
            font-size: 0.92rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #b45309;
        }
        .dark .ts-fx-result {
            color: #fbbf24;
        }
        @media (max-width: 640px) {
            .ts-fx-converter {
                flex-direction: column;
                align-items: stretch;
            }
            .ts-fx-conv-label {
                text-align: center;
            }
            .ts-fx-input, .ts-fx-select-wrap, .ts-fx-select {
                width: 100%;
                min-width: 0;
            }
            .ts-fx-swap-btn {
                align-self: center;
                width: 44px;
                height: 34px;
                border-radius: 9999px;
            }
            .ts-fx-result {
                width: 100%;
                justify-content: center;
                height: 42px;
                font-size: 1rem;
            }
        }
    </style>

    <div class="ts-fx-card">
        <div class="ts-fx-header">
            <div class="ts-fx-title-wrap">
                <span class="ts-fx-title-icon">{{ $baseMeta['flag'] }}</span>
                <div>
                    <h3 class="ts-fx-title">{{ __('ui.live_exchange_rates_widget_title') }}</h3>
                    <p class="ts-fx-sub">
                        {{ __('ui.base_currency_label', ['currency' => $baseMeta['code'] . ' (' . $baseMeta['symbol'] . ')']) }}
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

        @if (count($cards) > 0)
            <div class="ts-fx-grid">
                @foreach ($cards as $card)
                    <div class="ts-fx-tile" title="{{ $card['unit_pair'] }}">
                        <div class="ts-fx-badge" style="background: {{ $card['color'] }}18; color: {{ $card['color'] }}; border: 1px solid {{ $card['color'] }}35;">
                            <span class="ts-fx-flag">{{ $card['flag'] }}</span>
                            <span class="ts-fx-sym" dir="ltr">{{ $card['symbol'] }}</span>
                        </div>
                        <div class="ts-fx-info">
                            <div class="ts-fx-code-row">
                                <span class="ts-fx-code">{{ $card['code'] }}</span>
                                <span class="ts-fx-rate" dir="ltr">{{ $card['rate_formatted'] }}</span>
                            </div>
                            <div class="ts-fx-name">{{ $card['name'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p style="font-size: 0.84rem; color: #64748b; margin: 4px 0 0;">
                {{ __('ui.select_extra_currencies_fx_hint') }}
            </p>
        @endif

        {{-- Instant Quick Currency Converter --}}
        <div class="ts-fx-converter">
            <span class="ts-fx-conv-label">💱 {{ __('ui.quick_currency_converter') }}:</span>

            <input
                type="number"
                step="any"
                min="0"
                wire:model.live.debounce.250ms="convertAmount"
                class="ts-fx-input"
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

            <button type="button" wire:click="swapCurrencies" class="ts-fx-btn ts-fx-swap-btn" title="Swap">
                ⇄
            </button>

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

            <span class="ts-fx-result" dir="ltr">= {{ $convertedFormatted }}</span>
        </div>
    </div>
</x-filament-widgets::widget>
