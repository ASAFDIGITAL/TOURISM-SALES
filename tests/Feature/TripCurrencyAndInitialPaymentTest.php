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
        $receiptPdf = app(ReceiptService::class)->getPdfContent($receipt);
        $this->assertStringStartsWith('%PDF-', $receiptPdf);
    }
}
