<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SiteSettingService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    /**
     * Supported social providers.
     *
     * @var list<string>
     */
    protected array $supportedProviders = ['google', 'apple', 'facebook'];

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
     * Redirect user to OAuth provider.
     */
    public function redirect(string $provider, SiteSettingService $settings): RedirectResponse
    {
        if (! $this->configureProvider($provider, $settings)) {
            return redirect()->to('/miqans/login')->with('error', "Metode login dengan " . ucfirst($provider) . " sedang tidak aktif.");
        }

        try {
            return Socialite::driver($provider)->redirect();
        } catch (Exception $e) {
            return redirect()->to('/miqans/login')->with('error', "Gagal menghubungkan ke " . ucfirst($provider) . ": " . $e->getMessage());
        }
    }

    /**
     * Handle OAuth provider callback.
     */
    public function callback(string $provider, SiteSettingService $settings): RedirectResponse
    {
        if (! $this->configureProvider($provider, $settings)) {
            return redirect()->to('/miqans/login')->with('error', "Metode login dengan " . ucfirst($provider) . " sedang tidak aktif.");
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Exception $e) {
            return redirect()->to('/miqans/login')->with('error', "Autentikasi " . ucfirst($provider) . " dibatalkan atau gagal: " . $e->getMessage());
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
                $userName = $socialUser->getName() ?? $socialUser->getNickname() ?? ('Peserta ' . ucfirst($provider));
                $generatedEmail = filled($email) ? $email : "{$provider}_{$providerId}@miqa.web.id";

                $user = User::create([
                    'name' => $userName,
                    'email' => $generatedEmail,
                    'password' => Hash::make(Str::random(32)),
                ]);

                // Automatically assign 'miqans' role
                $user->assignRole('miqans');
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

        // Login user
        Auth::login($user, true);

        return redirect()->to('/miqans');
    }
}
