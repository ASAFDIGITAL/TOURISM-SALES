<?php

namespace App\Filament\Agent\Resources\TravelPackageResource\Pages;

use App\Filament\Agent\Resources\TravelPackageResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateTravelPackage extends CreateRecord
{
    protected static string $resource = TravelPackageResource::class;

    public function mount(): void
    {
        $tenant = auth()->user()?->getActiveTenant();

        if (! $tenant || ! $tenant->hasMonthlyPackageQuota()) {
            Notification::make()
                ->warning()
                ->title(__('ui.package_quota_reached_title'))
                ->body(__('ui.package_quota_reached_body'))
                ->send();

            $this->redirect(TravelPackageResource::getUrl('index'));

            return;
        }

        parent::mount();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $tenant = auth()->user()?->getActiveTenant();
        if (! $tenant || ! $tenant->hasMonthlyPackageQuota()) {
            abort(403, __('ui.package_quota_reached_title'));
        }

        $data['tenant_id'] = $tenant->id;
        $data['created_by_user_id'] = auth()->id();

        if (empty($data['currency'])) {
            $data['currency'] = $tenant->currency ?? 'ILS';
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
