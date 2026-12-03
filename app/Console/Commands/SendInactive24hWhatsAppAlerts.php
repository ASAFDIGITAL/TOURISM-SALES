<?php

namespace App\Console\Commands;

use App\Services\AdminTenantAutomationService;
use Illuminate\Console\Command;

class SendInactive24hWhatsAppAlerts extends Command
{
    protected $signature = 'app:send-inactive-24h-whatsapp';

    protected $description = 'Send automated WhatsApp follow-up messages to newly registered agencies inactive for 24 hours.';

    public function handle(AdminTenantAutomationService $automation): int
    {
        $summary = $automation->processInactive24hFollowUps();

        $this->info("Checked: {$summary['checked']} | Sent: {$summary['sent']} | Failed: {$summary['failed']}");

        return self::SUCCESS;
    }
}
