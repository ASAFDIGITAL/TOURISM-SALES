<?php

namespace App\Filament\Agent\Resources;

use App\Filament\Agent\Resources\LeadResource\Pages;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Trip;
use App\Models\User;
use App\Services\EvolutionWhatsAppService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static ?string $navigationIcon = 'heroicon-o-funnel';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('ui.crm_leads_nav');
    }

    public static function getModelLabel(): string
    {
        return __('ui.crm_lead_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.crm_leads_plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $tenantId = Auth::user()?->getActiveTenantId();
        if (! $tenantId) {
            return null;
        }

        $count = Lead::query()
            ->where('tenant_id', $tenantId)
            ->where('status', Lead::STATUS_NEW)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $tenantId = $user?->getActiveTenantId();

        $query = parent::getEloquentQuery()
            ->where('tenant_id', $tenantId ?: -1);

        if ($user && ! $user->hasAgentPermission(User::PERM_VIEW_ALL_TRIPS)) {
            $query->where(function (Builder $q) use ($user): void {
                $q->whereNull('assigned_user_id')
                    ->orWhere('assigned_user_id', $user->id);
            });
        }

        return $query;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Auth::user()?->hasAgentPermission(User::PERM_DELETE_RECORDS) ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->hasAgentPermission(User::PERM_DELETE_RECORDS) ?? false;
    }

    public static function form(Form $form): Form
    {
        $tenantId = Auth::user()?->getActiveTenantId();

        return $form
            ->schema([
                Forms\Components\Section::make(__('ui.crm_lead_section_contact'))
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
                            ->maxLength(60),
                        Forms\Components\TextInput::make('email')
                            ->label(__('ui.email'))
                            ->email()
                            ->maxLength(255),
                        Forms\Components\Select::make('source')
                            ->label(__('ui.crm_lead_source'))
                            ->options(Lead::sourceOptions())
                            ->default(Lead::SOURCE_MANUAL)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('source_detail')
                            ->label(__('ui.crm_lead_source_detail'))
                            ->placeholder(__('ui.crm_lead_source_detail_placeholder'))
                            ->maxLength(255),
                        Forms\Components\Select::make('assigned_user_id')
                            ->label(__('ui.crm_lead_assigned_to'))
                            ->options(fn (): array => $tenantId
                                ? User::query()->where('tenant_id', $tenantId)->where('role', 'agent')->pluck('name', 'id')->all()
                                : [])
                            ->searchable()
                            ->preload()
                            ->nullable(),
                    ])->columns(2),

                Forms\Components\Section::make(__('ui.crm_lead_section_deal'))
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label(__('ui.crm_lead_status'))
                            ->options(Lead::statusOptions())
                            ->default(Lead::STATUS_NEW)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('destination')
                            ->label(__('ui.destination'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('budget')
                            ->label(__('ui.crm_lead_budget'))
                            ->numeric()
                            ->minValue(0),
                        Forms\Components\TextInput::make('passengers_count')
                            ->label(__('ui.crm_lead_passengers'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(200),
                        Forms\Components\DateTimePicker::make('follow_up_at')
                            ->label(__('ui.crm_lead_follow_up'))
                            ->seconds(false)
                            ->native(false),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('ui.notes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('ui.name'))
                    ->description(fn (Lead $record): ?string => $record->email ?: null)
                    ->searchable(['name', 'email'])
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('ui.phone'))
                    ->placeholder('—')
                    ->copyable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => Lead::applySmartPhoneSearch($query, $search)),
                Tables\Columns\TextColumn::make('source')
                    ->label(__('ui.crm_lead_source'))
                    ->formatStateUsing(fn (?string $state): string => Lead::sourceOptions()[$state] ?? (string) $state)
                    ->description(fn (Lead $record): ?string => $record->source_detail ?: null)
                    ->badge()
                    ->color(fn (?string $state): string => Lead::sourceColor($state)),
                Tables\Columns\SelectColumn::make('status')
                    ->label(__('ui.crm_lead_status'))
                    ->options(Lead::statusOptions())
                    ->selectablePlaceholder(false),
                Tables\Columns\TextColumn::make('destination')
                    ->label(__('ui.destination'))
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('budget')
                    ->label(__('ui.crm_lead_budget'))
                    ->numeric(decimalPlaces: 0)
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('follow_up_at')
                    ->label(__('ui.crm_lead_follow_up'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('converted_status')
                    ->label(__('ui.customer'))
                    ->state(fn (Lead $record): string => $record->converted_customer_id ? __('ui.crm_lead_converted_badge') : '—')
                    ->badge()
                    ->color(fn (Lead $record): string => $record->converted_customer_id ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('ui.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('ui.crm_lead_status'))
                    ->options(Lead::statusOptions()),
                Tables\Filters\SelectFilter::make('source')
                    ->label(__('ui.crm_lead_source'))
                    ->options(Lead::sourceOptions()),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp')
                    ->label(__('ui.crm_lead_open_whatsapp'))
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (Lead $record): bool => filled($record->phone))
                    ->url(function (Lead $record): string {
                        $norm = app(EvolutionWhatsAppService::class)->normalizePhone((string) $record->phone);

                        return 'https://wa.me/' . $norm;
                    }, shouldOpenInNewTab: true),
                Tables\Actions\Action::make('convert_to_customer')
                    ->label(__('ui.crm_lead_convert_customer_btn'))
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->visible(fn (Lead $record): bool => ! $record->converted_customer_id)
                    ->modalHeading(__('ui.crm_lead_convert_customer_title'))
                    ->form([
                        Forms\Components\Toggle::make('create_quote_trip')
                            ->label(__('ui.crm_lead_convert_also_trip'))
                            ->default(false),
                    ])
                    ->action(function (Lead $record, array $data) {
                        $tenantId = Auth::user()?->getActiveTenantId();
                        if (! $tenantId) {
                            return null;
                        }

                        // Reuse existing customer in this agency by phone/email if present, otherwise create new
                        $customer = null;
                        if (filled($record->phone)) {
                            $customer = Customer::withoutGlobalScopes()
                                ->where('tenant_id', $tenantId)
                                ->where('phone', $record->phone)
                                ->first();
                        }
                        if (! $customer && filled($record->email)) {
                            $customer = Customer::withoutGlobalScopes()
                                ->where('tenant_id', $tenantId)
                                ->where('email', $record->email)
                                ->first();
                        }

                        if (! $customer) {
                            $sourceLabel = Lead::sourceOptions()[$record->source] ?? $record->source;
                            $notesParts = array_filter([
                                __('ui.crm_lead_source') . ': ' . $sourceLabel . ($record->source_detail ? " ({$record->source_detail})" : ''),
                                $record->destination ? __('ui.destination') . ': ' . $record->destination : null,
                                $record->notes,
                            ]);

                            $customer = Customer::withoutGlobalScopes()->create([
                                'tenant_id' => $tenantId,
                                'created_by_user_id' => Auth::id(),
                                'name' => $record->name,
                                'phone' => $record->phone,
                                'email' => $record->email,
                                'notes' => implode("\n", $notesParts),
                            ]);
                        }

                        $record->update([
                            'status' => Lead::STATUS_WON,
                            'converted_customer_id' => $customer->id,
                            'converted_at' => now(),
                        ]);

                        Notification::make()
                            ->success()
                            ->title(__('ui.crm_lead_convert_customer_success', ['name' => $customer->name]))
                            ->send();

                        if (! empty($data['create_quote_trip'])) {
                            $tenant = Auth::user()?->getActiveTenant();
                            $trip = Trip::withoutGlobalScopes()->create([
                                'tenant_id' => $tenantId,
                                'created_by_user_id' => Auth::id(),
                                'customer_id' => $customer->id,
                                'title' => $record->destination ? trim($record->destination . ' — ' . $customer->name) : $customer->name,
                                'destination' => $record->destination ?: '',
                                'total_amount' => (float) ($record->budget ?? 0),
                                'currency' => $tenant?->currency ?: 'ILS',
                                'status' => Trip::STATUS_QUOTE,
                                'notes' => $record->notes,
                            ]);

                            return redirect(TripResource::getUrl('edit', ['record' => $trip], panel: 'agent'));
                        }

                        return null;
                    }),
                Tables\Actions\Action::make('view_customer')
                    ->label(__('ui.crm_lead_view_customer'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->visible(fn (Lead $record): bool => (bool) $record->converted_customer_id)
                    ->url(fn (Lead $record): string => CustomerResource::getUrl('edit', ['record' => $record->converted_customer_id], panel: 'agent')),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeads::route('/'),
            'create' => Pages\CreateLead::route('/create'),
            'edit' => Pages\EditLead::route('/{record}/edit'),
        ];
    }
}
