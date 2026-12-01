<?php

namespace App\Filament\Agent\Pages;

use App\Services\ExchangeRateService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class AgentSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $view = 'filament.agent.pages.agent-settings';

    public static function getNavigationLabel(): string
    {
        return __('ui.settings');
    }

    public function getTitle(): string
    {
        return __('ui.settings');
    }

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->hasAgentPermission(\App\Models\User::PERM_MANAGE_SETTINGS) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_exchange_rates')
                ->label(__('ui.refresh_exchange_rates_btn'))
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function (): void {
                    $base = strtoupper((string) ($this->data['currency'] ?? Auth::user()?->getActiveTenant()?->currency ?? 'ILS'));
                    app(ExchangeRateService::class)->refreshRates($base);

                    Notification::make()
                        ->success()
                        ->title(__('ui.exchange_rates_refreshed'))
                        ->send();
                }),
        ];
    }

    public function mount(): void
    {
        $tenant = Auth::user()->getActiveTenant();
        if (! $tenant) {
            $this->redirect('/agent');

            return;
        }
        $this->form->fill([
            'name' => $tenant->name,
            'owner_name' => $tenant->owner_name ?: (Auth::user()?->isSuperAdmin() ? '' : Auth::user()?->name),
            'logo_path' => $tenant->logo_path,
            'pdf_header_theme' => $tenant->pdf_header_theme ?? 'dark',
            'currency' => $tenant->currency ?: 'ILS',
            'enabled_currencies' => $tenant->getEnabledCurrencyCodes(),
            'language' => $tenant->language ?: 'he',
            'phone' => $tenant->phone,
            'address' => $tenant->address,
            'business_id' => $tenant->business_id,
            'receipt_prefix' => $tenant->receipt_prefix,
            'receipt_next_number' => $tenant->receipt_next_number,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label(__('ui.agency_name_label'))
                    ->required(),
                TextInput::make('owner_name')
                    ->label(__('ui.owner_name_label'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label(__('ui.phone'))
                    ->tel()
                    ->placeholder('050-0000000')
                    ->required()
                    ->maxLength(255),
                TextInput::make('address')
                    ->label(__('ui.address'))
                    ->placeholder(__('ui.address_placeholder'))
                    ->maxLength(255)
                    ->nullable(),
                TextInput::make('business_id')
                    ->label(__('ui.business_id_optional_label'))
                    ->placeholder(__('ui.business_id_placeholder'))
                    ->maxLength(60)
                    ->nullable(),
                TextInput::make('receipt_prefix')
                    ->label(__('ui.receipt_prefix') ?? 'קידומת קבלה')
                    ->placeholder(__('ui.receipt_prefix_placeholder') ?? 'למשל: INV (השאר ריק למספרים בלבד)')
                    ->nullable(),
                TextInput::make('receipt_next_number')
                    ->label(__('ui.receipt_next_number') ?? 'מספר קבלה הבא')
                    ->numeric()
                    ->required(),
                FileUpload::make('logo_path')
                    ->label(__('ui.logo') ?? 'לוגו')
                    ->disk('public')
                    ->directory('logos')
                    ->image()
                    ->preserveFilenames(),
                Select::make('pdf_header_theme')
                    ->label(__('ui.pdf_header_theme'))
                    ->options([
                        'dark' => __('ui.pdf_header_dark'),
                        'light' => __('ui.pdf_header_light'),
                    ])
                    ->default('dark')
                    ->required(),
                Select::make('language')
                    ->label(__('ui.language'))
                    ->options([
                        'he' => 'עברית (Hebrew)',
                        'ar' => 'العربية (Arabic)',
                        'en' => 'English',
                    ])
                    ->required(),

                Section::make(__('ui.currencies_and_fx_section'))
                    ->description(__('ui.currencies_and_fx_desc'))
                    ->icon('heroicon-o-currency-dollar')
                    ->schema([
                        Select::make('currency')
                            ->label(__('ui.primary_agency_currency'))
                            ->options(fn (): array => ExchangeRateService::allCurrencyOptions())
                            ->searchable()
                            ->live()
                            ->required(),
                        Select::make('enabled_currencies')
                            ->label(__('ui.enabled_currencies_label'))
                            ->helperText(__('ui.enabled_currencies_helper'))
                            ->options(fn (): array => ExchangeRateService::allCurrencyOptions())
                            ->multiple()
                            ->searchable()
                            ->live()
                            ->required(),
                        Placeholder::make('live_fx_preview')
                            ->label(__('ui.live_exchange_rates_label'))
                            ->content(function (Get $get): HtmlString {
                                $base = strtoupper((string) ($get('currency') ?: 'ILS'));
                                $selected = is_array($get('enabled_currencies')) ? $get('enabled_currencies') : [$base];
                                $fx = app(ExchangeRateService::class);
                                $baseSym = ExchangeRateService::getSymbol($base);

                                $pills = [];
                                foreach ($selected as $code) {
                                    $upper = strtoupper((string) $code);
                                    if ($upper === $base || ! ExchangeRateService::isSupported($upper)) {
                                        continue;
                                    }
                                    $rate = $fx->getRate($upper, $base);
                                    $pills[] = '<span dir="ltr" style="display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:8px;background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.35);font-size:0.82rem;font-weight:700;">'
                                        . e("1 {$upper} = {$baseSym}" . number_format($rate, 2))
                                        . '</span>';
                                }

                                if (empty($pills)) {
                                    return new HtmlString('<span style="font-size:0.84rem;color:#64748b;">' . e(__('ui.select_extra_currencies_fx_hint')) . '</span>');
                                }

                                return new HtmlString('<div style="display:flex;flex-wrap:wrap;gap:8px;">' . implode('', $pills) . '</div>');
                            }),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label(__('ui.save_changes'))
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $tenant = Auth::user()->getActiveTenant();
        if (! $tenant) {
            $this->redirect('/agent');

            return;
        }
        $data = $this->form->getState();

        // Ensure logo_path is a string if it's an array
        if (isset($data['logo_path']) && is_array($data['logo_path'])) {
            $data['logo_path'] = reset($data['logo_path']);
        }

        // Always keep primary currency inside enabled_currencies
        $primary = strtoupper((string) ($data['currency'] ?? 'ILS'));
        $enabled = array_values(array_unique(array_filter(array_map(
            fn ($c) => strtoupper(trim((string) $c)),
            is_array($data['enabled_currencies'] ?? null) ? $data['enabled_currencies'] : []
        ), fn ($c) => ExchangeRateService::isSupported($c))));

        if (! in_array($primary, $enabled, true)) {
            array_unshift($enabled, $primary);
        }
        $data['currency'] = $primary;
        $data['enabled_currencies'] = $enabled;

        $tenant->update($data);

        // Keep agency owner's user profile name & phone in sync when editing their own settings
        $currentUser = Auth::user();
        if ($currentUser && ! $currentUser->isSuperAdmin() && $currentUser->isAgencyOwner()) {
            $userUpdates = [];
            if (! empty($data['owner_name'])) {
                $userUpdates['name'] = trim((string) $data['owner_name']);
            }
            if (! empty($data['phone'])) {
                $userUpdates['phone'] = trim((string) $data['phone']);
            }
            if (! empty($userUpdates)) {
                $currentUser->update($userUpdates);
            }
        }

        Notification::make()
            ->success()
            ->title(__('ui.settings_saved'))
            ->send();

        // Refresh to apply changes (especially language)
        $this->redirect(route('filament.agent.pages.agent-settings'));
    }
}
