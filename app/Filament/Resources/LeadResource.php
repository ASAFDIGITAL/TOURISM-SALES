<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeadResource\Pages;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AdminTenantAutomationService;
use App\Services\EvolutionWhatsAppService;
use App\Services\LeadOutreachTemplatesService;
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
                        Forms\Components\TextInput::make('city')
                            ->label(__('ui.city'))
                            ->maxLength(120),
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
                    ->description(fn (Lead $record): ?string => trim(($record->agency_name && $record->agency_name !== $record->name ? $record->agency_name . ' · ' : '') . ($record->email ?: '')) ?: null)
                    ->searchable(['name', 'agency_name', 'email'])
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('ui.phone'))
                    ->placeholder('—')
                    ->copyable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => Lead::applySmartPhoneSearch($query, $search)),
                Tables\Columns\TextColumn::make('city')
                    ->label(__('ui.city'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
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
                Tables\Filters\SelectFilter::make('city')
                    ->label(__('ui.city'))
                    ->options(fn (): array => Lead::query()
                        ->whereNull('tenant_id')
                        ->whereNotNull('city')
                        ->where('city', '!=', '')
                        ->distinct()
                        ->orderBy('city')
                        ->pluck('city', 'city')
                        ->all())
                    ->searchable(),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('ui.crm_lead_status'))
                    ->options(Lead::statusOptions()),
                Tables\Filters\SelectFilter::make('source')
                    ->label(__('ui.crm_lead_source'))
                    ->options(Lead::sourceOptions()),
            ])
            ->actions([
                Tables\Actions\Action::make('send_whatsapp_template')
                    ->label(__('ui.crm_lead_send_template_btn'))
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (Lead $record): bool => filled($record->phone))
                    ->modalHeading(fn (Lead $record): string => __('ui.crm_lead_send_template_title', ['name' => $record->name]))
                    ->modalWidth('xl')
                    ->form(function (Lead $record): array {
                        $templates = app(LeadOutreachTemplatesService::class);
                        $wa = app(EvolutionWhatsAppService::class);
                        $adminConnected = $wa->isAdminConnected();
                        $defaultLocale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';
                        $defaultTemplate = LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM;

                        return [
                            Forms\Components\Select::make('language')
                                ->label(__('ui.send_welcome_wa_language'))
                                ->options([
                                    'he' => 'עברית (Hebrew)',
                                    'ar' => 'العربية (Arabic)',
                                    'en' => 'English',
                                ])
                                ->default($defaultLocale)
                                ->live()
                                ->afterStateUpdated(function (?string $state, \Filament\Forms\Get $get, \Filament\Forms\Set $set) use ($record, $templates): void {
                                    $lang = $state ?: 'he';
                                    $tpl = (string) ($get('template') ?: LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM);
                                    $set('message', $templates->render($tpl, $record, $lang));
                                })
                                ->required(),
                            Forms\Components\Select::make('template')
                                ->label(__('ui.crm_lead_choose_template'))
                                ->options(fn (\Filament\Forms\Get $get): array => $templates->getTemplateOptions((string) ($get('language') ?: $defaultLocale)))
                                ->default($defaultTemplate)
                                ->live()
                                ->afterStateUpdated(function (?string $state, \Filament\Forms\Get $get, \Filament\Forms\Set $set) use ($record, $templates): void {
                                    $lang = (string) ($get('language') ?: 'he');
                                    $tpl = $state ?: LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM;
                                    $set('message', $templates->render($tpl, $record, $lang));
                                })
                                ->required(),
                            Forms\Components\Textarea::make('message')
                                ->label(__('ui.send_welcome_wa_message_label'))
                                ->default($templates->render($defaultTemplate, $record, $defaultLocale))
                                ->rows(12)
                                ->required(),
                            Forms\Components\Radio::make('delivery_mode')
                                ->label(__('ui.crm_lead_delivery_mode'))
                                ->options([
                                    'direct' => $adminConnected
                                        ? __('ui.crm_lead_delivery_direct_connected')
                                        : __('ui.crm_lead_delivery_direct_disconnected'),
                                    'wa_web' => __('ui.crm_lead_delivery_wa_web'),
                                ])
                                ->default($adminConnected ? 'direct' : 'wa_web')
                                ->required(),
                            Forms\Components\Toggle::make('mark_contacted')
                                ->label(__('ui.crm_lead_mark_contacted_toggle'))
                                ->default($record->status === Lead::STATUS_NEW),
                        ];
                    })
                    ->action(function (Lead $record, array $data) {
                        $wa = app(EvolutionWhatsAppService::class);
                        $message = trim((string) ($data['message'] ?? ''));
                        $mode = (string) ($data['delivery_mode'] ?? 'direct');

                        if ($mode === 'wa_web') {
                            if (! empty($data['mark_contacted']) && $record->status === Lead::STATUS_NEW) {
                                $record->update(['status' => Lead::STATUS_CONTACTED]);
                            }

                            $norm = $wa->normalizePhone((string) $record->phone);

                            return redirect()->away('https://api.whatsapp.com/send?phone=' . $norm . '&text=' . rawurlencode($message));
                        }

                        if (! $wa->isAdminConnected()) {
                            Notification::make()
                                ->warning()
                                ->title(__('ui.send_welcome_wa_admin_not_connected'))
                                ->send();

                            return null;
                        }

                        $res = $wa->sendAdminText((string) $record->phone, $message);

                        if ($res['success'] ?? false) {
                            if (! empty($data['mark_contacted']) && $record->status === Lead::STATUS_NEW) {
                                $record->update(['status' => Lead::STATUS_CONTACTED]);
                            }

                            Notification::make()
                                ->success()
                                ->title(__('ui.crm_lead_template_sent_success', ['name' => $record->name]))
                                ->send();
                        } else {
                            Notification::make()
                                ->danger()
                                ->title(__('ui.crm_lead_template_sent_failed'))
                                ->body((string) ($res['error'] ?? ''))
                                ->send();
                        }

                        return null;
                    }),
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
                                'address' => $record->city ?: null,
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
                    Tables\Actions\BulkAction::make('bulk_send_whatsapp_template')
                        ->label(__('ui.crm_lead_bulk_send_template_btn'))
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->color('success')
                        ->modalHeading(__('ui.crm_lead_bulk_send_template_title'))
                        ->form(function (): array {
                            $templates = app(LeadOutreachTemplatesService::class);
                            $defaultLocale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';
                            $defaultTemplate = LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM;

                            return [
                                Forms\Components\Select::make('language')
                                    ->label(__('ui.send_welcome_wa_language'))
                                    ->options([
                                        'he' => 'עברית (Hebrew)',
                                        'ar' => 'العربية (Arabic)',
                                        'en' => 'English',
                                    ])
                                    ->default($defaultLocale)
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, \Filament\Forms\Get $get, \Filament\Forms\Set $set) use ($templates): void {
                                        $lang = $state ?: 'he';
                                        $tpl = (string) ($get('template') ?: LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM);
                                        $set('preview', $templates->render($tpl, null, $lang));
                                    })
                                    ->required(),
                                Forms\Components\Select::make('template')
                                    ->label(__('ui.crm_lead_choose_template'))
                                    ->options(fn (\Filament\Forms\Get $get): array => $templates->getTemplateOptions((string) ($get('language') ?: $defaultLocale)))
                                    ->default($defaultTemplate)
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, \Filament\Forms\Get $get, \Filament\Forms\Set $set) use ($templates): void {
                                        $lang = (string) ($get('language') ?: 'he');
                                        $tpl = $state ?: LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM;
                                        $set('preview', $templates->render($tpl, null, $lang));
                                    })
                                    ->required(),
                                Forms\Components\Textarea::make('preview')
                                    ->label(__('ui.crm_lead_template_preview_label'))
                                    ->helperText(__('ui.crm_lead_bulk_personalize_note'))
                                    ->default($templates->render($defaultTemplate, null, $defaultLocale))
                                    ->rows(10)
                                    ->disabled()
                                    ->dehydrated(false),
                                Forms\Components\Toggle::make('mark_contacted')
                                    ->label(__('ui.crm_lead_mark_contacted_toggle'))
                                    ->default(true),
                            ];
                        })
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data): void {
                            $wa = app(EvolutionWhatsAppService::class);
                            if (! $wa->isAdminConnected()) {
                                Notification::make()
                                    ->warning()
                                    ->title(__('ui.send_welcome_wa_admin_not_connected'))
                                    ->send();

                                return;
                            }

                            $templates = app(LeadOutreachTemplatesService::class);
                            $lang = (string) ($data['language'] ?? 'he');
                            $tpl = (string) ($data['template'] ?? LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM);
                            $sent = 0;
                            $failed = 0;

                            foreach ($records as $lead) {
                                if (blank($lead->phone)) {
                                    $failed++;
                                    continue;
                                }

                                $text = $templates->render($tpl, $lead, $lang);
                                $res = $wa->sendAdminText((string) $lead->phone, $text);

                                if ($res['success'] ?? false) {
                                    $sent++;
                                    if (! empty($data['mark_contacted']) && $lead->status === Lead::STATUS_NEW) {
                                        $lead->update(['status' => Lead::STATUS_CONTACTED]);
                                    }
                                } else {
                                    $failed++;
                                }
                            }

                            Notification::make()
                                ->title(__('ui.crm_lead_bulk_send_done', ['sent' => $sent, 'failed' => $failed]))
                                ->color($sent > 0 ? 'success' : 'warning')
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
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
