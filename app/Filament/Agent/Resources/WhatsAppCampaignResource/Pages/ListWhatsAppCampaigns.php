<?php

namespace App\Filament\Agent\Resources\WhatsAppCampaignResource\Pages;

use App\Filament\Agent\Actions\RequestMessagingQuotaAction;
use App\Filament\Agent\Pages\WhatsAppConnect;
use App\Filament\Agent\Resources\WhatsAppCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWhatsAppCampaigns extends ListRecords
{
    protected static string $resource = WhatsAppCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('whatsapp_connect')
                ->label(__('ui.wa_connect_nav'))
                ->icon('heroicon-o-qr-code')
                ->color('gray')
                ->url(fn (): string => WhatsAppConnect::getUrl()),
            RequestMessagingQuotaAction::make(),
            Actions\CreateAction::make(),
        ];
    }
}
