<?php

namespace App\Filament\Agent\Resources\LeadResource\Pages;

use App\Filament\Agent\Resources\LeadResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = Auth::user()?->getActiveTenantId();
        if (empty($data['assigned_user_id']) && Auth::user()?->role === 'agent') {
            $data['assigned_user_id'] = Auth::id();
        }

        return $data;
    }
}
