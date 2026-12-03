<?php

namespace App\Filament\Pages;

use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Services\AdminTenantAutomationService;
use App\Services\EvolutionWhatsAppService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AdminWhatsAppConnect extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-oval-left-ellipsis';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.pages.admin-whatsapp-connect';

    public ?string $qrBase64 = null;

    public bool $isScanning = false;

    public ?string $errorMessage = null;

    public string $testPhone = '';

    public bool $autoWelcomeSignup = true;

    public bool $autoInactive24h = true;

    public bool $autoNotifyOwnerSignup = true;

    public string $ownerAlertPhone = '0502311554';

    public bool $autoPaymentFailed = true;

    public bool $autoQuotaReached = true;

    public bool $autoSubscriptionCancelled = true;

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_wa_nav');
    }

    public function getTitle(): string
    {
        return __('ui.admin_wa_title');
    }

    public function getSubheading(): ?string
    {
        return __('ui.admin_wa_subtitle');
    }

    public function mount(): void
    {
        $this->testPhone = (string) (Auth::user()?->phone ?? '');
        $this->autoWelcomeSignup = SystemSetting::getBool('admin_auto_welcome_signup_enabled', true);
        $this->autoInactive24h = SystemSetting::getBool('admin_auto_inactive_24h_enabled', true);
        $this->autoNotifyOwnerSignup = SystemSetting::getBool('admin_auto_notify_owner_signup_enabled', true);
        $this->ownerAlertPhone = (string) SystemSetting::getValue('admin_owner_alert_phone', '0502311554');
        $this->autoPaymentFailed = SystemSetting::getBool('admin_auto_payment_failed_enabled', true);
        $this->autoQuotaReached = SystemSetting::getBool('admin_auto_quota_reached_enabled', true);
        $this->autoSubscriptionCancelled = SystemSetting::getBool('admin_auto_subscription_cancelled_enabled', true);

        if (SystemSetting::getValue('admin_whatsapp_instance')) {
            app(EvolutionWhatsAppService::class)->refreshAdminStatus();
        }
    }

    public function startConnect(): void
    {
        $this->errorMessage = null;
        $result = app(EvolutionWhatsAppService::class)->connectAdminInstance();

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
        if (! $this->isScanning) {
            return;
        }

        $result = app(EvolutionWhatsAppService::class)->refreshAdminStatus();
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
        app(EvolutionWhatsAppService::class)->refreshAdminStatus();
    }

    public function disconnect(): void
    {
        app(EvolutionWhatsAppService::class)->disconnectAdminInstance();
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
        $phone = trim($this->testPhone);
        if ($phone === '') {
            Notification::make()
                ->danger()
                ->title(__('ui.wa_enter_phone_error'))
                ->send();

            return;
        }

        $res = app(EvolutionWhatsAppService::class)->sendAdminText(
            $phone,
            __('ui.wa_test_message_body', ['agency' => 'TOURISM-SALES Admin']),
        );

        if ($res['success']) {
            Notification::make()
                ->success()
                ->title(__('ui.wa_test_sent_success'))
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title($res['error'] ?: __('ui.wa_test_sent_failed'))
                ->send();
        }
    }

    public function saveAutomationSettings(): void
    {
        SystemSetting::setValue('admin_auto_welcome_signup_enabled', $this->autoWelcomeSignup ? '1' : '0');
        SystemSetting::setValue('admin_auto_inactive_24h_enabled', $this->autoInactive24h ? '1' : '0');
        SystemSetting::setValue('admin_auto_notify_owner_signup_enabled', $this->autoNotifyOwnerSignup ? '1' : '0');
        SystemSetting::setValue('admin_owner_alert_phone', trim($this->ownerAlertPhone) !== '' ? trim($this->ownerAlertPhone) : '0502311554');
        SystemSetting::setValue('admin_auto_payment_failed_enabled', $this->autoPaymentFailed ? '1' : '0');
        SystemSetting::setValue('admin_auto_quota_reached_enabled', $this->autoQuotaReached ? '1' : '0');
        SystemSetting::setValue('admin_auto_subscription_cancelled_enabled', $this->autoSubscriptionCancelled ? '1' : '0');

        Notification::make()
            ->success()
            ->title(__('ui.settings_saved'))
            ->send();
    }

    /**
     * Agencies that have not yet received the welcome WhatsApp message.
     *
     * @return Collection<int, Tenant>
     */
    public function getPendingWelcomeTenants(): Collection
    {
        $automation = app(AdminTenantAutomationService::class);

        return Tenant::query()
            ->whereNull('welcome_whatsapp_sent_at')
            ->latest('id')
            ->limit(40)
            ->get()
            ->filter(fn (Tenant $t): bool => $automation->resolveAgencyPhone($t) !== null)
            ->values();
    }

    public function sendWelcomeToTenant(int $tenantId): void
    {
        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            return;
        }

        $res = app(AdminTenantAutomationService::class)->sendWelcomeWhatsApp($tenant, forceManual: true);

        if ($res['success'] ?? false) {
            Notification::make()
                ->success()
                ->title(__('ui.send_welcome_wa_success', ['agency' => $tenant->name]))
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title(__('ui.send_welcome_wa_failed', ['error' => $res['error'] ?? '-']))
                ->send();
        }
    }

    public function sendWelcomeToAllPending(): void
    {
        $automation = app(AdminTenantAutomationService::class);
        $pending = $this->getPendingWelcomeTenants();

        $sent = 0;
        $failed = 0;
        foreach ($pending as $tenant) {
            $res = $automation->sendWelcomeWhatsApp($tenant, forceManual: true);
            if ($res['success'] ?? false) {
                $sent++;
            } else {
                $failed++;
            }
        }

        Notification::make()
            ->status($sent > 0 ? 'success' : 'warning')
            ->title(__('ui.welcome_wa_bulk_summary', ['sent' => $sent, 'failed' => $failed]))
            ->send();
    }

    public function isAdminConnected(): bool
    {
        return app(EvolutionWhatsAppService::class)->isAdminConnected();
    }

    public function getAdminPhone(): ?string
    {
        return SystemSetting::getValue('admin_whatsapp_phone');
    }

    public function getAdminConnectedAt(): ?string
    {
        $raw = SystemSetting::getValue('admin_whatsapp_connected_at');

        return $raw ? \Carbon\Carbon::parse($raw)->format('d/m/Y H:i') : null;
    }
}
