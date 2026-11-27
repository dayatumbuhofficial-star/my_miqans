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
        $adminResponse = $this->get('/admin/login');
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
            ->get('/admin/social-auth-settings')
            ->assertStatus(200)
            ->assertSee('Social Login (OAuth)')
            ->assertSee('Google Sign-In')
            ->assertSee('Apple Sign-In')
            ->assertSee('Facebook Login');

        $this->flushSession();
        $this->actingAs($marketing)
            ->get('/admin/social-auth-settings')
            ->assertStatus(200);

        $this->flushSession();
        $this->actingAs($protokoler)
            ->get('/admin/social-auth-settings')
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
}
