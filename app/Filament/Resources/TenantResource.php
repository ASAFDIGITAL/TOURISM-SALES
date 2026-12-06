<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TenantResource\Pages;
use App\Models\Tenant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    
    public static function getNavigationLabel(): string
    {
        return __('ui.agents');
    }

    public static function getModelLabel(): string
    {
        return __('ui.agent');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.agents');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label(__('ui.agency_name_label'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('owner_name')
                    ->label(__('ui.owner_name_label'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->label(__('ui.email'))
                    ->email()
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->label(__('ui.phone'))
                    ->tel()
                    ->placeholder('050-0000000')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('address')
                    ->label(__('ui.address'))
                    ->maxLength(255),
                Forms\Components\TextInput::make('business_id')
                    ->label(__('ui.business_id_optional_label'))
                    ->maxLength(60),
                Forms\Components\Select::make('status')
                    ->label(__('ui.status'))
                    ->options([
                        'active' => __('ui.active'),
                        'suspended' => __('ui.suspended'),
                        'closed' => __('ui.closed'),
                    ])
                    ->required()
                    ->default('active'),
                Forms\Components\TextInput::make('receipt_prefix')
                    ->label(__('ui.receipt_prefix'))
                    ->default('REC')
                    ->required(),
                Forms\Components\TextInput::make('receipt_next_number')
                    ->label(__('ui.next_receipt_number'))
                    ->numeric()
                    ->default(1001)
                    ->required(),
                Forms\Components\FileUpload::make('logo_path')
                    ->label(__('ui.logo') ?? 'Logo')
                    ->disk('public')
                    ->directory('logos')
                    ->image()
                    ->openable(),
                Forms\Components\Select::make('pdf_header_theme')
                    ->label(__('ui.pdf_header_theme'))
                    ->options([
                        'dark' => __('ui.pdf_header_dark'),
                        'light' => __('ui.pdf_header_light'),
                    ])
                    ->default('dark')
                    ->required(),
                Forms\Components\Select::make('currency')
                    ->label(__('ui.currency'))
                    ->options([
                        'USD' => 'USD ($)',
                        'ILS' => 'ILS (₪)',
                        'EUR' => 'EUR (€)',
                        'GBP' => 'GBP (£)',
                    ])
                    ->default('USD')
                    ->required(),
                Forms\Components\Select::make('language')
                    ->label(__('ui.language'))
                    ->options([
                        'he' => 'Hebrew',
                        'ar' => 'Arabic',
                        'en' => 'English',
                    ])
                    ->default('he')
                    ->required(),
                Forms\Components\Section::make(__('ui.subscription'))
                    ->schema([
                        Forms\Components\Select::make('plan_id')
                            ->label(__('ui.plan'))
                            ->relationship('plan', 'name_he')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, \Filament\Forms\Set $set): void {
                                if (! $state) {
                                    return;
                                }
                                $plan = \App\Models\Plan::find($state);
                                if ($plan) {
                                    $set('reminders_enabled', (bool) $plan->reminders_enabled);
                                    $set('allowed_channels', $plan->getAllowedChannels());
                                    $set('subscription_amount', $plan->monthly_price);
                                }
                            }),
                        Forms\Components\TextInput::make('extra_seats')
                            ->label(__('ui.extra_seats_label'))
                            ->helperText(__('ui.extra_seats_helper'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                        Forms\Components\Toggle::make('is_trial')
                            ->label(__('ui.is_trial_label'))
                            ->default(false)
                            ->live(),
                        Forms\Components\DateTimePicker::make('trial_ends_at')
                            ->label(__('ui.trial_ends_at'))
                            ->native(false)
                            ->visible(fn (\Filament\Forms\Get $get): bool => (bool) $get('is_trial')),
                        Forms\Components\Select::make('subscription_type')
                            ->label(__('ui.subscription_type'))
                            ->options([
                                'recurring' => __('ui.subscription_recurring'),
                                'lifetime' => __('ui.subscription_lifetime'),
                            ])
                            ->default('recurring')
                            ->required()
                            ->live(),
                        Forms\Components\DatePicker::make('joined_at')
                            ->label(__('ui.joined_at'))
                            ->native(false),
                        Forms\Components\DatePicker::make('expires_at')
                            ->label(__('ui.expires_at'))
                            ->native(false)
                            ->visible(fn (\Filament\Forms\Get $get): bool => $get('subscription_type') !== 'lifetime'),
                        Forms\Components\TextInput::make('subscription_amount')
                            ->label(__('ui.subscription_amount'))
                            ->numeric()
                            ->prefix(match(auth()->user()->currency ?? 'USD') {
                                'ILS' => '₪',
                                'EUR' => '€',
                                'GBP' => '£',
                                default => '$',
                            }),
                        Forms\Components\TextInput::make('renewal_payment_url')
                            ->label(__('ui.renewal_payment_url'))
                            ->url()
                            ->placeholder('https://...')
                            ->maxLength(500)
                            ->visible(fn (\Filament\Forms\Get $get): bool => $get('subscription_type') !== 'lifetime')
                            ->columnSpanFull(),
                        Forms\Components\Placeholder::make('terms_audit_proof')
                            ->label(__('ui.admin_terms_status_col'))
                            ->visible(fn (?Tenant $record): bool => $record !== null)
                            ->content(function (?Tenant $record): string {
                                if (! $record || ! $record->terms_accepted_at) {
                                    return '✕ ' . __('ui.admin_terms_not_accepted');
                                }

                                $dateStr = $record->terms_accepted_at->format('d/m/Y H:i');
                                $ipStr = filled($record->terms_accepted_ip) ? " · IP: {$record->terms_accepted_ip}" : '';

                                return '✓ ' . __('ui.admin_terms_accepted') . " ({$dateStr}{$ipStr})";
                            })
                            ->columnSpanFull(),
                    ])->columns(2),
                Forms\Components\Section::make(__('ui.reminders_permissions_section'))
                    ->description(__('ui.reminders_permissions_desc'))
                    ->schema([
                        Forms\Components\Toggle::make('reminders_enabled')
                            ->label(__('ui.reminders_enabled_label'))
                            ->default(true)
                            ->live(),
                        Forms\Components\CheckboxList::make('allowed_channels')
                            ->label(__('ui.allowed_channels_label'))
                            ->options([
                                'push' => __('ui.channel_push'),
                                'email' => __('ui.email'),
                                'whatsapp' => 'WhatsApp',
                                'sms' => 'SMS (InforU)',
                            ])
                            ->default(Tenant::ALL_CHANNELS)
                            ->columns(2)
                            ->visible(fn (\Filament\Forms\Get $get): bool => (bool) $get('reminders_enabled')),
                        Forms\Components\TextInput::make('extra_email_quota')
                            ->label(__('ui.extra_email_quota_label'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText(fn (?Tenant $record): string => $record
                                ? __('ui.current_usage_helper', [
                                    'used' => $record->getMonthlyEmailSentCount(),
                                    'limit' => $record->getMonthlyEmailLimit() ?? '∞',
                                ])
                                : ''),
                        Forms\Components\TextInput::make('extra_sms_quota')
                            ->label(__('ui.extra_sms_quota_label'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText(fn (?Tenant $record): string => $record
                                ? __('ui.current_usage_helper', [
                                    'used' => $record->getMonthlySmsSentCount(),
                                    'limit' => $record->getMonthlySmsLimit() ?? '∞',
                                ])
                                : ''),
                        Forms\Components\Select::make('whatsapp_automation_enabled')
                            ->label(__('ui.wa_automation_override_label'))
                            ->options([
                                '' => __('ui.wa_override_inherit'),
                                '1' => __('ui.wa_override_enabled'),
                                '0' => __('ui.wa_override_disabled'),
                            ])
                            ->formatStateUsing(fn ($state): string => $state === null ? '' : ((bool) $state ? '1' : '0'))
                            ->dehydrateStateUsing(fn ($state): ?bool => $state === '' || $state === null ? null : ((string) $state === '1'))
                            ->helperText(fn (?Tenant $record): string => $record && $record->isWhatsAppConnected()
                                ? __('ui.wa_connected_as', ['phone' => $record->whatsapp_phone ?: '-'])
                                : __('ui.wa_status_disconnected')),
                        Forms\Components\TextInput::make('extra_whatsapp_campaign_quota')
                            ->label(__('ui.extra_wa_campaign_quota_label'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText(fn (?Tenant $record): string => $record
                                ? __('ui.current_usage_helper', [
                                    'used' => $record->getMonthlyWhatsAppCampaignSentCount(),
                                    'limit' => $record->getMonthlyWhatsAppCampaignLimit() ?? '∞',
                                ])
                                : ''),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('ui.agency_name'))
                    ->description(fn (Tenant $record): ?string => $record->owner_name ?: null)
                    ->searchable(['name', 'owner_name']),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('ui.phone'))
                    ->placeholder('-')
                    ->copyable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => \App\Models\Lead::applySmartPhoneSearch($query, $search)),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('ui.email'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('plan.name_he')
                    ->label(__('ui.plan'))
                    ->badge()
                    ->color('primary')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('seats_usage')
                    ->label(__('ui.team_seats'))
                    ->state(fn (Tenant $record): string => $record->getActiveUsersCount() . ' / ' . $record->getMaxUsers())
                    ->badge()
                    ->color(fn (Tenant $record): string => $record->canAddMoreUsers() ? 'info' : 'warning'),
                Tables\Columns\TextColumn::make('email_quota_usage')
                    ->label(__('ui.monthly_emails_short'))
                    ->state(function (Tenant $record): string {
                        $used = $record->getMonthlyEmailSentCount();
                        $limit = $record->getMonthlyEmailLimit();

                        return $limit !== null ? "{$used} / {$limit}" : "{$used} / ∞";
                    })
                    ->badge()
                    ->color(function (Tenant $record): string {
                        $limit = $record->getMonthlyEmailLimit();
                        if ($limit === null || $limit <= 0) {
                            return 'success';
                        }
                        $ratio = $record->getMonthlyEmailSentCount() / $limit;

                        return $ratio >= 1 ? 'danger' : ($ratio >= 0.8 ? 'warning' : 'success');
                    }),
                Tables\Columns\TextColumn::make('sms_quota_usage')
                    ->label(__('ui.monthly_sms_short'))
                    ->state(function (Tenant $record): string {
                        $used = $record->getMonthlySmsSentCount();
                        $limit = $record->getMonthlySmsLimit();

                        return $limit !== null ? "{$used} / {$limit}" : "{$used} / ∞";
                    })
                    ->badge()
                    ->color(function (Tenant $record): string {
                        $limit = $record->getMonthlySmsLimit();
                        if ($limit === null || $limit <= 0) {
                            return 'success';
                        }
                        $ratio = $record->getMonthlySmsSentCount() / $limit;

                        return $ratio >= 1 ? 'danger' : ($ratio >= 0.8 ? 'warning' : 'success');
                    }),
                Tables\Columns\TextColumn::make('wa_connection_status')
                    ->label(__('ui.wa_status_col'))
                    ->state(function (Tenant $record): string {
                        if (! $record->hasWhatsAppAutomationEnabled()) {
                            return '—';
                        }
                        if ($record->isWhatsAppConnected()) {
                            return __('ui.wa_status_connected');
                        }
                        if (filled($record->whatsapp_instance_name)) {
                            return __('ui.wa_status_disconnected');
                        }

                        return __('ui.wa_status_not_linked');
                    })
                    ->description(fn (Tenant $record): ?string => $record->isWhatsAppConnected() && filled($record->whatsapp_phone)
                        ? '+' . ltrim((string) $record->whatsapp_phone, '+')
                        : null)
                    ->badge()
                    ->color(function (Tenant $record): string {
                        if (! $record->hasWhatsAppAutomationEnabled()) {
                            return 'gray';
                        }
                        if ($record->isWhatsAppConnected()) {
                            return 'success';
                        }
                        if (filled($record->whatsapp_instance_name)) {
                            return 'danger';
                        }

                        return 'gray';
                    }),
                Tables\Columns\TextColumn::make('wa_quota_usage')
                    ->label(__('ui.monthly_wa_short'))
                    ->state(function (Tenant $record): string {
                        if (! $record->hasWhatsAppAutomationEnabled()) {
                            return '—';
                        }
                        $used = $record->getMonthlyWhatsAppCampaignSentCount();
                        $limit = $record->getMonthlyWhatsAppCampaignLimit();

                        return $limit !== null ? "{$used} / {$limit}" : "{$used} / ∞";
                    })
                    ->badge()
                    ->color(function (Tenant $record): string {
                        if (! $record->hasWhatsAppAutomationEnabled()) {
                            return 'gray';
                        }
                        $limit = $record->getMonthlyWhatsAppCampaignLimit();
                        if ($limit === null || $limit <= 0) {
                            return 'success';
                        }
                        $ratio = $record->getMonthlyWhatsAppCampaignSentCount() / $limit;

                        return $ratio >= 1 ? 'danger' : ($ratio >= 0.8 ? 'warning' : 'success');
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('ui.status'))
                    ->formatStateUsing(fn (string $state): string => __("ui.{$state}"))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'suspended' => 'warning',
                        'closed' => 'danger',
                    }),
                Tables\Columns\TextColumn::make('terms_accepted_at')
                    ->label(__('ui.admin_terms_status_col'))
                    ->state(fn (Tenant $record): string => $record->terms_accepted_at
                        ? ('✓ ' . __('ui.admin_terms_accepted'))
                        : ('✕ ' . __('ui.admin_terms_not_accepted')))
                    ->description(function (Tenant $record): ?string {
                        if (! $record->terms_accepted_at) {
                            return null;
                        }
                        $date = $record->terms_accepted_at->format('d/m/Y H:i');

                        return filled($record->terms_accepted_ip) ? "{$date} · {$record->terms_accepted_ip}" : $date;
                    })
                    ->badge()
                    ->color(fn (Tenant $record): string => $record->terms_accepted_at ? 'success' : 'danger')
                    ->sortable(),
                Tables\Columns\TextColumn::make('joined_at')
                    ->label(__('ui.joined_at'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label(__('ui.expires_at'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('days_until_expiry')
                    ->label(__('ui.days_remaining'))
                    ->state(function (Tenant $record): string|int|null {
                        if ($record->isLifetime()) {
                            return __('ui.subscription_lifetime_short');
                        }
                        if (!$record->expires_at) {
                            return null;
                        }
                        return now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($record->expires_at), false);
                    })
                    ->badge()
                    ->color(fn ($state, Tenant $record) => match (true) {
                        $record->isLifetime() => 'success',
                        $state === null => 'gray',
                        (int) $state <= 0 => 'danger',
                        (int) $state <= 30 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('subscription_amount')
                    ->label(__('ui.subscription_amount'))
                    ->money(fn() => auth()->user()->currency ?? 'USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('plan_id')
                    ->label(__('ui.plan'))
                    ->relationship('plan', 'name_he')
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('ui.status'))
                    ->options([
                        'active' => __('ui.active'),
                        'suspended' => __('ui.suspended'),
                        'closed' => __('ui.closed'),
                    ]),
                Tables\Filters\SelectFilter::make('payplus_status')
                    ->label(__('ui.admin_billing_status_filter'))
                    ->options([
                        'active' => __('ui.payplus_active_standing_order'),
                        'cancel_requested' => __('ui.payplus_status_cancel_requested'),
                        'cancelled' => __('ui.payplus_status_cancelled'),
                        'past_due' => __('ui.payplus_status_past_due'),
                    ]),
                Tables\Filters\SelectFilter::make('terms_acceptance')
                    ->label(__('ui.admin_terms_status_col'))
                    ->options([
                        'accepted' => __('ui.admin_terms_accepted'),
                        'not_accepted' => __('ui.admin_terms_not_accepted'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if ($value === 'accepted') {
                            return $query->whereNotNull('terms_accepted_at');
                        }
                        if ($value === 'not_accepted') {
                            return $query->whereNull('terms_accepted_at');
                        }

                        return $query;
                    }),
                Tables\Filters\SelectFilter::make('wa_connection')
                    ->label(__('ui.wa_status_col'))
                    ->options([
                        'connected' => __('ui.wa_filter_connected'),
                        'disconnected' => __('ui.wa_filter_disconnected'),
                        'not_linked' => __('ui.wa_filter_not_linked'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if ($value === 'connected') {
                            return $query->where('whatsapp_status', 'connected');
                        }
                        if ($value === 'disconnected') {
                            return $query->whereNotNull('whatsapp_instance_name')
                                ->where('whatsapp_instance_name', '!=', '')
                                ->where(fn (Builder $q) => $q->whereNull('whatsapp_status')->orWhere('whatsapp_status', '!=', 'connected'));
                        }
                        if ($value === 'not_linked') {
                            return $query->where(fn (Builder $q) => $q->whereNull('whatsapp_instance_name')->orWhere('whatsapp_instance_name', ''));
                        }

                        return $query;
                    }),
                Tables\Filters\SelectFilter::make('welcome_wa_status')
                    ->label(__('ui.welcome_wa_filter_label'))
                    ->options([
                        'pending' => __('ui.welcome_wa_filter_pending'),
                        'sent' => __('ui.welcome_wa_filter_sent'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if ($value === 'pending') {
                            return $query->whereNull('welcome_whatsapp_sent_at');
                        }
                        if ($value === 'sent') {
                            return $query->whereNotNull('welcome_whatsapp_sent_at');
                        }

                        return $query;
                    }),
                Tables\Filters\SelectFilter::make('renewal_state')
                    ->label(__('ui.renewal_filter_label'))
                    ->options([
                        'expired' => __('ui.filter_expired_locked'),
                        'expiring_7' => __('ui.filter_expiring_7'),
                        'expiring_30' => __('ui.filter_expiring_30'),
                        'trial_active' => __('ui.filter_trial_active'),
                        'trial_expired' => __('ui.filter_trial_expired'),
                        'lifetime' => __('ui.subscription_lifetime_short'),
                    ])
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        $value = $data['value'] ?? null;
                        if (! $value) {
                            return $query;
                        }

                        return match ($value) {
                            'expired' => $query
                                ->where(fn ($q) => $q->whereNull('subscription_type')->orWhere('subscription_type', '!=', 'lifetime'))
                                ->where(function ($q) {
                                    $q->where(fn ($t) => $t->where('is_trial', true)->whereNotNull('trial_ends_at')->where('trial_ends_at', '<', now()))
                                        ->orWhere(fn ($e) => $e->whereNotNull('expires_at')->whereDate('expires_at', '<', now()->toDateString()));
                                }),
                            'expiring_7' => $query
                                ->where(fn ($q) => $q->whereNull('subscription_type')->orWhere('subscription_type', '!=', 'lifetime'))
                                ->whereNotNull('expires_at')
                                ->whereDate('expires_at', '>=', now()->toDateString())
                                ->whereDate('expires_at', '<=', now()->addDays(7)->toDateString()),
                            'expiring_30' => $query
                                ->where(fn ($q) => $q->whereNull('subscription_type')->orWhere('subscription_type', '!=', 'lifetime'))
                                ->whereNotNull('expires_at')
                                ->whereDate('expires_at', '>=', now()->toDateString())
                                ->whereDate('expires_at', '<=', now()->addDays(30)->toDateString()),
                            'trial_active' => $query
                                ->where('is_trial', true)
                                ->where(fn ($q) => $q->whereNull('trial_ends_at')->orWhere('trial_ends_at', '>=', now())),
                            'trial_expired' => $query
                                ->where('is_trial', true)
                                ->whereNotNull('trial_ends_at')
                                ->where('trial_ends_at', '<', now()),
                            'lifetime' => $query->where('subscription_type', 'lifetime'),
                            default => $query,
                        };
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('enter_system')
                    ->label(__('ui.enter_system'))
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('info')
                    ->action(function (Tenant $record) {
                        abort_unless(auth()->user()?->isSuperAdmin(), 403);
                        auth()->user()->startImpersonatingTenant($record);

                        \App\Models\AgentActivityLog::recordForUser(
                            user: auth()->user(),
                            event: \App\Models\AgentActivityLog::EVENT_IMPERSONATE_START,
                            request: request(),
                            overridePath: '/agent',
                            details: "Admin support entry: {$record->name}",
                            allowSuperAdmin: true,
                            overrideTenantId: $record->id,
                        );

                        return redirect('/agent');
                    }),
                Tables\Actions\Action::make('view_logs')
                    ->label(__('ui.online_and_logs'))
                    ->icon('heroicon-o-signal')
                    ->color('gray')
                    ->url(fn (Tenant $record): string => AgentActivityLogResource::getUrl('index', [
                        'tableFilters' => [
                            'tenant_id' => ['value' => $record->id],
                        ],
                    ])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('stop_standing_order')
                    ->label(__('ui.admin_stop_standing_order_btn'))
                    ->icon('heroicon-o-stop-circle')
                    ->color('danger')
                    ->visible(fn (Tenant $record): bool => $record->hasActivePayPlusStandingOrder() || $record->payplus_status === 'cancel_requested')
                    ->requiresConfirmation()
                    ->modalHeading(__('ui.admin_stop_standing_order_btn'))
                    ->modalDescription(fn (Tenant $record): string => __('ui.admin_stop_standing_order_confirm', ['tenant' => $record->name]))
                    ->action(function (Tenant $record): void {
                        $payPlus = app(\App\Services\PayPlusService::class);
                        if ($payPlus->canManageRecurringDirectly($record)) {
                            $res = $payPlus->cancelRecurringStandingOrder($record);
                            if (! ($res['ok'] ?? false)) {
                                \Filament\Notifications\Notification::make()
                                    ->danger()
                                    ->title(__('ui.payplus_cancel_error'))
                                    ->body((string) ($res['debug_error'] ?? $res['error'] ?? ''))
                                    ->send();

                                return;
                            }
                        } else {
                            $record->update(['payplus_status' => 'cancelled']);
                        }

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('ui.admin_stop_standing_order_done'))
                            ->send();
                    }),
                Tables\Actions\Action::make('increase_quota')
                    ->label(__('ui.increase_quota_action'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('warning')
                    ->modalHeading(fn (Tenant $record): string => __('ui.increase_quota_modal_title', ['tenant' => $record->name]))
                    ->modalDescription(fn (Tenant $record): string => __('ui.request_more_quota_desc', [
                        'email_used' => $record->getMonthlyEmailSentCount(),
                        'email_limit' => $record->getMonthlyEmailLimit() ?? '∞',
                        'sms_used' => $record->getMonthlySmsSentCount(),
                        'sms_limit' => $record->getMonthlySmsLimit() ?? '∞',
                    ]))
                    ->form([
                        Forms\Components\TextInput::make('add_emails')
                            ->label(__('ui.add_extra_emails'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText(__('ui.add_extra_quota_helper')),
                        Forms\Components\TextInput::make('add_sms')
                            ->label(__('ui.add_extra_sms'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText(__('ui.add_extra_quota_helper')),
                        Forms\Components\TextInput::make('add_whatsapp')
                            ->label(__('ui.add_extra_wa'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText(__('ui.wa_addon_500_price_note')),
                        Forms\Components\Toggle::make('notify_owner')
                            ->label(__('ui.notify_agent_quota_increased'))
                            ->default(true),
                    ])
                    ->action(function (Tenant $record, array $data) {
                        $addEmails = max(0, (int) ($data['add_emails'] ?? 0));
                        $addSms = max(0, (int) ($data['add_sms'] ?? 0));
                        $addWa = max(0, (int) ($data['add_whatsapp'] ?? 0));

                        if ($addEmails === 0 && $addSms === 0 && $addWa === 0) {
                            return;
                        }

                        $record->update([
                            'extra_email_quota' => (int) $record->extra_email_quota + $addEmails,
                            'extra_sms_quota' => (int) $record->extra_sms_quota + $addSms,
                            'extra_whatsapp_campaign_quota' => (int) $record->extra_whatsapp_campaign_quota + $addWa,
                        ]);

                        $record->refresh();

                        if (! empty($data['notify_owner'])) {
                            $owners = \App\Models\User::where('tenant_id', $record->id)
                                ->where('role', 'agent')
                                ->get();
                            $webPush = app(\App\Services\WebPushService::class);

                            foreach ($owners as $owner) {
                                $title = __('ui.agent_quota_increased_title');
                                $body = __('ui.agent_quota_increased_body', [
                                    'email_limit' => $record->getMonthlyEmailLimit() ?? '∞',
                                    'sms_limit' => $record->getMonthlySmsLimit() ?? '∞',
                                ]);

                                \Filament\Notifications\Notification::make()
                                    ->title($title)
                                    ->body($body)
                                    ->icon('heroicon-o-sparkles')
                                    ->success()
                                    ->sendToDatabase($owner);

                                try {
                                    $webPush->sendToUser($owner, $title, $body, url: '/agent/reminder-rules');
                                } catch (\Throwable) {
                                }
                            }
                        }

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('ui.quota_updated_success'))
                            ->send();
                    }),
                \App\Filament\Actions\SendAdminNotificationAction::makeTableAction(),
                Tables\Actions\Action::make('send_welcome_whatsapp')
                    ->label(fn (Tenant $record): string => $record->welcome_whatsapp_sent_at
                        ? __('ui.resend_welcome_wa_btn')
                        : __('ui.send_welcome_wa_btn'))
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color(fn (Tenant $record): string => $record->welcome_whatsapp_sent_at ? 'gray' : 'success')
                    ->modalHeading(__('ui.send_welcome_wa_modal_title'))
                    ->form(function (Tenant $record): array {
                        $automation = app(\App\Services\AdminTenantAutomationService::class);
                        $defaultLang = in_array($record->language, ['he', 'ar', 'en'], true) ? (string) $record->language : 'he';

                        return [
                            Forms\Components\Select::make('language')
                                ->label(__('ui.send_welcome_wa_language'))
                                ->options([
                                    'he' => 'עברית (Hebrew)',
                                    'ar' => 'العربية (Arabic)',
                                    'en' => 'English',
                                ])
                                ->default($defaultLang)
                                ->live()
                                ->afterStateUpdated(function (?string $state, \Filament\Forms\Set $set) use ($record, $automation): void {
                                    $set('message', $automation->buildWelcomeWhatsAppMessage($record, overrideLocale: $state));
                                })
                                ->required(),
                            Forms\Components\Textarea::make('message')
                                ->label(__('ui.send_welcome_wa_message_label'))
                                ->default($automation->buildWelcomeWhatsAppMessage($record, overrideLocale: $defaultLang))
                                ->rows(12)
                                ->required(),
                        ];
                    })
                    ->action(function (Tenant $record, array $data): void {
                        $res = app(\App\Services\AdminTenantAutomationService::class)->sendWelcomeWhatsApp(
                            tenant: $record,
                            forceManual: true,
                            customMessage: (string) ($data['message'] ?? ''),
                            overrideLocale: (string) ($data['language'] ?? $record->language ?? 'he'),
                        );

                        if ($res['success'] ?? false) {
                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title(__('ui.send_welcome_wa_success', ['agency' => $record->name]))
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title(__('ui.send_welcome_wa_failed', ['error' => $res['error'] ?? '-']))
                                ->send();
                        }
                    }),
                \App\Filament\Actions\SendTenantRenewalAction::makeTableAction(),
                Tables\Actions\Action::make('renew')
                    ->label(__('ui.renew_subscription'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->visible(fn (Tenant $record): bool => !$record->isLifetime())
                    ->form([
                        Forms\Components\TextInput::make('months')
                            ->label('Extra Months')
                            ->numeric()
                            ->default(12)
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label(__('ui.subscription_amount'))
                            ->numeric()
                            ->prefix(match(auth()->user()->currency ?? 'USD') {
                                'ILS' => '₪',
                                'EUR' => '€',
                                'GBP' => '£',
                                default => '$',
                            })
                            ->required(),
                    ])
                    ->action(function (Tenant $record, array $data) {
                        $currentExpiry = $record->expires_at ? \Carbon\Carbon::parse($record->expires_at) : now();
                        if ($currentExpiry->isPast()) {
                            $currentExpiry = now();
                        }
                        
                        $record->update([
                            'expires_at' => $currentExpiry->addMonths($data['months']),
                            'subscription_amount' => $record->subscription_amount + $data['amount'],
                        ]);

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('ui.renewal_success'))
                            ->send();
                    })
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_send_welcome_whatsapp')
                        ->label(__('ui.send_welcome_wa_btn'))
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            $automation = app(\App\Services\AdminTenantAutomationService::class);
                            $sent = 0;
                            $failed = 0;
                            foreach ($records as $record) {
                                $res = $automation->sendWelcomeWhatsApp($record, forceManual: true);
                                if ($res['success'] ?? false) {
                                    $sent++;
                                } else {
                                    $failed++;
                                }
                            }

                            \Filament\Notifications\Notification::make()
                                ->status($sent > 0 ? 'success' : 'warning')
                                ->title(__('ui.welcome_wa_bulk_summary', ['sent' => $sent, 'failed' => $failed]))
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
