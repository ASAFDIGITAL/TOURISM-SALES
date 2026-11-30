<?php

namespace App\Filament\Agent\Resources\WhatsAppCampaignResource\Pages;

use App\Filament\Agent\Resources\WhatsAppCampaignResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWhatsAppCampaign extends CreateRecord
{
    protected static string $resource = WhatsAppCampaignResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
