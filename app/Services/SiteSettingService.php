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

            // Tracking Pixel & Tag Manager Group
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
                            // fallback to raw value if not encrypted string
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
                $normalized = json_encode($value);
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
        if (str_starts_with($key, 'contact_') || str_starts_with($key, 'social_') || $key === 'website_url') {
            return 'contact';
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
