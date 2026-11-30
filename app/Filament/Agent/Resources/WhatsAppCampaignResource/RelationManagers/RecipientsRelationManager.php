<?php

namespace App\Filament\Agent\Resources\WhatsAppCampaignResource\RelationManagers;

use App\Models\WhatsAppCampaignRecipient;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class RecipientsRelationManager extends RelationManager
{
    protected static string $relationship = 'recipients';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('ui.wa_campaign_recipients_tab');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('customer_name')
                    ->label(__('ui.customer'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('ui.phone'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('ui.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        WhatsAppCampaignRecipient::STATUS_SENT => __('ui.sent'),
                        WhatsAppCampaignRecipient::STATUS_FAILED => __('ui.delivery_status_failed'),
                        default => __('ui.delivery_status_pending'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        WhatsAppCampaignRecipient::STATUS_SENT => 'success',
                        WhatsAppCampaignRecipient::STATUS_FAILED => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('sent_at')
                    ->label(__('ui.delivery_sent_at_col'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('error_message')
                    ->label(__('ui.notes'))
                    ->limit(60)
                    ->placeholder('-'),
            ]);
    }
}
