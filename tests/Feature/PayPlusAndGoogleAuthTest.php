<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PayPlusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPlusAndGoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_payplus_recurring_link_vat_calculation_and_signed_webhook_flow(): void
    {
        config()->set('payplus.env', 'sandbox');
        config()->set('payplus.api_key', 'test-api-key');
        config()->set('payplus.secret_key', 'test-secret-key');
        config()->set('payplus.payment_page_uid', 'page-uid-123');
        config()->set('payplus.vat_rate', 18);

        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin@payplus.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Sun Travel',
            'email' => 'sun@travel.test',
            'phone' => '0501234567',
            'status' => 'active',
            'is_trial' => true,
            'trial_ends_at' => now()->addDays(10),
            'plan_id' => $pro->id,
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'Sun Owner',
            'email' => 'owner@sun.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
        ]);

        // 1. VAT calculation (Pro 299 + 1 extra seat 49 = 348 net; +18% VAT = 410.64)
        $payPlus = app(PayPlusService::class);
        $totals = $payPlus->calculateTotals($pro, 1, 'monthly');
        $this->assertEquals(348.00, $totals['subtotal']);
        $this->assertEquals(62.64, $totals['vat_amount']);
        $this->assertEquals(410.64, $totals['total']);

        // 2. Recurring payment link generation via PayPlus API
        Http::fake([
            'restapidev.payplus.co.il/api/v1.0/PaymentPages/generateLink' => Http::response([
                'results' => ['status' => 'success', 'code' => 0],
                'data' => [
                    'page_request_uid' => 'req-uid-999',
                    'payment_page_link' => 'https://payments.payplus.co.il/checkout/req-uid-999',
                ],
            ], 200),
        ]);

        $result = $payPlus->createRecurringPaymentLink($tenant, $pro, 'monthly', 1);
        $this->assertTrue($result['ok']);
        $this->assertSame('https://payments.payplus.co.il/checkout/req-uid-999', $result['payment_url']);
        $invoice = $result['invoice'];
        $this->assertSame(SubscriptionInvoice::STATUS_PENDING, $invoice->status);

        // 3. Reject unsigned/invalid webhook
        $this->postJson('/webhooks/payplus', ['test' => true], [
            'User-Agent' => 'PayPlus',
            'hash' => 'invalid-signature',
        ])->assertUnauthorized();

        // 4. Process valid HMAC-SHA256 signed PayPlus initial webhook with Invoice+ URL
        $webhookPayload = [
            'transaction' => [
                'uid' => 'tx-initial-001',
                'payment_page_request_uid' => 'req-uid-999',
                'status_code' => '000',
                'amount' => 410.64,
                'currency' => 'ILS',
                'more_info' => (string) $tenant->id,
                'more_info_2' => (string) $pro->id,
                'more_info_3' => 'monthly',
                'more_info_4' => '1',
                'more_info_5' => (string) $invoice->id,
                'recurring_charge_information' => [
                    'recurring_uid' => 'rec-uid-555',
                ],
            ],
            'data' => [
                'customer_uid' => 'cust-uid-777',
                'card_information' => ['four_digits' => '4242'],
            ],
            'invoice' => [
                'number' => 'INV-2026-001',
                'original_doc_url' => 'https://invoices.payplus.co.il/doc/INV-2026-001.pdf',
            ],
        ];

        $raw = json_encode($webhookPayload);
        $sig = base64_encode(hash_hmac('sha256', $raw, 'test-secret-key', true));

        $this->call('POST', '/webhooks/payplus', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_USER_AGENT' => 'PayPlus',
            'HTTP_HASH' => $sig,
        ], $raw)->assertOk();

        $invoice->refresh();
        $tenant->refresh();
        $this->assertSame(SubscriptionInvoice::STATUS_PAID, $invoice->status);
        $this->assertSame('INV-2026-001', $invoice->payplus_invoice_number);
        $this->assertSame('https://invoices.payplus.co.il/doc/INV-2026-001.pdf', $invoice->payplus_invoice_url);
        $this->assertFalse($tenant->is_trial);
        $this->assertTrue($tenant->hasActivePayPlusStandingOrder());
        $this->assertSame('4242', $tenant->payplus_card_last4);
        $this->assertSame(1, $tenant->extra_seats);
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(1, $owner->notifications()->count());

        // 5. Subsequent automatic recurring renewal webhook creates a 2nd paid invoice!
        $renewalPayload = [
            'transaction' => [
                'uid' => 'tx-renewal-002',
                'status_code' => '000',
                'amount' => 410.64,
                'currency' => 'ILS',
                'recurring_charge_information' => [
                    'recurring_uid' => 'rec-uid-555',
                ],
            ],
            'invoice' => [
                'number' => 'INV-2026-002',
                'original_doc_url' => 'https://invoices.payplus.co.il/doc/INV-2026-002.pdf',
            ],
        ];

        $raw2 = json_encode($renewalPayload);
        $sig2 = base64_encode(hash_hmac('sha256', $raw2, 'test-secret-key', true));

        $this->call('POST', '/webhooks/payplus', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_USER_AGENT' => 'PayPlus',
            'HTTP_HASH' => $sig2,
        ], $raw2)->assertOk();

        $this->assertSame(2, SubscriptionInvoice::where('tenant_id', $tenant->id)->where('status', 'paid')->count());

        // 6. Owner can view Billing & Invoices page
        $this->actingAs($owner)
            ->get('/agent/billing-and-invoices')
            ->assertOk()
            ->assertSee('INV-2026-001')
            ->assertSee('INV-2026-002');
    }

    public function test_google_oauth_registers_new_trial_agency_and_logs_in_existing_user(): void
    {
        config()->set('services.google.client_id', 'google-client-id');
        config()->set('services.google.client_secret', 'google-client-secret');

        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin@google.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-google-token'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-12345',
                'email' => 'dana.google@agency.test',
                'name' => 'Dana Google',
            ], 200),
        ]);

        // Redirect puts CSRF state in session
        $redirectResponse = $this->get('/auth/google?plan=business');
        $redirectResponse->assertRedirect();
        $state = session('google_oauth_state');
        $this->assertNotEmpty($state);

        // Callback sends new Google user to profile completion screen (account not created yet)
        $this->get('/auth/google/callback?state=' . $state . '&code=test-code')
            ->assertRedirect(route('auth.google.complete.show'));

        $this->assertNull(User::where('email', 'dana.google@agency.test')->first());

        $this->get(route('auth.google.complete.show'))
            ->assertOk()
            ->assertSee('dana.google@agency.test');

        $this->post(route('auth.google.complete.store'), [
            'owner_name' => 'Dana Google',
            'agency_name' => 'Dana Travel Agency',
            'phone' => '050-1234567',
            'address' => 'תל אביב, הרצל 10',
            'business_id' => '515009988',
            'currency' => 'ILS',
            'accept_terms' => '1',
        ])->assertRedirect('/agent');

        $user = User::where('email', 'dana.google@agency.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('google-sub-12345', $user->google_id);
        $this->assertSame('050-1234567', $user->phone);
        $this->assertTrue($user->isAgencyOwner());
        $this->assertTrue($user->tenant->is_trial);
        $this->assertSame('Dana Travel Agency', $user->tenant->name);
        $this->assertSame('תל אביב, הרצל 10', $user->tenant->address);
        $this->assertSame('515009988', $user->tenant->business_id);
        $this->assertSame('business', $user->tenant->plan->slug);
        $this->assertSame(1, $admin->notifications()->count());

        // Logging in again via Google finds the existing user without duplicating tenant
        auth()->logout();
        $this->get('/auth/google');
        $state2 = session('google_oauth_state');
        $this->get('/auth/google/callback?state=' . $state2 . '&code=test-code-2')
            ->assertRedirect('/agent');

        $this->assertSame(1, Tenant::where('email', 'dana.google@agency.test')->count());
    }

    public function test_agent_self_service_update_card_direct_and_fallback_and_cancel_flows(): void
    {
        config()->set('payplus.env', 'sandbox');
        config()->set('payplus.api_key', 'test-api-key');
        config()->set('payplus.secret_key', 'test-secret-key');
        config()->set('payplus.payment_page_uid', 'page-uid-123');
        config()->set('payplus.terminal_uid', 'term-uid-777');

        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin-billing@payplus.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Blue Sky Tours',
            'email' => 'bluesky@tours.test',
            'phone' => '0509988776',
            'status' => 'active',
            'is_trial' => false,
            'joined_at' => now()->subDays(45)->toDateString(),
            'expires_at' => now()->addDays(25)->toDateString(),
            'plan_id' => $pro->id,
            'payplus_recurring_uid' => 'rec-live-123',
            'payplus_status' => 'active',
            'payplus_card_last4' => '4580',
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'Blue Owner',
            'email' => 'owner@bluesky.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
        ]);

        // 1. Direct PayPlus CreditCardRenewal redirect when terminal_uid is configured
        Http::fake([
            'restapidev.payplus.co.il/api/v1.0/RecurringPayments/CreditCardRenewal/rec-live-123' => Http::response([
                'result' => ['code' => 0, 'status' => 'success'],
                'data' => [
                    'payment_page_link' => 'https://payments.payplus.co.il/update-card/abc123',
                ],
            ], 200),
            'restapidev.payplus.co.il/api/v1.0/RecurringPayments/DeleteRecurring/rec-live-123' => Http::response([
                'result' => ['code' => 0, 'status' => 'success'],
                'data' => ['recurring_payment_uid' => 'rec-live-123'],
            ], 200),
            'restapidev.payplus.co.il/api/v1.0/PaymentPages/generateLink' => Http::response([
                'message' => 'API_KEY / SECRET_KEY ARE NOT ALLOWED FROM THIS IP (1.2.3.4)',
            ], 403),
        ]);

        $this->actingAs($owner)
            ->post(route('payplus.update-card'))
            ->assertRedirect('https://payments.payplus.co.il/update-card/abc123');

        // 2. PayPlus 403 IP rejection surfaces debug_error cleanly while keeping user-facing error safe
        $payPlus = app(PayPlusService::class);
        $ipRejected = $payPlus->createRecurringPaymentLink($tenant, $pro, 'monthly', 0);
        $this->assertFalse($ipRejected['ok']);
        $this->assertStringContainsString('1.2.3.4', (string) ($ipRejected['debug_error'] ?? ''));

        // 3. Direct stop via Livewire BillingAndInvoices modal cancels standing order + opens ticket + notifies admin
        \Livewire\Livewire::actingAs($owner)
            ->test(\App\Filament\Agent\Pages\BillingAndInvoices::class)
            ->call('openCancelModal')
            ->assertSet('showCancelModal', true)
            ->assertSet('cancelMode', 'stop_now')
            ->set('cancelReason', 'עוצר זמנית את העונה')
            ->call('submitSubscriptionStop')
            ->assertSet('showCancelModal', false);

        $tenant->refresh();
        $this->assertSame('cancelled', $tenant->payplus_status);
        $this->assertGreaterThanOrEqual(1, \App\Models\SupportTicket::where('tenant_id', $tenant->id)->count());
        $this->assertGreaterThanOrEqual(1, $admin->notifications()->count());

        // 4. Fallback cancel request mode (when terminal_uid is not set) marks cancel_requested + creates urgent ticket
        config()->set('payplus.terminal_uid', null);
        $tenant->update(['payplus_status' => 'active']);

        \Livewire\Livewire::actingAs($owner)
            ->test(\App\Filament\Agent\Pages\BillingAndInvoices::class)
            ->call('openCancelModal')
            ->assertSet('cancelMode', 'request')
            ->set('cancelReason', 'רוצה לעבור לחבילה קטנה יותר')
            ->call('submitSubscriptionStop');

        $tenant->refresh();
        $this->assertSame('cancel_requested', $tenant->payplus_status);

        // 5. Fallback card update request (without terminal_uid) creates urgent billing ticket instead of crashing
        $ticketsBefore = \App\Models\SupportTicket::where('tenant_id', $tenant->id)->count();
        $this->actingAs($owner)
            ->post(route('payplus.update-card'))
            ->assertRedirect('/agent/billing-and-invoices');
        $this->assertSame($ticketsBefore + 1, \App\Models\SupportTicket::where('tenant_id', $tenant->id)->count());
    }

    public function test_one_time_whatsapp_addon_payment_and_automatic_quota_credit(): void
    {
        config()->set('payplus.env', 'sandbox');
        config()->set('payplus.api_key', 'test-api-key');
        config()->set('payplus.secret_key', 'test-secret-key');
        config()->set('payplus.payment_page_uid', 'page-uid-123');
        config()->set('payplus.vat_rate', 18);

        $admin = User::create([
            'name' => 'Addon Admin',
            'email' => 'addon-admin@payplus.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $originalExpiry = now()->addDays(20)->toDateString();
        $tenant = Tenant::create([
            'name' => 'Desert Oasis Travel',
            'email' => 'oasis@travel.test',
            'phone' => '0505551234',
            'status' => 'active',
            'is_trial' => false,
            'expires_at' => $originalExpiry,
            'plan_id' => $pro->id,
            'payplus_recurring_uid' => 'rec-keep-me',
            'payplus_status' => 'active',
            'extra_whatsapp_campaign_quota' => 0,
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'Oasis Owner',
            'email' => 'owner@oasis.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
        ]);

        Http::fake([
            'restapidev.payplus.co.il/api/v1.0/PaymentPages/generateLink' => Http::response([
                'results' => ['status' => 'success', 'code' => 0],
                'data' => [
                    'page_request_uid' => 'req-wa-addon-500',
                    'payment_page_link' => 'https://payments.payplus.co.il/onetime/req-wa-addon-500',
                ],
            ], 200),
        ]);

        // 1. Agent clicks 1-time PayPlus purchase for 1 pack (+500 messages = 50 + 18% VAT = 59.00 ILS)
        $this->actingAs($owner)
            ->post(route('payplus.addon'), ['packs' => 1])
            ->assertRedirect('https://payments.payplus.co.il/onetime/req-wa-addon-500');

        Http::assertSent(function ($request) {
            return $request['charge_method'] === 1
                && (float) $request['amount'] === 59.0
                && $request['more_info_2'] === 'wa_addon'
                && $request['more_info_3'] === 'one_time'
                && $request['more_info_4'] === '500';
        });

        $invoice = SubscriptionInvoice::where('tenant_id', $tenant->id)->latest('id')->firstOrFail();
        $this->assertSame('one_time', $invoice->billing_cycle);
        $this->assertEquals(50.00, (float) $invoice->subtotal_amount);
        $this->assertEquals(59.00, (float) $invoice->total_amount);

        // 2. PayPlus signed webhook confirms one-time payment -> auto-credits +500 messages without touching recurring sub!
        $webhookPayload = [
            'transaction' => [
                'uid' => 'tx-addon-500-001',
                'payment_page_request_uid' => 'req-wa-addon-500',
                'status_code' => '000',
                'amount' => 59.00,
                'currency' => 'ILS',
                'more_info' => (string) $tenant->id,
                'more_info_2' => 'wa_addon',
                'more_info_3' => 'one_time',
                'more_info_4' => '500',
                'more_info_5' => (string) $invoice->id,
            ],
            'invoice' => [
                'number' => 'INV-WA-500',
                'original_doc_url' => 'https://invoices.payplus.co.il/doc/INV-WA-500.pdf',
            ],
        ];

        $raw = json_encode($webhookPayload);
        $sig = base64_encode(hash_hmac('sha256', $raw, 'test-secret-key', true));

        $this->call('POST', '/webhooks/payplus', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_USER_AGENT' => 'PayPlus',
            'HTTP_HASH' => $sig,
        ], $raw)->assertOk()->assertJson(['ok' => true]);

        $tenant->refresh();
        $invoice->refresh();

        $this->assertSame(500, (int) $tenant->extra_whatsapp_campaign_quota);
        $this->assertSame($originalExpiry, \Carbon\Carbon::parse($tenant->expires_at)->toDateString());
        $this->assertSame('rec-keep-me', $tenant->payplus_recurring_uid);
        $this->assertSame('active', $tenant->payplus_status);
        $this->assertSame(SubscriptionInvoice::STATUS_PAID, $invoice->status);
        $this->assertSame('INV-WA-500', $invoice->payplus_invoice_number);
        $this->assertGreaterThanOrEqual(1, $admin->notifications()->count());
        $this->assertGreaterThanOrEqual(1, $owner->notifications()->count());
    }

    public function test_mandatory_terms_acceptance_first_month_cancel_lock_and_server_side_trial_lockout(): void
    {
        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        // 1. Registration WITHOUT accepting terms MUST fail validation
        \Illuminate\Support\Facades\Mail::fake();
        $this->post('/register', [
            'agency_name' => 'No Terms Travel',
            'owner_name' => 'Avi Cohen',
            'email' => 'noterms@travel.test',
            'phone' => '050-1112233',
            'password' => 'Pass1234!',
            'password_confirmation' => 'Pass1234!',
            'plan_id' => $pro->id,
            'currency' => 'ILS',
        ])->assertSessionHasErrors('accept_terms');

        // 2. Legal terms page renders binding clauses in all 3 languages (he, ar, en)
        foreach (['he', 'ar', 'en'] as $lang) {
            app()->setLocale($lang);
            $this->withSession(['locale' => $lang])
                ->get(route('legal.terms'))
                ->assertOk()
                ->assertSee(__('ui.legal_terms_h3', [], $lang));
        }
        app()->setLocale('he');

        // 3. First-month cancel lock-in: newly paid tenant (< 30 days) CANNOT open cancel modal or stop subscription
        $freshPaidTenant = Tenant::create([
            'name' => 'Fresh Paid Agency',
            'email' => 'freshpaid@agency.test',
            'phone' => '050-3334455',
            'status' => 'active',
            'is_trial' => false,
            'joined_at' => now()->subDays(5)->toDateString(),
            'expires_at' => now()->addDays(25)->toDateString(),
            'plan_id' => $pro->id,
            'payplus_recurring_uid' => 'rec-locked-30d',
            'payplus_status' => 'active',
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        SubscriptionInvoice::create([
            'tenant_id' => $freshPaidTenant->id,
            'plan_id' => $pro->id,
            'billing_cycle' => 'monthly',
            'status' => SubscriptionInvoice::STATUS_PAID,
            'subtotal_amount' => 299,
            'vat_rate' => 18,
            'vat_amount' => 53.82,
            'total_amount' => 352.82,
            'currency' => 'ILS',
            'paid_at' => now()->subDays(5),
        ]);

        $freshOwner = User::create([
            'name' => 'Fresh Owner',
            'email' => 'owner@freshpaid.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $freshPaidTenant->id,
        ]);

        $this->assertTrue($freshPaidTenant->isWithinFirstMonthCancelLock());

        \Livewire\Livewire::actingAs($freshOwner)
            ->test(\App\Filament\Agent\Pages\BillingAndInvoices::class)
            ->call('openCancelModal')
            ->assertSet('showCancelModal', false)
            ->call('submitSubscriptionStop');

        $freshPaidTenant->refresh();
        $this->assertSame('active', $freshPaidTenant->payplus_status);
        $this->assertSame(0, \App\Models\SupportTicket::where('tenant_id', $freshPaidTenant->id)->count());

        // 4. Expired trial agency is 100% SERVER-SIDE LOCKED out of ALL CRM pages & API routes!
        $expiredTenant = Tenant::create([
            'name' => 'Expired Trial Agency',
            'email' => 'expired@agency.test',
            'phone' => '050-7778899',
            'status' => 'active',
            'is_trial' => true,
            'trial_ends_at' => now()->subDay(),
            'expires_at' => now()->subDay()->toDateString(),
            'plan_id' => $pro->id,
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $secretCustomer = \App\Models\Customer::create([
            'tenant_id' => $expiredTenant->id,
            'name' => 'SUPER SECRET CUSTOMER 999',
            'phone' => '052-0001122',
            'email' => 'secret@customer.test',
        ]);

        $expiredOwner = User::create([
            'name' => 'Expired Owner',
            'email' => 'owner@expired.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $expiredTenant->id,
        ]);

        // Dashboard, Customers, Trips, Leads ALL redirect server-side to subscription-required!
        $this->actingAs($expiredOwner)
            ->get('/agent')
            ->assertRedirect(route('agent.subscription.locked'));

        $this->actingAs($expiredOwner)
            ->get('/agent/customers')
            ->assertRedirect(route('agent.subscription.locked'));

        $this->actingAs($expiredOwner)
            ->get('/agent/trips')
            ->assertRedirect(route('agent.subscription.locked'));

        $this->actingAs($expiredOwner)
            ->get('/agent/leads')
            ->assertRedirect(route('agent.subscription.locked'));

        // JSON/API endpoints return 403 Forbidden
        $this->actingAs($expiredOwner)
            ->getJson('/agent/whatsapp-health-check')
            ->assertForbidden();

        // Locked paywall page renders cleanly with ZERO customer data leaked in HTML!
        $this->actingAs($expiredOwner)
            ->get(route('agent.subscription.locked'))
            ->assertOk()
            ->assertDontSee('SUPER SECRET CUSTOMER 999')
            ->assertSee(__('ui.trial_locked_data_notice'));
    }

    public function test_existing_unaccepted_agency_must_accept_terms_once_before_entering_agent_panel(): void
    {
        config()->set('app.enforce_terms_gate', true);
        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $legacyTenant = Tenant::create([
            'name' => 'Legacy Tours Ltd',
            'email' => 'legacy@tours.test',
            'phone' => '050-6667788',
            'status' => 'active',
            'is_trial' => false,
            'expires_at' => now()->addDays(20)->toDateString(),
            'plan_id' => $pro->id,
            'terms_accepted_at' => null,
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'Legacy Owner',
            'email' => 'owner@legacy.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $legacyTenant->id,
        ]);

        $staff = User::create([
            'name' => 'Legacy Staff',
            'email' => 'staff@legacy.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_STAFF,
            'tenant_id' => $legacyTenant->id,
        ]);

        // Unaccepted agency is redirected from /agent and /agent/customers to /agent/accept-terms
        $this->actingAs($owner)
            ->get('/agent')
            ->assertRedirect(route('agent.terms.accept.show'));

        $this->actingAs($owner)
            ->get('/agent/customers')
            ->assertRedirect(route('agent.terms.accept.show'));

        // Staff sees owner-only message and cannot sign on behalf of agency owner
        $this->actingAs($staff)
            ->get(route('agent.terms.accept.show'))
            ->assertOk()
            ->assertSee(__('ui.terms_gate_owner_only_notice'));

        $this->actingAs($staff)
            ->post(route('agent.terms.accept.store'), ['accept_terms' => '1'])
            ->assertForbidden();

        // Owner sees full terms screen and MUST check the acceptance box
        $this->actingAs($owner)
            ->get(route('agent.terms.accept.show'))
            ->assertOk()
            ->assertSee(__('ui.legal_terms_h3'));

        $this->actingAs($owner)
            ->post(route('agent.terms.accept.store'), [])
            ->assertSessionHasErrors('accept_terms');

        // Once owner checks and submits, terms_accepted_at & IP are saved and /agent unlocks!
        $this->actingAs($owner)
            ->post(route('agent.terms.accept.store'), ['accept_terms' => '1'])
            ->assertRedirect('/agent');

        $legacyTenant->refresh();
        $this->assertNotNull($legacyTenant->terms_accepted_at);
        $this->assertNotEmpty($legacyTenant->terms_accepted_ip);

        $this->actingAs($owner)
            ->get('/agent')
            ->assertOk();
    }
}
