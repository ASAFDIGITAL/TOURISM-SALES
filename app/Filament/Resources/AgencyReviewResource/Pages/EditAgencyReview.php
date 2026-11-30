<?php

namespace App\Filament\Resources\AgencyReviewResource\Pages;

use App\Filament\Resources\AgencyReviewResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAgencyReview extends EditRecord
{
    protected static string $resource = AgencyReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
