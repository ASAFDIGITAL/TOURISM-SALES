<?php

namespace App\Filament\Agent\Widgets;

use App\Models\Trip;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class UnpaidTripsWidget extends BaseWidget
{
    protected static ?int $sort = 7;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()?->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS) ?? false;
    }

    public function getTableHeading(): string
    {
        return __('ui.unpaid_trips');
    }

    public function table(Table $table): Table
    {
        $currency = Auth::user()->getActiveTenant()?->currency ?? 'USD';
        $symbol = match($currency) {
            'ILS' => '₪',
            'EUR' => '€',
            'GBP' => '£',
            default => '$',
        };

        $baseQuery = Trip::query()
            ->where('tenant_id', Auth::user()->getActiveTenantId())
            ->where('status', '!=', 'cancelled');

        $unpaidIds = Trip::matchingPaymentStateIds($baseQuery, 'unpaid');

        return $table
            ->query(
                Trip::query()
                    ->with(['customer', 'payments', 'tenant'])
                    ->whereIn('trips.id', $unpaidIds ?: [0])
            )
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')
                    ->label(__('ui.customer'))
                    ->url(fn (Trip $record): string => \App\Filament\Agent\Resources\CustomerResource::getUrl('edit', ['record' => $record->customer_id]))
                    ->color('primary')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('ui.trip')),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label(__('ui.total_amount'))
                    ->formatStateUsing(fn ($state, Trip $record): string => $record->currency_symbol . ' ' . number_format((float) $state, 2)),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label(__('ui.paid'))
                    ->getStateUsing(fn (Trip $record) => $record->paid_amount)
                    ->formatStateUsing(fn ($state, Trip $record): string => $record->currency_symbol . ' ' . number_format((float) $state, 2)),
                Tables\Columns\TextColumn::make('balance')
                    ->label(__('ui.balance'))
                    ->getStateUsing(fn (Trip $record) => $record->balance)
                    ->formatStateUsing(fn ($state, Trip $record): string => $record->currency_symbol . ' ' . number_format((float) $state, 2))
                    ->color('danger')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('ui.status'))
                    ->formatStateUsing(fn (string $state): string => __("ui.{$state}"))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'confirmed' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                    }),
            ])
            ->actions([
                \App\Filament\Agent\Actions\SendTripMessageAction::makeTableAction(
                    name: 'send_payment_reminder',
                    defaultTemplate: \App\Services\TripMessageService::TEMPLATE_PAYMENT_REMINDER,
                    label: __('ui.msg_payment_reminder'),
                ),
            ]);
    }
}
