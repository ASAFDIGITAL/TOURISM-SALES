<div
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
    style="
        border-radius: 14px;
        border: 1px solid rgba(245, 158, 11, 0.38);
        background: rgba(245, 158, 11, 0.06);
        padding: 14px 16px;
    "
>
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="font-weight: 800; font-size: 0.88rem;">
                ✨ {{ __('ui.package_ai_prompt_title') }}
            </span>
            <div style="display: inline-flex; gap: 4px; background: rgba(15, 23, 42, 0.07); padding: 3px; border-radius: 9px;">
                <button
                    type="button"
                    @click="tab = 'hero'; copied = false"
                    :style="tab === 'hero'
                        ? 'background: #0f172a; color: #ffffff; border: none;'
                        : 'background: transparent; color: inherit; border: none;'"
                    style="padding: 4px 10px; border-radius: 7px; font-size: 0.75rem; font-weight: 700; cursor: pointer;"
                >
                    🖼️ {{ __('ui.package_prompt_mode_hero') }}
                </button>
                <button
                    type="button"
                    @click="tab = 'poster'; copied = false"
                    :style="tab === 'poster'
                        ? 'background: #0f172a; color: #ffffff; border: none;'
                        : 'background: transparent; color: inherit; border: none;'"
                    style="padding: 4px 10px; border-radius: 7px; font-size: 0.75rem; font-weight: 700; cursor: pointer;"
                >
                    📣 {{ __('ui.package_prompt_mode_poster') }}
                </button>
            </div>
        </div>

        <button
            type="button"
            @click="copyPrompt()"
            :style="copied
                ? 'background: #10b981; color: #ffffff;'
                : 'background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #0f172a;'"
            style="
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 7px 14px;
                border: none;
                border-radius: 9px;
                font-size: 0.8rem;
                font-weight: 800;
                cursor: pointer;
                transition: all 0.15s ease;
            "
        >
            <span x-show="!copied">📋 {{ __('ui.package_copy_prompt_btn') }}</span>
            <span x-show="copied" x-cloak>✓ {{ __('ui.package_prompt_copied') }}</span>
        </button>
    </div>

    <div
        dir="ltr"
        x-text="prompts[tab]"
        style="
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.76rem;
            line-height: 1.5;
            white-space: pre-wrap;
            padding: 10px 12px;
            border-radius: 10px;
            background: rgba(15, 23, 42, 0.05);
            border: 1px solid rgba(148, 163, 184, 0.25);
            max-height: 145px;
            overflow-y: auto;
            text-align: left;
            user-select: all;
        "
    ></div>

    <p style="margin: 7px 0 0; font-size: 0.74rem; color: #64748b;">
        {{ __('ui.package_ai_prompt_hint') }}
    </p>
</div>
