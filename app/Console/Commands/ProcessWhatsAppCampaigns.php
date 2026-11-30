<?php

namespace App\Console\Commands;

use App\Models\WhatsAppCampaign;
use App\Services\WhatsAppCampaignService;
use Illuminate\Console\Command;

class ProcessWhatsAppCampaigns extends Command
{
    protected $signature = 'app:process-whatsapp-campaigns {--batch=3 : Max messages per campaign per run}';

    protected $description = 'Dispatch pending WhatsApp campaign messages in safe, rate-limited batches';

    public function handle(WhatsAppCampaignService $service): int
    {
        $batch = max(1, min(10, (int) $this->option('batch')));

        $campaigns = WhatsAppCampaign::withoutGlobalScopes()
            ->with('tenant')
            ->where('status', WhatsAppCampaign::STATUS_SENDING)
            ->orderBy('started_at')
            ->get();

        if ($campaigns->isEmpty()) {
            return self::SUCCESS;
        }

        foreach ($campaigns as $campaign) {
            $result = $service->dispatchBatch($campaign, batchSize: $batch, sleepBetween: true);
            $this->line("Campaign #{$campaign->id} ({$campaign->name}): sent={$result['sent']} failed={$result['failed']} remaining={$result['remaining']}");
        }

        return self::SUCCESS;
    }
}
