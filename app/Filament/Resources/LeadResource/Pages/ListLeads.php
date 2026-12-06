<?php

namespace App\Filament\Resources\LeadResource\Pages;

use App\Filament\Resources\LeadResource;
use App\Models\Lead;
use App\Services\LeadsSpreadsheetImportService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    public function getTabs(): array
    {
        $counts = Lead::query()
            ->whereNull('tenant_id')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tabs = [
            'all' => Tab::make(__('ui.crm_lead_all_tab'))
                ->badge((int) $counts->sum()),
        ];

        foreach (Lead::statusOptions() as $key => $label) {
            $tabs[$key] = Tab::make($label)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $key))
                ->badge((int) ($counts[$key] ?? 0))
                ->badgeColor(Lead::statusColor($key));
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('import_excel')
                ->label(__('ui.crm_lead_import_excel_btn'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading(__('ui.crm_lead_import_excel_title'))
                ->modalDescription(__('ui.crm_lead_import_excel_desc'))
                ->modalSubmitActionLabel(__('ui.crm_lead_import_submit_btn'))
                ->form([
                    Forms\Components\FileUpload::make('file')
                        ->label(__('ui.crm_lead_import_file_label'))
                        ->helperText(__('ui.crm_lead_import_file_helper'))
                        ->disk('local')
                        ->directory('temp-lead-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'text/csv',
                            'text/plain',
                            'application/csv',
                            'application/vnd.ms-excel',
                        ])
                        ->maxSize(5120)
                        ->required(),
                    Forms\Components\Select::make('default_source')
                        ->label(__('ui.crm_lead_import_default_source'))
                        ->options(Lead::sourceOptions())
                        ->default(Lead::SOURCE_FACEBOOK)
                        ->required()
                        ->native(false),
                    Forms\Components\TextInput::make('default_source_detail')
                        ->label(__('ui.crm_lead_source_detail'))
                        ->placeholder(__('ui.crm_lead_source_detail_placeholder'))
                        ->maxLength(255),
                    Forms\Components\Toggle::make('skip_duplicates')
                        ->label(__('ui.crm_lead_import_skip_duplicates'))
                        ->default(true),
                ])
                ->extraModalFooterActions([
                    Actions\Action::make('download_sample_excel')
                        ->label(__('ui.crm_lead_download_sample_btn'))
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('gray')
                        ->action(function () {
                            $locale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';
                            $csv = app(LeadsSpreadsheetImportService::class)->buildSampleCsv(isAdmin: true, locale: $locale);

                            return response()->streamDownload(function () use ($csv): void {
                                echo $csv;
                            }, 'leads-sample-template.csv', [
                                'Content-Type' => 'text/csv; charset=UTF-8',
                            ]);
                        }),
                ])
                ->action(function (array $data): void {
                    $relativePath = (string) ($data['file'] ?? '');
                    if ($relativePath === '' || ! Storage::disk('local')->exists($relativePath)) {
                        Notification::make()
                            ->danger()
                            ->title(__('ui.crm_lead_import_failed'))
                            ->send();

                        return;
                    }

                    $fullPath = Storage::disk('local')->path($relativePath);

                    try {
                        $result = app(LeadsSpreadsheetImportService::class)->import(
                            filePath: $fullPath,
                            tenantId: null,
                            defaultSource: (string) ($data['default_source'] ?? Lead::SOURCE_MANUAL),
                            defaultSourceDetail: filled($data['default_source_detail'] ?? null) ? trim((string) $data['default_source_detail']) : null,
                            skipDuplicates: (bool) ($data['skip_duplicates'] ?? true),
                        );

                        Notification::make()
                            ->title(__('ui.crm_lead_import_success_title', ['count' => $result['imported']]))
                            ->body(__('ui.crm_lead_import_success_body', [
                                'duplicates' => $result['skipped_duplicates'],
                                'invalid' => $result['skipped_invalid'],
                            ]))
                            ->color($result['imported'] > 0 ? 'success' : 'warning')
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($relativePath);
                    }
                }),
            Actions\Action::make('webhook_setup')
                ->label(__('ui.crm_lead_webhook_btn'))
                ->icon('heroicon-o-link')
                ->color('info')
                ->modalHeading(__('ui.crm_lead_webhook_modal_title'))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('ui.close'))
                ->modalContent(function () {
                    $token = Lead::getOrCreateAdminWebhookToken();
                    $webhookUrl = route('webhooks.leads.ingest', ['token' => $token]);
                    $sampleJson = json_encode([
                        'name' => 'אבי לוי',
                        'agency_name' => 'סקיי ליין תיירות',
                        'phone' => '050-1234567',
                        'email' => 'avi@skyline-travel.co.il',
                        'source' => 'facebook',
                        'source_detail' => 'קמפיין לידים לסוכנויות',
                        'notes' => 'מעוניין בהדגמה על חבילת Pro ל-3 עובדים',
                    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

                    return view('filament.components.leads-webhook-modal', [
                        'webhookUrl' => $webhookUrl,
                        'sampleJson' => $sampleJson,
                    ]);
                })
                ->extraModalFooterActions([
                    Actions\Action::make('send_test_lead')
                        ->label(__('ui.crm_lead_webhook_test_btn'))
                        ->icon('heroicon-o-beaker')
                        ->color('success')
                        ->action(function (): void {
                            Lead::create([
                                'tenant_id' => null,
                                'name' => 'ליד סוכנות בדיקה',
                                'agency_name' => 'דמו טורס',
                                'phone' => '050-0000000',
                                'email' => 'demo-agency@example.com',
                                'status' => Lead::STATUS_NEW,
                                'source' => Lead::SOURCE_FACEBOOK,
                                'source_detail' => 'Webhook Test',
                                'notes' => 'ליד בדיקה שנוצר מהגדרות ה-Webhook של האדמין.',
                            ]);

                            Notification::make()
                                ->success()
                                ->title(__('ui.crm_lead_webhook_test_success'))
                                ->send();
                        }),
                    Actions\Action::make('rotate_webhook_token')
                        ->label(__('ui.crm_lead_webhook_rotate_btn'))
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(function (): void {
                            Lead::rotateAdminWebhookToken();

                            Notification::make()
                                ->success()
                                ->title(__('ui.crm_lead_webhook_rotated'))
                                ->send();
                        }),
                ]),
            Actions\CreateAction::make(),
        ];
    }
}
