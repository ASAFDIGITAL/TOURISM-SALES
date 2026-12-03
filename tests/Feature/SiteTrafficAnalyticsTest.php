<?php

namespace Tests\Feature;

use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiteTrafficAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_visits_track_facebook_campaigns_filter_bots_and_render_in_admin(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'traffic-admin@tourism.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        // 1. Human mobile visitor arriving from Facebook ad (fbclid + utm_campaign)
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
        ])->get('/?fbclid=IwAR123456&utm_source=facebook&utm_medium=cpc&utm_campaign=fb_summer_2026')
            ->assertOk();

        // Same visitor clicks through to /register (counts as 2 views, 1 unique visitor!)
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
        ])->get('/register?utm_source=facebook&utm_campaign=fb_summer_2026')
            ->assertOk();

        // 1b. Instagram in-app ad click (also carries fbclid!) must be classified accurately as Instagram
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Instagram 312.0.0.21.114',
            'Referer' => 'https://l.instagram.com/',
        ])->get('/?fbclid=IwAR999888')
            ->assertOk();

        // 2. Facebook link-preview bot MUST be ignored (no fake visitor inflation!)
        $this->withHeaders([
            'User-Agent' => 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
        ])->get('/')
            ->assertOk();

        // 3. Super admin checking the landing page MUST be ignored
        $this->actingAs($admin)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0)'])
            ->get('/')
            ->assertOk();

        $this->assertSame(3, SiteVisit::count());
        $this->assertSame(2, SiteVisit::distinct('visitor_hash')->count('visitor_hash'));
        $this->assertSame(2, SiteVisit::where('source', 'facebook')->count());
        $this->assertSame(1, SiteVisit::where('source', 'instagram')->count());
        $this->assertSame(2, SiteVisit::where('utm_campaign', 'fb_summer_2026')->count());
        $this->assertSame(3, SiteVisit::where('device', 'mobile')->count());

        // 4. Admin Dashboard shows Visitors Today KPI & dedicated Traffic Analytics page renders campaign stats
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee(__('ui.admin_visitors_today_label'));

        $this->actingAs($admin)
            ->get('/admin/traffic-analytics')
            ->assertOk()
            ->assertSee('fb_summer_2026')
            ->assertSee('Facebook');
    }

    public function test_admin_dashboard_shows_total_revenue_and_per_plan_breakdown(): void
    {
        \App\Models\Plan::ensureDefaultPlansExist();
        $pro = \App\Models\Plan::where('slug', 'pro')->firstOrFail();
        $basic = \App\Models\Plan::where('slug', 'basic')->firstOrFail();

        $admin = User::create([
            'name' => 'Revenue Admin',
            'email' => 'rev-admin@tourism.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);

        $paidTenant = \App\Models\Tenant::create([
            'name' => 'Paid Pro Agency',
            'email' => 'paidpro@agency.test',
            'phone' => '050-1111111',
            'status' => 'active',
            'is_trial' => false,
            'expires_at' => now()->addDays(25)->toDateString(),
            'plan_id' => $pro->id,
            'currency' => 'ILS',
        ]);

        \App\Models\Tenant::create([
            'name' => 'Trial Basic Agency',
            'email' => 'trialbasic@agency.test',
            'phone' => '050-2222222',
            'status' => 'active',
            'is_trial' => true,
            'trial_ends_at' => now()->addDays(10),
            'plan_id' => $basic->id,
            'currency' => 'ILS',
        ]);

        \App\Models\SubscriptionInvoice::create([
            'tenant_id' => $paidTenant->id,
            'plan_id' => $pro->id,
            'billing_cycle' => 'monthly',
            'status' => \App\Models\SubscriptionInvoice::STATUS_PAID,
            'subtotal_amount' => 299.00,
            'vat_rate' => 18,
            'vat_amount' => 53.82,
            'total_amount' => 352.82,
            'currency' => 'ILS',
            'paid_at' => now(),
        ]);

        \App\Models\SubscriptionInvoice::create([
            'tenant_id' => $paidTenant->id,
            'plan_id' => $pro->id,
            'billing_cycle' => 'one_time',
            'status' => \App\Models\SubscriptionInvoice::STATUS_PAID,
            'subtotal_amount' => 50.00,
            'vat_rate' => 18,
            'vat_amount' => 9.00,
            'total_amount' => 59.00,
            'currency' => 'ILS',
            'paid_at' => now(),
        ]);

        \App\Models\Customer::create([
            'tenant_id' => $paidTenant->id,
            'name' => 'VIP Client 1',
            'phone' => '052-1112233',
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee(__('ui.admin_rev_plans_heading'))
            ->assertSee('411.82')
            ->assertSee('59.00')
            ->assertSee($pro->getLocalizedName('he'))
            ->assertSee($basic->getLocalizedName('he'));
    }
}
