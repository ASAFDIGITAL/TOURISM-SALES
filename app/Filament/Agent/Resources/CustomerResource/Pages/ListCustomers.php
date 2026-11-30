<?php

namespace App\Filament\Agent\Resources\CustomerResource\Pages;

use App\Filament\Agent\Resources\CustomerResource;
use App\Models\CustomerGroup;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create_customer_group')
                ->label(__('ui.create_customer_group_btn'))
                ->icon('heroicon-o-user-group')
                ->color('info')
                ->form([
                    Forms\Components\TextInput::make('name')
                        ->label(__('ui.customer_group_name'))
                        ->placeholder(__('ui.customer_group_name_placeholder'))
                        ->required()
                        ->maxLength(120),
                    Forms\Components\Textarea::make('notes')
                        ->label(__('ui.notes'))
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->action(function (array $data): void {
                    $tenantId = Auth::user()?->getActiveTenantId();
                    $group = CustomerGroup::withoutGlobalScopes()->firstOrCreate(
                        [
                            'tenant_id' => $tenantId,
                            'name' => trim((string) $data['name']),
                        ],
                        [
                            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                        ],
                    );

                    Notification::make()
                        ->success()
                        ->title(__('ui.customer_group_created_success', ['group' => $group->name]))
                        ->send();
                }),

            Actions\Action::make('delete_customer_group')
                ->label(__('ui.delete_customer_group_btn'))
                ->icon('heroicon-o-trash')
                ->color('gray')
                ->visible(fn (): bool => CustomerGroup::query()
                    ->where('tenant_id', Auth::user()?->getActiveTenantId())
                    ->exists())
                ->form([
                    Forms\Components\Select::make('group_id')
                        ->label(__('ui.customer_groups'))
                        ->options(fn (): array => CustomerGroup::query()
                            ->where('tenant_id', Auth::user()?->getActiveTenantId())
                            ->withCount('customers')
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (CustomerGroup $g): array => [
                                $g->id => "{$g->name} ({$g->customers_count})",
                            ])
                            ->all())
                        ->required()
                        ->searchable(),
                ])
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    $tenantId = Auth::user()?->getActiveTenantId();
                    CustomerGroup::query()
                        ->where('tenant_id', $tenantId)
                        ->where('id', (int) ($data['group_id'] ?? 0))
                        ->delete();

                    Notification::make()
                        ->success()
                        ->title(__('ui.customer_group_deleted_success'))
                        ->send();
                }),

            Actions\CreateAction::make(),
        ];
    }
}
