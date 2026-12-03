<div class="space-y-4">
    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
        {{ __('ui.crm_lead_webhook_modal_desc') }}
    </p>

    <div
        x-data="{
            copiedUrl: false,
            copiedJson: false,
            copyText(text, which) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(() => {
                        this[which] = true;
                        setTimeout(() => { this[which] = false; }, 1600);
                    }).catch(() => {});
                }
            }
        }"
        class="space-y-4"
    >
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                {{ __('ui.crm_lead_webhook_url_label') }}
            </label>
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    readonly
                    dir="ltr"
                    value="{{ $webhookUrl }}"
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3 py-2 text-xs font-mono text-slate-800 dark:text-amber-300"
                    onclick="this.select()"
                />
                <button
                    type="button"
                    @click="copyText(@js($webhookUrl), 'copiedUrl')"
                    class="shrink-0 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs px-3.5 py-2 transition"
                >
                    <span x-show="!copiedUrl">{{ __('ui.calculator_copy') }}</span>
                    <span x-show="copiedUrl" x-cloak>{{ __('ui.calculator_copied') }}</span>
                </button>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                    {{ __('ui.crm_lead_webhook_payload_label') }}
                </label>
                <button
                    type="button"
                    @click="copyText(@js($sampleJson), 'copiedJson')"
                    class="text-xs font-bold text-amber-600 dark:text-amber-400 hover:underline"
                >
                    <span x-show="!copiedJson">{{ __('ui.calculator_copy') }}</span>
                    <span x-show="copiedJson" x-cloak>{{ __('ui.calculator_copied') }}</span>
                </button>
            </div>
            <pre dir="ltr" class="rounded-xl bg-slate-950 text-emerald-300 text-xs p-3.5 overflow-x-auto leading-relaxed border border-slate-800"><code>{{ $sampleJson }}</code></pre>
        </div>
    </div>
</div>
