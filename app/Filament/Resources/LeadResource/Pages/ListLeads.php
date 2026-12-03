<?php

namespace App\Filament\Resources\LeadResource\Pages;

use App\Filament\Resources\LeadResource;
use App\Models\Lead;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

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
