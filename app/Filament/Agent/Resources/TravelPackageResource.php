<?php

namespace App\Filament\Agent\Resources;

use App\Filament\Agent\Resources\TravelPackageResource\Pages;
use App\Filament\Agent\Resources\TravelPackageResource\RelationManagers;
use App\Models\Hotel;
use App\Models\PackageLead;
use App\Models\TravelPackage;
use App\Models\Trip;
use App\Models\User;
use App\Services\AviationDirectoryService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TravelPackageResource extends Resource
{
    protected static ?string $model = TravelPackage::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('ui.travel_package');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.travel_packages');
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.travel_packages');
    }

    public static function getNavigationBadge(): ?string
    {
        $tenantId = auth()->user()?->getActiveTenantId();
        if (! $tenantId) {
            return null;
        }

        try {
            $newLeads = PackageLead::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('status', PackageLead::STATUS_NEW)
                ->count();

            return $newLeads > 0 ? (string) $newLeads : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        $tenant = auth()->user()?->getActiveTenant();

        return $tenant ? $tenant->hasMonthlyPackageQuota() : false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->hasAgentPermission(User::PERM_DELETE_RECORDS) ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->hasAgentPermission(User::PERM_DELETE_RECORDS) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('leads');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('PackageTabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make(__('ui.package_details_tab'))
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\TextInput::make('title')
                                            ->label(__('ui.package_title'))
                                            ->placeholder(__('ui.package_title_placeholder'))
                                            ->live(onBlur: true)
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpan(['default' => 3, 'md' => 2]),

                                        Forms\Components\Toggle::make('is_active')
                                            ->label(__('ui.package_active_toggle'))
                                            ->default(true)
                                            ->inline(false)
                                            ->columnSpan(['default' => 3, 'md' => 1]),

                                        Forms\Components\Select::make('destination')
                                            ->label(__('ui.destination'))
                                            ->searchable()
                                            ->live()
                                            ->options(fn (): array => app(AviationDirectoryService::class)->searchDestinations('', 30))
                                            ->getSearchResultsUsing(fn (string $search): array => app(AviationDirectoryService::class)->searchDestinations($search, 25))
                                            ->getOptionLabelUsing(fn ($value): ?string => $value ? (string) $value : null)
                                            ->placeholder(__('ui.search_destination_placeholder'))
                                            ->createOptionForm([
                                                Forms\Components\TextInput::make('custom_value')
                                                    ->label(__('ui.destination'))
                                                    ->required()
                                                    ->maxLength(255),
                                            ])
                                            ->createOptionUsing(fn (array $data): string => trim((string) $data['custom_value']))
                                            ->createOptionModalHeading(__('ui.custom_destination')),

                                        Forms\Components\DatePicker::make('start_date')
                                            ->label(__('ui.start_date'))
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                                if ($state && $get('end_date')) {
                                                    $diff = (int) \Carbon\Carbon::parse($state)->diffInDays(\Carbon\Carbon::parse($get('end_date')), false);
                                                    if ($diff > 0) {
                                                        $set('nights', $diff);
                                                    }
                                                }
                                            }),

                                        Forms\Components\DatePicker::make('end_date')
                                            ->label(__('ui.end_date'))
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                                if ($state && $get('start_date')) {
                                                    $diff = (int) \Carbon\Carbon::parse($get('start_date'))->diffInDays(\Carbon\Carbon::parse($state), false);
                                                    if ($diff > 0) {
                                                        $set('nights', $diff);
                                                    }
                                                }
                                            }),

                                        Forms\Components\Select::make('currency')
                                            ->label(__('ui.trip_currency'))
                                            ->options(Trip::currencyOptions())
                                            ->default(fn (): string => auth()->user()?->getActiveTenant()?->currency ?? 'ILS')
                                            ->live()
                                            ->required(),

                                        Forms\Components\Select::make('language')
                                            ->label(__('ui.package_default_language'))
                                            ->helperText(__('ui.package_default_language_helper'))
                                            ->options([
                                                'he' => 'עברית (Hebrew)',
                                                'ar' => 'العربية (Arabic)',
                                                'en' => 'English',
                                            ])
                                            ->default(fn (): string => in_array(app()->getLocale(), ['he', 'ar', 'en'], true)
                                                ? app()->getLocale()
                                                : (auth()->user()?->getActiveTenant()?->language ?? 'he'))
                                            ->live()
                                            ->required(),

                                        Forms\Components\TextInput::make('price')
                                            ->label(__('ui.package_price'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0)
                                            ->live(onBlur: true)
                                            ->prefix(fn (Get $get): string => Trip::symbolForCurrency(
                                                $get('currency') ?: (auth()->user()?->getActiveTenant()?->currency ?? 'ILS')
                                            ))
                                            ->required(),

                                        Forms\Components\TextInput::make('nights')
                                            ->label(__('ui.package_nights'))
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(90)
                                            ->live(onBlur: true),

                                        Forms\Components\TextInput::make('price_note')
                                            ->label(__('ui.package_price_note'))
                                            ->placeholder(__('ui.package_price_note_placeholder'))
                                            ->live(onBlur: true)
                                            ->maxLength(160)
                                            ->columnSpan(['default' => 3, 'md' => 1]),

                                        Forms\Components\TextInput::make('supplier_name')
                                            ->label(__('ui.supplier_name'))
                                            ->placeholder(__('ui.supplier_name_placeholder'))
                                            ->maxLength(160)
                                            ->visible(fn (): bool => auth()->user()?->hasAgentPermission(User::PERM_VIEW_FINANCIAL_STATS) ?? false),

                                        Forms\Components\TextInput::make('supplier_cost')
                                            ->label(__('ui.supplier_cost'))
                                            ->helperText(__('ui.supplier_cost_hidden_helper'))
                                            ->numeric()
                                            ->default(0)
                                            ->minValue(0)
                                            ->prefix(fn (Get $get): string => Trip::symbolForCurrency(
                                                $get('currency') ?: (auth()->user()?->getActiveTenant()?->currency ?? 'ILS')
                                            ))
                                            ->visible(fn (): bool => auth()->user()?->hasAgentPermission(User::PERM_VIEW_FINANCIAL_STATS) ?? false),
                                    ]),

                                Forms\Components\Grid::make(['default' => 1, 'lg' => 2])
                                    ->schema([
                                        Forms\Components\FileUpload::make('image_path')
                                            ->label(__('ui.package_cover_image'))
                                            ->helperText(__('ui.package_cover_image_helper'))
                                            ->image()
                                            ->disk('public')
                                            ->directory('packages')
                                            ->imageResizeMode('cover')
                                            ->maxSize(4096),

                                        Forms\Components\Placeholder::make('image_design_prompt')
                                            ->hiddenLabel()
                                            ->content(fn (Get $get) => view('filament.agent.components.package-image-prompt-helper', [
                                                'prompts' => TravelPackage::buildImagePrompts([
                                                    'title' => $get('title'),
                                                    'destination' => $get('destination'),
                                                    'start_date' => $get('start_date'),
                                                    'end_date' => $get('end_date'),
                                                    'nights' => $get('nights'),
                                                    'price' => $get('price'),
                                                    'currency' => $get('currency'),
                                                    'price_note' => $get('price_note'),
                                                    'language' => $get('language'),
                                                    'includes' => $get('includes'),
                                                    'hotels' => $get('hotels'),
                                                ], auth()->user()?->getActiveTenant()),
                                            ])),
                                    ])
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('description')
                                    ->label(__('ui.package_description'))
                                    ->placeholder(__('ui.package_description_placeholder'))
                                    ->rows(4)
                                    ->columnSpanFull(),

                                Forms\Components\TagsInput::make('includes')
                                    ->label(__('ui.package_includes_label'))
                                    ->placeholder(__('ui.package_includes_placeholder'))
                                    ->suggestions([
                                        __('ui.package_inc_flights'),
                                        __('ui.package_inc_hotel'),
                                        __('ui.package_inc_transfers'),
                                        __('ui.package_inc_breakfast'),
                                        __('ui.package_inc_baggage'),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('ui.package_flights_hotels_tab'))
                            ->icon('heroicon-o-paper-airplane')
                            ->schema([
                                Forms\Components\Repeater::make('hotels')
                                    ->label(__('ui.hotels_and_apartments'))
                                    ->schema([
                                        Forms\Components\Select::make('type')
                                            ->label(__('ui.accommodation_type'))
                                            ->options([
                                                Hotel::TYPE_HOTEL => __('ui.accommodation_type_hotel'),
                                                Hotel::TYPE_APARTMENT => __('ui.accommodation_type_apartment'),
                                            ])
                                            ->default(Hotel::TYPE_HOTEL)
                                            ->required()
                                            ->live()
                                            ->columnSpan(['default' => 6, 'md' => 2]),

                                        Forms\Components\Select::make('name')
                                            ->label(__('ui.accommodation_name'))
                                            ->searchable()
                                            ->options(fn (Get $get): array => Hotel::tripSelectOptions(
                                                search: null,
                                                preferredDestination: $get('../../destination'),
                                                limit: 80,
                                                preferredType: $get('type'),
                                            ))
                                            ->getSearchResultsUsing(fn (string $search, Get $get): array => Hotel::tripSelectOptions(
                                                search: $search,
                                                preferredDestination: $get('../../destination'),
                                                limit: 40,
                                                preferredType: $get('type'),
                                            ))
                                            ->getOptionLabelUsing(function ($value): ?string {
                                                if (blank($value)) {
                                                    return null;
                                                }
                                                $name = (string) $value;
                                                $hotel = Hotel::query()->where('name', $name)->first();

                                                return $hotel ? $hotel->display_label : $name;
                                            })
                                            ->placeholder(__('ui.select_or_add_hotel_placeholder'))
                                            ->live()
                                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                                if (blank($state)) {
                                                    return;
                                                }
                                                $saved = Hotel::query()->where('name', $state)->first();
                                                if (! $saved) {
                                                    return;
                                                }
                                                if (filled($saved->type)) {
                                                    $set('type', $saved->type);
                                                }
                                                if (blank($get('address')) && filled($saved->address)) {
                                                    $set('address', $saved->address);
                                                }
                                                if (blank($get('../../supplier_name')) && filled($saved->default_supplier)) {
                                                    $set('../../supplier_name', $saved->default_supplier);
                                                }
                                            })
                                            ->createOptionForm([
                                                Forms\Components\Grid::make(2)
                                                    ->schema([
                                                        Forms\Components\Select::make('type')
                                                            ->label(__('ui.accommodation_type'))
                                                            ->options([
                                                                Hotel::TYPE_HOTEL => __('ui.accommodation_type_hotel'),
                                                                Hotel::TYPE_APARTMENT => __('ui.accommodation_type_apartment'),
                                                            ])
                                                            ->default(Hotel::TYPE_HOTEL)
                                                            ->required(),
                                                        Forms\Components\TextInput::make('name')
                                                            ->label(__('ui.accommodation_name'))
                                                            ->required()
                                                            ->maxLength(255),
                                                        Forms\Components\TextInput::make('address')
                                                            ->label(__('ui.address'))
                                                            ->maxLength(255)
                                                            ->columnSpanFull(),
                                                    ]),
                                            ])
                                            ->createOptionUsing(function (array $data): string {
                                                $name = trim((string) ($data['name'] ?? ''));
                                                $tenantId = auth()->user()?->getActiveTenantId();
                                                $hotel = Hotel::query()->firstOrCreate(
                                                    ['tenant_id' => $tenantId, 'name' => $name],
                                                    [
                                                        'type' => $data['type'] ?? Hotel::TYPE_HOTEL,
                                                        'address' => filled($data['address'] ?? null) ? trim((string) $data['address']) : null,
                                                        'is_active' => true,
                                                    ],
                                                );

                                                return $hotel->name;
                                            })
                                            ->columnSpan(['default' => 6, 'md' => 4]),

                                        Forms\Components\TextInput::make('address')
                                            ->label(__('ui.address'))
                                            ->placeholder(__('ui.accommodation_address_placeholder'))
                                            ->maxLength(255)
                                            ->columnSpan(['default' => 6, 'md' => 6]),

                                        Forms\Components\DatePicker::make('from')
                                            ->label(__('ui.start_date'))
                                            ->native(false)
                                            ->columnSpan(['default' => 6, 'md' => 2]),

                                        Forms\Components\DatePicker::make('until')
                                            ->label(__('ui.end_date'))
                                            ->native(false)
                                            ->columnSpan(['default' => 6, 'md' => 2]),

                                        Forms\Components\TextInput::make('rooms')
                                            ->label(__('ui.rooms_count'))
                                            ->numeric()
                                            ->default(1)
                                            ->columnSpan(['default' => 6, 'md' => 2]),
                                    ])
                                    ->columns(6)
                                    ->columnSpanFull(),

                                Forms\Components\Repeater::make('flights')
                                    ->label(__('ui.flights'))
                                    ->schema([
                                        Forms\Components\Select::make('type')
                                            ->label(__('ui.flight_type'))
                                            ->options([
                                                'outbound' => __('ui.outbound'),
                                                'return' => __('ui.return'),
                                                'connection' => __('ui.connection'),
                                            ])
                                            ->default('outbound')
                                            ->columnSpan(['default' => 6, 'md' => 2]),

                                        Forms\Components\Select::make('airline')
                                            ->label(__('ui.airline'))
                                            ->searchable()
                                            ->options(fn (): array => app(AviationDirectoryService::class)->searchAirlines('', 30))
                                            ->getSearchResultsUsing(fn (string $search): array => app(AviationDirectoryService::class)->searchAirlines($search, 25))
                                            ->getOptionLabelUsing(fn ($value): ?string => $value ? (string) $value : null)
                                            ->placeholder(__('ui.search_airline_placeholder'))
                                            ->live()
                                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                                if (blank($get('flight_number'))) {
                                                    $code = app(AviationDirectoryService::class)->extractAirlineCode($state);
                                                    if ($code) {
                                                        $set('flight_number', $code);
                                                    }
                                                }
                                            })
                                            ->createOptionForm([
                                                Forms\Components\TextInput::make('custom_value')
                                                    ->label(__('ui.airline'))
                                                    ->required()
                                                    ->maxLength(120),
                                            ])
                                            ->createOptionUsing(fn (array $data): string => trim((string) $data['custom_value']))
                                            ->columnSpan(['default' => 6, 'md' => 2]),

                                        Forms\Components\TextInput::make('flight_number')
                                            ->label(__('ui.flight_number'))
                                            ->placeholder('LY315')
                                            ->maxLength(32)
                                            ->columnSpan(['default' => 6, 'md' => 2]),

                                        Forms\Components\Select::make('from_airport')
                                            ->label(__('ui.from_airport'))
                                            ->searchable()
                                            ->options(fn (): array => app(AviationDirectoryService::class)->searchAirports('', 30))
                                            ->getSearchResultsUsing(fn (string $search): array => app(AviationDirectoryService::class)->searchAirports($search, 25))
                                            ->getOptionLabelUsing(fn ($value): ?string => $value ? (string) $value : null)
                                            ->placeholder(__('ui.search_airport_placeholder'))
                                            ->createOptionForm([
                                                Forms\Components\TextInput::make('custom_value')
                                                    ->label(__('ui.from_airport'))
                                                    ->required()
                                                    ->maxLength(160),
                                            ])
                                            ->createOptionUsing(fn (array $data): string => trim((string) $data['custom_value']))
                                            ->columnSpan(['default' => 6, 'md' => 3]),

                                        Forms\Components\Select::make('to_airport')
                                            ->label(__('ui.to_airport'))
                                            ->searchable()
                                            ->options(fn (): array => app(AviationDirectoryService::class)->searchAirports('', 30))
                                            ->getSearchResultsUsing(fn (string $search): array => app(AviationDirectoryService::class)->searchAirports($search, 25))
                                            ->getOptionLabelUsing(fn ($value): ?string => $value ? (string) $value : null)
                                            ->placeholder(__('ui.search_airport_placeholder'))
                                            ->createOptionForm([
                                                Forms\Components\TextInput::make('custom_value')
                                                    ->label(__('ui.to_airport'))
                                                    ->required()
                                                    ->maxLength(160),
                                            ])
                                            ->createOptionUsing(fn (array $data): string => trim((string) $data['custom_value']))
                                            ->columnSpan(['default' => 6, 'md' => 3]),

                                        Forms\Components\DateTimePicker::make('departure_time')
                                            ->label(__('ui.departure_time'))
                                            ->native(false)
                                            ->columnSpan(['default' => 6, 'md' => 3]),

                                        Forms\Components\DateTimePicker::make('arrival_time')
                                            ->label(__('ui.arrival_time'))
                                            ->native(false)
                                            ->columnSpan(['default' => 6, 'md' => 3]),
                                    ])
                                    ->columns(6)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_path')
                    ->label('')
                    ->getStateUsing(fn (TravelPackage $record): ?string => $record->getImageUrl())
                    ->square()
                    ->size(52)
                    ->defaultImageUrl(asset('images/logo-dark.png')),

                Tables\Columns\TextColumn::make('title')
                    ->label(__('ui.package_title'))
                    ->description(fn (TravelPackage $record): ?string => $record->destination
                        ? app(AviationDirectoryService::class)->localizeDestination($record->destination, app()->getLocale())
                        : null)
                    ->weight('bold')
                    ->searchable(['title', 'destination']),

                Tables\Columns\TextColumn::make('price')
                    ->label(__('ui.package_price'))
                    ->formatStateUsing(fn ($state, TravelPackage $record): string => $record->currency_symbol . number_format((float) $state, 0))
                    ->description(fn (TravelPackage $record): ?string => $record->price_note ?: null)
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('ui.dates'))
                    ->formatStateUsing(function ($state, TravelPackage $record): string {
                        if ($record->start_date && $record->end_date) {
                            return $record->start_date->format('d/m/Y') . ' – ' . $record->end_date->format('d/m/Y');
                        }
                        if ($record->start_date) {
                            return $record->start_date->format('d/m/Y');
                        }

                        return $record->computed_nights ? $record->computed_nights . ' ' . __('ui.package_nights') : '–';
                    }),

                Tables\Columns\TextColumn::make('leads_count')
                    ->label(__('ui.package_leads'))
                    ->badge()
                    ->color(fn ($state): string => ((int) $state) > 0 ? 'warning' : 'gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('views_count')
                    ->label(__('ui.views'))
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label(__('ui.active')),
            ])
            ->actions([
                Tables\Actions\Action::make('open_public')
                    ->label(__('ui.package_open_link'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->url(fn (TravelPackage $record): string => $record->getPublicUrl(), shouldOpenInNewTab: true),

                Tables\Actions\Action::make('share_whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(function (TravelPackage $record): string {
                        $lang = in_array($record->language, ['he', 'ar', 'en'], true)
                            ? $record->language
                            : app()->getLocale();
                        $dest = $record->destination
                            ? app(AviationDirectoryService::class)->localizeDestination($record->destination, $lang)
                            : '';
                        $dates = ($record->start_date && $record->end_date)
                            ? $record->start_date->format('d/m/Y') . ' - ' . $record->end_date->format('d/m/Y')
                            : '';
                        $lines = array_filter([
                            "✈️ *{$record->title}*",
                            $dest ? "📍 {$dest}" : null,
                            $dates ? "📅 {$dates}" : null,
                            "💰 {$record->formatted_price}" . ($record->price_note ? " ({$record->price_note})" : ''),
                            '',
                            __('ui.package_whatsapp_share_cta', [], $lang) . ':',
                            $record->getPublicUrl(),
                        ]);

                        return 'https://api.whatsapp.com/send?text=' . rawurlencode(implode("\n", $lines));
                    }, shouldOpenInNewTab: true),

                Tables\Actions\Action::make('create_trip')
                    ->label(__('ui.package_create_trip_action'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->url(fn (TravelPackage $record): string => TripResource::getUrl('create', ['package_id' => $record->id])),

                Tables\Actions\Action::make('duplicate')
                    ->label(__('ui.duplicate'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->action(function (TravelPackage $record) {
                        $copy = self::duplicateRecord($record);
                        if (! $copy) {
                            return null;
                        }

                        return redirect()->to(self::getUrl('edit', ['record' => $copy]));
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function duplicateRecord(TravelPackage $record): ?TravelPackage
    {
        $tenant = auth()->user()?->getActiveTenant() ?? $record->tenant;
        if ($tenant && ! $tenant->hasMonthlyPackageQuota()) {
            \Filament\Notifications\Notification::make()
                ->warning()
                ->title(__('ui.package_quota_reached_title'))
                ->body(__('ui.package_quota_reached_body', [
                    'used' => $tenant->getMonthlyPackageCreatedCount(),
                    'limit' => $tenant->getMonthlyPackageLimit(),
                ]))
                ->send();

            return null;
        }

        $source = $record->fresh() ?? $record;
        $copy = $source->replicate([
            'public_token',
            'views_count',
            'created_at',
            'updated_at',
        ]);

        $copy->title = trim($record->title . ' ' . __('ui.copy_suffix'));
        $copy->public_token = TravelPackage::generateShortToken();
        $copy->views_count = 0;
        $copy->created_by_user_id = auth()->id() ?: $record->created_by_user_id;
        $copy->save();

        \Filament\Notifications\Notification::make()
            ->success()
            ->title(__('ui.package_duplicated_success'))
            ->send();

        return $copy;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LeadsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTravelPackages::route('/'),
            'create' => Pages\CreateTravelPackage::route('/create'),
            'edit' => Pages\EditTravelPackage::route('/{record}/edit'),
        ];
    }
}
