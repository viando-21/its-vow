<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class NewAuthAndPolicyFeaturesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Google redirect redirects to provider when configured
     */
    public function test_google_redirect_initiates_oauth(): void
    {
        // Set mock config
        config(['services.google.client_id' => 'mock-client-id']);
        config(['services.google.client_secret' => 'mock-secret']);
        config(['services.google.redirect' => 'http://localhost/auth/google/callback']);

        $response = $this->get(route('auth.google'));
        // Should redirect to accounts.google.com
        $response->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
    }

    /**
     * Test Google redirect warns gracefully if not configured
     */
    public function test_google_redirect_warns_if_unconfigured(): void
    {
        config(['services.google.client_id' => null]);

        $response = $this->get(route('auth.google'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
    }

    /**
     * Test Google callback creates new customer user
     */
    public function test_google_callback_creates_and_logs_in_new_customer(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-12345');
        $socialiteUser->shouldReceive('getName')->andReturn('Budi Santoso');
        $socialiteUser->shouldReceive('getEmail')->andReturn('budi@example.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/avatar.jpg');
        $socialiteUser->user = ['email_verified' => true];

        $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('customer', $user->role);
        $this->assertEquals('google-id-12345', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
    }

    /**
     * Test Google callback NEVER grants admin role to existing or new user
     */
    public function test_google_callback_never_elevates_to_admin(): void
    {
        // Existing user is customer
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'role' => 'customer',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-999');
        $socialiteUser->shouldReceive('getName')->andReturn('Customer Name');
        $socialiteUser->shouldReceive('getEmail')->andReturn('customer@example.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);
        $socialiteUser->user = ['email_verified' => true];

        $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $this->assertAuthenticatedAs($customer);
        $this->assertEquals('customer', $customer->fresh()->role);
    }

    /**
     * Test email verification notice page renders for unverified customer
     */
    public function test_verification_notice_page_renders_for_unverified_user(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get(route('verification.notice'));
        $response->assertStatus(200);
        $response->assertSee('Verifikasi Alamat Email Anda');
    }

    /**
     * Test email verification link verifies the user
     */
    public function test_valid_verification_link_verifies_user(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('success');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    /**
     * Test invalid hash fails verification with 403 Forbidden
     */
    public function test_invalid_verification_hash_fails(): void
    {
        $user = User::factory()->unverified()->create();

        $invalidUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => 'invalid-hash-string']
        );

        $response = $this->actingAs($user)->get($invalidUrl);
        $response->assertStatus(403);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    /**
     * Test forgot password page renders
     */
    public function test_forgot_password_page_renders(): void
    {
        $response = $this->get(route('password.request'));
        $response->assertStatus(200);
        $response->assertSee('Lupa Kata Sandi');
    }

    /**
     * Test forgot password sends reset link email
     */
    public function test_forgot_password_sends_reset_email(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'user@example.com']);

        $response = $this->post(route('password.email'), [
            'email' => 'user@example.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    /**
     * Test password reset flow with valid token
     */
    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'resetuser@example.com',
            'password' => Hash::make('oldpassword123'),
        ]);

        $token = Password::createToken($user);

        // View reset form
        $viewResponse = $this->get(route('password.reset', ['token' => $token, 'email' => 'resetuser@example.com']));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Atur Ulang Kata Sandi');

        // Post new password
        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'resetuser@example.com',
            'password' => 'NewPassword999!',
            'password_confirmation' => 'NewPassword999!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPassword999!', $user->fresh()->password));
    }

    /**
     * Test policy pages render successfully
     */
    public function test_policy_pages_render_successfully(): void
    {
        $policies = [
            'privacy.policy' => 'Kebijakan Privasi',
            'terms.conditions' => 'Syarat & Ketentuan',
            'shipping.policy' => 'Kebijakan Pengiriman',
            'return.policy' => 'Kebijakan Pembatalan & Pengembalian',
        ];

        foreach ($policies as $routeName => $expectedText) {
            $response = $this->get(route($routeName));
            $response->assertStatus(200);
            $response->assertSee($expectedText);
        }
    }

    /**
     * Test artisan make:admin command
     */
    public function test_artisan_make_admin_command(): void
    {
        $this->artisan('make:admin', [
            '--name' => 'Commander Admin',
            '--email' => 'commander@itsvow.com',
            '--password' => 'SecurePass1234!',
        ])->assertExitCode(0);

        $admin = User::where('email', 'commander@itsvow.com')->first();
        $this->assertNotNull($admin);
        $this->assertEquals('admin', $admin->role);
        $this->assertTrue(Hash::check('SecurePass1234!', $admin->password));
    }
}
