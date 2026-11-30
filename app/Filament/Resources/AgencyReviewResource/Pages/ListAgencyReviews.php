<?php

namespace App\Filament\Resources\AgencyReviewResource\Pages;

use App\Filament\Resources\AgencyReviewResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAgencyReviews extends ListRecords
{
    protected static string $resource = AgencyReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
