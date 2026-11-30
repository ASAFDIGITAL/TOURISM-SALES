<?php

namespace Tests\Feature;

use App\Filament\Pages\MessagingDeliveryReport;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Reminder;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDeliveryReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_filter_and_export_system_delivery_report(): void
    {
        $plan = Plan::create([
            'slug' => 'pro',
            'name_en' => 'Pro',
            'name_he' => 'פרו',
            'name_ar' => 'برو',
            'price_monthly' => 299,
            'monthly_email_limit' => 300,
            'monthly_sms_limit' => 100,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
        ]);

        $tenantA = Tenant::create([
            'name' => 'Alpha Tours',
            'email' => 'alpha@example.com',
            'status' => 'active',
            'plan_id' => $plan->id,
            'extra_sms_quota' => 20,
            'extra_email_quota' => 10,
            'reminders_enabled' => true,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
        ]);

        $tenantB = Tenant::create([
            'name' => 'Beta Travel',
            'email' => 'beta@example.com',
            'status' => 'active',
            'plan_id' => $plan->id,
            'reminders_enabled' => true,
            'allowed_channels' => ['push', 'email', 'whatsapp'],
        ]);

        $customerA = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'name' => 'David Levi',
            'phone' => '0501112233',
            'email' => 'david@example.com',
        ]);

        $tripA = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'customer_id' => $customerA->id,
            'title' => 'Zanzibar Family',
            'destination' => 'Zanzibar',
            'total_amount' => 5000,
            'status' => 'confirmed',
        ]);

        // 2 SMS sent + 1 email sent (opened) + 1 email failed for Tenant A
        Reminder::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'trip_id' => $tripA->id,
            'channel' => 'sms',
            'status' => 'sent',
            'scheduled_at' => now(),
            'sent_at' => now()->subMinutes(10),
            'message' => 'SMS #1 to David',
        ]);
        Reminder::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'trip_id' => $tripA->id,
            'channel' => 'sms',
            'status' => 'sent',
            'scheduled_at' => now(),
            'sent_at' => now()->subMinutes(5),
            'message' => 'SMS #2 to David',
        ]);
        Reminder::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'trip_id' => $tripA->id,
            'channel' => 'email',
            'recipient_email' => 'david@example.com',
            'status' => 'sent',
            'scheduled_at' => now(),
            'sent_at' => now()->subMinutes(3),
            'opened_at' => now()->subMinute(),
            'message' => 'Email summary to David',
        ]);
        Reminder::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'trip_id' => $tripA->id,
            'channel' => 'email',
            'recipient_email' => 'bad@example.com',
            'status' => 'failed',
            'scheduled_at' => now(),
            'error_message' => 'SMTP Auth Failed',
            'message' => 'Failed email',
        ]);

        // 1 WhatsApp sent for Tenant B
        Reminder::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'channel' => 'whatsapp',
            'status' => 'sent',
            'scheduled_at' => now(),
            'sent_at' => now()->subHour(),
            'message' => 'WhatsApp from Beta',
        ]);

        $admin = User::factory()->create([
            'role' => 'super_admin',
            'language' => 'he',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $component = Livewire::actingAs($admin)
            ->test(MessagingDeliveryReport::class)
            ->assertOk()
            ->assertSee('Alpha Tours')
            ->assertSee('Beta Travel')
            ->assertSee('SMS #2 to David')
            ->assertSee('2 / 120')
            ->assertSee('1 / 310');

        // Filter by SMS only
        $component
            ->set('channelFilter', 'sms')
            ->assertSee('SMS #1 to David')
            ->assertDontSee('WhatsApp from Beta');

        // Filter by Tenant B + reset channel
        $component
            ->set('channelFilter', '')
            ->call('filterByTenant', $tenantB->id)
            ->assertSee('WhatsApp from Beta')
            ->assertDontSee('SMS #1 to David');

        // Reset filters and export both CSV reports
        $component
            ->call('clearFilters')
            ->call('downloadSummaryCsv')
            ->assertFileDownloaded();

        $component
            ->call('downloadLogsCsv')
            ->assertFileDownloaded();
    }
}
