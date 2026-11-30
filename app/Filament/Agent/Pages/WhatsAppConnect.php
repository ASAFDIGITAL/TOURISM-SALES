<?php

namespace App\Filament\Agent\Pages;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Services\EvolutionWhatsAppService;
use App\Services\SupportTicketService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class WhatsAppConnect extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-oval-left-ellipsis';

    protected static ?int $navigationSort = 28;

    protected static string $view = 'filament.agent.pages.whatsapp-connect';

    public ?string $qrBase64 = null;

    public bool $isScanning = false;

    public ?string $errorMessage = null;

    public string $testPhone = '';

    public static function getNavigationLabel(): string
    {
        return __('ui.wa_connect_nav');
    }

    public function getTitle(): string
    {
        return __('ui.wa_connect_title');
    }

    public function getSubheading(): ?string
    {
        return __('ui.wa_connect_subtitle');
    }

    public function mount(): void
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $this->testPhone = (string) ($user?->phone ?: ($tenant?->phone ?? ''));

        if ($tenant && $tenant->hasWhatsAppAutomationEnabled() && filled($tenant->whatsapp_instance_name)) {
            app(EvolutionWhatsAppService::class)->refreshStatus($tenant);
        }
    }

    public function getTenant(): ?Tenant
    {
        return Auth::user()?->getActiveTenant()?->fresh(['plan']);
    }

    public function startConnect(): void
    {
        $tenant = $this->getTenant();
        if (! $tenant || ! $tenant->hasWhatsAppAutomationEnabled()) {
            Notification::make()
                ->warning()
                ->title(__('ui.wa_not_enabled_for_plan'))
                ->send();

            return;
        }

        $this->errorMessage = null;
        $service = app(EvolutionWhatsAppService::class);
        $result = $service->connectInstance($tenant);

        if (! $result['success']) {
            $this->isScanning = false;
            $this->qrBase64 = null;
            $this->errorMessage = __('ui.wa_connect_failed');

            Notification::make()
                ->danger()
                ->title(__('ui.wa_connect_failed'))
                ->send();

            return;
        }

        if ($result['state'] === 'open') {
            $this->isScanning = false;
            $this->qrBase64 = null;

            Notification::make()
                ->success()
                ->title(__('ui.wa_connected_success'))
                ->send();

            return;
        }

        $this->qrBase64 = $result['qr_base64'];
        $this->isScanning = true;
    }

    public function pollConnectionStatus(): void
    {
        $tenant = $this->getTenant();
        if (! $tenant || ! $this->isScanning) {
            return;
        }

        $result = app(EvolutionWhatsAppService::class)->refreshStatus($tenant);
        if ($result['state'] === 'open') {
            $this->isScanning = false;
            $this->qrBase64 = null;

            Notification::make()
                ->success()
                ->title(__('ui.wa_connected_success'))
                ->send();
        }
    }

    public function refreshConnection(): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        app(EvolutionWhatsAppService::class)->refreshStatus($tenant);
    }

    public function disconnect(): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        app(EvolutionWhatsAppService::class)->disconnectInstance($tenant);
        $this->qrBase64 = null;
        $this->isScanning = false;
        $this->errorMessage = null;

        Notification::make()
            ->success()
            ->title(__('ui.wa_disconnected_success'))
            ->send();
    }

    public function sendTestMessage(): void
    {
        $tenant = $this->getTenant();
        if (! $tenant || ! $tenant->isWhatsAppConnected()) {
            Notification::make()
                ->warning()
                ->title(__('ui.wa_connect_first_error'))
                ->send();

            return;
        }

        $phone = trim($this->testPhone);
        if ($phone === '') {
            Notification::make()
                ->danger()
                ->title(__('ui.wa_enter_phone_error'))
                ->send();

            return;
        }

        $body = __('ui.wa_test_message_body', ['agency' => $tenant->name]);
        $result = app(EvolutionWhatsAppService::class)->sendText($tenant, $phone, $body);

        if ($result['success']) {
            Notification::make()
                ->success()
                ->title(__('ui.wa_test_sent_success'))
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title(__('ui.wa_test_sent_failed'))
                ->send();
        }
    }

    public function requestUpgrade(): void
    {
        $this->redirect(BillingAndInvoices::getUrl());
    }

    public function requestExtraWhatsAppQuotaTicket(): void
    {
        $user = Auth::user();
        $tenant = $this->getTenant();
        if (! $user || ! $tenant) {
            return;
        }

        app(SupportTicketService::class)->createTicket(
            tenant: $tenant,
            creator: $user,
            subject: __('ui.wa_extra_quota_ticket_subject'),
            body: __('ui.wa_extra_quota_ticket_body', ['agency' => $tenant->name]),
            category: SupportTicket::CATEGORY_BILLING,
            priority: SupportTicket::PRIORITY_NORMAL,
            senderType: SupportMessage::SENDER_AGENT,
        );

        Notification::make()
            ->success()
            ->title(__('ui.wa_extra_quota_ticket_created'))
            ->send();
    }
}
