<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class SocialAuthFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_social_login_buttons_render_on_miqans_login_and_register_pages(): void
    {
        // 1. Visit /miqans/login
        $loginResponse = $this->get('/miqans/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('Atau lanjutkan dengan');
        $loginResponse->assertSee('Google');
        $loginResponse->assertSee('Apple');
        $loginResponse->assertSee('Facebook');
        $loginResponse->assertSee('/auth/social/google/redirect');
        $loginResponse->assertSee('/auth/social/apple/redirect');
        $loginResponse->assertSee('/auth/social/facebook/redirect');

        // 2. Visit /miqans/register
        $registerResponse = $this->get('/miqans/register');
        $registerResponse->assertStatus(200);
        $registerResponse->assertSee('Atau lanjutkan dengan');
        $registerResponse->assertSee('Google');
        $registerResponse->assertSee('Apple');
        $registerResponse->assertSee('Facebook');
        $registerResponse->assertSee('/auth/social/google/redirect');
        $registerResponse->assertSee('/auth/social/apple/redirect');
        $registerResponse->assertSee('/auth/social/facebook/redirect');
    }

    public function test_social_login_buttons_do_not_render_on_admin_login(): void
    {
        $adminResponse = $this->get($this->adminUrl('login'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertDontSee('Atau lanjutkan dengan');
        $adminResponse->assertDontSee('/auth/social/google/redirect');
        $adminResponse->assertDontSee('/auth/social/apple/redirect');
        $adminResponse->assertDontSee('/auth/social/facebook/redirect');
    }

    public function test_social_auth_settings_page_responds_200_for_authorized_roles(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $marketing = User::where('email', 'marketing@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('social-auth-settings'))
            ->assertStatus(200)
            ->assertSee('Social Login (OAuth)')
            ->assertSee('Google Sign-In')
            ->assertSee('Apple Sign-In')
            ->assertSee('Facebook Login');

        $this->flushSession();
        $this->actingAs($marketing)
            ->get($this->adminUrl('social-auth-settings'))
            ->assertStatus(200);

        $this->flushSession();
        $this->actingAs($protokoler)
            ->get($this->adminUrl('social-auth-settings'))
            ->assertStatus(403);
    }

    public function test_disabling_social_provider_hides_button_on_miqans_login(): void
    {
        $service = app(SiteSettingService::class);
        $service->set('social_login_google_enabled', false, 'social_auth');
        $service->set('social_login_facebook_enabled', false, 'social_auth');

        $response = $this->get('/miqans/login');
        $response->assertStatus(200);
        $response->assertSee('Atau lanjutkan dengan');
        $response->assertSee('Apple');
        $response->assertDontSee('Google');
        $response->assertDontSee('Facebook');
    }

    public function test_social_callback_authenticates_or_creates_user_with_miqans_role(): void
    {
        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-unique-id-12345');
        $abstractUser->shouldReceive('getEmail')->andReturn('peserta.google@gmail.com');
        $abstractUser->shouldReceive('getName')->andReturn('Ahmad Peserta');
        $abstractUser->shouldReceive('getNickname')->andReturn('Ahmad');
        $abstractUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/avatar.jpg');
        $abstractUser->token = 'mock-oauth-token';
        $abstractUser->refreshToken = 'mock-refresh-token';

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get('/auth/social/google/callback');
        $response->assertRedirect('/miqans');

        $this->assertAuthenticated();
        $user = auth()->user();
        $this->assertNotNull($user);
        $this->assertEquals('peserta.google@gmail.com', $user->email);
        $this->assertEquals('Ahmad Peserta', $user->name);
        $this->assertTrue($user->hasRole('miqans'));

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-unique-id-12345',
        ]);
    }

    public function test_social_redirect_stores_creator_panel_in_session_and_handles_missing_credentials_gracefully(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $response = $this->get('/auth/social/google/redirect?panel=creator');

        $response->assertRedirect('/creator/login');
        $response->assertSessionHas('social_auth_panel', 'creator');
        $response->assertSessionHas('error');

        // Follow redirect to verify friendly alert renders cleanly on /creator/login
        $this->get('/creator/login')
            ->assertStatus(200)
            ->assertSee('belum dikonfigurasi');
    }

    public function test_social_callback_for_creator_panel_assigns_creator_role_and_redirects_to_creator(): void
    {
        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-creator-id-999');
        $abstractUser->shouldReceive('getEmail')->andReturn('kreator.oauth@gmail.com');
        $abstractUser->shouldReceive('getName')->andReturn('Ustadz Kreator OAuth');
        $abstractUser->shouldReceive('getNickname')->andReturn('KreatorOAuth');
        $abstractUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/creator.jpg');
        $abstractUser->token = 'mock-creator-token';
        $abstractUser->refreshToken = 'mock-creator-refresh';

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->withSession(['social_auth_panel' => 'creator'])
            ->get('/auth/social/google/callback');

        $response->assertRedirect('/creator');

        $this->assertAuthenticated();
        $user = auth()->user();
        $this->assertNotNull($user);
        $this->assertEquals('kreator.oauth@gmail.com', $user->email);
        $this->assertTrue($user->hasRole('creator'));
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-creator-id-999',
        ]);
    }

    public function test_social_login_master_and_provider_toggles_control_visibility_on_auth_and_checkout(): void
    {
        $product = \App\Models\Product::where('is_active', true)
            ->where('type', 'digital_product')
            ->firstOrFail();
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));

        // 1. All enabled -> checkout shows Google, Apple, Facebook quick login with redirect=checkout
        $this->get('/checkout')
            ->assertStatus(200)
            ->assertSee('Daftar / Masuk Cepat dengan Akun Sosial')
            ->assertSee('/auth/social/google/redirect?panel=miqans&amp;redirect=checkout', false)
            ->assertSee('/auth/social/apple/redirect?panel=miqans&amp;redirect=checkout', false)
            ->assertSee('/auth/social/facebook/redirect?panel=miqans&amp;redirect=checkout', false);

        // 2. Disable Facebook only -> Facebook hidden on login & checkout, Google & Apple remain
        $settings = app(SiteSettingService::class);
        $settings->set('social_login_facebook_enabled', '0', 'social_auth');

        $this->get('/miqans/login')->assertStatus(200)->assertSee('Google')->assertDontSee('Facebook');
        $this->get('/creator/login')->assertStatus(200)->assertSee('Google')->assertDontSee('Facebook');
        $this->get('/checkout')->assertStatus(200)->assertSee('Google')->assertDontSee('/auth/social/facebook/redirect');

        // 3. Disable master toggle -> ALL social buttons hidden everywhere
        $settings->set('social_login_enabled', '0', 'social_auth');

        $this->get('/miqans/login')->assertStatus(200)->assertDontSee('Atau lanjutkan dengan')->assertDontSee('/auth/social/google/redirect');
        $this->get('/miqans/register')->assertStatus(200)->assertDontSee('Atau lanjutkan dengan');
        $this->get('/creator/login')->assertStatus(200)->assertDontSee('Atau lanjutkan dengan');
        $this->get('/creator/register')->assertStatus(200)->assertDontSee('Atau lanjutkan dengan');
        $this->get('/checkout')->assertStatus(200)->assertDontSee('Daftar / Masuk Cepat dengan Akun Sosial');
    }

    public function test_social_redirect_and_callback_from_checkout_preserves_cart_and_returns_to_checkout(): void
    {
        $product = \App\Models\Product::where('is_active', true)
            ->where('type', 'digital_product')
            ->firstOrFail();
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));

        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        // Missing credentials from checkout redirects back to /checkout and stores checkout redirect in session
        $redirectRes = $this->get('/auth/social/google/redirect?panel=miqans&redirect=checkout');
        $redirectRes->assertRedirect('/checkout');
        $redirectRes->assertSessionHas('social_auth_redirect', 'checkout');

        // Simulate successful OAuth callback from checkout
        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-checkout-id-777');
        $abstractUser->shouldReceive('getEmail')->andReturn('pembeli.checkout@gmail.com');
        $abstractUser->shouldReceive('getName')->andReturn('Pembeli Cepat OAuth');
        $abstractUser->shouldReceive('getNickname')->andReturn('Pembeli');
        $abstractUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/buyer.jpg');
        $abstractUser->token = 'mock-checkout-token';
        $abstractUser->refreshToken = 'mock-checkout-refresh';

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $callbackRes = $this->withSession(['social_auth_panel' => 'miqans', 'social_auth_redirect' => 'checkout'])
            ->get('/auth/social/google/callback');

        $callbackRes->assertRedirect('/checkout');
        $this->assertAuthenticated();

        // Cart remains intact and /checkout renders authenticated user's name & email
        $this->get('/checkout')
            ->assertStatus(200)
            ->assertSee('Pembeli Cepat OAuth')
            ->assertSee('pembeli.checkout@gmail.com')
            ->assertSee($product->name);
    }

    public function test_social_auth_settings_save_google_only_and_all_disabled_updates_auth_checkout_and_redirect_guard(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $product = \App\Models\Product::where('is_active', true)
            ->where('type', 'digital_product')
            ->firstOrFail();

        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        $this->actingAs($superAdmin);

        // 1. Save via SocialAuthSettingsPage Livewire: Master ON, Google ON, Apple OFF, Facebook OFF
        \Livewire\Livewire::test(\App\Filament\Pages\SocialAuthSettingsPage::class)
            ->set('data.social_login_enabled', true)
            ->set('data.social_login_google_enabled', true)
            ->set('data.social_login_apple_enabled', false)
            ->set('data.social_login_facebook_enabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('site_settings', ['key' => 'social_login_enabled', 'value' => '1']);
        $this->assertDatabaseHas('site_settings', ['key' => 'social_login_google_enabled', 'value' => '1']);
        $this->assertDatabaseHas('site_settings', ['key' => 'social_login_apple_enabled', 'value' => '0']);
        $this->assertDatabaseHas('site_settings', ['key' => 'social_login_facebook_enabled', 'value' => '0']);

        // Flush auth to test as guest on auth pages and checkout
        auth()->logout();
        $this->flushSession();

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));

        foreach (['/miqans/login', '/miqans/register', '/creator/login', '/creator/register'] as $authUrl) {
            $this->get($authUrl)
                ->assertStatus(200)
                ->assertSee('Atau lanjutkan dengan')
                ->assertSee('Google')
                ->assertDontSee('/auth/social/apple/redirect')
                ->assertDontSee('/auth/social/facebook/redirect');
        }

        $this->get('/checkout')
            ->assertStatus(200)
            ->assertSee('Daftar / Masuk Cepat dengan Akun Sosial')
            ->assertSee('/auth/social/google/redirect')
            ->assertDontSee('/auth/social/apple/redirect')
            ->assertDontSee('/auth/social/facebook/redirect');

        // Disabled provider redirect endpoint rejects with friendly error
        $this->get('/auth/social/apple/redirect?panel=miqans')
            ->assertRedirect('/miqans/login')
            ->assertSessionHas('error', 'Metode login dengan Apple sedang tidak aktif.');

        $this->get('/auth/social/facebook/redirect?panel=creator')
            ->assertRedirect('/creator/login')
            ->assertSessionHas('error', 'Metode login dengan Facebook sedang tidak aktif.');

        // 2. Master ON, but all 3 providers OFF -> "Atau lanjutkan dengan" & checkout block completely hidden
        $settings = app(SiteSettingService::class);
        $settings->setMany([
            'social_login_enabled' => '1',
            'social_login_google_enabled' => '0',
            'social_login_apple_enabled' => '0',
            'social_login_facebook_enabled' => '0',
        ], 'social_auth');

        foreach (['/miqans/login', '/miqans/register', '/creator/login', '/creator/register'] as $authUrl) {
            $this->get($authUrl)
                ->assertStatus(200)
                ->assertDontSee('Atau lanjutkan dengan')
                ->assertDontSee('/auth/social/google/redirect');
        }

        $this->get('/checkout')
            ->assertStatus(200)
            ->assertDontSee('Daftar / Masuk Cepat dengan Akun Sosial');
    }
}
