<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Mail\EmailVerificationCodeMail;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class EmailOtpAndGoogleOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_login_requires_6_digit_email_otp_and_blocks_wrong_codes(): void
    {
        Mail::fake();
        Cache::flush();

        $tenant = Tenant::create([
            'name' => 'Secure Tours',
            'email' => 'secure@tours.test',
            'status' => 'active',
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        $agent = User::create([
            'name' => 'Ron Agent',
            'email' => 'ron@tours.test',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'agent',
            'agency_role' => User::AGENCY_ROLE_OWNER,
            'tenant_id' => $tenant->id,
            'language' => 'he',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('agent'));

        $capturedCode = null;

        $component = Livewire::test(Login::class)
            ->fillForm([
                'email' => 'ron@tours.test',
                'password' => 'SecretPass123!',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertSet('emailOtpSent', true);

        // User is NOT authenticated yet before verifying the email code
        $this->assertGuest();

        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;
            $html = $mail->render();

            return $mail->hasTo('ron@tours.test')
                && $mail->purpose === 'login'
                && strlen($mail->code) === 6
                && str_contains($html, $mail->code);
        });
        $this->assertNotNull($capturedCode);

        // Wrong code fails and keeps user as guest
        $component->set('emailOtpCode', '000000')
            ->call('verifyEmailOtp')
            ->assertHasErrors(['emailOtpCode']);
        $this->assertGuest();

        // Correct code completes login
        $component->set('emailOtpCode', $capturedCode)
            ->call('verifyEmailOtp')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($agent);
    }

    public function test_suspended_agent_cannot_request_email_login_otp(): void
    {
        Mail::fake();
        Cache::flush();

        $tenant = Tenant::create([
            'name' => 'Suspended Tours',
            'email' => 'susp@tours.test',
            'status' => 'suspended',
            'currency' => 'ILS',
            'language' => 'he',
        ]);

        User::create([
            'name' => 'Blocked Agent',
            'email' => 'blocked@tours.test',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'agent',
            'tenant_id' => $tenant->id,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('agent'));

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'blocked@tours.test',
                'password' => 'SecretPass123!',
            ])
            ->call('authenticate')
            ->assertHasErrors(['data.email'])
            ->assertSet('emailOtpSent', false);

        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_registration_honeypot_blocks_spam_bots_without_sending_email(): void
    {
        Mail::fake();
        Plan::ensureDefaultPlansExist();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        $this->post('/register', [
            'agency_name' => 'Spam Agency',
            'owner_name' => 'Spam Bot',
            'email' => 'bot@spam.test',
            'phone' => '0500000000',
            'password' => 'Pass1234!',
            'password_confirmation' => 'Pass1234!',
            'plan_id' => $pro->id,
            'website_url' => 'https://spam-link.example',
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertNull(User::where('email', 'bot@spam.test')->first());
    }

    public function test_google_onboarding_allows_optional_address_and_business_id(): void
    {
        config()->set('services.google.client_id', 'google-client-id');
        config()->set('services.google.client_secret', 'google-client-secret');

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-token'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-opt-99',
                'email' => 'minimal.google@agency.test',
                'name' => 'Minimal User',
            ], 200),
        ]);

        // Simulate stale password_hash_web from a previous user session in the same browser
        $this->withSession(['password_hash_web' => Hash::make('old-other-user-password')]);

        $this->get('/auth/google?plan=pro');
        $state = session('google_oauth_state');

        $this->get('/auth/google/callback?state=' . $state . '&code=code-1')
            ->assertRedirect(route('auth.google.complete.show'));

        // Missing phone fails validation
        $this->post(route('auth.google.complete.store'), [
            'owner_name' => 'Minimal User',
            'agency_name' => 'Minimal Tours',
            'phone' => '',
        ])->assertSessionHasErrors('phone');

        // Providing phone & names without optional address/business_id succeeds cleanly
        $this->post(route('auth.google.complete.store'), [
            'owner_name' => 'Minimal User',
            'agency_name' => 'Minimal Tours',
            'phone' => '052-7654321',
            'address' => '',
            'business_id' => '',
            'accept_terms' => '1',
        ])->assertRedirect('/agent');

        $user = User::where('email', 'minimal.google@agency.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('052-7654321', $user->phone);
        $this->assertNull($user->tenant->address);
        $this->assertNull($user->tenant->business_id);

        // Following redirect to /agent enters the workspace directly (NOT kicked back to /agent/login!)
        $this->get('/agent')
            ->assertOk()
            ->assertSee('Minimal Tours');
        $this->assertAuthenticatedAs($user);
    }
}
