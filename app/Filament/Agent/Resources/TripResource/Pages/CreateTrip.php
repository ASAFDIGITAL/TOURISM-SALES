<?php

namespace App\Filament\Agent\Resources\TripResource\Pages;

use App\Filament\Agent\Resources\TripResource;
use App\Models\Payment;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateTrip extends CreateRecord
{
    protected static string $resource = TripResource::class;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $initialPaymentData = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $tenantId = auth()->user()->getActiveTenantId();
        $data['tenant_id'] = $tenantId;

        if (empty($data['currency'])) {
            $data['currency'] = auth()->user()?->getActiveTenant()?->currency ?? 'ILS';
        }

        $amount = (float) ($data['initial_payment_amount'] ?? 0);
        if ($amount > 0 && (auth()->user()?->hasAgentPermission(User::PERM_MANAGE_PAYMENTS) ?? false)) {
            $this->initialPaymentData = [
                'tenant_id' => $tenantId,
                'amount' => $amount,
                'currency' => $data['initial_payment_currency'] ?? $data['currency'],
                'method' => $data['initial_payment_method'] ?? 'credit',
                'paid_at' => $data['initial_payment_paid_at'] ?? now()->toDateString(),
                'cheque_number' => filled($data['initial_payment_cheque_number'] ?? null)
                    ? trim((string) $data['initial_payment_cheque_number'])
                    : null,
            ];
        }

        unset(
            $data['initial_payment_amount'],
            $data['initial_payment_currency'],
            $data['initial_payment_method'],
            $data['initial_payment_paid_at'],
            $data['initial_payment_cheque_number'],
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->initialPaymentData && $this->record) {
            Payment::create(array_merge($this->initialPaymentData, [
                'trip_id' => $this->record->id,
            ]));
        }
    }
}
