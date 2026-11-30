<?php

namespace App\Filament\Agent\Resources\TripResource\Pages;

use App\Filament\Agent\Resources\TripResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTrip extends EditRecord
{
    protected static string $resource = TripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Filament\Agent\Actions\DownloadItineraryAction::makeHeaderAction(),
            \App\Filament\Agent\Actions\SendTripMessageAction::makeHeaderAction(),
            Actions\Action::make('duplicate')
                ->label(__('ui.duplicate'))
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->action(function () {
                    $copy = TripResource::duplicateRecord($this->record);

                    return $this->redirect(TripResource::getUrl('edit', ['record' => $copy]));
                }),
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
