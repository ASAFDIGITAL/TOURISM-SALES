<?php

namespace Tests\Feature;

use App\Filament\Agent\Resources\TripResource\Pages\ListTrips;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class TripFiltersAndTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_trips_upcoming_tab_and_all_filters_work_without_500(): void
    {
        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Filter Test Agency',
            'email' => 'filter@agency.test',
            'phone' => '050-1234567',
            'status' => 'active',
            'is_trial' => false,
            'expires_at' => now()->addMonth()->toDateString(),
            'plan_id' => $pro->id,
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $owner = User::create([
            'name' => 'Agency Owner',
            'email' => 'owner@filter.test',
            'password' => Hash::make('password123'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
        ]);

        $customer = Customer::create([
            'tenant_id' => $tenant->id,
            'name' => 'Dan Client',
            'phone' => '052-1112233',
        ]);

        Trip::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Dubai Trip',
            'status' => Trip::STATUS_CONFIRMED,
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'total_amount' => 3500,
            'currency' => 'ILS',
        ]);

        // 1. Direct HTTP GET on EVERY tab (all, quotes, upcoming, unpaid, confirmed, completed)
        foreach (['all', 'quotes', 'upcoming', 'unpaid', 'confirmed', 'completed'] as $tab) {
            $this->actingAs($owner)
                ->get('/agent/trips?activeTab=' . $tab)
                ->assertOk();
        }

        $this->actingAs($owner)
            ->get('/agent/trips?activeTab=upcoming')
            ->assertOk()
            ->assertSee('Dubai Trip');

        // 2. Livewire ListTrips with activeTab=upcoming + EVERY filter applied
        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::actingAs($owner)
            ->test(ListTrips::class, ['activeTab' => 'upcoming'])
            ->assertOk()
            ->filterTable('status', Trip::STATUS_CONFIRMED)
            ->assertOk()
            ->filterTable('payment_state', 'unpaid')
            ->assertOk()
            ->filterTable('currency', 'ILS')
            ->assertOk()
            ->filterTable('customer_id', $customer->id)
            ->assertOk()
            ->filterTable('created_by_user_id', $owner->id)
            ->assertOk()
            ->filterTable('departure_dates', [
                'from' => now()->toDateString(),
                'until' => now()->addDays(20)->toDateString(),
            ])
            ->assertOk()
            ->filterTable('portal_viewed', 'not_viewed')
            ->assertOk();
    }
}
