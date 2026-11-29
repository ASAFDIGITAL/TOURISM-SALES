<?php

namespace App\Filament\Agent\Resources\TravelPackageResource\Pages;

use App\Filament\Agent\Resources\TravelPackageResource;
use App\Filament\Agent\Resources\TripResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTravelPackage extends EditRecord
{
    protected static string $resource = TravelPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('open_public_page')
                ->label(__('ui.package_open_link'))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('info')
                ->url(fn (): string => $this->record->getPublicUrl(), shouldOpenInNewTab: true),

            Actions\Action::make('create_trip_from_package')
                ->label(__('ui.package_create_trip_action'))
                ->icon('heroicon-o-plus-circle')
                ->color('primary')
                ->url(fn (): string => TripResource::getUrl('create', ['package_id' => $this->record->id])),

            Actions\DeleteAction::make(),
        ];
    }
}
