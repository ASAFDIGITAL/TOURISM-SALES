<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">💰 {{ __('ui.admin_rev_plans_heading') }}</x-slot>
        <x-slot name="description">{{ __('ui.admin_rev_plans_desc') }}</x-slot>

        {{-- Top 4 Revenue Summary KPIs --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 18px;">
            <div style="padding: 14px 16px; border-radius: 14px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.35);">
                <div style="font-size: 0.76rem; font-weight: 800; color: #059669;">💵 {{ __('ui.admin_total_collected_revenue') }}</div>
                <div style="font-size: 1.55rem; font-weight: 900; margin-top: 4px; color: #047857; font-variant-numeric: tabular-nums;">
                    ₪{{ number_format($allTimeRevenue, 2) }}
                </div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 3px;">
                    {{ __('ui.admin_collected_net_sub', ['net' => '₪' . number_format($allTimeNet, 2), 'count' => $paidInvoicesCount]) }}
                </div>
            </div>

            <div style="padding: 14px 16px; border-radius: 14px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35);">
                <div style="font-size: 0.76rem; font-weight: 800; color: #b45309;">📅 {{ __('ui.admin_this_month_revenue') }}</div>
                <div style="font-size: 1.55rem; font-weight: 900; margin-top: 4px; color: #b45309; font-variant-numeric: tabular-nums;">
                    ₪{{ number_format($thisMonthRevenue, 2) }}
                </div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 3px;">
                    {{ __('ui.admin_this_month_invoices_sub', ['count' => $thisMonthPaidCount]) }}
                </div>
            </div>

            <div style="padding: 14px 16px; border-radius: 14px; background: rgba(59, 130, 246, 0.09); border: 1px solid rgba(59, 130, 246, 0.3);">
                <div style="font-size: 0.76rem; font-weight: 800; color: #2563eb;">📈 {{ __('ui.admin_mrr_label') }}</div>
                <div style="font-size: 1.55rem; font-weight: 900; margin-top: 4px; color: #1d4ed8; font-variant-numeric: tabular-nums;">
                    ₪{{ number_format($totalMrr, 0) }}
                </div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 3px;">
                    {{ __('ui.admin_mrr_desc', ['paid' => $totalPaidAgencies]) }}
                </div>
            </div>

            <div style="padding: 14px 16px; border-radius: 14px; background: rgba(148, 163, 184, 0.1); border: 1px solid rgba(148, 163, 184, 0.28);">
                <div style="font-size: 0.76rem; font-weight: 800; color: #475569;">📣 {{ __('ui.admin_wa_addons_revenue') }}</div>
                <div style="font-size: 1.55rem; font-weight: 900; margin-top: 4px; font-variant-numeric: tabular-nums;">
                    ₪{{ number_format($addonRevenue, 2) }}
                </div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 3px;">
                    {{ __('ui.admin_wa_addons_count_sub', ['count' => $addonCount]) }}
                </div>
            </div>
        </div>

        {{-- Per-Plan Breakdown Table --}}
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.84rem;">
                <thead>
                    <tr style="border-bottom: 2px solid rgba(148, 163, 184, 0.28); text-align: start;">
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.plan') }}</th>
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.admin_plan_col_registered') }}</th>
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.admin_plan_col_paid') }}</th>
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.admin_plan_col_trial') }}</th>
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.admin_plan_col_expired') }}</th>
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.admin_plan_col_customers') }}</th>
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.admin_plan_col_revenue') }}</th>
                        <th style="padding: 10px 12px; text-align: start;">{{ __('ui.admin_plan_col_mrr') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($planRows as $row)
                        <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.16);">
                            <td style="padding: 11px 12px;">
                                <a href="{{ $row['filter_url'] }}" style="font-weight: 800; color: inherit; text-decoration: none;">
                                    {{ $row['name'] }}
                                    @if ($row['is_featured'])
                                        <span style="margin-inline-start: 4px; font-size: 0.68rem; padding: 2px 7px; border-radius: 9999px; background: rgba(245, 158, 11, 0.18); color: #b45309; font-weight: 800;">★</span>
                                    @endif
                                </a>
                                @if ($row['monthly_price'] > 0)
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                        {{ $row['currency_symbol'] }}{{ number_format($row['monthly_price'], 0) }} / {{ __('ui.month_short') }}
                                    </div>
                                @endif
                            </td>

                            <td style="padding: 11px 12px; min-width: 130px;">
                                <div style="display: flex; align-items: center; gap: 6px; font-weight: 800; font-variant-numeric: tabular-nums;">
                                    <a href="{{ $row['filter_url'] }}" style="color: #d97706; text-decoration: underline;">
                                        {{ number_format($row['registered']) }}
                                    </a>
                                    <span style="font-size: 0.72rem; color: #94a3b8; font-weight: 600;">({{ $row['share_pct'] }}%)</span>
                                </div>
                                <div style="margin-top: 4px; width: 100%; max-width: 110px; height: 6px; border-radius: 9999px; background: rgba(148, 163, 184, 0.22); overflow: hidden;">
                                    <div style="width: {{ max($row['registered'] > 0 ? 6 : 0, $row['share_pct']) }}%; height: 100%; background: #f59e0b; border-radius: 9999px;"></div>
                                </div>
                            </td>

                            <td style="padding: 11px 12px; font-variant-numeric: tabular-nums;">
                                <span style="padding: 3px 9px; border-radius: 9999px; background: rgba(16, 185, 129, 0.14); color: #059669; font-weight: 800; font-size: 0.78rem;">
                                    {{ number_format($row['paid_active']) }}
                                </span>
                            </td>

                            <td style="padding: 11px 12px; font-variant-numeric: tabular-nums;">
                                <span style="padding: 3px 9px; border-radius: 9999px; background: rgba(245, 158, 11, 0.14); color: #b45309; font-weight: 800; font-size: 0.78rem;">
                                    {{ number_format($row['trial_active']) }}
                                </span>
                            </td>

                            <td style="padding: 11px 12px; font-variant-numeric: tabular-nums;">
                                <span style="padding: 3px 9px; border-radius: 9999px; background: rgba(239, 68, 68, 0.1); color: #dc2626; font-weight: 700; font-size: 0.78rem;">
                                    {{ number_format($row['expired_or_inactive']) }}
                                </span>
                            </td>

                            <td style="padding: 11px 12px; font-weight: 700; font-variant-numeric: tabular-nums;">
                                {{ number_format($row['end_customers']) }}
                            </td>

                            <td style="padding: 11px 12px; font-weight: 800; color: #059669; font-variant-numeric: tabular-nums;">
                                ₪{{ number_format($row['revenue'], 2) }}
                            </td>

                            <td style="padding: 11px 12px; font-weight: 800; color: #2563eb; font-variant-numeric: tabular-nums;">
                                ₪{{ number_format($row['mrr'], 0) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="border-top: 2px solid rgba(148, 163, 184, 0.35); background: rgba(148, 163, 184, 0.08); font-weight: 900;">
                        <td style="padding: 11px 12px;">{{ __('ui.total') }}</td>
                        <td style="padding: 11px 12px; font-variant-numeric: tabular-nums;">{{ number_format($totalTenantsCount) }}</td>
                        <td style="padding: 11px 12px; color: #059669; font-variant-numeric: tabular-nums;">{{ number_format($totalPaidAgencies) }}</td>
                        <td style="padding: 11px 12px; color: #b45309; font-variant-numeric: tabular-nums;">{{ number_format($totalTrialAgencies) }}</td>
                        <td style="padding: 11px 12px; color: #dc2626; font-variant-numeric: tabular-nums;">{{ number_format($totalExpiredAgencies) }}</td>
                        <td style="padding: 11px 12px; font-variant-numeric: tabular-nums;">{{ number_format($totalEndCustomers) }}</td>
                        <td style="padding: 11px 12px; color: #059669; font-variant-numeric: tabular-nums;">₪{{ number_format($allTimeRevenue, 2) }}</td>
                        <td style="padding: 11px 12px; color: #2563eb; font-variant-numeric: tabular-nums;">₪{{ number_format($totalMrr, 0) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
