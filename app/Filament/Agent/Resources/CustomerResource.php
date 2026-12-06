<?php

namespace App\Filament\Agent\Resources;

use App\Filament\Agent\Resources\CustomerResource\Pages;
use App\Models\Customer;
use App\Models\CustomerGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function getModelLabel(): string
    {
        return __('ui.customer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.customers');
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.customers');
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && ! $user->hasAgentPermission(\App\Models\User::PERM_VIEW_ALL_TRIPS)) {
            $query->where('created_by_user_id', $user->id);
        }

        return $query;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->hasAgentPermission(\App\Models\User::PERM_DELETE_RECORDS) ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->hasAgentPermission(\App\Models\User::PERM_DELETE_RECORDS) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label(__('ui.name'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->label(__('ui.phone'))
                    ->tel()
                    ->placeholder('050-0000000')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->label(__('ui.email'))
                    ->email()
                    ->maxLength(255),
                Forms\Components\TextInput::make('passport_number')
                    ->label(__('ui.passport_number'))
                    ->maxLength(255),
                Forms\Components\DatePicker::make('passport_expires_at')
                    ->label(__('ui.passport_expires_at'))
                    ->helperText(__('ui.passport_6m_rule_helper'))
                    ->native(false),
                Forms\Components\Select::make('groups')
                    ->label(__('ui.customer_groups'))
                    ->relationship(
                        name: 'groups',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query
                            ->where('customer_groups.tenant_id', Auth::user()?->getActiveTenantId())
                            ->orderBy('customer_groups.name'),
                    )
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')
                            ->label(__('ui.customer_group_name'))
                            ->required()
                            ->maxLength(120),
                    ])
                    ->createOptionUsing(function (array $data): int {
                        $tenantId = Auth::user()?->getActiveTenantId();
                        $group = CustomerGroup::withoutGlobalScopes()->firstOrCreate([
                            'tenant_id' => $tenantId,
                            'name' => trim((string) $data['name']),
                        ]);

                        return $group->id;
                    })
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('address')
                    ->label(__('ui.address'))
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('notes')
                    ->label(__('ui.notes'))
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('whatsapp_opt_out')
                    ->label(__('ui.customer_wa_opt_out_label'))
                    ->helperText(__('ui.customer_wa_opt_out_help'))
                    ->default(false)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('ui.name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('ui.phone'))
                    ->copyable()
                    ->searchable(query: fn (\Illuminate\Database\Eloquent\Builder $query, string $search): \Illuminate\Database\Eloquent\Builder => \App\Models\Lead::applySmartPhoneSearch($query, $search)),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('ui.email'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('groups.name')
                    ->label(__('ui.customer_groups'))
                    ->badge()
                    ->color('primary')
                    ->separator(', ')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('passport_number')
                    ->label(__('ui.passport_number'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('passport_expires_at')
                    ->label(__('ui.passport_expires_at'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->badge()
                    ->color(fn (Customer $record): string => ! $record->passport_expires_at
                        ? 'gray'
                        : ($record->hasPassportExpiryRisk() ? 'danger' : 'success'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('groups')
                    ->label(__('ui.customer_groups'))
                    ->relationship(
                        name: 'groups',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query
                            ->where('customer_groups.tenant_id', Auth::user()?->getActiveTenantId())
                            ->orderBy('customer_groups.name'),
                    )
                    ->multiple()
                    ->preload(),
                Tables\Filters\Filter::make('passport_expiring')
                    ->label(__('ui.filter_passport_expiring'))
                    ->query(fn ($query) => $query
                        ->whereNotNull('passport_expires_at')
                        ->whereDate('passport_expires_at', '<', now()->addMonths(6)->toDateString())),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('assign_to_group')
                        ->label(__('ui.assign_customers_to_group'))
                        ->icon('heroicon-o-user-group')
                        ->color('primary')
                        ->form([
                            Forms\Components\Select::make('group_id')
                                ->label(__('ui.choose_existing_group'))
                                ->options(fn (): array => CustomerGroup::query()
                                    ->where('tenant_id', Auth::user()?->getActiveTenantId())
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable(),
                            Forms\Components\TextInput::make('new_group_name')
                                ->label(__('ui.or_create_new_group'))
                                ->placeholder(__('ui.customer_group_name_placeholder'))
                                ->maxLength(120),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $tenantId = Auth::user()?->getActiveTenantId();
                            $newName = trim((string) ($data['new_group_name'] ?? ''));

                            $group = null;
                            if ($newName !== '') {
                                $group = CustomerGroup::withoutGlobalScopes()->firstOrCreate([
                                    'tenant_id' => $tenantId,
                                    'name' => $newName,
                                ]);
                            } elseif (! empty($data['group_id'])) {
                                $group = CustomerGroup::query()
                                    ->where('tenant_id', $tenantId)
                                    ->find((int) $data['group_id']);
                            }

                            if (! $group) {
                                Notification::make()
                                    ->warning()
                                    ->title(__('ui.select_or_create_group_error'))
                                    ->send();

                                return;
                            }

                            $group->customers()->syncWithoutDetaching($records->pluck('id')->all());

                            Notification::make()
                                ->success()
                                ->title(__('ui.customers_added_to_group_success', [
                                    'count' => $records->count(),
                                    'group' => $group->name,
                                ]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('remove_from_group')
                        ->label(__('ui.remove_customers_from_group'))
                        ->icon('heroicon-o-user-minus')
                        ->color('gray')
                        ->form([
                            Forms\Components\Select::make('group_id')
                                ->label(__('ui.customer_groups'))
                                ->options(fn (): array => CustomerGroup::query()
                                    ->where('tenant_id', Auth::user()?->getActiveTenantId())
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->required()
                                ->searchable(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $tenantId = Auth::user()?->getActiveTenantId();
                            $group = CustomerGroup::query()
                                ->where('tenant_id', $tenantId)
                                ->find((int) ($data['group_id'] ?? 0));

                            if (! $group) {
                                return;
                            }

                            $group->customers()->detach($records->pluck('id')->all());

                            Notification::make()
                                ->success()
                                ->title(__('ui.customers_removed_from_group_success', [
                                    'count' => $records->count(),
                                    'group' => $group->name,
                                ]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            CustomerResource\RelationManagers\TripsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
