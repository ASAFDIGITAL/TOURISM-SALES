<?php

namespace App\Filament\Agent\Resources\LeadResource\Pages;

use App\Filament\Agent\Resources\LeadResource;
use App\Models\Lead;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    public function getTabs(): array
    {
        $tenantId = Auth::user()?->getActiveTenantId() ?: -1;
        $counts = Lead::query()
            ->where('tenant_id', $tenantId)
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
                    $tenant = Auth::user()?->getActiveTenant();
                    $token = $tenant ? $tenant->getOrCreateLeadsWebhookToken() : '';
                    $webhookUrl = $token !== '' ? route('webhooks.leads.ingest', ['token' => $token]) : '';
                    $sampleJson = json_encode([
                        'name' => 'דניאל כהן',
                        'phone' => '050-1234567',
                        'email' => 'daniel@example.com',
                        'source' => 'facebook',
                        'source_detail' => 'קמפיין דובאי 2026',
                        'destination' => 'דובאי',
                        'budget' => 8500,
                        'passengers' => 4,
                        'notes' => 'מעוניין בטיול 5 לילות בחודש הבא',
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
                            $tenant = Auth::user()?->getActiveTenant();
                            if (! $tenant) {
                                return;
                            }
                            Lead::create([
                                'tenant_id' => $tenant->id,
                                'name' => 'ליד בדיקה (Webhook)',
                                'phone' => '050-0000000',
                                'email' => 'test-lead@example.com',
                                'status' => Lead::STATUS_NEW,
                                'source' => Lead::SOURCE_FACEBOOK,
                                'source_detail' => 'Webhook Test',
                                'destination' => 'דובאי',
                                'budget' => 6500,
                                'passengers_count' => 2,
                                'notes' => 'ליד בדיקה שנוצר אוטומטית מהגדרות ה-Webhook.',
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
                            $tenant = Auth::user()?->getActiveTenant();
                            if (! $tenant) {
                                return;
                            }
                            $tenant->rotateLeadsWebhookToken();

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
