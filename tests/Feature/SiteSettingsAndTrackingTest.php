<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_site_settings_page_responds_200_ok_for_super_admin_and_marketing(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $marketing = User::where('email', 'marketing@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin/site-settings')
            ->assertStatus(200)
            ->assertSee('Identitas Brand')
            ->assertSee('Kontak & Sosial Media')
            ->assertSee('Tracking Pixel & Tag Manager');

        $this->flushSession();
        $this->actingAs($marketing)
            ->get('/admin/site-settings')
            ->assertStatus(200);

        $this->flushSession();
        $this->actingAs($protokoler)
            ->get('/admin/site-settings')
            ->assertStatus(403);
    }

    public function test_updating_brand_name_and_enabling_pixels_injects_scripts_and_brand_into_storefront_html(): void
    {
        $service = app(SiteSettingService::class);

        $service->setMany([
            'brand_name' => 'MIQA Executive Academy',
            'brand_tagline' => 'Pusat Pembinaan Retorika & Dakwah Qurani',
            'gtm_enabled' => true,
            'gtm_container_id' => 'GTM-MIQA999',
            'meta_pixel_enabled' => true,
            'meta_pixel_id' => '99887766554433',
            'tiktok_pixel_enabled' => true,
            'tiktok_pixel_id' => 'CTTMIQA12345',
            'snackvideo_pixel_enabled' => true,
            'snackvideo_pixel_id' => 'SV-MIQA-777',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        // Verify updated Brand Name & Tagline appear in HTML
        $response->assertSee('MIQA Executive Academy');
        $response->assertSee('Pusat Pembinaan Retorika & Dakwah Qurani');

        // Verify all 4 pixel scripts and IDs appear in HTML
        $response->assertSee('GTM-MIQA999');
        $response->assertSee('https://www.googletagmanager.com/gtm.js');
        $response->assertSee('https://www.googletagmanager.com/ns.html?id=GTM-MIQA999');

        $response->assertSee("fbq('init', '99887766554433')", false);
        $response->assertSee("fbq('track', 'PageView')", false);

        $response->assertSee("ttq.load('CTTMIQA12345')", false);
        $response->assertSee('ttq.page()', false);

        $response->assertSee("kwaiq.load('SV-MIQA-777')", false);
        $response->assertSee('kwaiq.page()', false);
    }

    public function test_disabling_pixel_toggles_removes_pixel_scripts_from_storefront_html(): void
    {
        $service = app(SiteSettingService::class);

        $service->setMany([
            'gtm_enabled' => false,
            'gtm_container_id' => 'GTM-MIQA999',
            'meta_pixel_enabled' => false,
            'meta_pixel_id' => '99887766554433',
            'tiktok_pixel_enabled' => false,
            'tiktok_pixel_id' => 'CTTMIQA12345',
            'snackvideo_pixel_enabled' => false,
            'snackvideo_pixel_id' => 'SV-MIQA-777',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertDontSee('GTM-MIQA999');
        $response->assertDontSee('99887766554433');
        $response->assertDontSee('CTTMIQA12345');
        $response->assertDontSee('SV-MIQA-777');
    }
}
