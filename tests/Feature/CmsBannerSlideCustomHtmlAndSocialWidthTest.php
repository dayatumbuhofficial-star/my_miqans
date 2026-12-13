<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageWidget;
use App\Models\Product;
use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CmsBannerSlideCustomHtmlAndSocialWidthTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_slide_and_custom_html_widgets_render_on_public_cms_and_live_preview(): void
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['email' => 'cms-step4@miqa.web.id']);
        $admin->assignRole('super_admin');

        $product = Product::create([
            'name' => 'Kelas Banner Promo',
            'slug' => 'kelas-banner-promo',
            'type' => 'digital_product',
            'price' => 199000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $page = Page::create([
            'title' => 'Landing Step 4',
            'slug' => 'landing-step-4',
            'is_published' => true,
        ]);

        $section = PageSection::create([
            'page_id' => $page->id,
            'name' => 'Banner & Custom HTML Section',
            'background_style' => 'white',
            'padding_size' => 'normal',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'banner_slide',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'auto_slide' => true,
                'interval_seconds' => 4,
                'height' => 'wide_modern',
                'show_arrows' => true,
                'show_dots' => true,
                'slides' => [
                    [
                        'image' => 'cms/banners/slide-1-desktop.jpg',
                        'mobile_image' => 'cms/banners/slide-1-mobile.jpg',
                        'title' => 'Promo Akbar Akhir Tahun',
                        'subtitle' => 'Diskon khusus pendaftaran pekan ini',
                        'secondary_cta_text' => 'Selengkapnya',
                        'secondary_cta_link_type' => 'cms_page',
                        'secondary_cta_internal_url' => '/products',
                        'cta_text' => 'Gabung Sekarang',
                        'cta_link_type' => 'product',
                        'cta_product_url' => '/products/' . $product->slug,
                    ],
                    [
                        'image' => 'cms/banners/slide-2-clean.jpg',
                        'title' => '',
                        'subtitle' => '',
                        'secondary_cta_text' => '',
                        'cta_text' => '',
                    ],
                ],
            ],
        ]);

        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'custom_html',
            'sort_order' => 2,
            'is_visible' => true,
            'settings' => [
                'width_mode' => 'container',
                'html' => '<div class="miqa-custom-card" data-custom-widget="ok"><h3>Blok HTML Kustom</h3></div>',
                'css' => '.miqa-custom-card { border: 2px solid #D4AF37; padding: 20px; }',
            ],
        ]);

        // 1. Public CMS page /p/landing-step-4
        $publicRes = $this->get('/p/landing-step-4');
        $publicRes->assertOk()
            ->assertSee('aspect-[16/9] md:aspect-[8/3]', false)
            ->assertSee('cms/banners/slide-1-desktop.jpg')
            ->assertSee('cms/banners/slide-1-mobile.jpg')
            ->assertSee('hidden md:block', false)
            ->assertSee('md:hidden', false)
            ->assertSee('cms/banners/slide-2-clean.jpg')
            ->assertSee('Promo Akbar Akhir Tahun')
            ->assertSee('Selengkapnya')
            ->assertSee('Gabung Sekarang')
            ->assertSee('/products/kelas-banner-promo')
            ->assertSee('bottom-4 left-4 md:bottom-7 md:left-8', false)
            ->assertSee('bottom-4 right-4 md:bottom-7 md:right-8', false)
            ->assertSee('Slide Sebelumnya')
            ->assertSee('Slide Berikutnya')
            ->assertSee('<div class="miqa-custom-card" data-custom-widget="ok"><h3>Blok HTML Kustom</h3></div>', false)
            ->assertSee('<style>.miqa-custom-card { border: 2px solid #D4AF37; padding: 20px; }</style>', false);

        // 2. Live Preview Draft with UUID repeater keys
        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();
        $uuidSec = (string) Str::uuid();
        $uuidSlide1 = (string) Str::uuid();
        $uuidSlide2 = (string) Str::uuid();

        $draftPayload = [
            'title' => 'Draft Preview Step 4',
            'slug' => 'draft-preview-step-4',
            'is_homepage' => false,
            'sections' => [
                $uuidSec => [
                    'name' => 'Section Preview',
                    'background_style' => 'white',
                    'padding_size' => 'normal',
                    'is_visible' => true,
                    'widgets' => [
                        $uuid1 => [
                            'type' => 'banner_slide',
                            'is_visible' => true,
                            'settings' => [
                                'auto_slide' => true,
                                'interval_seconds' => 5,
                                'height' => 'standard',
                                'show_arrows' => true,
                                'show_dots' => true,
                                'slides' => [
                                    $uuidSlide1 => ['image' => ['file-uuid-1' => 'cms/banners/preview-1.jpg'], 'title' => 'Preview Slide 1'],
                                    $uuidSlide2 => ['image' => ['file-uuid-2' => 'cms/banners/preview-2.jpg'], 'title' => 'Preview Slide 2'],
                                ],
                            ],
                        ],
                        $uuid2 => [
                            'type' => 'custom_html',
                            'is_visible' => true,
                            'settings' => [
                                'width_mode' => 'full',
                                'html' => '<section class="draft-html-ok">Draft HTML Raw</section>',
                                'css' => '.draft-html-ok { color: #061E3A; }',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->actingAs($admin)
            ->withSession(['cms_page_draft_state' => $draftPayload])
            ->get(route('admin.pages.preview.draft'))
            ->assertOk()
            ->assertSee('Preview Slide 1')
            ->assertSee('Preview Slide 2')
            ->assertSee('<section class="draft-html-ok">Draft HTML Raw</section>', false)
            ->assertSee('<style>.draft-html-ok { color: #061E3A; }</style>', false);
    }

    public function test_social_login_buttons_auto_adjust_grid_columns_for_2_and_1_active_providers(): void
    {
        $settings = app(SiteSettingService::class);
        $settings->set('social_login_enabled', '1', 'social_auth');
        $settings->set('social_login_google_enabled', '1', 'social_auth');
        $settings->set('social_login_apple_enabled', '0', 'social_auth');
        $settings->set('social_login_facebook_enabled', '1', 'social_auth');

        $product = Product::create([
            'name' => 'Produk Checkout Social Width',
            'slug' => 'produk-checkout-social-width',
            'type' => 'digital_product',
            'price' => 99000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        // 2 providers active (Google + Facebook) -> repeat(2, minmax(0, 1fr))
        foreach (['/miqans/login', '/creator/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('grid-template-columns: repeat(2, minmax(0, 1fr))', false)
                ->assertSee('Google')
                ->assertSee('Facebook')
                ->assertDontSee('Apple');
        }

        $this->post('/cart/add', ['product_id' => $product->id, 'qty' => 1]);
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('grid-template-columns: repeat(2, minmax(0, 1fr))', false);

        // 1 provider active (Google only) -> repeat(1, minmax(0, 1fr))
        $settings->set('social_login_facebook_enabled', '0', 'social_auth');

        foreach (['/miqans/login', '/creator/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('grid-template-columns: repeat(1, minmax(0, 1fr))', false)
                ->assertSee('Google')
                ->assertDontSee('Apple')
                ->assertDontSee('Facebook');
        }

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('grid-template-columns: repeat(1, minmax(0, 1fr))', false);
    }
}
