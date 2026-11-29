<style>
    .ts-pm-card {
        border-radius: 14px;
        border: 1px solid rgba(245, 158, 11, 0.42);
        background: rgba(245, 158, 11, 0.06);
        padding: 14px 16px;
        height: 100%;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .dark .ts-pm-card {
        background: rgba(245, 158, 11, 0.08);
        border-color: rgba(245, 158, 11, 0.32);
    }
    .ts-pm-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .ts-pm-title {
        font-weight: 800;
        font-size: 0.88rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .ts-pm-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        background: rgba(15, 23, 42, 0.06);
        padding: 4px;
        border-radius: 10px;
    }
    .dark .ts-pm-tabs {
        background: rgba(255, 255, 255, 0.07);
    }
    .ts-pm-tab {
        flex: 1;
        min-width: 140px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .dark .ts-pm-tab {
        color: #cbd5e1;
    }
    .ts-pm-tab:hover {
        background: rgba(15, 23, 42, 0.06);
    }
    .ts-pm-tab.is-active {
        background: #0f172a;
        color: #ffffff;
        box-shadow: 0 3px 10px -3px rgba(15, 23, 42, 0.35);
    }
    .dark .ts-pm-tab.is-active {
        background: #f59e0b;
        color: #0f172a;
    }
    .ts-pm-copy {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 15px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #0f172a;
        font-size: 0.8rem;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 6px 14px -6px rgba(245, 158, 11, 0.65);
        transition: transform 0.14s ease, background 0.14s ease;
        white-space: nowrap;
    }
    .ts-pm-copy:hover {
        transform: translateY(-1px);
    }
    .ts-pm-copy.is-copied {
        background: #10b981;
        color: #ffffff;
        box-shadow: 0 6px 14px -6px rgba(16, 185, 129, 0.6);
    }
    .ts-pm-box {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        line-height: 1.52;
        white-space: pre-wrap;
        padding: 11px 13px;
        border-radius: 10px;
        background: #ffffff;
        border: 1px solid rgba(148, 163, 184, 0.3);
        color: #1e293b;
        max-height: 135px;
        overflow-y: auto;
        text-align: left;
        user-select: all;
    }
    .dark .ts-pm-box {
        background: rgba(15, 23, 42, 0.7);
        border-color: rgba(148, 163, 184, 0.22);
        color: #e2e8f0;
    }
    .ts-pm-hint {
        margin: 0;
        font-size: 0.73rem;
        color: #64748b;
        line-height: 1.45;
    }
</style>

<div
    class="ts-pm-card"
    x-data="{
        tab: 'hero',
        copied: false,
        prompts: @js($prompts),
        copyPrompt() {
            const text = this.prompts[this.tab] || '';
            if (!text) return;
            const done = () => {
                this.copied = true;
                setTimeout(() => this.copied = false, 2200);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(() => this.fallbackCopy(text, done));
            } else {
                this.fallbackCopy(text, done);
            }
        },
        fallbackCopy(text, done) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(ta);
        }
    }"
    x-effect="prompts = @js($prompts)"
>
    <div class="ts-pm-head">
        <span class="ts-pm-title">✨ {{ __('ui.package_ai_prompt_title') }}</span>

        <button
            type="button"
            class="ts-pm-copy"
            :class="{ 'is-copied': copied }"
            @click="copyPrompt()"
        >
            <span x-show="!copied">📋 {{ __('ui.package_copy_prompt_btn') }}</span>
            <span x-show="copied" x-cloak>✓ {{ __('ui.package_prompt_copied') }}</span>
        </button>
    </div>

    <div class="ts-pm-tabs">
        <button
            type="button"
            class="ts-pm-tab"
            :class="{ 'is-active': tab === 'hero' }"
            @click="tab = 'hero'; copied = false"
        >
            <span>🖼️</span>
            <span>{{ __('ui.package_prompt_mode_hero') }}</span>
        </button>
        <button
            type="button"
            class="ts-pm-tab"
            :class="{ 'is-active': tab === 'poster' }"
            @click="tab = 'poster'; copied = false"
        >
            <span>📣</span>
            <span>{{ __('ui.package_prompt_mode_poster') }}</span>
        </button>
    </div>

    <div dir="ltr" class="ts-pm-box" x-text="prompts[tab]"></div>

    <p class="ts-pm-hint">{{ __('ui.package_ai_prompt_hint') }}</p>
</div>
