<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageWidget;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPageBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_pages_resource_create_and_edit_respond_200_ok_with_two_mode_switcher(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $marketing = User::where('email', 'marketing@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();

        $page = Page::where('slug', 'beranda')->firstOrFail();

        // 1. Super Admin access Create & Edit Page
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('pages'))
            ->assertStatus(200)
            ->assertSee('Halaman CMS')
            ->assertSee('Beranda My MIQANS');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('pages/create'))
            ->assertStatus(200)
            ->assertSee('Editor CMS')
            ->assertSee('Live Preview');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl("pages/{$page->id}/edit"))
            ->assertStatus(200)
            ->assertSee('Editor CMS')
            ->assertSee('Live Preview')
            ->assertSee('Informasi Halaman & SEO');

        $this->actingAs($superAdmin)
            ->get("/admin/pages/{$page->id}/preview")
            ->assertStatus(200)
            ->assertSee('Membangun Generasi Dai & Pemimpin Qur\'ani Berintegritas');

        // 2. Draft preview endpoint returns 200 with session state (including Filament string UUID repeater keys)
        session([
            'cms_page_draft_state' => [
                'title' => 'Draft Landing Page Baru',
                'slug' => 'draft-landing-page',
                'sections' => [
                    'c8a5a411-9f93-4a1c-8c38-51786e0c65be' => [
                        'name' => 'Section Hero Draft',
                        'background_style' => 'navy',
                        'padding_size' => 'normal',
                        'is_visible' => true,
                        'widgets' => [
                            'b4f6c123-1a2b-4c5d-9e8f-776655443322' => [
                                'type' => 'hero_banner',
                                'is_visible' => true,
                                'settings' => [
                                    'title' => 'Draft Judul Hero Banner',
                                    'subtitle' => 'Draft Subjudul Eksklusif',
                                    'cta_primary_text' => 'Klik Disini',
                                    'cta_primary_url' => '/test',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->actingAs($superAdmin)
            ->get('/admin/pages-preview-draft')
            ->assertStatus(200)
            ->assertSee('Draft Judul Hero Banner')
            ->assertSee('Draft Subjudul Eksklusif')
            ->assertSee('Klik Disini');

        // Test empty draft state (when user opens create page and clicks Live Preview before adding sections)
        session(['cms_page_draft_state' => []]);
        $this->actingAs($superAdmin)
            ->get('/admin/pages-preview-draft')
            ->assertStatus(200)
            ->assertSee('Pratinjau Halaman Baru')
            ->assertSee('Halaman ini belum memiliki section aktif.');

        // 3. Marketing access
        $this->flushSession();
        $this->actingAs($marketing)
            ->get($this->adminUrl('pages/create'))
            ->assertStatus(200)
            ->assertSee('Editor CMS')
            ->assertSee('Live Preview');

        $this->actingAs($marketing)
            ->get($this->adminUrl("pages/{$page->id}/edit"))
            ->assertStatus(200);

        // 4. Protokoler forbidden
        $this->flushSession();
        $this->actingAs($protokoler)
            ->get($this->adminUrl('pages'))
            ->assertStatus(403);
    }

    public function test_homepage_route_renders_seeded_cms_homepage_sections_and_widgets(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Hero Banner widget content
        $response->assertSee('Pendaftaran Batch 9 Resmi Dibuka');
        $response->assertSee('Membangun Generasi Dai & Pemimpin Qur\'ani Berintegritas');
        $response->assertSee('Daftar Kelas Batch 9');

        // Stats Grid widget content
        $response->assertSee('300+');
        $response->assertSee('Alumni Pembina Qur\'an');
        $response->assertSee('Batch 9');

        // Product Catalog widget
        $response->assertSee('Program Akademik & Official Merchandise');

        // CTA Banner widget
        $response->assertSee('Mulai Langkah Anda Bersama MIQA Hari Ini');
        $response->assertSee('Masuk / Daftar Portal MIQANS');
    }

    public function test_creating_new_landing_page_renders_at_public_slug_and_captures_utm(): void
    {
        $landingPage = Page::create([
            'title' => 'Promo Eksklusif Batch 9',
            'slug' => 'promo-batch-9',
            'is_homepage' => false,
            'is_published' => true,
        ]);

        $section = PageSection::create([
            'page_id' => $landingPage->id,
            'name' => 'Section Penawaran Khusus',
            'background_style' => 'gold_tint',
            'padding_size' => 'normal',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'hero_banner',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'badge' => 'Early Bird 30%',
                'title' => 'Beasiswa & Potongan Spesial Batch 9',
                'subtitle' => 'Dapatkan potongan biaya SPP dan modul gratis untuk 20 pendaftar pertama.',
                'cta_primary_text' => 'Ambil Promo Sekarang',
                'cta_primary_url' => '/checkout',
            ],
        ]);

        $response = $this->get('/p/promo-batch-9?utm_source=meta_ads&utm_campaign=batch9_earlybird');
        $response->assertStatus(200);
        $response->assertSee('Early Bird 30%');
        $response->assertSee('Beasiswa & Potongan Spesial Batch 9');
        $response->assertSee('Ambil Promo Sekarang');

        // Check UTM captured into session
        $this->assertEquals('meta_ads', session('utm_source'));
        $this->assertEquals('batch9_earlybird', session('utm_campaign'));
    }

    public function test_setting_a_page_as_homepage_demotes_previous_homepage(): void
    {
        $oldHome = Page::where('is_homepage', true)->firstOrFail();
        $this->assertEquals('beranda', $oldHome->slug);

        $newHome = Page::create([
            'title' => 'Beranda Versi Ramadan',
            'slug' => 'beranda-ramadan',
            'is_homepage' => true,
            'is_published' => true,
        ]);

        $this->assertTrue($newHome->fresh()->is_homepage);
        $this->assertFalse($oldHome->fresh()->is_homepage);
    }
}
