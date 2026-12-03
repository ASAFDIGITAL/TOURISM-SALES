<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeadResource\Pages;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AdminTenantAutomationService;
use App\Services\EvolutionWhatsAppService;
use App\Services\ReminderRuleEngine;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static ?string $navigationIcon = 'heroicon-o-funnel';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('ui.crm_admin_leads_nav');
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
        $count = Lead::query()
            ->whereNull('tenant_id')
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
        return parent::getEloquentQuery()->whereNull('tenant_id');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('ui.crm_lead_section_contact'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('ui.owner_name_label'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('agency_name')
                            ->label(__('ui.agency_name_label'))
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
                    ])->columns(2),

                Forms\Components\Section::make(__('ui.crm_lead_section_deal'))
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label(__('ui.crm_lead_status'))
                            ->options(Lead::statusOptions())
                            ->default(Lead::STATUS_NEW)
                            ->required()
                            ->native(false),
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
                    ->description(fn (Lead $record): ?string => trim(($record->agency_name ? $record->agency_name . ' · ' : '') . ($record->phone ?: $record->email ?: '')) ?: null)
                    ->searchable(['name', 'agency_name', 'phone', 'email'])
                    ->weight('bold'),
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
                Tables\Columns\TextColumn::make('follow_up_at')
                    ->label(__('ui.crm_lead_follow_up'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('converted_status')
                    ->label(__('ui.agent'))
                    ->state(fn (Lead $record): string => $record->converted_tenant_id ? __('ui.crm_lead_converted_agency_badge') : '—')
                    ->badge()
                    ->color(fn (Lead $record): string => $record->converted_tenant_id ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('ui.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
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
                Tables\Actions\Action::make('convert_to_agency')
                    ->label(__('ui.crm_lead_convert_agency_btn'))
                    ->icon('heroicon-o-building-office-2')
                    ->color('primary')
                    ->visible(fn (Lead $record): bool => ! $record->converted_tenant_id)
                    ->modalHeading(__('ui.crm_lead_convert_agency_title'))
                    ->form(function (Lead $record): array {
                        Plan::ensureDefaultPlansExist();
                        $defaultPlan = Plan::where('slug', 'pro')->first() ?? Plan::orderBy('sort_order')->first();

                        return [
                            Forms\Components\TextInput::make('agency_name')
                                ->label(__('ui.agency_name_label'))
                                ->default($record->agency_name ?: $record->name)
                                ->required()
                                ->maxLength(255),
                            Forms\Components\Select::make('plan_id')
                                ->label(__('ui.plan'))
                                ->options(Plan::query()->where('is_active', true)->orderBy('sort_order')->pluck('name_he', 'id'))
                                ->default($defaultPlan?->id)
                                ->required(),
                            Forms\Components\Select::make('language')
                                ->label(__('ui.language'))
                                ->options([
                                    'he' => 'עברית (Hebrew)',
                                    'ar' => 'العربية (Arabic)',
                                    'en' => 'English',
                                ])
                                ->default('he')
                                ->required(),
                            Forms\Components\Select::make('currency')
                                ->label(__('ui.currency'))
                                ->options([
                                    'ILS' => '₪ ILS',
                                    'USD' => '$ USD',
                                    'EUR' => '€ EUR',
                                    'GBP' => '£ GBP',
                                ])
                                ->default('ILS')
                                ->required(),
                            Forms\Components\Toggle::make('send_welcome_wa')
                                ->label(__('ui.crm_lead_convert_send_welcome'))
                                ->default(true),
                        ];
                    })
                    ->action(function (Lead $record, array $data): void {
                        $plan = Plan::find($data['plan_id'] ?? null) ?? Plan::orderBy('sort_order')->first();
                        $trialDays = max(1, (int) ($plan?->trial_days ?? 14));
                        $trialEnds = now()->addDays($trialDays);
                        $agencyName = trim((string) ($data['agency_name'] ?: $record->agency_name ?: $record->name));
                        $locale = in_array($data['language'] ?? 'he', ['he', 'ar', 'en'], true) ? $data['language'] : 'he';
                        $currency = (string) ($data['currency'] ?? 'ILS');
                        $tempPassword = null;

                        [$tenant, $owner] = DB::transaction(function () use (
                            $record,
                            $agencyName,
                            $plan,
                            $trialEnds,
                            $locale,
                            $currency,
                            &$tempPassword
                        ) {
                            $tenant = Tenant::create([
                                'name' => $agencyName,
                                'owner_name' => $record->name,
                                'email' => $record->email,
                                'phone' => $record->phone,
                                'status' => 'active',
                                'subscription_type' => 'recurring',
                                'plan_id' => $plan?->id,
                                'extra_seats' => 0,
                                'is_trial' => true,
                                'trial_ends_at' => $trialEnds,
                                'pdf_header_theme' => 'dark',
                                'receipt_prefix' => 'REC',
                                'receipt_next_number' => 1001,
                                'currency' => $currency,
                                'language' => $locale,
                                'joined_at' => now()->toDateString(),
                                'expires_at' => $trialEnds->toDateString(),
                                'subscription_amount' => 0,
                                'reminders_enabled' => (bool) ($plan?->reminders_enabled ?? true),
                                'allowed_channels' => $plan ? $plan->getAllowedChannels() : ['push', 'email', 'whatsapp'],
                            ]);

                            $owner = null;
                            if (filled($record->email) && ! User::whereRaw('LOWER(email) = ?', [strtolower((string) $record->email)])->exists()) {
                                $tempPassword = Str::password(10, letters: true, numbers: true, symbols: false);
                                $owner = User::create([
                                    'name' => $record->name,
                                    'email' => strtolower((string) $record->email),
                                    'phone' => $record->phone,
                                    'email_verified_at' => now(),
                                    'password' => Hash::make($tempPassword),
                                    'tenant_id' => $tenant->id,
                                    'role' => 'agent',
                                    'agency_role' => User::AGENCY_ROLE_OWNER,
                                    'language' => $locale,
                                    'currency' => $currency,
                                ]);
                            }

                            if ($tenant->hasRemindersEnabled()) {
                                app(ReminderRuleEngine::class)->createDefaultRulesForTenant($tenant->id);
                            }

                            return [$tenant, $owner];
                        });

                        $record->update([
                            'status' => Lead::STATUS_WON,
                            'converted_tenant_id' => $tenant->id,
                            'converted_at' => now(),
                        ]);

                        if (! empty($data['send_welcome_wa'])) {
                            try {
                                app(AdminTenantAutomationService::class)->sendWelcomeWhatsApp($tenant, $owner, forceManual: true);
                            } catch (\Throwable) {
                            }
                        }

                        $notif = Notification::make()
                            ->success()
                            ->title(__('ui.crm_lead_convert_agency_success', ['agency' => $tenant->name]));

                        if ($tempPassword !== null) {
                            $notif->body(__('ui.crm_lead_convert_agency_password_note', ['password' => $tempPassword]))
                                ->persistent();
                        }

                        $notif->send();
                    }),
                Tables\Actions\Action::make('view_agency')
                    ->label(__('ui.crm_lead_view_agency'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->visible(fn (Lead $record): bool => (bool) $record->converted_tenant_id)
                    ->url(fn (Lead $record): string => TenantResource::getUrl('edit', ['record' => $record->converted_tenant_id], panel: 'admin')),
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
