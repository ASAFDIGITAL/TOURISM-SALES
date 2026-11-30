<x-filament-panels::page>
    <style>
        .ru-card {
            max-width: 680px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 1.75rem;
            box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
        }
        .dark .ru-card {
            background: #1e293b;
            border-color: #334155;
        }
        .ru-stars {
            display: inline-flex;
            gap: 8px;
            direction: ltr;
        }
        .ru-star-btn {
            background: transparent;
            border: 0;
            padding: 4px;
            cursor: pointer;
            font-size: 2.15rem;
            line-height: 1;
            transition: transform 0.15s ease;
        }
        .ru-star-btn:hover {
            transform: scale(1.15);
        }
        .ru-input, .ru-textarea {
            width: 100%;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            padding: 0.6rem 0.85rem;
            font-size: 0.9rem;
        }
        .dark .ru-input, .dark .ru-textarea {
            background: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }
        .ru-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .ru-pill-approved {
            background: rgba(16, 185, 129, 0.15);
            color: #047857;
        }
        .dark .ru-pill-approved { color: #34d399; }
        .ru-pill-pending {
            background: rgba(245, 158, 11, 0.16);
            color: #b45309;
        }
        .dark .ru-pill-pending { color: #fbbf24; }
    </style>

    <div class="ru-card space-y-5">
        @if ($existingReviewId)
            <div>
                @if ($isApproved)
                    <span class="ru-status-pill ru-pill-approved">✓ {{ __('ui.rate_us_status_published') }}</span>
                @else
                    <span class="ru-status-pill ru-pill-pending">⏳ {{ __('ui.rate_us_status_pending') }}</span>
                @endif
            </div>
        @endif

        <form wire:submit="submitReview" class="space-y-4">
            <div>
                <label class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-2">
                    {{ __('ui.rate_us_rating_label') }}
                </label>
                <div class="ru-stars">
                    @for ($i = 1; $i <= 5; $i++)
                        <button
                            type="button"
                            wire:click="setRating({{ $i }})"
                            class="ru-star-btn"
                            style="color: {{ $i <= $rating ? '#f59e0b' : '#cbd5e1' }};"
                            aria-label="{{ $i }} stars"
                        >★</button>
                    @endfor
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                        {{ __('ui.rate_us_display_name') }} *
                    </label>
                    <input type="text" wire:model="authorName" class="ru-input" required />
                    @error('authorName') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                        {{ __('ui.agency_name') }}
                    </label>
                    <input type="text" wire:model="agencyName" class="ru-input" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                        {{ __('ui.rate_us_city') }}
                    </label>
                    <input type="text" wire:model="city" class="ru-input" />
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                    {{ __('ui.rate_us_review_label') }} *
                </label>
                <textarea
                    wire:model="reviewText"
                    rows="4"
                    class="ru-textarea"
                    placeholder="{{ __('ui.rate_us_review_placeholder') }}"
                    required
                ></textarea>
                @error('reviewText') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="pt-1">
                <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-star">
                    {{ $existingReviewId ? __('ui.rate_us_update_btn') : __('ui.rate_us_submit_btn') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
