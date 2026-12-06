<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Throwable;

class SocialAuthController extends Controller
{
    public const SESSION_PANEL_KEY = 'social_auth_panel';

    /**
     * Supported social providers.
     *
     * @var list<string>
     */
    protected array $supportedProviders = ['google', 'apple', 'facebook'];

    /**
     * Normalize panel context to either 'creator' or 'miqans'.
     */
    protected function resolvePanel(?string $panel): string
    {
        return $panel === 'creator' ? 'creator' : 'miqans';
    }

    /**
     * Return login URL for the given panel context.
     */
    protected function loginUrlForPanel(string $panel): string
    {
        return $panel === 'creator' ? '/creator/login' : '/miqans/login';
    }

    /**
     * Return dashboard URL for the given panel context.
     */
    protected function dashboardUrlForPanel(string $panel): string
    {
        return $panel === 'creator' ? '/creator' : '/miqans';
    }

    /**
     * Configure provider credentials dynamically from SiteSettingService or .env fallback.
     */
    protected function configureProvider(string $provider, SiteSettingService $settings): bool
    {
        if (! in_array($provider, $this->supportedProviders, true)) {
            return false;
        }

        // Check if enabled in settings
        $enabled = $settings->bool("social_login_{$provider}_enabled", true);
        if (! $enabled) {
            return false;
        }

        // Check dynamic clientId & clientSecret in site_settings
        $clientId = $settings->get("social_login_{$provider}_client_id");
        $clientSecret = $settings->get("social_login_{$provider}_client_secret");

        if (filled($clientId)) {
            Config::set("services.{$provider}.client_id", $clientId);
        }
        if (filled($clientSecret)) {
            Config::set("services.{$provider}.client_secret", $clientSecret);
        }

        return true;
    }

    /**
     * Check whether OAuth client credentials are configured for the provider.
     */
    protected function hasProviderCredentials(string $provider): bool
    {
        return filled(Config::get("services.{$provider}.client_id"))
            && filled(Config::get("services.{$provider}.client_secret"));
    }

    /**
     * Redirect user to OAuth provider.
     */
    public function redirect(Request $request, string $provider, SiteSettingService $settings): RedirectResponse
    {
        $panel = $this->resolvePanel($request->query('panel'));
        $request->session()->put(self::SESSION_PANEL_KEY, $panel);

        $loginUrl = $this->loginUrlForPanel($panel);

        if (! $this->configureProvider($provider, $settings)) {
            return redirect()->to($loginUrl)->with('error', 'Metode login dengan ' . ucfirst($provider) . ' sedang tidak aktif.');
        }

        if (! $this->hasProviderCredentials($provider)) {
            return redirect()->to($loginUrl)->with(
                'error',
                'Login dengan ' . ucfirst($provider) . ' belum dikonfigurasi di server ini. Silakan gunakan email & kata sandi atau hubungi admin.'
            );
        }

        try {
            return Socialite::driver($provider)->redirect();
        } catch (Throwable $e) {
            return redirect()->to($loginUrl)->with('error', 'Gagal menghubungkan ke ' . ucfirst($provider) . ': ' . $e->getMessage());
        }
    }

    /**
     * Handle OAuth provider callback.
     */
    public function callback(Request $request, string $provider, SiteSettingService $settings): RedirectResponse
    {
        $panel = $this->resolvePanel(
            $request->session()->pull(self::SESSION_PANEL_KEY, $request->query('panel'))
        );

        $loginUrl = $this->loginUrlForPanel($panel);

        if (! $this->configureProvider($provider, $settings)) {
            return redirect()->to($loginUrl)->with('error', 'Metode login dengan ' . ucfirst($provider) . ' sedang tidak aktif.');
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            return redirect()->to($loginUrl)->with('error', 'Autentikasi ' . ucfirst($provider) . ' dibatalkan atau gagal: ' . $e->getMessage());
        }

        $email = $socialUser->getEmail();
        $providerId = (string) $socialUser->getId();

        // Check if social account already exists
        $socialAccount = SocialAccount::where('provider', $provider)
            ->where('provider_id', $providerId)
            ->first();

        if ($socialAccount) {
            $user = $socialAccount->user;
        } else {
            // Find existing user by email or create new one
            if (filled($email)) {
                $user = User::where('email', $email)->first();
            } else {
                $user = null;
            }

            if (! $user) {
                $userName = $socialUser->getName() ?? $socialUser->getNickname() ?? ('Pengguna ' . ucfirst($provider));
                $generatedEmail = filled($email) ? $email : "{$provider}_{$providerId}@miqa.web.id";

                $user = User::create([
                    'name' => $userName,
                    'email' => $generatedEmail,
                    'password' => Hash::make(Str::random(32)),
                ]);
            }

            // Create SocialAccount relation
            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_id' => $providerId,
                'token' => $socialUser->token ?? null,
                'refresh_token' => $socialUser->refreshToken ?? null,
                'avatar_url' => $socialUser->getAvatar() ?? null,
            ]);
        }

        // Ensure the user holds the required role for the target panel
        $targetRole = $panel === 'creator' ? 'creator' : 'miqans';
        Role::firstOrCreate([
            'name' => $targetRole,
            'guard_name' => 'web',
        ]);

        if (! $user->hasRole($targetRole)) {
            $user->assignRole($targetRole);
        }

        // Login user
        Auth::login($user, true);

        return redirect()->to($this->dashboardUrlForPanel($panel));
    }
}
