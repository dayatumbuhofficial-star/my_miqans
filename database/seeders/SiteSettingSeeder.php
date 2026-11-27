<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Services\SiteSettingService;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Seed default MIQA brand identity, contact/social links, and tracking pixel settings.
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
    }
}
