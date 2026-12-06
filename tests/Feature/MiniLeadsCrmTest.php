<?php

namespace Tests\Feature;

use App\Filament\Agent\Resources\LeadResource\Pages\ListLeads as AgentListLeads;
use App\Filament\Resources\LeadResource\Pages\ListLeads as AdminListLeads;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MiniLeadsCrmTest extends TestCase
{
    use RefreshDatabase;

    public function test_agency_webhook_ingests_leads_enforces_tenant_isolation_and_converts_to_customer_and_trip(): void
    {
        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $tenantA = Tenant::create([
            'name' => 'Alpha Travel',
            'email' => 'alpha@travel.test',
            'phone' => '050-1112233',
            'status' => 'active',
            'plan_id' => $pro->id,
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $tenantB = Tenant::create([
            'name' => 'Beta Travel',
            'email' => 'beta@travel.test',
            'phone' => '050-4445566',
            'status' => 'active',
            'plan_id' => $pro->id,
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $ownerA = User::create([
            'name' => 'Avi Alpha',
            'email' => 'avi@alpha.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenantA->id,
            'language' => 'he',
        ]);

        $ownerB = User::create([
            'name' => 'Ben Beta',
            'email' => 'ben@beta.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenantB->id,
            'language' => 'he',
        ]);

        // Invalid token is rejected
        $this->postJson('/webhooks/leads/invalid-token-xyz', [
            'name' => 'Test',
            'phone' => '0501234567',
        ])->assertUnauthorized();

        // Valid Agency Webhook accepts Make/Zapier/Facebook JSON payload
        $tokenA = $tenantA->getOrCreateLeadsWebhookToken();
        $this->postJson("/webhooks/leads/{$tokenA}", [
            'full_name' => 'יעל מזרחי',
            'mobile' => '052-9998877',
            'email' => 'yael@client.test',
            'utm_source' => 'Facebook Ads',
            'utm_campaign' => 'קמפיין דובאי 2026',
            'destination' => 'דובאי',
            'budget' => '9,500',
            'passengers' => 4,
            'message' => 'רוצה חבילה ל-5 לילות במלון 5 כוכבים',
        ])->assertCreated()->assertJson([
            'ok' => true,
            'scope' => 'agency',
            'status' => Lead::STATUS_NEW,
            'source' => Lead::SOURCE_FACEBOOK,
        ]);

        $lead = Lead::where('tenant_id', $tenantA->id)->firstOrFail();
        $this->assertSame('יעל מזרחי', $lead->name);
        $this->assertSame('052-9998877', $lead->phone);
        $this->assertSame(Lead::SOURCE_FACEBOOK, $lead->source);
        $this->assertSame('קמפיין דובאי 2026', $lead->source_detail);
        $this->assertSame('דובאי', $lead->destination);
        $this->assertSame(9500.0, (float) $lead->budget);
        $this->assertSame(4, $lead->passengers_count);
        $this->assertSame(1, $ownerA->notifications()->count());

        // Agency A sees the lead; Agency B does NOT see Agency A's lead
        $this->actingAs($ownerA)->get('/agent/leads')->assertOk()->assertSee('יעל מזרחי');
        $this->flushSession();
        $this->actingAs($ownerB)->get('/agent/leads')->assertOk()->assertDontSee('יעל מזרחי');
        $this->flushSession();

        // Convert lead to Customer + Quote Trip directly from Agent Mini CRM
        Filament::setCurrentPanel(Filament::getPanel('agent'));
        Livewire::actingAs($ownerA)
            ->test(AgentListLeads::class)
            ->callTableAction('convert_to_customer', $lead, data: [
                'create_quote_trip' => true,
            ]);

        $lead->refresh();
        $this->assertSame(Lead::STATUS_WON, $lead->status);
        $this->assertNotNull($lead->converted_customer_id);
        $this->assertNotNull($lead->converted_at);

        $customer = Customer::withoutGlobalScopes()->find($lead->converted_customer_id);
        $this->assertNotNull($customer);
        $this->assertSame('יעל מזרחי', $customer->name);
        $this->assertSame('052-9998877', $customer->phone);

        $trip = Trip::withoutGlobalScopes()->where('customer_id', $customer->id)->first();
        $this->assertNotNull($trip);
        $this->assertSame(Trip::STATUS_QUOTE, $trip->status);
        $this->assertSame('דובאי', $trip->destination);
        $this->assertSame(9500.0, (float) $trip->total_amount);
    }

    public function test_admin_webhook_ingests_agency_leads_pings_owner_and_converts_to_agency(): void
    {
        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        config()->set('services.evolution.url', 'https://wa.asafdigital.com');
        config()->set('services.evolution.api_key', 'test-key');
        SystemSetting::setValue('admin_whatsapp_instance', 'admin_main_1');
        SystemSetting::setValue('admin_whatsapp_status', 'connected');
        SystemSetting::setValue('admin_auto_notify_owner_signup_enabled', '1');
        SystemSetting::setValue('admin_owner_alert_phone', '0502311554');

        $sentWa = [];
        Http::fake([
            'https://wa.asafdigital.com/message/sendText/admin_main_1' => function ($req) use (&$sentWa) {
                $sentWa[] = $req->data();

                return Http::response(['key' => ['id' => 'wa-' . count($sentWa)]], 201);
            },
        ]);

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@leads.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'language' => 'he',
        ]);

        // Elementor-style nested fields payload to Admin Webhook
        $adminToken = Lead::getOrCreateAdminWebhookToken();
        $this->postJson("/webhooks/leads/{$adminToken}", [
            'fields' => [
                'name' => ['value' => 'עומר חדד', 'title' => 'שם'],
                'agency_name' => ['value' => 'הורייזון טורס', 'title' => 'שם סוכנות'],
                'phone' => ['value' => '054-3216549', 'title' => 'טלפון'],
                'email' => ['value' => 'omer@horizon.test', 'title' => 'אימייל'],
                'source' => ['value' => 'Instagram', 'title' => 'מקור'],
                'notes' => ['value' => 'רוצה דמו למערכת ל-4 עובדים', 'title' => 'הערות'],
            ],
        ])->assertCreated()->assertJson([
            'ok' => true,
            'scope' => 'admin',
            'status' => Lead::STATUS_NEW,
            'source' => Lead::SOURCE_INSTAGRAM,
        ]);

        $lead = Lead::whereNull('tenant_id')->firstOrFail();
        $this->assertSame('עומר חדד', $lead->name);
        $this->assertSame('הורייזון טורס', $lead->agency_name);
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertCount(1, $sentWa);
        $this->assertSame('972502311554', $sentWa[0]['number']);
        $this->assertStringContainsString('הורייזון טורס', $sentWa[0]['text']);

        // Admin panel lists the lead and converts it into a real Tenant + Owner User + Welcome WA
        $this->actingAs($admin)->get('/admin/leads')->assertOk()->assertSee('הורייזון טורס');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)
            ->test(AdminListLeads::class)
            ->callTableAction('convert_to_agency', $lead, data: [
                'agency_name' => 'הורייזון טורס',
                'plan_id' => $pro->id,
                'language' => 'he',
                'currency' => 'ILS',
                'send_welcome_wa' => true,
            ]);

        $lead->refresh();
        $this->assertSame(Lead::STATUS_WON, $lead->status);
        $this->assertNotNull($lead->converted_tenant_id);

        $tenant = Tenant::find($lead->converted_tenant_id);
        $this->assertNotNull($tenant);
        $this->assertSame('הורייזון טורס', $tenant->name);
        $this->assertSame('עומר חדד', $tenant->owner_name);
        $this->assertSame('054-3216549', $tenant->phone);
        $this->assertNotNull($tenant->welcome_whatsapp_sent_at);

        $owner = User::where('email', 'omer@horizon.test')->first();
        $this->assertNotNull($owner);
        $this->assertSame($tenant->id, $owner->tenant_id);
        $this->assertTrue($owner->isAgencyOwner());
    }

    public function test_admin_create_lead_accepts_whatsapp_pasted_and_arabic_digit_phone_numbers(): void
    {
        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin-phone-lead@crm.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'language' => 'ar',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Phone copied from WhatsApp with invisible BiDi markers (\u{202A} ... \u{202C}) & non-breaking space
        Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\LeadResource\Pages\CreateLead::class)
            ->fillForm([
                'name' => 'أحمد خليل',
                'agency_name' => 'الرحلات الذهبية',
                'phone' => "\u{202A}+972\u{00A0}50-123-4567\u{202C}",
                'source' => Lead::SOURCE_FACEBOOK,
                'status' => Lead::STATUS_NEW,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        // Phone typed with Arabic-Indic digits (٠٥٢-٩٨٧٦٥٤٣)
        Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\LeadResource\Pages\CreateLead::class)
            ->fillForm([
                'name' => 'سامي منصور',
                'phone' => '٠٥٢-٩٨٧٦٥٤٣',
                'source' => Lead::SOURCE_WHATSAPP,
                'status' => Lead::STATUS_NEW,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $leads = Lead::whereNull('tenant_id')->orderBy('id')->get();
        $this->assertCount(2, $leads);
        $this->assertSame('+972 50-123-4567', $leads[0]->phone);
        $this->assertSame('052-9876543', $leads[1]->phone);
    }

    public function test_admin_can_send_ready_whatsapp_templates_single_and_bulk_to_leads(): void
    {
        config()->set('services.evolution.url', 'https://wa.test.local');
        config()->set('services.evolution.key', 'test-key');

        SystemSetting::setValue('admin_whatsapp_instance', 'ts_admin_main');
        SystemSetting::setValue('admin_whatsapp_status', 'connected');

        $sentMessages = [];
        Http::fake([
            'wa.test.local/message/sendText/*' => function ($req) use (&$sentMessages) {
                $sentMessages[] = $req->data();

                return Http::response(['key' => ['id' => 'wa-tpl-1']], 201);
            },
        ]);

        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin-tpl@crm.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        $lead1 = Lead::create([
            'name' => 'דניאל לוי',
            'agency_name' => 'סקיי ליין תיירות',
            'phone' => '050-1234567',
            'source' => Lead::SOURCE_FACEBOOK,
            'status' => Lead::STATUS_NEW,
        ]);

        $lead2 = Lead::create([
            'name' => 'أحمد سعيد',
            'agency_name' => 'سفريات النجوم',
            'phone' => '052-7654321',
            'source' => Lead::SOURCE_INSTAGRAM,
            'status' => Lead::STATUS_NEW,
        ]);

        $templates = app(\App\Services\LeadOutreachTemplatesService::class);
        $heMsg = $templates->render(\App\Services\LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM, $lead1, 'he');
        $arMsg = $templates->render(\App\Services\LeadOutreachTemplatesService::TEMPLATE_FREE_TRIAL, $lead2, 'ar');
        $this->assertStringContainsString('דניאל לוי', $heMsg);
        $this->assertStringContainsString('סקיי ליין תיירות', $heMsg);
        $this->assertStringContainsString('أحمد سعيد', $arMsg);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Single lead template send
        Livewire::actingAs($admin)
            ->test(AdminListLeads::class)
            ->callTableAction('send_whatsapp_template', $lead1, data: [
                'language' => 'he',
                'template' => \App\Services\LeadOutreachTemplatesService::TEMPLATE_NEW_SYSTEM,
                'message' => $heMsg,
                'delivery_mode' => 'direct',
                'mark_contacted' => true,
            ]);

        $lead1->refresh();
        $this->assertSame(Lead::STATUS_CONTACTED, $lead1->status);
        $this->assertCount(1, $sentMessages);
        $this->assertSame('972501234567', $sentMessages[0]['number']);

        // Bulk template send to lead2
        Livewire::actingAs($admin)
            ->test(AdminListLeads::class)
            ->callTableBulkAction('bulk_send_whatsapp_template', [$lead2], data: [
                'language' => 'ar',
                'template' => \App\Services\LeadOutreachTemplatesService::TEMPLATE_FREE_TRIAL,
                'mark_contacted' => true,
            ]);

        $lead2->refresh();
        $this->assertSame(Lead::STATUS_CONTACTED, $lead2->status);
        $this->assertCount(2, $sentMessages);
        $this->assertSame('972527654321', $sentMessages[1]['number']);
        $this->assertStringContainsString('أحمد سعيد', $sentMessages[1]['text']);
    }
}
