<?php

namespace Tests\Feature;

use App\Filament\Agent\Resources\TravelPackageResource;
use App\Filament\Agent\Resources\TripResource\Pages\CreateTrip;
use App\Models\Customer;
use App\Models\PackageLead;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TravelPackage;
use App\Models\Trip;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class TravelPackagesFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAgency(string $planSlug, string $emailPrefix): array
    {
        Plan::ensureDefaultPlansExist();
        $plan = Plan::where('slug', $planSlug)->firstOrFail();

        $tenant = Tenant::create([
            'name' => ucfirst($planSlug) . ' Travel Agency',
            'email' => "{$emailPrefix}@agency.test",
            'phone' => '0502311554',
            'status' => 'active',
            'plan_id' => $plan->id,
            'subscription_type' => 'lifetime',
            'currency' => 'ILS',
            'enabled_currencies' => ['ILS', 'EUR', 'USD'],
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => ucfirst($planSlug) . ' Owner',
            'email' => "{$emailPrefix}-owner@agency.test",
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        return [$tenant, $owner];
    }

    public function test_plan_monthly_package_quotas_start_1_pro_7_business_unlimited(): void
    {
        // 1. Start plan: 1 package / month
        [$startTenant, $startOwner] = $this->makeAgency('basic', 'start');
        $this->actingAs($startOwner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        $this->assertSame(1, $startTenant->getMonthlyPackageLimit());
        $this->assertTrue($startTenant->hasMonthlyPackageQuota());
        $this->assertTrue(TravelPackageResource::canCreate());

        TravelPackage::withoutGlobalScopes()->create([
            'tenant_id' => $startTenant->id,
            'title' => 'Start Package #1',
            'price' => 1999,
            'currency' => 'ILS',
        ]);

        $this->assertFalse($startTenant->hasMonthlyPackageQuota());
        $this->assertFalse(TravelPackageResource::canCreate());

        // Verify Agent Panel travel-packages list renders quota banner cleanly
        $this->get('/agent/travel-packages')
            ->assertOk()
            ->assertSee('Start Package #1');

        // 2. Pro plan: 7 packages / month
        [$proTenant, $proOwner] = $this->makeAgency('pro', 'pro');
        $this->actingAs($proOwner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        $this->assertSame(7, $proTenant->getMonthlyPackageLimit());
        for ($i = 1; $i <= 7; $i++) {
            $this->assertTrue($proTenant->hasMonthlyPackageQuota());
            TravelPackage::withoutGlobalScopes()->create([
                'tenant_id' => $proTenant->id,
                'title' => "Pro Package #{$i}",
                'price' => 899,
                'currency' => 'EUR',
            ]);
        }
        $this->assertFalse($proTenant->hasMonthlyPackageQuota());
        $this->assertFalse(TravelPackageResource::canCreate());

        // 3. Business plan: Unlimited
        [$bizTenant, $bizOwner] = $this->makeAgency('business', 'biz');
        $this->actingAs($bizOwner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        $this->assertNull($bizTenant->getMonthlyPackageLimit());
        for ($i = 1; $i <= 9; $i++) {
            TravelPackage::withoutGlobalScopes()->create([
                'tenant_id' => $bizTenant->id,
                'title' => "Business Package #{$i}",
                'price' => 1200,
                'currency' => 'USD',
            ]);
        }
        $this->assertTrue($bizTenant->hasMonthlyPackageQuota());
        $this->assertTrue(TravelPackageResource::canCreate());

        // Verify CreateTravelPackage page renders the 1-click AI image prompt helper
        Livewire::test(\App\Filament\Agent\Resources\TravelPackageResource\Pages\CreateTravelPackage::class)
            ->assertOk()
            ->assertSee('copyPrompt', false);

        $prompts = TravelPackage::buildImagePrompts([
            'title' => 'Dubai 5-Star Weekend',
            'destination' => 'דובאי, איחוד האמירויות',
            'price' => 1500,
            'currency' => 'USD',
            'language' => 'ar',
        ], $bizTenant);
        $this->assertStringContainsString('Dubai', $prompts['hero']);
        $this->assertStringContainsString('STRICTLY NO text', $prompts['hero']);
        $this->assertStringContainsString('$1,500', $prompts['poster']);
        $this->assertStringContainsString('Arabic', $prompts['poster']);
    }

    public function test_public_package_page_whatsapp_button_lead_registration_and_trip_autofill(): void
    {
        [$tenant, $owner] = $this->makeAgency('pro', 'dubai');

        $package = TravelPackage::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Dubai 5-Star Deal',
            'destination' => 'דובאי, איחוד האמירויות',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-14',
            'nights' => 4,
            'price' => 950,
            'currency' => 'USD',
            'language' => 'ar',
            'price_note' => 'לאדם בחדר זוגי',
            'supplier_name' => 'Gulf Tours',
            'supplier_cost' => 700,
            'description' => 'חופשה חלומית כולל טיסות ישירות והעברות.',
            'includes' => ['טיסות הלוך ושוב', 'מלון 5 כוכבים', 'ארוחת בוקר'],
            'hotels' => [
                [
                    'type' => 'hotel',
                    'name' => 'Atlantis The Palm',
                    'address' => 'Crescent Rd, Dubai',
                    'from' => '2026-12-10',
                    'until' => '2026-12-14',
                    'rooms' => 1,
                ],
            ],
            'flights' => [
                [
                    'type' => 'outbound',
                    'airline' => 'El Al (LY)',
                    'flight_number' => 'LY973',
                    'from_airport' => 'TLV — Ben Gurion',
                    'to_airport' => 'DXB — Dubai International',
                    'departure_time' => '2026-12-10 08:00:00',
                    'arrival_time' => '2026-12-10 13:15:00',
                ],
            ],
            'is_active' => true,
        ]);

        // 1. Public package link renders in package default language ('ar'), without topbar, with airport, hotel, form & WhatsApp button
        $this->get($package->getPublicUrl())
            ->assertOk()
            ->assertDontSee('class="topbar"', false)
            ->assertSee('lang="ar"', false)
            ->assertSee('تفاصيل الباقة')
            ->assertSee('Dubai 5-Star Deal')
            ->assertSee('$950')
            ->assertSee('Atlantis The Palm')
            ->assertSee('LY973')
            ->assertSee('api.whatsapp.com/send?phone=972502311554', false);

        $this->assertSame(1, $package->fresh()->views_count);

        // 2. Customer registers through public package form -> creates PackageLead, notifies agency via DB, Push & Email
        \Illuminate\Support\Facades\Mail::fake();

        $this->post(route('package.public.register', ['token' => $package->public_token]), [
            'name' => 'Noa Levi',
            'phone' => '0529876543',
            'email' => 'noa@client.test',
            'passengers_count' => 3,
            'notes' => 'מעוניינת בחדר משפחתי',
        ])->assertRedirect();

        $lead = PackageLead::withoutGlobalScopes()->where('travel_package_id', $package->id)->first();
        $this->assertNotNull($lead);
        $this->assertSame('Noa Levi', $lead->name);
        $this->assertSame(3, $lead->passengers_count);
        $this->assertSame(PackageLead::STATUS_NEW, $lead->status);
        $this->assertGreaterThanOrEqual(1, $owner->notifications()->count());

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\AdminAlertMail::class, function ($mail) use ($owner) {
            return $mail->hasTo($owner->email)
                && str_contains($mail->alertSubject, 'Dubai 5-Star Deal');
        });

        // 3. Selecting the package in CreateTrip auto-populates title, destination, price, currency, flights/airports & hotel
        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Noa Levi',
            'phone' => '0529876543',
        ]);

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::test(CreateTrip::class)
            ->fillForm([
                'travel_package_id' => $package->id,
                'customer_id' => $customer->id,
            ])
            ->assertFormSet([
                'title' => 'Dubai 5-Star Deal',
                'destination' => 'דובאי, איחוד האמירויות',
                'currency' => 'USD',
                'total_amount' => 950.0,
                'supplier_name' => 'Gulf Tours',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $trip = Trip::withoutGlobalScopes()->where('travel_package_id', $package->id)->first();
        $this->assertNotNull($trip);
        $this->assertSame('Dubai 5-Star Deal', $trip->title);
        $this->assertSame('USD', $trip->currency);
        $this->assertCount(1, $trip->hotels);
        $this->assertSame('Atlantis The Palm', $trip->hotels[0]['name']);
        $this->assertCount(1, $trip->flights);
        $this->assertSame('LY973', $trip->flights[0]['flight_number']);
        $this->assertSame('TLV — Ben Gurion', $trip->flights[0]['from_airport']);
        $this->assertSame('DXB — Dubai International', $trip->flights[0]['to_airport']);
    }
}
