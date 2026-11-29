<?php

namespace App\Filament\Agent\Resources\TripResource\RelationManagers;

use App\Services\ReceiptService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('ui.payments');
    }

    public static function getModelLabel(): string
    {
        return __('ui.payment');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->hasAgentPermission(\App\Models\User::PERM_MANAGE_PAYMENTS)
            || $user->hasAgentPermission(\App\Models\User::PERM_VIEW_FINANCIAL_STATS)
        );
    }

    protected function canCreate(): bool
    {
        return auth()->user()?->hasAgentPermission(\App\Models\User::PERM_MANAGE_PAYMENTS) ?? false;
    }

    protected function canEdit(Model $record): bool
    {
        return auth()->user()?->hasAgentPermission(\App\Models\User::PERM_MANAGE_PAYMENTS) ?? false;
    }

    protected function canDelete(Model $record): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->hasAgentPermission(\App\Models\User::PERM_MANAGE_PAYMENTS)
            && $user->hasAgentPermission(\App\Models\User::PERM_DELETE_RECORDS);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('currency')
                    ->label(__('ui.currency'))
                    ->options(\App\Models\Trip::currencyOptions())
                    ->default(fn (): string => $this->getOwnerRecord()?->resolved_currency ?? (auth()->user()?->getActiveTenant()?->currency ?? 'ILS'))
                    ->live()
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->label(__('ui.amount'))
                    ->numeric()
                    ->prefix(fn (Forms\Get $get): string => \App\Models\Trip::symbolForCurrency(
                        $get('currency') ?: ($this->getOwnerRecord()?->resolved_currency ?? (auth()->user()?->getActiveTenant()?->currency ?? 'ILS'))
                    ))
                    ->required(),
                Forms\Components\Select::make('method')
                    ->label(__('ui.method'))
                    ->options([
                        'credit' => __('ui.credit'),
                        'cash' => __('ui.cash'),
                        'transfer' => __('ui.transfer'),
                        'check' => __('ui.check'),
                    ])
                    ->default('credit')
                    ->live()
                    ->required(),
                Forms\Components\DatePicker::make('paid_at')
                    ->label(__('ui.paid_at'))
                    ->default(now())
                    ->native(false)
                    ->required(),
                Forms\Components\TextInput::make('cheque_number')
                    ->label(__('ui.cheque_number'))
                    ->visible(fn (Forms\Get $get): bool => $get('method') === 'check')
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('amount')
                    ->label(__('ui.amount'))
                    ->money(fn ($record) => $record->resolved_currency, locale: 'en')
                    ->description(function ($record): ?string {
                        $trip = $this->getOwnerRecord();
                        if (! $trip) {
                            return null;
                        }
                        $payCurr = $record->resolved_currency;
                        $tripCurr = $trip->resolved_currency;
                        if ($payCurr === $tripCurr) {
                            return null;
                        }
                        $converted = app(\App\Services\ExchangeRateService::class)->convert((float) $record->amount, $payCurr, $tripCurr);

                        return '≈ ' . $trip->currency_symbol . number_format($converted, 2);
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('currency')
                    ->label(__('ui.currency'))
                    ->state(fn ($record): string => $record->resolved_currency)
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('method')
                    ->label(__('ui.method'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("ui.{$state}")),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label(__('ui.paid_at'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('receipt.receipt_number')
                    ->label(__('ui.receipt_number') ?? 'Receipt #')
                    ->default('-'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['tenant_id'] = auth()->user()->getActiveTenantId();
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('download_receipt_he')
                        ->label('עברית (Hebrew)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(function ($record, ReceiptService $service) {
                            $receipt = $record->receipt;
                            $content = $service->getPdfContent($receipt, 'he');
                            return response()->streamDownload(function () use ($content) {
                                echo $content;
                            }, "{$receipt->receipt_number}_he.pdf");
                        }),
                    Tables\Actions\Action::make('download_receipt_ar')
                        ->label('العربية (Arabic)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(function ($record, ReceiptService $service) {
                            $receipt = $record->receipt;
                            $content = $service->getPdfContent($receipt, 'ar');
                            return response()->streamDownload(function () use ($content) {
                                echo $content;
                            }, "{$receipt->receipt_number}_ar.pdf");
                        }),
                    Tables\Actions\Action::make('download_receipt_en')
                        ->label('English')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(function ($record, ReceiptService $service) {
                            $receipt = $record->receipt;
                            $content = $service->getPdfContent($receipt, 'en');
                            return response()->streamDownload(function () use ($content) {
                                echo $content;
                            }, "{$receipt->receipt_number}_en.pdf");
                        }),
                ])
                    ->label(__('ui.receipt'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->button()
                    ->visible(fn ($record) => $record->receipt_id !== null),
                Tables\Actions\Action::make('generate_receipt')
                    ->label(__('ui.receipt'))
                    ->icon('heroicon-o-document-text')
                    ->hidden(fn ($record) => $record->receipt_id !== null)
                    ->color('info')
                    ->modalHeading(__('ui.generate_receipt_confirmation') ?? 'הנפקת קבלה חדשה')
                    ->form([
                        Forms\Components\Select::make('lang')
                            ->label(__('ui.language'))
                            ->options([
                                'he' => 'עברית (Hebrew)',
                                'ar' => 'العربية (Arabic)',
                                'en' => 'English',
                            ])
                            ->default(fn (): string => in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he')
                            ->required(),
                    ])
                    ->action(function ($record, array $data, ReceiptService $service) {
                        $lang = $data['lang'] ?? app()->getLocale();
                        $receipt = $service->generate($record);
                        $content = $service->getPdfContent($receipt, $lang);

                        return response()->streamDownload(function () use ($content) {
                            echo $content;
                        }, "{$receipt->receipt_number}_{$lang}.pdf");
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('generate_consolidated_receipt')
                        ->label(__('ui.receipt') . ' (מרוכזת)')
                        ->icon('heroicon-o-document-duplicate')
                        ->form([
                            Forms\Components\Select::make('lang')
                                ->label(__('ui.language'))
                                ->options([
                                    'he' => 'עברית (Hebrew)',
                                    'ar' => 'العربية (Arabic)',
                                    'en' => 'English',
                                ])
                                ->default(fn (): string => in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he')
                                ->required(),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data, ReceiptService $service) {
                            // Only generate for payments without a receipt
                            $paymentsWithoutReceipt = $records->whereNull('receipt_id');
                            
                            if ($paymentsWithoutReceipt->isEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->warning()
                                    ->title('כל התשלומים שנבחרו כבר משויכים לקבלות.')
                                    ->send();
                                return;
                            }

                            $lang = $data['lang'] ?? app()->getLocale();
                            $receipt = $service->generate($paymentsWithoutReceipt);
                            $content = $service->getPdfContent($receipt, $lang);
                            
                            return response()->streamDownload(function () use ($content) {
                                echo $content;
                            }, "{$receipt->receipt_number}_{$lang}.pdf");
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
