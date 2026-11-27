<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\TrackingPixel;
use App\Services\SiteSettingService;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Seed default MIQA brand identity, contact/social links, navigation settings, and initial 4 tracking pixels (inactive).
     */
    public function run(): void
    {
        $service = app(SiteSettingService::class);

        foreach (SiteSettingService::defaults() as $key => $defaultValue) {
            SiteSetting::firstOrCreate(
                ['key' => $key],
                [
                    'group' => $service->resolveGroupForKey($key),
                    'value' => $defaultValue !== null ? (string) $defaultValue : null,
                    'is_encrypted' => false,
                ]
            );
        }

        $service->clearCache();

        // Seed 4 contoh item Tracking Pixel awal dalam status nonaktif (is_active = false)
        $initialPixels = [
            [
                'name' => 'Google Tag Manager Utama MIQA',
                'platform' => 'google_tag_manager',
                'pixel_id' => 'GTM-XXXXXXX',
                'header_script' => null,
                'footer_script' => null,
                'is_active' => false,
                'sort_order' => 1,
            ],
            [
                'name' => 'Meta Pixel Utama MIQA (FB & IG)',
                'platform' => 'meta_pixel',
                'pixel_id' => '123456789012345',
                'header_script' => null,
                'footer_script' => null,
                'is_active' => false,
                'sort_order' => 2,
            ],
            [
                'name' => 'TikTok Pixel Utama MIQA',
                'platform' => 'tiktok_pixel',
                'pixel_id' => 'CXXXXXXXXXXXXXXX',
                'header_script' => null,
                'footer_script' => null,
                'is_active' => false,
                'sort_order' => 3,
            ],
            [
                'name' => 'SnackVideo Pixel Utama MIQA',
                'platform' => 'snackvideo_pixel',
                'pixel_id' => 'SV-XXXXXXXXXXXX',
                'header_script' => null,
                'footer_script' => null,
                'is_active' => false,
                'sort_order' => 4,
            ],
        ];

        foreach ($initialPixels as $pixelData) {
            TrackingPixel::firstOrCreate(
                [
                    'name' => $pixelData['name'],
                    'platform' => $pixelData['platform'],
                ],
                $pixelData
            );
        }

        TrackingPixel::clearCache();
    }
}
