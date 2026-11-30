<?php

namespace App\Filament\Agent\Resources\WhatsAppCampaignResource\Pages;

use App\Filament\Agent\Resources\WhatsAppCampaignResource;
use App\Models\WhatsAppCampaign;
use App\Services\WhatsAppCampaignService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditWhatsAppCampaign extends EditRecord
{
    protected static string $resource = WhatsAppCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('launch')
                ->label(__('ui.wa_launch_campaign_btn'))
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(__('ui.wa_launch_confirm_title'))
                ->modalDescription(__('ui.wa_launch_confirm_desc'))
                ->visible(fn (): bool => in_array($this->record->status, [
                    WhatsAppCampaign::STATUS_DRAFT,
                    WhatsAppCampaign::STATUS_FAILED,
                ], true))
                ->action(function (): void {
                    $service = app(WhatsAppCampaignService::class);
                    $res = $service->launchCampaign($this->record);

                    if (! $res['ok']) {
                        Notification::make()
                            ->danger()
                            ->title($res['error'] ?: __('ui.wa_connect_first_error'))
                            ->send();

                        return;
                    }

                    $service->dispatchBatch($this->record, batchSize: 1, sleepBetween: false);

                    Notification::make()
                        ->success()
                        ->title(__('ui.wa_campaign_launched_success', ['count' => $res['count']]))
                        ->send();

                    $this->redirect($this->getResource()::getUrl('index'));
                }),
            Actions\DeleteAction::make()
                ->visible(fn (): bool => $this->record->status !== WhatsAppCampaign::STATUS_SENDING),
        ];
    }
}
