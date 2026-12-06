<?php

namespace Tests\Feature;

use App\Models\TrackingPixel;
use App\Models\User;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebSetupAndMultiPixelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_three_web_setup_submenus_respond_200_ok_for_authorized_roles(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $marketing = User::where('email', 'marketing@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();

        // 1. Super Admin can access all 3 sub-menus under Web Setup
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('brand-settings'))
            ->assertStatus(200)
            ->assertSee('Web Setup')
            ->assertSee('Pengaturan Brand');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('navigation-settings'))
            ->assertStatus(200)
            ->assertSee('Navbar & Footer');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('tracking-pixels'))
            ->assertStatus(200)
            ->assertSee('Tracking Pixel & Tag Manager')
            ->assertSee('Google Tag Manager Utama MIQA')
            ->assertSee('Meta Pixel Utama MIQA (FB & IG)');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('tracking-pixels/create'))
            ->assertStatus(200);

        // 2. Marketing can access all 3 sub-menus under Web Setup
        $this->flushSession();
        $this->actingAs($marketing)
            ->get($this->adminUrl('brand-settings'))
            ->assertStatus(200);

        $this->actingAs($marketing)
            ->get($this->adminUrl('navigation-settings'))
            ->assertStatus(200);

        $this->actingAs($marketing)
            ->get($this->adminUrl('tracking-pixels'))
            ->assertStatus(200);

        // 3. Protokoler is forbidden from Web Setup menus
        $this->flushSession();
        $this->actingAs($protokoler)
            ->get($this->adminUrl('brand-settings'))
            ->assertStatus(403);

        $this->actingAs($protokoler)
            ->get($this->adminUrl('navigation-settings'))
            ->assertStatus(403);

        $this->actingAs($protokoler)
            ->get($this->adminUrl('tracking-pixels'))
            ->assertStatus(403);
    }

    public function test_multiple_pixels_per_platform_with_separate_header_and_footer_scripts_render_on_storefront(): void
    {
        // Create 2 active Meta Pixels + 1 active GTM + 1 active TikTok Pixel, each with custom header & footer scripts
        $meta1 = TrackingPixel::create([
            'name' => 'Meta Pixel Brand Awareness',
            'platform' => 'meta_pixel',
            'pixel_id' => '111111111111111',
            'header_script' => '<script>window.__meta1HeaderLoaded = true;</script>',
            'footer_script' => '<script>window.__meta1FooterLoaded = true;</script>',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $meta2 = TrackingPixel::create([
            'name' => 'Meta Pixel Retargeting Batch 9',
            'platform' => 'meta_pixel',
            'pixel_id' => '222222222222222',
            'header_script' => '<script>window.__meta2HeaderLoaded = true;</script>',
            'footer_script' => '<script>window.__meta2FooterLoaded = true;</script>',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $gtm = TrackingPixel::create([
            'name' => 'GTM Conversion Container',
            'platform' => 'google_tag_manager',
            'pixel_id' => 'GTM-MULTI888',
            'header_script' => '<meta name="gtm-custom-head" content="active-gtm-head">',
            'footer_script' => '<script>console.log("gtm-footer-ready");</script>',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        // Both Meta Pixel IDs and their custom header & footer scripts appear in HTML
        $response->assertSee("fbq('init', '111111111111111')", false);
        $response->assertSee("fbq('init', '222222222222222')", false);
        $response->assertSee('window.__meta1HeaderLoaded = true;', false);
        $response->assertSee('window.__meta1FooterLoaded = true;', false);
        $response->assertSee('window.__meta2HeaderLoaded = true;', false);
        $response->assertSee('window.__meta2FooterLoaded = true;', false);

        // GTM ID, noscript iframe, header script, and footer script appear
        $response->assertSee('GTM-MULTI888', false);
        $response->assertSee('https://www.googletagmanager.com/ns.html?id=GTM-MULTI888', false);
        $response->assertSee('active-gtm-head', false);
        $response->assertSee('console.log("gtm-footer-ready");', false);

        // Deactivate the second Meta Pixel and GTM -> verify they are immediately removed from HTML
        $meta2->update(['is_active' => false]);
        $gtm->update(['is_active' => false]);

        $afterResponse = $this->get('/');
        $afterResponse->assertStatus(200);

        // Meta 1 remains active
        $afterResponse->assertSee("fbq('init', '111111111111111')", false);
        $afterResponse->assertSee('window.__meta1HeaderLoaded = true;', false);

        // Meta 2 & GTM are gone
        $afterResponse->assertDontSee('222222222222222');
        $afterResponse->assertDontSee('window.__meta2HeaderLoaded = true;');
        $afterResponse->assertDontSee('window.__meta2FooterLoaded = true;');
        $afterResponse->assertDontSee('GTM-MULTI888');
        $afterResponse->assertDontSee('console.log("gtm-footer-ready");');

        // Clean up reference
        $this->assertTrue($meta1->fresh()->is_active);
    }

    public function test_updating_navbar_and_footer_settings_reflects_immediately_on_storefront(): void
    {
        $service = app(SiteSettingService::class);

        $service->setMany([
            'navbar_items' => [
                ['label' => 'Program Eksekutif Batch 9', 'url' => '/?type=batch_class', 'open_in_new_tab' => false, 'is_active' => true],
                ['label' => 'Katalog Merchandise Resmi', 'url' => '/?type=merchandise', 'open_in_new_tab' => false, 'is_active' => true],
                ['label' => 'Menu Nonaktif Rahasia', 'url' => '/hidden', 'open_in_new_tab' => false, 'is_active' => false],
            ],
            'navbar_cta_label' => 'Gabung Portal MIQANS Sekarang',
            'navbar_cta_url' => '/miqans',
            'navbar_cta_visible' => true,
            'footer_description' => 'Akademi Kepemimpinan & Dakwah Qurani Modern MIQA.',
            'footer_links' => [
                ['label' => 'Panduan Pendaftaran Batch', 'url' => '/?type=batch_class'],
                ['label' => 'Hubungi Sekretariat MIQA', 'url' => 'https://miqa.web.id'],
            ],
            'footer_copyright' => '© 2026 Hak Cipta Resmi MIQA Executive Portal.',
            'footer_show_socials' => true,
        ], 'navigation');

        $response = $this->get('/');
        $response->assertStatus(200);

        // Active navbar items & CTA label are rendered
        $response->assertSee('Program Eksekutif Batch 9');
        $response->assertSee('Katalog Merchandise Resmi');
        $response->assertSee('Gabung Portal MIQANS Sekarang');

        // Inactive navbar item is not rendered
        $response->assertDontSee('Menu Nonaktif Rahasia');

        // Dynamic footer description, quick links, and copyright are rendered
        $response->assertSee('Akademi Kepemimpinan & Dakwah Qurani Modern MIQA.');
        $response->assertSee('Panduan Pendaftaran Batch');
        $response->assertSee('Hubungi Sekretariat MIQA');
        $response->assertSee('© 2026 Hak Cipta Resmi MIQA Executive Portal.');
    }
}
