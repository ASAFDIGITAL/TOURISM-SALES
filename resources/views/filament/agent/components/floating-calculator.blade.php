<div
    wire:ignore
    x-data="{
        open: false,
        display: '0',
        storedValue: null,
        pendingOp: null,
        resetNext: false,
        historyLine: '',
        hasError: false,
        copied: false,
        errorLabel: @js(__('ui.calculator_error')),

        toggle() {
            this.open = !this.open;
        },

        formattedDisplay() {
            if (this.hasError) {
                return this.errorLabel;
            }
            const raw = String(this.display);
            const parts = raw.split('.');
            const intStr = parts[0];
            const isNeg = intStr.startsWith('-');
            const digits = isNeg ? intStr.slice(1) : intStr;
            const grouped = digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            const prefix = isNeg ? '-' : '';
            return parts.length > 1 ? prefix + grouped + '.' + parts[1] : prefix + grouped;
        },

        opLabel(op) {
            const labels = { '+': '+', '-': '−', '*': '×', '/': '÷' };
            return labels[op] || op;
        },

        cleanNumber(num) {
            if (!Number.isFinite(num)) {
                return null;
            }
            const rounded = Math.round((num + Number.EPSILON) * 1e10) / 1e10;
            return Object.is(rounded, -0) ? '0' : String(rounded);
        },

        pressDigit(d) {
            if (this.hasError) {
                this.clearAll();
            }
            if (this.resetNext) {
                this.display = d;
                this.resetNext = false;
                return;
            }
            if (this.display === '0') {
                this.display = d;
            } else if (this.display.replace(/[^0-9]/g, '').length < 12) {
                this.display += d;
            }
        },

        pressDot() {
            if (this.hasError) {
                this.clearAll();
            }
            if (this.resetNext) {
                this.display = '0.';
                this.resetNext = false;
                return;
            }
            if (!this.display.includes('.')) {
                this.display += '.';
            }
        },

        clearAll() {
            this.display = '0';
            this.storedValue = null;
            this.pendingOp = null;
            this.resetNext = false;
            this.historyLine = '';
            this.hasError = false;
        },

        backspace() {
            if (this.hasError || this.resetNext) {
                this.display = '0';
                this.hasError = false;
                this.resetNext = false;
                return;
            }
            if (this.display.length <= 1 || (this.display.length === 2 && this.display.startsWith('-'))) {
                this.display = '0';
            } else {
                this.display = this.display.slice(0, -1);
            }
        },

        toggleSign() {
            if (this.hasError || this.display === '0') {
                return;
            }
            this.display = this.display.startsWith('-') ? this.display.slice(1) : '-' + this.display;
        },

        applyPercent() {
            if (this.hasError) {
                return;
            }
            const val = parseFloat(this.display);
            if (Number.isNaN(val)) {
                return;
            }
            let pct;
            if (this.storedValue !== null && (this.pendingOp === '+' || this.pendingOp === '-')) {
                pct = (this.storedValue * val) / 100;
            } else {
                pct = val / 100;
            }
            const out = this.cleanNumber(pct);
            if (out === null) {
                this.hasError = true;
            } else {
                this.display = out;
                this.resetNext = false;
            }
        },

        runMath(a, b, op) {
            if (op === '+') return a + b;
            if (op === '-') return a - b;
            if (op === '*') return a * b;
            if (op === '/') return b === 0 ? NaN : a / b;
            return b;
        },

        chooseOp(op) {
            if (this.hasError) {
                this.clearAll();
            }
            const val = parseFloat(this.display);
            if (this.storedValue !== null && this.pendingOp && !this.resetNext) {
                const res = this.runMath(this.storedValue, val, this.pendingOp);
                const out = this.cleanNumber(res);
                if (out === null) {
                    this.hasError = true;
                    this.storedValue = null;
                    this.pendingOp = null;
                    this.historyLine = '';
                    return;
                }
                this.display = out;
                this.storedValue = parseFloat(out);
            } else {
                this.storedValue = val;
            }
            this.pendingOp = op;
            this.resetNext = true;
            this.historyLine = this.cleanNumber(this.storedValue) + ' ' + this.opLabel(op);
        },

        evaluate() {
            if (this.hasError || this.storedValue === null || !this.pendingOp) {
                return;
            }
            const right = parseFloat(this.display);
            const left = this.storedValue;
            const op = this.pendingOp;
            const res = this.runMath(left, right, op);
            const out = this.cleanNumber(res);

            if (out === null) {
                this.hasError = true;
                this.historyLine = '';
                this.storedValue = null;
                this.pendingOp = null;
                return;
            }

            this.historyLine = this.cleanNumber(left) + ' ' + this.opLabel(op) + ' ' + this.cleanNumber(right) + ' =';
            this.display = out;
            this.storedValue = null;
            this.pendingOp = null;
            this.resetNext = true;
        },

        copyResult() {
            if (this.hasError) {
                return;
            }
            const raw = String(this.display);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(raw).then(() => {
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 1600);
                }).catch(() => {});
            }
        },

        onKeydown(e) {
            if (!this.open) {
                return;
            }
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (e.target && e.target.isContentEditable)) {
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                this.open = false;
            } else if (/^[0-9]$/.test(e.key)) {
                e.preventDefault();
                this.pressDigit(e.key);
            } else if (e.key === '.') {
                e.preventDefault();
                this.pressDot();
            } else if (['+', '-', '*', '/'].includes(e.key)) {
                e.preventDefault();
                this.chooseOp(e.key);
            } else if (e.key === '%') {
                e.preventDefault();
                this.applyPercent();
            } else if (e.key === 'Enter' || e.key === '=') {
                e.preventDefault();
                this.evaluate();
            } else if (e.key === 'Backspace') {
                e.preventDefault();
                this.backspace();
            } else if (e.key === 'Delete' || e.key === 'c' || e.key === 'C') {
                e.preventDefault();
                this.clearAll();
            }
        }
    }"
    @keydown.window="onKeydown($event)"
    @ts-close-calc.window="open = false"
>
    {{-- Floating Calculator Trigger Button (above Support FAB) --}}
    <button
        type="button"
        @click="toggle()"
        class="ts-calc-fab"
        :class="{ 'is-open': open }"
        aria-label="{{ __('ui.floating_calculator') }}"
        :aria-expanded="open.toString()"
    >
        <span class="ts-calc-fab-icon">
            <svg x-show="!open" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="2" width="16" height="20" rx="2.5"></rect>
                <line x1="8" y1="6.5" x2="16" y2="6.5"></line>
                <line x1="8" y1="11" x2="8.01" y2="11"></line>
                <line x1="12" y1="11" x2="12.01" y2="11"></line>
                <line x1="16" y1="11" x2="16.01" y2="11"></line>
                <line x1="8" y1="15" x2="8.01" y2="15"></line>
                <line x1="12" y1="15" x2="12.01" y2="15"></line>
                <line x1="16" y1="15" x2="16.01" y2="15"></line>
                <line x1="8" y1="18.5" x2="12" y2="18.5"></line>
                <line x1="16" y1="18.5" x2="16.01" y2="18.5"></line>
            </svg>
            <svg x-show="open" x-cloak width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 6 6 18M6 6l12 12"></path>
            </svg>
        </span>
        <span class="ts-fab-tooltip">{{ __('ui.floating_calculator') }}</span>
    </button>

    {{-- Floating Calculator Popup Panel --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        class="ts-calc-panel"
        role="dialog"
        aria-label="{{ __('ui.floating_calculator') }}"
    >
        <div class="ts-calc-header">
            <div class="ts-calc-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="2" width="16" height="20" rx="2.5"></rect>
                    <line x1="8" y1="6.5" x2="16" y2="6.5"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                    <line x1="8" y1="17" x2="12" y2="17"></line>
                </svg>
                <span>{{ __('ui.floating_calculator') }}</span>
            </div>

            <div class="ts-calc-header-actions">
                <button
                    type="button"
                    @click="copyResult()"
                    class="ts-calc-copy-btn"
                    title="{{ __('ui.calculator_copy') }}"
                >
                    <span x-show="!copied">{{ __('ui.calculator_copy') }}</span>
                    <span x-show="copied" x-cloak class="ts-calc-copied-text">{{ __('ui.calculator_copied') }}</span>
                </button>
                <button
                    type="button"
                    @click="open = false"
                    class="ts-calc-close-btn"
                    aria-label="Close"
                >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>

        <div class="ts-calc-screen" dir="ltr">
            <div class="ts-calc-history" x-text="historyLine || '\u00A0'"></div>
            <div class="ts-calc-value" x-text="formattedDisplay()"></div>
        </div>

        <div class="ts-calc-grid" dir="ltr">
            <button type="button" @click="clearAll()" class="ts-calc-key ts-calc-key-fn" title="{{ __('ui.calculator_clear') }}">C</button>
            <button type="button" @click="backspace()" class="ts-calc-key ts-calc-key-fn" aria-label="Backspace">⌫</button>
            <button type="button" @click="applyPercent()" class="ts-calc-key ts-calc-key-fn">%</button>
            <button type="button" @click="chooseOp('/')" class="ts-calc-key ts-calc-key-op" :class="{ 'is-active': pendingOp === '/' }">÷</button>

            <button type="button" @click="pressDigit('7')" class="ts-calc-key">7</button>
            <button type="button" @click="pressDigit('8')" class="ts-calc-key">8</button>
            <button type="button" @click="pressDigit('9')" class="ts-calc-key">9</button>
            <button type="button" @click="chooseOp('*')" class="ts-calc-key ts-calc-key-op" :class="{ 'is-active': pendingOp === '*' }">×</button>

            <button type="button" @click="pressDigit('4')" class="ts-calc-key">4</button>
            <button type="button" @click="pressDigit('5')" class="ts-calc-key">5</button>
            <button type="button" @click="pressDigit('6')" class="ts-calc-key">6</button>
            <button type="button" @click="chooseOp('-')" class="ts-calc-key ts-calc-key-op" :class="{ 'is-active': pendingOp === '-' }">−</button>

            <button type="button" @click="pressDigit('1')" class="ts-calc-key">1</button>
            <button type="button" @click="pressDigit('2')" class="ts-calc-key">2</button>
            <button type="button" @click="pressDigit('3')" class="ts-calc-key">3</button>
            <button type="button" @click="chooseOp('+')" class="ts-calc-key ts-calc-key-op" :class="{ 'is-active': pendingOp === '+' }">+</button>

            <button type="button" @click="toggleSign()" class="ts-calc-key ts-calc-key-fn">±</button>
            <button type="button" @click="pressDigit('0')" class="ts-calc-key">0</button>
            <button type="button" @click="pressDot()" class="ts-calc-key">.</button>
            <button type="button" @click="evaluate()" class="ts-calc-key ts-calc-key-eq">=</button>
        </div>
    </div>
</div>
