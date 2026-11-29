<?php

namespace App\Filament\Agent\Resources\TravelPackageResource\Pages;

use App\Filament\Agent\Pages\BillingAndInvoices;
use App\Filament\Agent\Resources\TravelPackageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;

class ListTravelPackages extends ListRecords
{
    protected static string $resource = TravelPackageResource::class;

    protected function getHeaderActions(): array
    {
        $tenant = auth()->user()?->getActiveTenant();
        $canCreate = $tenant ? $tenant->hasMonthlyPackageQuota() : false;

        if ($canCreate) {
            return [
                Actions\CreateAction::make(),
            ];
        }

        return [
            Actions\Action::make('upgrade_for_more_packages')
                ->label(__('ui.upgrade_plan_btn'))
                ->icon('heroicon-o-arrow-up-circle')
                ->color('warning')
                ->url(BillingAndInvoices::getUrl()),
        ];
    }

    public function getHeader(): ?View
    {
        return view('filament.agent.pages.travel-packages-header', [
            'actions' => $this->getCachedHeaderActions(),
            'heading' => $this->getHeading(),
            'tenant' => auth()->user()?->getActiveTenant(),
            'billingUrl' => BillingAndInvoices::getUrl(),
        ]);
    }
}
