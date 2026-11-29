@php
    $limit = $tenant?->getMonthlyPackageLimit();
    $used = $tenant ? $tenant->getMonthlyPackageCreatedCount() : 0;
    $planName = $tenant?->plan?->getLocalizedName() ?? 'Start';
    $isUnlimited = $limit === null;
    $isAtLimit = ! $isUnlimited && $used >= $limit;
    $percent = $isUnlimited ? 100 : ($limit > 0 ? min(100, (int) round(($used / $limit) * 100)) : 100);
@endphp

<div>
    <x-filament-panels::header :actions="$actions" :heading="$heading" />

    <div style="
        margin-top: 14px;
        border-radius: 14px;
        padding: 14px 18px;
        border: 1px solid {{ $isAtLimit ? 'rgba(245, 158, 11, 0.55)' : 'rgba(148, 163, 184, 0.25)' }};
        background: {{ $isAtLimit ? 'rgba(245, 158, 11, 0.10)' : 'rgba(15, 23, 42, 0.03)' }};
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    ">
        <div style="flex: 1; min-width: 240px;">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span style="font-weight: 800; font-size: 0.9rem;">
                    📦 {{ __('ui.package_monthly_quota_heading') }} ({{ $planName }})
                </span>
                <span style="
                    padding: 2px 10px;
                    border-radius: 9999px;
                    font-size: 0.76rem;
                    font-weight: 800;
                    background: {{ $isAtLimit ? '#fef3c7' : '#d1fae5' }};
                    color: {{ $isAtLimit ? '#b45309' : '#065f46' }};
                ">
                    @if ($isUnlimited)
                        {{ __('ui.package_quota_unlimited_badge', ['used' => $used]) }}
                    @else
                        {{ __('ui.package_quota_used_badge', ['used' => $used, 'limit' => $limit]) }}
                    @endif
                </span>
            </div>

            @if (! $isUnlimited)
                <div style="margin-top: 8px; height: 7px; border-radius: 999px; background: rgba(148, 163, 184, 0.25); overflow: hidden; max-width: 360px;">
                    <div style="height: 100%; width: {{ $percent }}%; background: {{ $isAtLimit ? '#f59e0b' : '#10b981' }}; border-radius: 999px;"></div>
                </div>
                <p style="margin: 6px 0 0; font-size: 0.78rem; color: #64748b;">
                    @if ($isAtLimit)
                        {{ __('ui.package_quota_reached_body') }}
                    @else
                        {{ __('ui.package_quota_plan_tiers_hint') }}
                    @endif
                </p>
            @endif
        </div>

        @if (! $isUnlimited)
            <a
                href="{{ $billingUrl }}"
                style="
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 8px 14px;
                    border-radius: 10px;
                    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                    color: #0f172a;
                    font-size: 0.8rem;
                    font-weight: 800;
                    text-decoration: none;
                    white-space: nowrap;
                "
            >
                ⬆ {{ __('ui.upgrade_plan_btn') }}
            </a>
        @endif
    </div>
</div>
