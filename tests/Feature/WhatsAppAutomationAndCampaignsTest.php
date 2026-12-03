<?php

namespace Tests\Feature;

use App\Filament\Agent\Pages\WhatsAppConnect;
use App\Filament\Agent\Resources\TripResource\Pages\ListTrips;
use App\Filament\Pages\AdminWhatsAppConnect;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\SubscriptionInvoice;
use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Models\TravelPackage;
use App\Models\Trip;
use App\Models\User;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppCampaignRecipient;
use App\Services\AdminTenantAutomationService;
use App\Services\WhatsAppCampaignService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppAutomationAndCampaignsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.evolution.url', 'https://wa.asafdigital.com');
        config()->set('services.evolution.api_key', 'test-evolution-key');
    }

    private function seedPlans(): array
    {
        $start = Plan::create([
            'slug' => 'basic',
            'name_he' => 'סטארט',
            'name_ar' => 'ستارت',
            'name_en' => 'Start',
            'monthly_price' => 149,
            'monthly_email_limit' => 100,
            'monthly_sms_limit' => 50,
            'monthly_package_limit' => 1,
            'whatsapp_automation_enabled' => false,
            'monthly_whatsapp_campaign_limit' => 0,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
        ]);

        $pro = Plan::create([
            'slug' => 'pro',
            'name_he' => 'פרו',
            'name_ar' => 'برو',
            'name_en' => 'Pro',
            'monthly_price' => 299,
            'monthly_email_limit' => 300,
            'monthly_sms_limit' => 100,
            'monthly_package_limit' => 7,
            'whatsapp_automation_enabled' => true,
            'monthly_whatsapp_campaign_limit' => 500,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
        ]);

        $business = Plan::create([
            'slug' => 'business',
            'name_he' => 'ביזנס',
            'name_ar' => 'بيزنس',
            'name_en' => 'Business',
            'monthly_price' => 549,
            'monthly_email_limit' => 500,
            'monthly_sms_limit' => 180,
            'monthly_package_limit' => null,
            'whatsapp_automation_enabled' => true,
            'monthly_whatsapp_campaign_limit' => 1500,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
        ]);

        return [$start, $pro, $business];
    }

    public function test_plan_entitlements_and_whatsapp_connect_qr_lifecycle(): void
    {
        [$start, $pro, $business] = $this->seedPlans();

        $startTenant = Tenant::create([
            'name' => 'Start Agency',
            'status' => 'active',
            'plan_id' => $start->id,
        ]);
        $startAgent = User::factory()->create([
            'role' => 'agent',
            'tenant_id' => $startTenant->id,
            'language' => 'he',
        ]);

        $this->assertFalse($startTenant->hasWhatsAppAutomationEnabled());
        $this->assertSame(0, $startTenant->getMonthlyWhatsAppCampaignLimit());

        Filament::setCurrentPanel(Filament::getPanel('agent'));

        // Start tenant sees upgrade card on WhatsAppConnect page
        Livewire::actingAs($startAgent)
            ->test(WhatsAppConnect::class)
            ->assertOk()
            ->assertSee(__('ui.wa_upgrade_cta'));

        // Pro tenant gets QR code, polls to connected, sends test message, and disconnects
        $proTenant = Tenant::create([
            'name' => 'Pro Agency',
            'status' => 'active',
            'plan_id' => $pro->id,
            'extra_whatsapp_campaign_quota' => 50,
        ]);
        $proAgent = User::factory()->create([
            'role' => 'agent',
            'tenant_id' => $proTenant->id,
            'phone' => '050-1112233',
            'language' => 'he',
        ]);

        $this->assertTrue($proTenant->hasWhatsAppAutomationEnabled());
        $this->assertSame(550, $proTenant->getMonthlyWhatsAppCampaignLimit());

        Http::fake([
            'https://wa.asafdigital.com/instance/connectionState/*' => Http::sequence()
                ->push(['message' => 'Not found'], 404)
                ->push(['instance' => ['state' => 'open']], 200),
            'https://wa.asafdigital.com/instance/create' => Http::response([
                'qrcode' => ['base64' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='],
            ], 201),
            'https://wa.asafdigital.com/instance/fetchInstances*' => Http::response([
                ['ownerJid' => '972501112233@s.whatsapp.net', 'connectionStatus' => 'open'],
            ], 200),
            'https://wa.asafdigital.com/message/sendText/*' => Http::response(['key' => ['id' => 'msg1']], 201),
            'https://wa.asafdigital.com/instance/logout/*' => Http::response(['status' => 'SUCCESS'], 200),
        ]);

        Livewire::actingAs($proAgent)
            ->test(WhatsAppConnect::class)
            ->assertOk()
            ->call('startConnect')
            ->assertSet('isScanning', true)
            ->call('pollConnectionStatus')
            ->assertSet('isScanning', false)
            ->set('testPhone', '050-1112233')
            ->call('sendTestMessage')
            ->call('disconnect');

        $proTenant->refresh();
        $this->assertSame('disconnected', $proTenant->whatsapp_status);

        // Business plan has 1,500 monthly campaign messages
        $bizTenant = Tenant::create([
            'name' => 'Business Agency',
            'status' => 'active',
            'plan_id' => $business->id,
        ]);
        $this->assertTrue($bizTenant->hasWhatsAppAutomationEnabled());
        $this->assertSame(1500, $bizTenant->getMonthlyWhatsAppCampaignLimit());
    }

    public function test_direct_whatsapp_send_with_pdf_from_trip_action_when_connected(): void
    {
        [, $pro] = $this->seedPlans();

        $tenant = Tenant::create([
            'name' => 'Connected Tours',
            'status' => 'active',
            'plan_id' => $pro->id,
            'reminders_enabled' => true,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
            'whatsapp_instance_name' => 'tenant_connected',
            'whatsapp_status' => 'connected',
            'whatsapp_phone' => '+972501112233',
            'whatsapp_connected_at' => now(),
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Yossi Cohen',
            'phone' => '052-5556677',
            'email' => 'yossi@example.com',
        ]);

        $trip = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'title' => 'Dubai Escape',
            'destination' => 'Dubai',
            'total_amount' => 4500,
            'status' => 'confirmed',
        ]);

        Http::fake([
            'https://wa.asafdigital.com/message/sendText/*' => Http::response(['key' => ['id' => 't1']], 201),
            'https://wa.asafdigital.com/message/sendMedia/*' => Http::response(['key' => ['id' => 'm1']], 201),
        ]);

        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::actingAs($agent)
            ->test(ListTrips::class)
            ->mountTableAction('send_message', $trip)
            ->setTableActionData([
                'channel' => 'whatsapp',
                'attach_itinerary' => true,
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        Http::assertSent(fn($req) => str_contains($req->url(), '/message/sendText/tenant_connected')
            && $req['number'] === '972525556677');
        Http::assertSent(fn($req) => str_contains($req->url(), '/message/sendMedia/tenant_connected')
            && $req['mediatype'] === 'document'
            && $req['mimetype'] === 'application/pdf');

        $this->assertDatabaseHas('reminders', [
            'tenant_id' => $tenant->id,
            'trip_id' => $trip->id,
            'channel' => 'whatsapp',
            'status' => 'sent',
        ]);
    }

    public function test_campaign_respects_opt_out_deduplicates_enforces_quota_and_dispatches(): void
    {
        [, $pro] = $this->seedPlans();
        $pro->update(['monthly_whatsapp_campaign_limit' => 2]);

        $tenant = Tenant::create([
            'name' => 'Promo Agency',
            'status' => 'active',
            'plan_id' => $pro->id,
            'whatsapp_instance_name' => 'tenant_promo',
            'whatsapp_status' => 'connected',
            'whatsapp_phone' => '+972501112233',
            'whatsapp_connected_at' => now(),
        ]);

        $c1 = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Dan',
            'phone' => '050-1234567',
            'whatsapp_opt_out' => false,
        ]);
        // Duplicate phone -> should be deduplicated
        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Dan Duplicate',
            'phone' => '+972-50-123-4567',
            'whatsapp_opt_out' => false,
        ]);
        // Opted out -> must be excluded
        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Opted Out',
            'phone' => '052-9998877',
            'whatsapp_opt_out' => true,
        ]);
        $c2 = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sara',
            'phone' => '054-7778899',
            'whatsapp_opt_out' => false,
        ]);

        $pkg = TravelPackage::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Summer Santorini',
            'destination' => 'Santorini',
            'price_per_person' => 2490,
            'currency' => 'ILS',
            'language' => 'ar',
            'is_active' => true,
        ]);

        $service = app(WhatsAppCampaignService::class);
        $promoHe = $service->buildPackagePromoMessage($pkg, 'he');
        $promoAr = $service->buildPackagePromoMessage($pkg, 'ar');
        $promoEn = $service->buildPackagePromoMessage($pkg, 'en');
        $this->assertStringContainsString('שלום {name}', $promoHe);
        $this->assertStringContainsString('مرحباً {name}', $promoAr);
        $this->assertStringContainsString('Hello {name}', $promoEn);
        $this->assertStringContainsString('Summer Santorini', $promoHe);

        $campaign = WhatsAppCampaign::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'travel_package_id' => $pkg->id,
            'name' => 'Santorini Promo',
            'message' => 'שלום {name}, חבילה מיוחדת לסנטוריני!',
            'audience_type' => WhatsAppCampaign::AUDIENCE_ALL,
            'status' => WhatsAppCampaign::STATUS_DRAFT,
        ]);

        Http::fake([
            'https://wa.asafdigital.com/message/sendText/*' => Http::response(['key' => ['id' => 'c1']], 201),
        ]);

        $launch = $service->launchCampaign($campaign);
        $this->assertTrue($launch['ok']);
        $this->assertSame(2, $launch['count']); // Only Dan & Sara (duplicate + opt-out excluded)

        $batch = $service->dispatchBatch($campaign, batchSize: 5, sleepBetween: false);
        $this->assertSame(2, $batch['sent']);
        $this->assertSame(0, $batch['remaining']);

        $campaign->refresh();
        $this->assertSame(WhatsAppCampaign::STATUS_COMPLETED, $campaign->status);
        $this->assertSame(2, $campaign->sent_count);
        $this->assertSame(2, $tenant->getMonthlyWhatsAppCampaignSentCount());
        $this->assertSame(0, $tenant->getRemainingMonthlyWhatsAppCampaigns());

        // Personalized message verified
        $this->assertDatabaseHas('whatsapp_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'customer_id' => $c1->id,
            'rendered_message' => 'שלום Dan, חבילה מיוחדת לסנטוריני!',
            'status' => WhatsAppCampaignRecipient::STATUS_SENT,
        ]);

        // Second campaign blocked because monthly quota (2/2) is now exhausted
        $campaign2 = WhatsAppCampaign::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Second Promo',
            'message' => 'Hello {name}',
            'audience_type' => WhatsAppCampaign::AUDIENCE_ALL,
            'status' => WhatsAppCampaign::STATUS_DRAFT,
        ]);
        $launch2 = $service->launchCampaign($campaign2);
        $this->assertFalse($launch2['ok']);

        // Verify short links on duplicated Trip/Quote (8 chars) and TravelPackage (7 chars)
        $trip = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $c1->id,
            'title' => 'Quote Athens',
            'destination' => 'Athens',
            'total_amount' => 3000,
            'status' => Trip::STATUS_QUOTE,
        ]);
        $dupTrip = \App\Filament\Agent\Resources\TripResource::duplicateRecord($trip);
        $this->assertSame(8, strlen($dupTrip->public_token));
        $this->assertNotSame($trip->public_token, $dupTrip->public_token);
        $this->assertSame(Trip::STATUS_QUOTE, $dupTrip->status);

        $pkgWithCount = TravelPackage::withoutGlobalScopes()->withCount('leads')->findOrFail($pkg->id);
        $dupPkg = \App\Filament\Agent\Resources\TravelPackageResource::duplicateRecord($pkgWithCount);
        $this->assertNotNull($dupPkg);
        $this->assertSame(7, strlen($dupPkg->public_token));
        $this->assertNotSame($pkg->public_token, $dupPkg->public_token);
    }

    public function test_admin_whatsapp_connect_automations_and_landing_showcase(): void
    {
        Mail::fake();
        [, $pro, $business] = $this->seedPlans();

        $admin = User::factory()->create([
            'role' => 'super_admin',
            'phone' => '050-2311554',
            'language' => 'he',
        ]);

        Http::fake([
            'https://wa.asafdigital.com/instance/connectionState/*' => Http::sequence()
                ->push(['message' => 'Not found'], 404)
                ->push(['instance' => ['state' => 'open']], 200),
            'https://wa.asafdigital.com/instance/create' => Http::response([
                'qrcode' => ['base64' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='],
            ], 201),
            'https://wa.asafdigital.com/instance/fetchInstances*' => Http::response([
                ['ownerJid' => '972502311554@s.whatsapp.net', 'connectionStatus' => 'open'],
            ], 200),
            'https://wa.asafdigital.com/message/sendText/*' => Http::response(['key' => ['id' => 'adm1']], 201),
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($admin)
            ->test(AdminWhatsAppConnect::class)
            ->assertOk()
            ->call('startConnect')
            ->assertSet('isScanning', true)
            ->call('pollConnectionStatus')
            ->assertSet('isScanning', false)
            ->call('saveAutomationSettings');

        $this->assertSame('connected', SystemSetting::getValue('admin_whatsapp_status'));

        // Trigger automated payment failure & quota reached alerts -> sends Admin WhatsApp + Email
        $tenant = Tenant::create([
            'name' => 'Test Agency',
            'email' => 'owner@agency.com',
            'phone' => '052-8887766',
            'status' => 'active',
            'plan_id' => $pro->id,
            'language' => 'he',
        ]);
        User::factory()->create([
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
            'email' => 'owner@agency.com',
            'phone' => '052-8887766',
            'language' => 'he',
        ]);

        $invoice = SubscriptionInvoice::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $pro->id,
            'billing_cycle' => 'monthly',
            'subtotal_amount' => 299,
            'vat_amount' => 53.82,
            'total_amount' => 352.82,
            'currency' => 'ILS',
            'status' => 'failed',
        ]);

        $auto = app(AdminTenantAutomationService::class);
        $auto->notifyPaymentFailed($tenant, $invoice);
        $auto->notifyQuotaReached($tenant, 'whatsapp_campaigns', 500, 500);

        Http::assertSent(fn($req) => str_contains($req->url(), '/message/sendText/admin_master')
            && $req['number'] === '972528887766');
        Mail::assertSent(\App\Mail\TrialOnboardingMail::class, 2);

        // Landing page renders animated WhatsApp showcase + 500 / 1,500 / 50 ₪ add-on pricing
        $this->get('/')
            ->assertOk()
            ->assertSee('waFlowSteps')
            ->assertSee('1,500')
            ->assertSee('500');
    }

    public function test_automated_reminder_rule_dispatches_via_connected_whatsapp(): void
    {
        [, $pro] = $this->seedPlans();

        $tenant = Tenant::create([
            'name' => 'AutoWA Agency',
            'status' => 'active',
            'plan_id' => $pro->id,
            'reminders_enabled' => true,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
            'whatsapp_instance_name' => 'tenant_autowa',
            'whatsapp_status' => 'connected',
            'whatsapp_phone' => '+972501112233',
            'whatsapp_connected_at' => now(),
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Noam',
            'phone' => '054-2223344',
        ]);

        $trip = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'title' => 'Rome Weekend',
            'destination' => 'Rome',
            'start_date' => now()->addDays(3)->toDateString(),
            'total_amount' => 4000,
            'status' => Trip::STATUS_CONFIRMED,
        ]);

        $rule = \App\Models\ReminderRule::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => '3 Days Before Flight WA',
            'trigger_type' => \App\Models\ReminderRule::TRIGGER_DAYS_BEFORE_TRIP,
            'days_offset' => 3,
            'recipient_type' => 'customer',
            'channel' => 'whatsapp',
            'template_type' => \App\Services\TripMessageService::TEMPLATE_PRE_TRIP_REMINDER,
            'message_language' => 'he',
            'is_active' => true,
        ]);

        Http::fake([
            'https://wa.asafdigital.com/message/sendText/*' => Http::response(['key' => ['id' => 'r1']], 201),
        ]);

        $triggered = app(\App\Services\ReminderRuleEngine::class)->processAllRules();
        $this->assertSame(1, $triggered);

        Http::assertSent(fn($req) => str_contains($req->url(), '/message/sendText/tenant_autowa')
            && $req['number'] === '972542223344');

        $this->assertDatabaseHas('reminders', [
            'tenant_id' => $tenant->id,
            'trip_id' => $trip->id,
            'channel' => 'whatsapp',
            'status' => 'sent',
        ]);
    }

    public function test_customer_groups_can_be_targeted_in_whatsapp_campaigns(): void
    {
        [, $pro] = $this->seedPlans();

        $tenant = Tenant::create([
            'name' => 'Groups Agency',
            'status' => 'active',
            'plan_id' => $pro->id,
        ]);

        $vip = \App\Models\CustomerGroup::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'VIP',
        ]);
        $families = \App\Models\CustomerGroup::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Families',
        ]);

        $cVip = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Avi',
            'phone' => '050-1111111',
        ]);
        $cFam = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Dana',
            'phone' => '052-2222222',
        ]);
        $cOther = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Other',
            'phone' => '054-3333333',
        ]);

        $vip->customers()->attach($cVip->id);
        $families->customers()->attach($cFam->id);

        $service = app(WhatsAppCampaignService::class);
        $resolved = $service->resolveAudience($tenant, WhatsAppCampaign::AUDIENCE_GROUPS, [
            'group_ids' => [$vip->id],
        ]);

        $this->assertCount(1, $resolved);
        $this->assertSame($cVip->id, $resolved->first()->id);

        $resolvedBoth = $service->resolveAudience($tenant, WhatsAppCampaign::AUDIENCE_GROUPS, [
            'group_ids' => [$vip->id, $families->id],
        ]);
        $this->assertCount(2, $resolvedBoth);
    }

    public function test_agent_can_submit_review_and_approved_review_appears_on_landing(): void
    {
        [, $pro] = $this->seedPlans();

        $tenant = Tenant::create([
            'name' => 'Sunset Travel',
            'status' => 'active',
            'plan_id' => $pro->id,
        ]);
        $agent = User::factory()->create([
            'role' => 'agent',
            'name' => 'Tariq Cohen',
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::actingAs($agent)
            ->test(\App\Filament\Agent\Pages\RateUs::class)
            ->assertOk()
            ->set('rating', 5)
            ->set('authorName', 'Tariq')
            ->set('reviewText', 'מערכת מעולה שחסכה לנו המון זמן כל יום!')
            ->call('submitReview');

        $review = \App\Models\AgencyReview::query()->where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($review);
        $this->assertFalse($review->is_approved);

        // Before approval, review text does not appear publicly
        $this->get('/')
            ->assertOk()
            ->assertDontSee('מערכת מעולה שחסכה לנו המון זמן כל יום!');

        // After Admin approves it, it appears on the landing page carousel
        $review->update(['is_approved' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('מערכת מעולה שחסכה לנו המון זמן כל יום!')
            ->assertSee('hero-tourism-bg.jpg');
    }

    public function test_background_whatsapp_health_check_detects_disconnect_and_alerts_agent(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        [, $pro] = $this->seedPlans();

        $tenant = Tenant::create([
            'name' => 'Health Check Agency',
            'email' => 'health@agency.test',
            'phone' => '050-5551234',
            'status' => 'active',
            'plan_id' => $pro->id,
            'currency' => 'ILS',
            'language' => 'he',
            'whatsapp_instance_name' => 'agency_health_1',
            'whatsapp_status' => 'connected',
            'whatsapp_phone' => '972505551234',
            'whatsapp_connected_at' => now(),
        ]);

        $agent = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'language' => 'he',
        ]);

        // 1. Gateway reports connection closed -> then later open after reconnect
        Http::fake([
            'https://wa.asafdigital.com/instance/connectionState/agency_health_1' => Http::sequence()
                ->push(['instance' => ['state' => 'close']], 200)
                ->push(['instance' => ['state' => 'open']], 200),
        ]);

        $this->actingAs($agent)
            ->getJson(route('agent.whatsapp.health'))
            ->assertOk()
            ->assertJson([
                'checked' => true,
                'status' => 'disconnected',
                'disconnected_alert' => true,
            ]);

        $this->assertSame('disconnected', $tenant->fresh()->whatsapp_status);

        // Agent dashboard renders the background monitor & disconnect warning text
        $this->actingAs($agent)
            ->get('/agent')
            ->assertOk()
            ->assertSee('ts_wa_disconnect_snooze_', false)
            ->assertSee('מספר הוואטסאפ שלך לא מחובר!');

        // 2. Once reconnected on gateway, clearing cache and checking again restores connected status silently
        \App\Services\EvolutionWhatsAppService::clearHealthCache($tenant->id);

        $this->actingAs($agent)
            ->getJson(route('agent.whatsapp.health'))
            ->assertOk()
            ->assertJson([
                'checked' => true,
                'status' => 'connected',
                'disconnected_alert' => false,
            ]);

        $this->assertSame('connected', $tenant->fresh()->whatsapp_status);
    }

    public function test_admin_welcome_whatsapp_sends_in_signup_language_and_supports_manual_send_for_pending(): void
    {
        [, $pro] = $this->seedPlans();

        SystemSetting::setValue('admin_whatsapp_instance', 'admin_main_1');
        SystemSetting::setValue('admin_whatsapp_status', 'connected');
        SystemSetting::setValue('admin_whatsapp_phone', '972502311554');
        SystemSetting::setValue('admin_auto_welcome_signup_enabled', '1');

        $sentPayloads = [];
        Http::fake([
            'https://wa.asafdigital.com/message/sendText/admin_main_1' => function ($request) use (&$sentPayloads) {
                $sentPayloads[] = $request->data();

                return Http::response(['key' => ['id' => 'wa-welcome-' . count($sentPayloads)]], 201);
            },
            'https://wa.asafdigital.com/instance/connectionState/admin_main_1' => Http::response([
                'instance' => ['state' => 'open'],
            ], 200),
            'https://wa.asafdigital.com/instance/fetchInstances*' => Http::response([
                ['ownerJid' => '972502311554@s.whatsapp.net', 'connectionStatus' => 'open'],
            ], 200),
        ]);

        // 1. Arabic agency gets automatic Arabic marketing welcome + demo offer
        $arTenant = Tenant::create([
            'name' => 'وكالة النجوم',
            'owner_name' => 'أحمد',
            'email' => 'ahmad@stars.test',
            'phone' => '050-1112233',
            'status' => 'active',
            'plan_id' => $pro->id,
            'language' => 'ar',
            'currency' => 'ILS',
        ]);

        $automation = app(\App\Services\AdminTenantAutomationService::class);
        $autoRes = $automation->sendWelcomeWhatsApp($arTenant);
        $this->assertTrue($autoRes['success']);
        $this->assertNotNull($arTenant->fresh()->welcome_whatsapp_sent_at);
        $this->assertCount(1, $sentPayloads);
        $this->assertStringContainsString('شكراً لتسجيلك', $sentPayloads[0]['text']);
        $this->assertStringContainsString('جلسة شرح', $sentPayloads[0]['text']);

        // Automatic second call is safely skipped (no duplicate spam)
        $dupRes = $automation->sendWelcomeWhatsApp($arTenant->fresh());
        $this->assertTrue($dupRes['skipped'] ?? false);
        $this->assertCount(1, $sentPayloads);

        // 2. Hebrew agency that registered earlier (before Admin WA connected) shows up in pending list and sends manually
        $hePending = Tenant::create([
            'name' => 'סקיי טורס',
            'owner_name' => 'דני',
            'email' => 'dani@sky.test',
            'phone' => '052-8889900',
            'status' => 'active',
            'plan_id' => $pro->id,
            'language' => 'he',
            'currency' => 'ILS',
            'welcome_whatsapp_sent_at' => null,
        ]);

        $admin = User::factory()->create([
            'role' => 'super_admin',
            'language' => 'he',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs($admin)->get('/admin/tenants')->assertOk();

        Livewire::actingAs($admin)
            ->test(AdminWhatsAppConnect::class)
            ->assertOk()
            ->assertSee('סקיי טורס')
            ->call('sendWelcomeToTenant', $hePending->id);

        $this->assertNotNull($hePending->fresh()->welcome_whatsapp_sent_at);
        $this->assertCount(2, $sentPayloads);
        $this->assertStringContainsString('תודה שנרשמת', $sentPayloads[1]['text']);
        $this->assertStringContainsString('הדרכה', $sentPayloads[1]['text']);
    }

    public function test_owner_receives_whatsapp_on_new_signup_and_inactive_24h_command_follows_up(): void
    {
        [, $pro] = $this->seedPlans();

        SystemSetting::setValue('admin_whatsapp_instance', 'admin_main_1');
        SystemSetting::setValue('admin_whatsapp_status', 'connected');
        SystemSetting::setValue('admin_whatsapp_phone', '972502311554');
        SystemSetting::setValue('admin_auto_notify_owner_signup_enabled', '1');
        SystemSetting::setValue('admin_owner_alert_phone', '0502311554');
        SystemSetting::setValue('admin_auto_inactive_24h_enabled', '1');

        $sent = [];
        Http::fake([
            'https://wa.asafdigital.com/message/sendText/admin_main_1' => function ($request) use (&$sent) {
                $sent[] = $request->data();

                return Http::response(['key' => ['id' => 'wa-alert-' . count($sent)]], 201);
            },
        ]);

        // 1. Owner WhatsApp alert on new agency signup goes to 972502311554
        $newTenant = Tenant::create([
            'name' => 'נופש פלוס',
            'owner_name' => 'אבי כהן',
            'email' => 'avi@nofesh.test',
            'phone' => '054-7778899',
            'status' => 'active',
            'plan_id' => $pro->id,
            'language' => 'he',
            'currency' => 'ILS',
        ]);

        $automation = app(\App\Services\AdminTenantAutomationService::class);
        $ownerRes = $automation->notifyOwnerNewAgencySignup($newTenant, null, 'google');
        $this->assertTrue($ownerRes['success']);
        $this->assertCount(1, $sent);
        $this->assertSame('972502311554', $sent[0]['number']);
        $this->assertStringContainsString('סוכנות חדשה נרשמה', $sent[0]['text']);
        $this->assertStringContainsString('נופש פלוס', $sent[0]['text']);
        $this->assertStringContainsString('054-7778899', $sent[0]['text']);

        // 2. Inactive 24h command:
        //    a) Registered 26h ago, never logged in -> SHOULD receive follow-up in Arabic
        $inactiveTenant = Tenant::create([
            'name' => 'سفريات الشمس',
            'owner_name' => 'سامي',
            'email' => 'sami@sun.test',
            'phone' => '050-3334455',
            'status' => 'active',
            'plan_id' => $pro->id,
            'language' => 'ar',
            'currency' => 'ILS',
        ]);
        \Illuminate\Support\Facades\DB::table('tenants')
            ->where('id', $inactiveTenant->id)
            ->update(['created_at' => now()->subHours(26), 'last_activity_at' => null]);

        //    b) Registered 26h ago, BUT active 2 hours ago -> MUST be skipped
        $activeTenant = Tenant::create([
            'name' => 'אקטיב טורס',
            'owner_name' => 'רותי',
            'email' => 'ruti@active.test',
            'phone' => '050-6667788',
            'status' => 'active',
            'plan_id' => $pro->id,
            'language' => 'he',
            'currency' => 'ILS',
        ]);
        \Illuminate\Support\Facades\DB::table('tenants')
            ->where('id', $activeTenant->id)
            ->update(['created_at' => now()->subHours(26), 'last_activity_at' => now()->subHours(2)]);

        $this->artisan('app:send-inactive-24h-whatsapp')->assertSuccessful();

        $this->assertCount(2, $sent);
        $this->assertSame('972503334455', $sent[1]['number']);
        $this->assertStringContainsString('24 ساعة', $sent[1]['text']);
        $this->assertNotNull($inactiveTenant->fresh()->inactive_24h_whatsapp_sent_at);
        $this->assertNull($activeTenant->fresh()->inactive_24h_whatsapp_sent_at);

        // Running again does not double-send
        $this->artisan('app:send-inactive-24h-whatsapp')->assertSuccessful();
        $this->assertCount(2, $sent);
    }
}
