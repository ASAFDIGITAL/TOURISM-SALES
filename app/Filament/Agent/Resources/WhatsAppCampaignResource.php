<?php

namespace App\Filament\Agent\Resources;

use App\Filament\Agent\Pages\WhatsAppConnect;
use App\Filament\Agent\Resources\WhatsAppCampaignResource\Pages;
use App\Filament\Agent\Resources\WhatsAppCampaignResource\RelationManagers;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\TravelPackage;
use App\Models\Trip;
use App\Models\WhatsAppCampaign;
use App\Services\WhatsAppCampaignService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class WhatsAppCampaignResource extends Resource
{
    protected static ?string $model = WhatsAppCampaign::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 29;

    public static function getNavigationLabel(): string
    {
        return __('ui.wa_campaigns_nav');
    }

    public static function getModelLabel(): string
    {
        return __('ui.wa_campaign_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.wa_campaigns_nav');
    }

    public static function canCreate(): bool
    {
        $tenant = Auth::user()?->getActiveTenant();

        return $tenant !== null && $tenant->hasWhatsAppAutomationEnabled();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', Auth::user()?->getActiveTenantId());
    }

    public static function form(Form $form): Form
    {
        $tenant = Auth::user()?->getActiveTenant();
        $tenantId = $tenant?->id;

        return $form
            ->schema([
                Forms\Components\Section::make(__('ui.wa_campaign_content_section'))
                    ->description(__('ui.wa_campaign_content_desc'))
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('travel_package_id')
                                    ->label(__('ui.wa_import_from_package'))
                                    ->placeholder(__('ui.wa_import_from_package_placeholder'))
                                    ->options(fn (): array => TravelPackage::query()
                                        ->where('tenant_id', $tenantId)
                                        ->latest()
                                        ->pluck('title', 'id')
                                        ->all())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                        if (! $state) {
                                            return;
                                        }

                                        $pkg = TravelPackage::query()->find((int) $state);
                                        if (! $pkg) {
                                            return;
                                        }

                                        $lang = (string) ($get('audience_filter.message_language') ?: ($pkg->language ?: app()->getLocale()));
                                        $set('name', $pkg->title);
                                        $set('message', app(WhatsAppCampaignService::class)->buildPackagePromoMessage($pkg, $lang));
                                        if ($pkg->cover_image_path) {
                                            $set('image_path', [$pkg->cover_image_path]);
                                        }
                                    }),

                                Forms\Components\Select::make('audience_filter.message_language')
                                    ->label(__('ui.message_language'))
                                    ->options([
                                        'he' => 'עברית',
                                        'ar' => 'العربية',
                                        'en' => 'English',
                                    ])
                                    ->default(fn (): string => in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he')
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                        $lang = in_array($state, ['he', 'ar', 'en'], true) ? $state : 'he';
                                        $pkgId = $get('travel_package_id');
                                        if ($pkgId) {
                                            $pkg = TravelPackage::query()->find((int) $pkgId);
                                            if ($pkg) {
                                                $set('message', app(WhatsAppCampaignService::class)->buildPackagePromoMessage($pkg, $lang));

                                                return;
                                            }
                                        }

                                        $current = trim((string) ($get('message') ?? ''));
                                        $greetings = [
                                            'he' => "שלום {name},\n\n",
                                            'ar' => "مرحباً {name}،\n\n",
                                            'en' => "Hello {name},\n\n",
                                        ];
                                        if ($current === '' || in_array($current, array_map('trim', $greetings), true)) {
                                            $set('message', $greetings[$lang]);
                                        }
                                    }),
                            ])
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('name')
                            ->label(__('ui.wa_campaign_name'))
                            ->required()
                            ->maxLength(180)
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('image_path')
                            ->label(__('ui.wa_campaign_image'))
                            ->helperText(__('ui.wa_campaign_image_help'))
                            ->image()
                            ->disk('public')
                            ->directory('campaigns')
                            ->maxSize(4096)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('message')
                            ->label(__('ui.message'))
                            ->helperText(__('ui.wa_campaign_message_help'))
                            ->rows(7)
                            ->required()
                            ->extraAttributes(fn (Get $get): array => [
                                'dir' => in_array($get('audience_filter.message_language') ?: app()->getLocale(), ['he', 'ar'], true) ? 'rtl' : 'ltr',
                            ])
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make(__('ui.wa_campaign_audience_section'))
                    ->schema([
                        Forms\Components\Radio::make('audience_type')
                            ->label(__('ui.wa_audience_type'))
                            ->options([
                                WhatsAppCampaign::AUDIENCE_ALL => __('ui.wa_audience_all'),
                                WhatsAppCampaign::AUDIENCE_GROUPS => __('ui.wa_audience_groups'),
                                WhatsAppCampaign::AUDIENCE_DESTINATION => __('ui.wa_audience_destination'),
                                WhatsAppCampaign::AUDIENCE_MANUAL => __('ui.wa_audience_manual'),
                            ])
                            ->default(WhatsAppCampaign::AUDIENCE_ALL)
                            ->required()
                            ->live()
                            ->columnSpanFull(),

                        Forms\Components\Select::make('audience_filter.group_ids')
                            ->label(__('ui.customer_groups'))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->options(fn (): array => CustomerGroup::query()
                                ->where('tenant_id', $tenantId)
                                ->withCount('customers')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (CustomerGroup $g): array => [
                                    $g->id => "{$g->name} ({$g->customers_count})",
                                ])
                                ->all())
                            ->visible(fn (Get $get): bool => $get('audience_type') === WhatsAppCampaign::AUDIENCE_GROUPS)
                            ->required(fn (Get $get): bool => $get('audience_type') === WhatsAppCampaign::AUDIENCE_GROUPS)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('audience_filter.destination')
                            ->label(__('ui.destination'))
                            ->options(fn (): array => Trip::withoutGlobalScopes()
                                ->where('tenant_id', $tenantId)
                                ->whereNotNull('destination')
                                ->where('destination', '!=', '')
                                ->distinct()
                                ->orderBy('destination')
                                ->pluck('destination', 'destination')
                                ->all())
                            ->searchable()
                            ->live()
                            ->visible(fn (Get $get): bool => $get('audience_type') === WhatsAppCampaign::AUDIENCE_DESTINATION)
                            ->required(fn (Get $get): bool => $get('audience_type') === WhatsAppCampaign::AUDIENCE_DESTINATION)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('audience_filter.customer_ids')
                            ->label(__('ui.customers'))
                            ->multiple()
                            ->searchable()
                            ->live()
                            ->options(fn (): array => Customer::withoutGlobalScopes()
                                ->where('tenant_id', $tenantId)
                                ->where(fn ($q) => $q->whereNull('whatsapp_opt_out')->orWhere('whatsapp_opt_out', false))
                                ->whereNotNull('phone')
                                ->where('phone', '!=', '')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Customer $c): array => [
                                    $c->id => trim($c->name . ' — ' . $c->phone),
                                ])
                                ->all())
                            ->visible(fn (Get $get): bool => $get('audience_type') === WhatsAppCampaign::AUDIENCE_MANUAL)
                            ->required(fn (Get $get): bool => $get('audience_type') === WhatsAppCampaign::AUDIENCE_MANUAL)
                            ->columnSpanFull(),

                        Forms\Components\Placeholder::make('audience_preview')
                            ->label(__('ui.wa_audience_preview_label'))
                            ->content(function (Get $get) use ($tenant): string {
                                if (! $tenant) {
                                    return '-';
                                }

                                $type = (string) ($get('audience_type') ?: WhatsAppCampaign::AUDIENCE_ALL);
                                $filter = [
                                    'group_ids' => $get('audience_filter.group_ids') ?? [],
                                    'destination' => $get('audience_filter.destination'),
                                    'customer_ids' => $get('audience_filter.customer_ids') ?? [],
                                ];
                                $count = app(WhatsAppCampaignService::class)->resolveAudience($tenant, $type, $filter)->count();
                                $remaining = $tenant->getRemainingMonthlyWhatsAppCampaigns();

                                return $remaining === null
                                    ? __('ui.wa_audience_preview_unlimited', ['count' => $count])
                                    : __('ui.wa_audience_preview_limited', ['count' => $count, 'remaining' => $remaining]);
                            })
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make(__('ui.wa_campaign_safety_section'))
                    ->description(__('ui.wa_campaign_safety_desc'))
                    ->schema([
                        Forms\Components\TextInput::make('min_delay_seconds')
                            ->label(__('ui.wa_min_delay_label'))
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(60)
                            ->default(10)
                            ->required(),
                        Forms\Components\TextInput::make('max_delay_seconds')
                            ->label(__('ui.wa_max_delay_label'))
                            ->numeric()
                            ->minValue(10)
                            ->maxValue(120)
                            ->default(22)
                            ->required(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('ui.wa_campaign_name'))
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (WhatsAppCampaign $record): string => $record->travelPackage?->title ?? ''),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('ui.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("ui.wa_campaign_status_{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        WhatsAppCampaign::STATUS_SENDING => 'warning',
                        WhatsAppCampaign::STATUS_COMPLETED => 'success',
                        WhatsAppCampaign::STATUS_PAUSED => 'info',
                        WhatsAppCampaign::STATUS_FAILED => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('progress')
                    ->label(__('ui.wa_campaign_progress'))
                    ->getStateUsing(fn (WhatsAppCampaign $record): string => "{$record->sent_count} / {$record->total_recipients}"
                        . ($record->failed_count > 0 ? " ({$record->failed_count} " . __('ui.delivery_failed_col') . ')' : '')),

                Tables\Columns\TextColumn::make('started_at')
                    ->label(__('ui.delivery_sent_at_col'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
            ])
            ->actions([
                Tables\Actions\Action::make('launch')
                    ->label(__('ui.wa_launch_campaign_btn'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading(__('ui.wa_launch_confirm_title'))
                    ->modalDescription(__('ui.wa_launch_confirm_desc'))
                    ->visible(fn (WhatsAppCampaign $record): bool => in_array($record->status, [
                        WhatsAppCampaign::STATUS_DRAFT,
                        WhatsAppCampaign::STATUS_FAILED,
                    ], true))
                    ->action(function (WhatsAppCampaign $record): void {
                        $service = app(WhatsAppCampaignService::class);
                        $res = $service->launchCampaign($record);

                        if (! $res['ok']) {
                            Notification::make()
                                ->danger()
                                ->title($res['error'] ?: __('ui.wa_connect_first_error'))
                                ->send();

                            return;
                        }

                        // Dispatch the very first message immediately so agent gets instant feedback
                        $service->dispatchBatch($record, batchSize: 1, sleepBetween: false);

                        Notification::make()
                            ->success()
                            ->title(__('ui.wa_campaign_launched_success', ['count' => $res['count']]))
                            ->send();
                    }),

                Tables\Actions\Action::make('dispatch_now')
                    ->label(__('ui.wa_dispatch_batch_btn'))
                    ->icon('heroicon-o-bolt')
                    ->color('info')
                    ->visible(fn (WhatsAppCampaign $record): bool => $record->status === WhatsAppCampaign::STATUS_SENDING)
                    ->action(function (WhatsAppCampaign $record): void {
                        $res = app(WhatsAppCampaignService::class)->dispatchBatch($record, batchSize: 3, sleepBetween: false);

                        Notification::make()
                            ->success()
                            ->title(__('ui.wa_batch_dispatched', [
                                'sent' => $res['sent'],
                                'remaining' => $res['remaining'],
                            ]))
                            ->send();
                    }),

                Tables\Actions\Action::make('pause')
                    ->label(__('ui.wa_pause_btn'))
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->visible(fn (WhatsAppCampaign $record): bool => $record->status === WhatsAppCampaign::STATUS_SENDING)
                    ->action(function (WhatsAppCampaign $record): void {
                        $record->update(['status' => WhatsAppCampaign::STATUS_PAUSED]);
                    }),

                Tables\Actions\Action::make('resume')
                    ->label(__('ui.wa_resume_btn'))
                    ->icon('heroicon-o-play-circle')
                    ->color('success')
                    ->visible(fn (WhatsAppCampaign $record): bool => $record->status === WhatsAppCampaign::STATUS_PAUSED)
                    ->action(function (WhatsAppCampaign $record): void {
                        $record->update(['status' => WhatsAppCampaign::STATUS_SENDING]);
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (WhatsAppCampaign $record): bool => $record->status !== WhatsAppCampaign::STATUS_SENDING),
            ])
            ->emptyStateHeading(__('ui.wa_campaigns_empty_title'))
            ->emptyStateDescription(function (): string {
                $tenant = Auth::user()?->getActiveTenant();
                if (! $tenant || ! $tenant->hasWhatsAppAutomationEnabled()) {
                    return __('ui.wa_upgrade_desc');
                }

                return $tenant->isWhatsAppConnected()
                    ? __('ui.wa_campaigns_empty_desc')
                    : __('ui.wa_connect_first_error');
            })
            ->emptyStateActions([
                Tables\Actions\Action::make('go_connect_wa')
                    ->label(__('ui.wa_connect_nav'))
                    ->icon('heroicon-o-qr-code')
                    ->color('primary')
                    ->url(fn (): string => WhatsAppConnect::getUrl())
                    ->visible(fn (): bool => ! (Auth::user()?->getActiveTenant()?->isWhatsAppConnected() ?? false)),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\RecipientsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWhatsAppCampaigns::route('/'),
            'create' => Pages\CreateWhatsAppCampaign::route('/create'),
            'edit' => Pages\EditWhatsAppCampaign::route('/{record}/edit'),
        ];
    }
}
