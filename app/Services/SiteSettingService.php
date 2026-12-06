<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SiteSettingService
{
    public const CACHE_KEY = 'miqa_site_settings_cache_v1';

    /**
     * Default navigation items for the Storefront header navbar.
     *
     * @return array<int, array{label: string, link_type: string, internal_url: string, external_url: ?string, url: string, open_in_new_tab: bool, is_active: bool}>
     */
    public static function defaultNavbarItems(): array
    {
        return [
            ['label' => 'Semua Katalog', 'link_type' => 'internal', 'internal_url' => '/', 'external_url' => null, 'url' => '/', 'open_in_new_tab' => false, 'is_active' => true],
            ['label' => 'Kelas Batch', 'link_type' => 'internal', 'internal_url' => '/?type=batch_class', 'external_url' => null, 'url' => '/?type=batch_class', 'open_in_new_tab' => false, 'is_active' => true],
            ['label' => 'Short Class', 'link_type' => 'internal', 'internal_url' => '/?type=short_class', 'external_url' => null, 'url' => '/?type=short_class', 'open_in_new_tab' => false, 'is_active' => true],
            ['label' => 'Merchandise', 'link_type' => 'internal', 'internal_url' => '/?type=merchandise', 'external_url' => null, 'url' => '/?type=merchandise', 'open_in_new_tab' => false, 'is_active' => true],
        ];
    }

    /**
     * Default quick links for the Storefront footer.
     *
     * @return array<int, array{label: string, link_type: string, internal_url: string, external_url: ?string, url: string}>
     */
    public static function defaultFooterLinks(): array
    {
        return [
            ['label' => 'Katalog', 'link_type' => 'internal', 'internal_url' => '/', 'external_url' => null, 'url' => '/'],
            ['label' => 'Bergabung', 'link_type' => 'internal', 'internal_url' => '/miqans/login', 'external_url' => null, 'url' => '/miqans/login'],
        ];
    }

    /**
     * Default settings fallback when database table is not yet migrated or key is unset.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            // Brand Group
            'brand_name' => 'My MIQANS',
            'admin_brand_name' => 'MIQA Internal ERP',
            'brand_tagline' => "Muslim Qur'anic Academy Aqsyanna",
            'meta_description' => "Platform Akademi, Kelas Batch, Short Class & Official Merchandise Muslim Qur'anic Academy Aqsyanna (MIQA).",
            'brand_logo' => null,
            'brand_logo_white' => null,
            'brand_favicon' => null,
            'primary_color' => '#D4AF37',
            'navy_color' => '#061E3A',

            // Contact & Social Media Group
            'contact_whatsapp' => '6281234567890',
            'contact_email' => 'info@miqa.web.id',
            'contact_address' => 'Sekretariat Muslim Qur\'anic Academy Aqsyanna (MIQA), Indonesia',
            'website_url' => 'https://miqa.web.id',
            'social_instagram' => 'https://instagram.com/miqa.official',
            'social_tiktok' => 'https://tiktok.com/@miqa.official',
            'social_youtube' => 'https://youtube.com/@miqaofficial',
            'social_facebook' => 'https://facebook.com/miqaofficial',

            // Navigation (Navbar & Footer) Group
            'navbar_items' => json_encode(static::defaultNavbarItems()),
            'navbar_cta_label' => 'Bergabung',
            'navbar_cta_link_type' => 'internal',
            'navbar_cta_internal_url' => '/miqans/login',
            'navbar_cta_external_url' => '',
            'navbar_cta_url' => '/miqans/login',
            'navbar_cta_visible' => '1',
            'footer_description' => 'Platform Akademi, Kelas Batch, Short Class & Official Merchandise MIQANS',
            'footer_links' => json_encode(static::defaultFooterLinks()),
            'footer_copyright' => '© ' . date('Y') . " Muslim Qur'anic Academy Aqsyanna (MIQA). All rights reserved.",
            'footer_show_socials' => '1',

            // Social Login Group (Default aktif = true / '1')
            'social_login_enabled' => '1',
            'social_login_google_enabled' => '1',
            'social_login_google_client_id' => '',
            'social_login_google_client_secret' => '',
            'social_login_apple_enabled' => '1',
            'social_login_apple_client_id' => '',
            'social_login_apple_client_secret' => '',
            'social_login_facebook_enabled' => '1',
            'social_login_facebook_client_id' => '',
            'social_login_facebook_client_secret' => '',

            // Shipping Group
            'shipping_provider' => 'fallback',
            'shipping_api_key' => '',
            'shipping_origin_city' => 'Bandung',
            'shipping_origin_city_id' => '23',
            'shipping_origin_postal_code' => '40111',
            'shipping_enabled_couriers' => json_encode(['jne', 'jnt', 'sicepat', 'anteraja']),

            // Certificate & Graduation Settings
            'certificate_number_format' => 'CERT-MIQA-{BATCH}-{YEAR}-{SEQ}',
            'certificate_predicate_rules' => json_encode(\App\Services\CertificateIssuanceService::defaultPredicateRules()),

            // Legacy Tracking Pixel keys
            'gtm_enabled' => '0',
            'gtm_container_id' => '',
            'meta_pixel_enabled' => '0',
            'meta_pixel_id' => '',
            'tiktok_pixel_enabled' => '0',
            'tiktok_pixel_id' => '',
            'snackvideo_pixel_enabled' => '0',
            'snackvideo_pixel_id' => '',
            'custom_head_script' => '',
            'custom_body_script' => '',
        ];
    }

    /**
     * Load all settings from cache or database safely.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $defaults = static::defaults();

        try {
            if (! Schema::hasTable('site_settings')) {
                return $defaults;
            }

            $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
                $rows = SiteSetting::all();
                $mapped = [];

                foreach ($rows as $row) {
                    $val = $row->value;
                    if ($row->is_encrypted && filled($val)) {
                        try {
                            $val = Crypt::decryptString($val);
                        } catch (Throwable) {
                            // fallback to raw value
                        }
                    }
                    $mapped[$row->key] = $val;
                }

                return $mapped;
            });

            return array_merge($defaults, $stored);
        } catch (Throwable) {
            return $defaults;
        }
    }

    /**
     * Get a single setting value by key with optional fallback default.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        $defaults = static::defaults();

        return $default ?? ($defaults[$key] ?? null);
    }

    /**
     * Get a boolean setting value.
     */
    public function bool(string $key, bool $default = false): bool
    {
        $all = $this->all();

        if (! array_key_exists($key, $all) || $all[$key] === null) {
            return $default;
        }

        return filter_var($all[$key], FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Get decoded array for JSON settings (such as navbar_items or footer_links).
     *
     * @param  array<int, mixed>  $default
     * @return array<int, mixed>
     */
    public function array(string $key, array $default = []): array
    {
        $raw = $this->get($key);

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && filled($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $default;
    }

    /**
     * Get active navbar items for the public Storefront header with smart link resolution.
     *
     * @return array<int, array<string, mixed>>
     */
    public function navbarItems(): array
    {
        $items = $this->array('navbar_items', static::defaultNavbarItems());

        $active = array_values(array_filter($items, fn (array $item): bool => (bool) ($item['is_active'] ?? true)));

        return array_map(fn (array $item): array => InternalLinkOptionsService::dehydrateLinkItem($item), $active);
    }

    /**
     * Get resolved Navbar CTA URL with backward compatibility.
     */
    public function navbarCtaUrl(): string
    {
        return InternalLinkOptionsService::resolveUrl(
            $this->get('navbar_cta_link_type') ? (string) $this->get('navbar_cta_link_type') : null,
            $this->get('navbar_cta_internal_url') ? (string) $this->get('navbar_cta_internal_url') : null,
            $this->get('navbar_cta_external_url') ? (string) $this->get('navbar_cta_external_url') : null,
            $this->get('navbar_cta_url') ? (string) $this->get('navbar_cta_url') : null,
            '/miqans/login'
        );
    }

    /**
     * Get footer quick links for the public Storefront footer with smart link resolution.
     *
     * @return array<int, array<string, mixed>>
     */
    public function footerLinks(): array
    {
        $links = $this->array('footer_links', static::defaultFooterLinks());

        return array_map(fn (array $item): array => InternalLinkOptionsService::dehydrateLinkItem($item), $links);
    }

    /**
     * Create or update a single setting and flush the cache.
     */
    public function set(string $key, mixed $value, string $group = 'brand', bool $isEncrypted = false): ?SiteSetting
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return null;
            }

            if (is_bool($value)) {
                $normalized = $value ? '1' : '0';
            } elseif (is_array($value)) {
                $normalized = json_encode(array_values($value));
            } elseif ($value === null) {
                $normalized = null;
            } else {
                $normalized = (string) $value;
            }

            if ($isEncrypted && filled($normalized)) {
                $normalized = Crypt::encryptString($normalized);
            }

            $setting = SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => $group,
                    'value' => $normalized,
                    'is_encrypted' => $isEncrypted,
                ]
            );

            $this->clearCache();

            return $setting;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Save multiple settings at once and flush the cache.
     *
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values, string $defaultGroup = 'brand'): void
    {
        foreach ($values as $key => $value) {
            $group = $this->resolveGroupForKey($key, $defaultGroup);
            $this->set($key, $value, $group);
        }

        $this->clearCache();
    }

    /**
     * Determine group name for a given setting key.
     */
    public function resolveGroupForKey(string $key, string $fallback = 'brand'): string
    {
        if (str_starts_with($key, 'social_login_')) {
            return 'social_auth';
        }

        if (str_starts_with($key, 'contact_') || str_starts_with($key, 'social_') || $key === 'website_url') {
            return 'contact';
        }

        if (str_starts_with($key, 'navbar_') || str_starts_with($key, 'footer_')) {
            return 'navigation';
        }

        if (str_starts_with($key, 'shipping_')) {
            return 'shipping';
        }

        if (str_starts_with($key, 'social_login_')) {
            return 'social_auth';
        }

        if (
            str_starts_with($key, 'gtm_')
            || str_starts_with($key, 'meta_pixel_')
            || str_starts_with($key, 'tiktok_pixel_')
            || str_starts_with($key, 'snackvideo_pixel_')
            || str_starts_with($key, 'custom_')
        ) {
            return 'tracking';
        }

        return $fallback;
    }

    /**
     * Clear the cached settings.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Get the public URL for the main brand logo with safe fallback to public/images/logo-miqa.png.
     */
    public function logoUrl(): string
    {
        $path = $this->get('brand_logo');

        if (is_string($path) && filled($path)) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return asset('storage/' . ltrim($path, '/'));
        }

        return asset('images/logo-miqa.png');
    }

    /**
     * Get the public URL for the white/alternative brand logo with fallback to main logo.
     */
    public function logoWhiteUrl(): string
    {
        $path = $this->get('brand_logo_white');

        if (is_string($path) && filled($path)) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return asset('storage/' . ltrim($path, '/'));
        }

        return $this->logoUrl();
    }

    /**
     * Get the public URL for the brand favicon with fallback to public/images/logo-miqa.png.
     */
    public function faviconUrl(): string
    {
        $path = $this->get('brand_favicon');

        if (is_string($path) && filled($path)) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return asset('storage/' . ltrim($path, '/'));
        }

        return asset('images/logo-miqa.png');
    }
}
