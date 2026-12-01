<?php

namespace App\Filament\Agent\Resources;

use App\Filament\Agent\Resources\TripResource\Pages;
use App\Filament\Agent\Resources\TripResource\RelationManagers;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\TravelPackage;
use App\Models\Trip;
use App\Services\AviationDirectoryService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class TripResource extends Resource
{
    protected static ?string $model = Trip::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-americas';

    public static function getModelLabel(): string
    {
        return __('ui.trip');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.trips');
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.trips');
    }

    public static function getEloquentQuery(): Builder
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
                Forms\Components\Tabs::make('Trip Details')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make(__('ui.basic_info') ?? 'פרטים כלליים')
                            ->schema([
                                Forms\Components\Select::make('travel_package_id')
                                    ->label(__('ui.load_from_travel_package'))
                                    ->helperText(__('ui.load_from_travel_package_helper'))
                                    ->placeholder(__('ui.load_from_travel_package_placeholder'))
                                    ->searchable()
                                    ->preload()
                                    ->options(fn (): array => TravelPackage::query()
                                        ->where('is_active', true)
                                        ->orderByDesc('id')
                                        ->get()
                                        ->mapWithKeys(fn (TravelPackage $pkg): array => [
                                            $pkg->id => "{$pkg->title} — {$pkg->formatted_price}" . ($pkg->destination ? " ({$pkg->destination})" : ''),
                                        ])
                                        ->all())
                                    ->visible(function (string $operation): bool {
                                        if ($operation !== 'create') {
                                            return false;
                                        }

                                        try {
                                            return TravelPackage::query()->where('is_active', true)->exists();
                                        } catch (\Throwable) {
                                            return false;
                                        }
                                    })
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set): void {
                                        if (blank($state)) {
                                            return;
                                        }

                                        $package = TravelPackage::query()->find((int) $state);
                                        if (! $package) {
                                            return;
                                        }

                                        $payload = $package->toTripFormPayload();
                                        $set('title', $payload['title']);
                                        $set('destination', $payload['destination']);
                                        $set('start_date', $payload['start_date']);
                                        $set('end_date', $payload['end_date']);
                                        $set('currency', $payload['currency']);
                                        $set('initial_payment_currency', $payload['initial_payment_currency']);
                                        $set('total_amount', $payload['total_amount']);
                                        $set('supplier_name', $payload['supplier_name']);
                                        $set('supplier_cost', $payload['supplier_cost']);
                                        $set('trip_summary', $payload['trip_summary']);

                                        $keyedHotels = [];
                                        foreach ($payload['hotels'] as $hotelRow) {
                                            $keyedHotels[(string) Str::uuid()] = $hotelRow;
                                        }
                                        $set('hotels', $keyedHotels);

                                        $keyedFlights = [];
                                        foreach ($payload['flights'] as $flightRow) {
                                            $keyedFlights[(string) Str::uuid()] = $flightRow;
                                        }
                                        $set('flights', $keyedFlights);

                                        Notification::make()
                                            ->success()
                                            ->title(__('ui.package_loaded_into_trip_toast'))
                                            ->send();
                                    })
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\Select::make('customer_id')
                                            ->label(__('ui.customer'))
                                            ->relationship(
                                                name: 'customer',
                                                titleAttribute: 'name',
                                                modifyQueryUsing: fn (Builder $query) => $query->orderBy('name'),
                                            )
                                            ->getOptionLabelFromRecordUsing(fn (Customer $record): string => trim($record->name . ($record->phone ? ' — ' . $record->phone : '')))
                                            ->searchable(['name', 'phone', 'email'])
                                            ->preload()
                                            ->createOptionForm([
                                                Forms\Components\Grid::make(2)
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
                                                            ->native(false),
                                                    ]),
                                                Forms\Components\Textarea::make('address')
                                                    ->label(__('ui.address'))
                                                    ->rows(2),
                                                Forms\Components\Textarea::make('notes')
                                                    ->label(__('ui.notes'))
                                                    ->rows(2),
                                            ])
                                            ->createOptionUsing(function (array $data): int {
                                                $data['tenant_id'] = auth()->user()->getActiveTenantId();

                                                return Customer::create($data)->getKey();
                                            })
                                            ->createOptionModalHeading(__('ui.quick_new_customer'))
                                            ->createOptionAction(fn (Forms\Components\Actions\Action $action) => $action
                                                ->label(__('ui.quick_new_customer'))
                                                ->tooltip(__('ui.quick_new_customer'))
                                                ->modalSubmitActionLabel(__('ui.quick_new_customer'))
                                            )
                                            ->required(),
                                        Forms\Components\TextInput::make('title')
                                            ->label(__('ui.title'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Select::make('destination')
                                            ->label(__('ui.destination'))
                                            ->searchable()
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
                                            ->native(false),
                                        Forms\Components\DatePicker::make('end_date')
                                            ->label(__('ui.end_date'))
                                            ->native(false),
                                        Forms\Components\Select::make('status')
                                            ->label(__('ui.status'))
                                            ->options([
                                                'quote' => __('ui.quote'),
                                                'draft' => __('ui.draft'),
                                                'confirmed' => __('ui.confirmed'),
                                                'completed' => __('ui.completed'),
                                                'cancelled' => __('ui.cancelled'),
                                            ])
                                            ->default('draft')
                                            ->required(),
                                        Forms\Components\Select::make('currency')
                                            ->label(__('ui.trip_currency'))
                                            ->options(Trip::currencyOptions())
                                            ->default(fn (): string => auth()->user()?->getActiveTenant()?->currency ?? 'ILS')
                                            ->live()
                                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                                if (filled($state)) {
                                                    $set('initial_payment_currency', $state);
                                                }
                                            })
                                            ->required(),
                                        Forms\Components\TextInput::make('total_amount')
                                            ->label(__('ui.total_amount'))
                                            ->numeric()
                                            ->prefix(fn (Get $get): string => Trip::symbolForCurrency(
                                                $get('currency') ?: (auth()->user()?->getActiveTenant()?->currency ?? 'ILS')
                                            ))
                                            ->required(),
                                        Forms\Components\TextInput::make('supplier_name')
                                            ->label(__('ui.supplier_name'))
                                            ->placeholder(__('ui.supplier_name_placeholder'))
                                            ->maxLength(160)
                                            ->visible(fn (): bool => auth()->user()?->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS) ?? false),
                                        Forms\Components\TextInput::make('supplier_cost')
                                            ->label(__('ui.supplier_cost'))
                                            ->helperText(__('ui.supplier_cost_hidden_helper'))
                                            ->numeric()
                                            ->default(0)
                                            ->minValue(0)
                                            ->prefix(fn (Get $get): string => Trip::symbolForCurrency(
                                                $get('currency') ?: (auth()->user()?->getActiveTenant()?->currency ?? 'ILS')
                                            ))
                                            ->visible(fn (): bool => auth()->user()?->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS) ?? false),
                                        Forms\Components\Select::make('created_by_user_id')
                                            ->label(__('ui.assigned_sales_rep'))
                                            ->options(fn (): array => \App\Models\User::query()
                                                ->where('tenant_id', auth()->user()?->getActiveTenantId())
                                                ->where('role', 'agent')
                                                ->orderBy('name')
                                                ->pluck('name', 'id')
                                                ->all())
                                            ->default(fn () => auth()->id())
                                            ->searchable()
                                            ->visible(fn (): bool => auth()->user()?->isAgencyOwner() ?? false),
                                    ]),
                                Forms\Components\Section::make(__('ui.initial_payment_section'))
                                    ->description(__('ui.initial_payment_desc'))
                                    ->icon('heroicon-o-banknotes')
                                    ->visible(fn (string $operation, ?Trip $record): bool => $operation === 'create'
                                        && ! $record?->exists
                                        && (auth()->user()?->hasAgentPermission(\App\Models\User::PERM_MANAGE_PAYMENTS) ?? false))
                                    ->collapsible()
                                    ->schema([
                                        Forms\Components\Grid::make(4)
                                            ->schema([
                                                Forms\Components\TextInput::make('initial_payment_amount')
                                                    ->label(__('ui.initial_payment_amount'))
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->prefix(fn (Get $get): string => Trip::symbolForCurrency(
                                                        $get('initial_payment_currency') ?: ($get('currency') ?: (auth()->user()?->getActiveTenant()?->currency ?? 'ILS'))
                                                    ))
                                                    ->placeholder('0.00'),
                                                Forms\Components\Select::make('initial_payment_currency')
                                                    ->label(__('ui.payment_currency'))
                                                    ->options(Trip::currencyOptions())
                                                    ->default(fn (): string => auth()->user()?->getActiveTenant()?->currency ?? 'ILS')
                                                    ->live(),
                                                Forms\Components\Select::make('initial_payment_method')
                                                    ->label(__('ui.method'))
                                                    ->options([
                                                        'credit' => __('ui.credit'),
                                                        'cash' => __('ui.cash'),
                                                        'transfer' => __('ui.transfer'),
                                                        'check' => __('ui.check'),
                                                    ])
                                                    ->default('credit')
                                                    ->live(),
                                                Forms\Components\DatePicker::make('initial_payment_paid_at')
                                                    ->label(__('ui.paid_at'))
                                                    ->default(now())
                                                    ->native(false),
                                                Forms\Components\TextInput::make('initial_payment_cheque_number')
                                                    ->label(__('ui.cheque_number'))
                                                    ->visible(fn (Get $get): bool => $get('initial_payment_method') === 'check')
                                                    ->maxLength(255)
                                                    ->columnSpanFull(),
                                            ]),
                                    ]),
                                Forms\Components\Textarea::make('notes')
                                    ->label(__('ui.notes'))
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Tabs\Tab::make(__('ui.itinerary'))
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
                                                        Forms\Components\Select::make('destination')
                                                            ->label(__('ui.destination'))
                                                            ->searchable()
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
                                                        Forms\Components\Select::make('stars')
                                                            ->label(__('ui.hotel_stars'))
                                                            ->options([
                                                                1 => '★ (1)',
                                                                2 => '★★ (2)',
                                                                3 => '★★★ (3)',
                                                                4 => '★★★★ (4)',
                                                                5 => '★★★★★ (5)',
                                                            ]),
                                                        Forms\Components\TextInput::make('address')
                                                            ->label(__('ui.address'))
                                                            ->maxLength(255)
                                                            ->columnSpanFull(),
                                                        Forms\Components\TextInput::make('phone')
                                                            ->label(__('ui.phone'))
                                                            ->tel()
                                                            ->maxLength(64),
                                                        Forms\Components\TextInput::make('default_supplier')
                                                            ->label(__('ui.default_supplier'))
                                                            ->placeholder(__('ui.supplier_name_placeholder'))
                                                            ->maxLength(160),
                                                    ]),
                                                Forms\Components\Textarea::make('notes')
                                                    ->label(__('ui.notes'))
                                                    ->rows(2),
                                            ])
                                            ->createOptionUsing(function (array $data): string {
                                                $name = trim((string) ($data['name'] ?? ''));
                                                $tenantId = auth()->user()?->getActiveTenantId();
                                                $type = in_array($data['type'] ?? null, [Hotel::TYPE_HOTEL, Hotel::TYPE_APARTMENT], true)
                                                    ? $data['type']
                                                    : Hotel::TYPE_HOTEL;

                                                $hotel = Hotel::query()->firstOrCreate(
                                                    [
                                                        'tenant_id' => $tenantId,
                                                        'name' => $name,
                                                    ],
                                                    [
                                                        'type' => $type,
                                                        'destination' => filled($data['destination'] ?? null) ? trim((string) $data['destination']) : null,
                                                        'stars' => filled($data['stars'] ?? null) ? (int) $data['stars'] : null,
                                                        'address' => filled($data['address'] ?? null) ? trim((string) $data['address']) : null,
                                                        'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
                                                        'default_supplier' => filled($data['default_supplier'] ?? null) ? trim((string) $data['default_supplier']) : null,
                                                        'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                                                        'is_active' => true,
                                                    ],
                                                );

                                                return $hotel->name;
                                            })
                                            ->createOptionModalHeading(__('ui.quick_new_hotel'))
                                            ->createOptionAction(fn (Forms\Components\Actions\Action $action) => $action
                                                ->label(__('ui.quick_new_hotel'))
                                                ->tooltip(__('ui.quick_new_hotel'))
                                                ->modalSubmitActionLabel(__('ui.save_hotel_to_list'))
                                            )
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
                                            ->createOptionModalHeading(__('ui.custom_airline'))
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
                                            ->createOptionModalHeading(__('ui.custom_airport'))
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
                                            ->createOptionModalHeading(__('ui.custom_airport'))
                                            ->columnSpan(['default' => 6, 'md' => 3]),

                                        Forms\Components\DateTimePicker::make('departure_time')
                                            ->label(__('ui.departure_time') ?? 'זמן המראה')
                                            ->native(false)
                                            ->columnSpan(['default' => 6, 'md' => 3]),

                                        Forms\Components\DateTimePicker::make('arrival_time')
                                            ->label(__('ui.arrival_time'))
                                            ->native(false)
                                            ->columnSpan(['default' => 6, 'md' => 3]),
                                    ])
                                    ->columns(6)
                                    ->columnSpanFull(),

                                Forms\Components\Repeater::make('passengers')
                                    ->label(__('ui.passengers'))
                                    ->schema([
                                        Forms\Components\TextInput::make('name')
                                            ->label(__('ui.passenger_name'))
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('passport_number')
                                            ->label(__('ui.passport_number'))
                                            ->maxLength(64),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),

                                Forms\Components\RichEditor::make('trip_summary')
                                    ->label(__('ui.trip_summary'))
                                    ->columnSpanFull(),
                            ]),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')
                    ->label(__('ui.customer'))
                    ->description(function (Trip $record): ?string {
                        if ($record->status === Trip::STATUS_CANCELLED || ! $record->customer) {
                            return null;
                        }
                        if ($record->customer->hasPassportExpiryRisk($record->start_date)) {
                            return '⚠ ' . __('ui.passport_warning_short', [
                                'date' => $record->customer->passport_expires_at->format('d/m/Y'),
                            ]);
                        }

                        return null;
                    })
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('ui.title'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('destination')
                    ->label(__('ui.destination'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('ui.creation_date'))
                    ->dateTime('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('ui.start_date'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label(__('ui.total_amount'))
                    ->money(fn (Trip $record) => $record->resolved_currency, locale: 'en')
                    ->sortable(),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label(__('ui.paid'))
                    ->money(fn (Trip $record) => $record->resolved_currency, locale: 'en')
                    ->badge()
                    ->color(fn ($record) => $record->paid_amount >= $record->total_amount ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('net_profit')
                    ->label(__('ui.net_profit'))
                    ->state(function (Trip $record): string {
                        $sym = $record->currency_symbol;
                        $profit = $record->net_profit;
                        $margin = $record->profit_margin;

                        return $sym . number_format($profit, 0) . ' (' . $margin . '%)';
                    })
                    ->badge()
                    ->color(fn (Trip $record): string => $record->net_profit >= 0 ? 'success' : 'danger')
                    ->visible(fn (): bool => auth()->user()?->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS) ?? false)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('ui.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("ui.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        'quote' => 'primary',
                        'draft' => 'gray',
                        'confirmed' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('portal_views_count')
                    ->label(__('ui.portal_views'))
                    ->badge()
                    ->color(fn ($state): string => ((int) $state) > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn ($state): string => '👁 ' . (int) $state)
                    ->tooltip(fn (Trip $record): ?string => $record->portal_last_viewed_at
                        ? __('ui.portal_last_viewed', ['time' => $record->portal_last_viewed_at->format('d/m/Y H:i')])
                        : null)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('ui.status'))
                    ->options([
                        'quote' => __('ui.quote'),
                        'draft' => __('ui.draft'),
                        'confirmed' => __('ui.confirmed'),
                        'completed' => __('ui.completed'),
                        'cancelled' => __('ui.cancelled'),
                    ]),
                Tables\Filters\SelectFilter::make('payment_state')
                    ->label(__('ui.payment_status_filter'))
                    ->options([
                        'unpaid' => __('ui.payment_filter_unpaid'),
                        'partial' => __('ui.payment_filter_partial'),
                        'paid' => __('ui.payment_filter_paid'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if (! $val) {
                            return $query;
                        }

                        if (! in_array($val, ['unpaid', 'partial', 'paid'], true)) {
                            return $query;
                        }

                        $ids = Trip::matchingPaymentStateIds($query, $val);

                        return $query->whereIn('trips.id', $ids ?: [0]);
                    }),
                Tables\Filters\SelectFilter::make('currency')
                    ->label(__('ui.trip_currency'))
                    ->options(Trip::currencyOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $val = strtoupper((string) ($data['value'] ?? ''));
                        if ($val === '') {
                            return $query;
                        }
                        $default = strtoupper((string) (auth()->user()?->getActiveTenant()?->currency ?: 'ILS'));

                        return $query->where(function (Builder $q) use ($val, $default): void {
                            $q->where('currency', $val);
                            if ($val === $default) {
                                $q->orWhereNull('currency');
                            }
                        });
                    }),
                Tables\Filters\SelectFilter::make('customer_id')
                    ->label(__('ui.customer'))
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('created_by_user_id')
                    ->label(__('ui.sales_rep'))
                    ->relationship(
                        'createdBy',
                        'name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('tenant_id', auth()->user()?->getActiveTenantId())
                    )
                    ->preload()
                    ->visible(fn (): bool => auth()->user()?->hasAgentPermission(\App\Models\User::PERM_VIEW_ALL_TRIPS) ?? false),
                Tables\Filters\Filter::make('departure_dates')
                    ->label(__('ui.departure_date_range'))
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label(__('ui.from_date'))
                            ->native(false),
                        Forms\Components\DatePicker::make('until')
                            ->label(__('ui.to_date'))
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('start_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('start_date', '<=', $date));
                    }),
                Tables\Filters\SelectFilter::make('portal_viewed')
                    ->label(__('ui.portal_views'))
                    ->options([
                        'viewed' => __('ui.portal_filter_viewed'),
                        'not_viewed' => __('ui.portal_filter_not_viewed'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'viewed' => $query->where('portal_views_count', '>', 0),
                            'not_viewed' => $query->where(fn ($q) => $q->whereNull('portal_views_count')->orWhere('portal_views_count', 0)),
                            default => $query,
                        };
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('convert_quote')
                    ->label(__('ui.convert_quote_to_trip'))
                    ->icon('heroicon-o-check-badge')
                    ->color('primary')
                    ->visible(fn (Trip $record): bool => $record->isQuote())
                    ->requiresConfirmation()
                    ->action(function (Trip $record) {
                        $record->update([
                            'status' => Trip::STATUS_CONFIRMED,
                            'quote_approved_at' => $record->quote_approved_at ?? now(),
                        ]);

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('ui.quote_converted_success'))
                            ->send();
                    }),
                Tables\Actions\Action::make('open_portal')
                    ->label(__('ui.client_portal'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->url(fn (Trip $record): string => $record->getPortalUrl(), shouldOpenInNewTab: true),
                \App\Filament\Agent\Actions\SendTripMessageAction::makeTableAction(),
                \App\Filament\Agent\Actions\DownloadItineraryAction::makeTableAction(),
                Tables\Actions\Action::make('duplicate')
                    ->label(__('ui.duplicate'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->action(function (Trip $record) {
                        $copy = self::duplicateRecord($record);

                        return redirect()->to(self::getUrl('edit', ['record' => $copy]));
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function duplicateRecord(Trip $record): Trip
    {
        $source = $record->fresh() ?? $record;
        $copy = $source->replicate([
            'public_token',
            'portal_views_count',
            'portal_last_viewed_at',
            'quote_approved_at',
            'quote_approved_by_name',
            'created_at',
            'updated_at',
        ]);

        $copy->title = trim($record->title . ' ' . __('ui.copy_suffix'));
        $copy->status = $record->isQuote() ? Trip::STATUS_QUOTE : Trip::STATUS_DRAFT;
        $copy->public_token = Trip::generateShortToken();
        $copy->portal_views_count = 0;
        $copy->portal_last_viewed_at = null;
        $copy->quote_approved_at = null;
        $copy->quote_approved_by_name = null;
        $copy->created_by_user_id = auth()->id() ?: $record->created_by_user_id;
        $copy->save();

        \Filament\Notifications\Notification::make()
            ->success()
            ->title(__('ui.trip_duplicated_success'))
            ->send();

        return $copy;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PaymentsRelationManager::class,
            RelationManagers\AttachmentsRelationManager::class,
            RelationManagers\RemindersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrips::route('/'),
            'create' => Pages\CreateTrip::route('/create'),
            'view' => Pages\ViewTrip::route('/{record}'),
            'edit' => Pages\EditTrip::route('/{record}/edit'),
        ];
    }
}
