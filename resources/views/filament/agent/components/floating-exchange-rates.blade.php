<div
    x-data="{
        open: false,
        toggle() {
            this.open = !this.open;
            if (this.open) {
                window.dispatchEvent(new CustomEvent('ts-close-calc'));
            }
        }
    }"
    @keydown.escape.window="open = false"
    @ts-close-fx.window="open = false"
>
    {{-- Floating Exchange Rates Button (above Calculator FAB) --}}
    <button
        type="button"
        @click="toggle()"
        class="ts-fx-fab"
        :class="{ 'is-open': open }"
        aria-label="{{ __('ui.live_exchange_rates_widget_title') }}"
        :aria-expanded="open.toString()"
    >
        <span class="ts-fx-fab-icon">
            <svg x-show="!open" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 17l6-6 4 4 8-8"></path>
                <path d="M17 7h4v4"></path>
            </svg>
            <svg x-show="open" x-cloak width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 6 6 18M6 6l12 12"></path>
            </svg>
        </span>
        <span class="ts-fab-tooltip">{{ __('ui.live_exchange_rates_widget_title') }}</span>
    </button>

    {{-- Floating Exchange Rates Calculator & Charts Modal --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="ts-fx-modal-backdrop"
        @click.self="open = false"
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('ui.live_exchange_rates_widget_title') }}"
    >
        <div
            class="ts-fx-modal-sheet"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        >
            <button
                type="button"
                @click="open = false"
                class="ts-fx-modal-close"
                aria-label="Close"
            >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
            </button>

            <div class="ts-fx-modal-body">
                @livewire(\App\Filament\Agent\Widgets\LiveExchangeRatesWidget::class)
            </div>
        </div>
    </div>
</div>
