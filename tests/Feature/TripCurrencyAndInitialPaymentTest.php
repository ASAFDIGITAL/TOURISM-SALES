<?php

namespace Tests\Feature;

use App\Filament\Agent\Resources\TripResource\Pages\CreateTrip;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\User;
use App\Services\ReceiptService;
use App\Services\TripDocumentationService;
use App\Services\TripMessageService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class TripCurrencyAndInitialPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_can_create_trip_with_custom_currency_and_initial_payment(): void
    {
        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        // Agency default currency is ILS, but this specific trip is priced & paid in EUR
        $tenant = Tenant::create([
            'name' => 'Euro Tours',
            'email' => 'euro@tours.test',
            'status' => 'active',
            'plan_id' => $pro->id,
            'subscription_type' => 'lifetime',
            'currency' => 'ILS',
            'language' => 'he',
            'receipt_prefix' => 'REC',
            'receipt_next_number' => 1001,
        ]);

        $owner = User::create([
            'name' => 'Owner Euro',
            'email' => 'owner@euro.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Maya Cohen',
            'phone' => '0501234567',
            'email' => 'maya@client.test',
        ]);

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::test(CreateTrip::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'title' => 'Paris Package',
                'destination' => 'פריז, צרפת',
                'start_date' => now()->addDays(15)->toDateString(),
                'end_date' => now()->addDays(20)->toDateString(),
                'status' => 'confirmed',
                'currency' => 'EUR',
                'total_amount' => 2500,
                'supplier_cost' => 1800,
                'initial_payment_amount' => 1000,
                'initial_payment_currency' => 'EUR',
                'initial_payment_method' => 'transfer',
                'initial_payment_paid_at' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $trip = Trip::withoutGlobalScopes()->where('title', 'Paris Package')->first();
        $this->assertNotNull($trip);
        $this->assertSame('EUR', $trip->currency);
        $this->assertSame('EUR', $trip->resolved_currency);
        $this->assertSame('€', $trip->currency_symbol);

        $payment = Payment::withoutGlobalScopes()->where('trip_id', $trip->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('1000.00', number_format((float) $payment->amount, 2, '.', ''));
        $this->assertSame('EUR', $payment->currency);
        $this->assertSame('€', $payment->currency_symbol);
        $this->assertSame('transfer', $payment->method);

        // Customer portal shows EUR (€), not agency default ILS (₪)
        $this->get($trip->getPortalUrl())
            ->assertOk()
            ->assertSee('€2,500.00')
            ->assertSee('€1,000.00')
            ->assertSee('€1,500.00');

        // Trip messages & PDFs use EUR cleanly
        $msg = app(TripMessageService::class)->buildMessage($trip->fresh(['tenant', 'customer', 'payments']), TripMessageService::TEMPLATE_PAYMENT_REMINDER, 'he');
        $this->assertStringContainsString('€', $msg['body']);

        $itineraryPdf = app(TripDocumentationService::class)->getItineraryPdfContent($trip->fresh(['tenant', 'customer', 'payments']), 'he');
        $this->assertStringStartsWith('%PDF-', $itineraryPdf);

        $receipt = app(ReceiptService::class)->generate($payment);
        foreach (['he', 'ar', 'en'] as $lang) {
            $receiptPdf = app(ReceiptService::class)->getPdfContent($receipt, $lang);
            $this->assertStringStartsWith('%PDF-', $receiptPdf);
        }
    }

    public function test_live_exchange_rate_api_conversion_tenant_currencies_and_multilang_sales_report(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        \Illuminate\Support\Facades\Http::fake([
            'open.er-api.com/v6/latest/ILS' => \Illuminate\Support\Facades\Http::response([
                'result' => 'success',
                'rates' => [
                    'ILS' => 1.0,
                    'EUR' => 0.25, // 1 EUR = 4.00 ILS
                    'USD' => 0.27,
                    'AED' => 1.0,
                ],
            ], 200),
        ]);

        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Global FX Travel',
            'email' => 'fx@tours.test',
            'status' => 'active',
            'plan_id' => $pro->id,
            'subscription_type' => 'lifetime',
            'currency' => 'ILS',
            'enabled_currencies' => ['ILS', 'EUR', 'USD', 'AED'],
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'FX Owner',
            'email' => 'fx-owner@tours.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Avi Levy',
        ]);

        // Trip 1 in ILS: 5,000 ILS
        $t1 = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'title' => 'Eilat Weekend',
            'destination' => 'אילת, ישראל',
            'total_amount' => 5000,
            'supplier_cost' => 3000,
            'currency' => 'ILS',
            'status' => 'confirmed',
        ]);
        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'trip_id' => $t1->id,
            'amount' => 5000,
            'currency' => 'ILS',
            'method' => 'credit',
            'paid_at' => now()->toDateString(),
        ]);

        // Trip 2 in EUR: 1,000 EUR (= 4,000 ILS at live rate 1 EUR = 4 ILS)
        $t2 = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'title' => 'Paris Break',
            'destination' => 'פריז, צרפת',
            'total_amount' => 1000,
            'supplier_cost' => 500,
            'currency' => 'EUR',
            'status' => 'confirmed',
        ]);
        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'trip_id' => $t2->id,
            'amount' => 1000,
            'currency' => 'EUR',
            'method' => 'transfer',
            'paid_at' => now()->toDateString(),
        ]);

        // 1. Live FX API converts 1,000 EUR -> 4,000 ILS
        $fx = app(\App\Services\ExchangeRateService::class);
        $this->assertSame(4000.0, $fx->convert(1000, 'EUR', 'ILS'));

        // 2. Enabled currencies are properly localized in all 3 languages (including AED)
        $this->assertArrayHasKey('AED', $tenant->getCurrencyOptions('he'));
        $this->assertStringContainsString('דירהם', $tenant->getCurrencyOptions('he')['AED']);
        $this->assertStringContainsString('درهم', $tenant->getCurrencyOptions('ar')['AED']);
        $this->assertStringContainsString('UAE Dirham', $tenant->getCurrencyOptions('en')['AED']);

        // 3. SalesReports converts ILS + EUR automatically (5000 + 4000 = 9000 ILS) and supports filtering + 3-language PDF/CSV
        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        $component = Livewire::test(\App\Filament\Agent\Pages\SalesReports::class);
        $stats = $component->instance()->getStats();
        $this->assertSame('₪9,000.00', $stats['sales']);
        $this->assertSame('₪9,000.00', $stats['revenue']);
        $this->assertTrue($stats['is_converted']);

        $breakdown = $component->instance()->getCurrencyBreakdown();
        $this->assertCount(2, $breakdown);

        // Filtering to EUR shows exact EUR without conversion
        $component->call('setCurrencyFilter', 'EUR');
        $eurStats = $component->instance()->getStats();
        $this->assertSame('€1,000.00', $eurStats['sales']);
        $this->assertFalse($eurStats['is_converted']);

        // Downloading Sales Report PDF & CSV works in all 3 languages
        foreach (['he', 'ar', 'en'] as $lang) {
            $pdfResp = $component->instance()->downloadPdf($lang);
            $this->assertSame(200, $pdfResp->getStatusCode());

            $csvResp = $component->instance()->downloadCsv($lang);
            $this->assertSame(200, $csvResp->getStatusCode());
        }

        // 4. Dashboard displays LiveExchangeRatesWidget with currency icons & quick converter
        $this->get('/agent')
            ->assertOk()
            ->assertSee('EUR')
            ->assertSee('USD')
            ->assertSee('AED')
            ->assertSee('₪4.00');
    }

    public function test_mixed_currency_payments_convert_into_trip_balance_and_initial_payment_is_hidden_on_edit(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        \Illuminate\Support\Facades\Http::fake([
            'open.er-api.com/v6/latest/ILS' => \Illuminate\Support\Facades\Http::response([
                'result' => 'success',
                'rates' => [
                    'ILS' => 1.0,
                    'EUR' => 0.25, // 4 ILS = 1 EUR
                    'USD' => 0.3125, // 3.2 ILS = 1 USD => 1 USD = 0.8 EUR
                ],
            ], 200),
            'open.er-api.com/v6/latest/USD' => \Illuminate\Support\Facades\Http::response([
                'result' => 'success',
                'rates' => [
                    'USD' => 1.0,
                    'EUR' => 0.8, // 500 USD = 400 EUR
                    'ILS' => 3.2,
                ],
            ], 200),
            'open.er-api.com/v6/latest/EUR' => \Illuminate\Support\Facades\Http::response([
                'result' => 'success',
                'rates' => [
                    'EUR' => 1.0,
                    'ILS' => 4.0,
                    'USD' => 1.25,
                ],
            ], 200),
        ]);

        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Multi Pay Tours',
            'email' => 'multipay@tours.test',
            'status' => 'active',
            'plan_id' => $pro->id,
            'subscription_type' => 'lifetime',
            'currency' => 'ILS',
            'enabled_currencies' => ['ILS', 'EUR', 'USD'],
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'Multi Pay Owner',
            'email' => 'multipay-owner@tours.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Dan Levi',
        ]);

        // Trip priced at €2,000 EUR
        $trip = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'title' => 'Rome Luxury Trip',
            'destination' => 'רומא, איטליה',
            'total_amount' => 2000,
            'supplier_cost' => 1200,
            'currency' => 'EUR',
            'status' => 'confirmed',
        ]);

        // Payment 1: ₪4,000 ILS (= €1,000 EUR)
        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'trip_id' => $trip->id,
            'amount' => 4000,
            'currency' => 'ILS',
            'method' => 'transfer',
            'paid_at' => now()->toDateString(),
        ]);

        // Payment 2: $500 USD (= €400 EUR)
        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'trip_id' => $trip->id,
            'amount' => 500,
            'currency' => 'USD',
            'method' => 'cash',
            'paid_at' => now()->toDateString(),
        ]);

        $trip = $trip->fresh(['payments', 'tenant']);

        // Paid = €1,000 + €400 = €1,400; Remaining balance = €600
        $this->assertSame(1400.0, $trip->paid_amount);
        $this->assertSame(600.0, $trip->balance);

        // Even though raw numeric sum (4000 + 500 = 4500) exceeds 2000, FX-aware state still classifies it as unpaid & partial!
        $unpaidIds = Trip::matchingPaymentStateIds(Trip::withoutGlobalScopes()->where('id', $trip->id), 'unpaid');
        $partialIds = Trip::matchingPaymentStateIds(Trip::withoutGlobalScopes()->where('id', $trip->id), 'partial');
        $paidIds = Trip::matchingPaymentStateIds(Trip::withoutGlobalScopes()->where('id', $trip->id), 'paid');

        $this->assertContains($trip->id, $unpaidIds);
        $this->assertContains($trip->id, $partialIds);
        $this->assertNotContains($trip->id, $paidIds);

        // Customer Portal shows exact FX-converted totals in EUR
        $this->get($trip->getPortalUrl())
            ->assertOk()
            ->assertSee('€2,000.00')
            ->assertSee('€1,400.00')
            ->assertSee('€600.00');

        // Initial payment section is visible on CreateTrip, but HIDDEN on EditTrip once the trip exists
        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::test(CreateTrip::class)
            ->assertFormFieldIsVisible('initial_payment_amount');

        Livewire::test(\App\Filament\Agent\Resources\TripResource\Pages\EditTrip::class, ['record' => $trip->getRouteKey()])
            ->assertFormFieldIsHidden('initial_payment_amount');
    }

    public function test_exchange_rate_widget_renders_interactive_calculator_and_historical_charts(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        \Illuminate\Support\Facades\Http::fake([
            'open.er-api.com/v6/latest/ILS' => \Illuminate\Support\Facades\Http::response([
                'result' => 'success',
                'rates' => [
                    'ILS' => 1.0,
                    'EUR' => 0.25, // 1 EUR = 4.00 ILS
                    'USD' => 0.27, // 1 USD ≈ 3.7037 ILS
                    'AED' => 0.991575, // pegged ~3.6725 per USD
                ],
            ], 200),
            'api.frankfurter.app/*' => \Illuminate\Support\Facades\Http::response([
                'amount' => 1.0,
                'base' => 'EUR',
                'rates' => [
                    now()->subDays(10)->toDateString() => ['ILS' => 3.80, 'USD' => 1.06],
                    now()->subDays(5)->toDateString() => ['ILS' => 3.92, 'USD' => 1.07],
                    now()->subDays(1)->toDateString() => ['ILS' => 3.96, 'USD' => 1.08],
                ],
            ], 200),
        ]);

        $fx = app(\App\Services\ExchangeRateService::class);
        $eurSeries = $fx->getHistoricalSeries('EUR', 'ILS', 30);
        $this->assertTrue($eurSeries['is_live_history']);
        $this->assertGreaterThanOrEqual(4, count($eurSeries['points']));
        $this->assertSame(3.8, $eurSeries['min']);
        $this->assertSame(4.0, $eurSeries['max']);
        $this->assertGreaterThan(0, $eurSeries['change_pct']);

        // Non-ECB USD-pegged currency (AED) also produces a real derived historical curve
        $aedSeries = $fx->getHistoricalSeries('AED', 'ILS', 30);
        $this->assertTrue($aedSeries['is_live_history']);
        $this->assertGreaterThanOrEqual(4, count($aedSeries['points']));

        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Chart FX Agency',
            'email' => 'chart-fx@tours.test',
            'status' => 'active',
            'plan_id' => $pro->id,
            'subscription_type' => 'lifetime',
            'currency' => 'ILS',
            'enabled_currencies' => ['ILS', 'EUR', 'USD', 'AED'],
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'Chart Owner',
            'email' => 'chart-owner@tours.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::test(\App\Filament\Agent\Widgets\LiveExchangeRatesWidget::class)
            ->assertSee('גרף מגמת שער החליפין')
            ->assertSee('₪400.00')
            ->call('selectCurrencyCard', 'USD')
            ->assertSet('convertFrom', 'USD')
            ->assertSet('convertTo', 'ILS')
            ->call('setChartRange', 90)
            ->assertSet('chartRange', 90)
            ->call('swapCurrencies')
            ->assertSet('convertFrom', 'ILS')
            ->assertSet('convertTo', 'USD');
    }
}
