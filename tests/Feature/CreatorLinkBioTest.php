<?php

namespace Tests\Feature;

use App\Filament\Creator\Pages\CreatorLinkBioPage;
use App\Filament\Creator\Pages\CreatorPromoAndCouponPage;
use App\Models\Coupon;
use App\Models\CreatorPage;
use App\Models\CreatorPixel;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreatorLinkBioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_creator_can_build_link_bio_and_public_page_renders_products_portfolio_pixels_and_counts_views(): void
    {
        $creator = User::where('email', 'creator@miqa.web.id')->first();
        if (! $creator) {
            $creator = User::factory()->create([
                'name' => 'Syarief Maulana',
                'email' => 'syarief.creator@example.com',
            ]);
            $creator->assignRole('creator');
        }

        $digitalProduct = Product::create([
            'creator_id' => $creator->id,
            'name' => 'E-Book Panduan Tajwid Praktis',
            'slug' => 'ebook-panduan-tajwid-praktis',
            'type' => 'digital_product',
            'price' => 149000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        // Creator's own Tracking Pixel
        CreatorPixel::create([
            'user_id' => $creator->id,
            'name' => 'Meta Pixel Kreator Syarief',
            'platform' => 'meta_pixel',
            'pixel_id' => '9988776655443322',
            'header_script' => '<meta name="creator-pixel-test" content="active-head">',
            'footer_script' => '<!-- creator-pixel-footer-active -->',
            'is_active' => true,
        ]);

        // 1. Creator accesses /creator/link-bio builder (200 OK) with "Landing Page Kreator" and NO Lynk.id / Linktree
        $this->actingAs($creator)
            ->get('/creator/link-bio')
            ->assertStatus(200)
            ->assertSee('Landing Page Kreator')
            ->assertDontSee('Lynk.id')
            ->assertDontSee('Linktree');

        // 2. Creator saves identity, theme, Banner Slide mode, social links, product block, custom link, and Google Drive portfolio
        Filament::setCurrentPanel(Filament::getPanel('creator'));

        Livewire::actingAs($creator)
            ->test(CreatorLinkBioPage::class)
            ->set('slugInput', 'syarief-maulana')
            ->set('display_name', 'Ustadz Syarief Maulana')
            ->set('tagline', 'Mentor Al-Qur\'an & Kreator Digital')
            ->set('about_me', 'Berbagi ilmu tajwid dan tadabbur secara praktis.')
            ->set('theme', 'emerald_islamic')
            ->set('banner_mode', 'slider')
            ->set('existingBannerSlides', [
                'https://example.com/banner-slide-1.jpg',
                'https://example.com/banner-slide-2.jpg',
            ])
            ->set('is_published', true)
            ->set('socialLinks.instagram', 'https://instagram.com/syariefmaulana')
            ->set('socialLinks.youtube', 'https://youtube.com/@syariefmaulana')
            ->set('blocks', [
                [
                    'block_type' => 'product',
                    'title' => 'E-Book Tajwid Edisi Lengkap',
                    'subtitle' => 'Panduan warna & audio praktik',
                    'product_id' => (string) $digitalProduct->id,
                    'badge_text' => 'Best Seller',
                    'is_active' => true,
                ],
                [
                    'block_type' => 'custom_link',
                    'title' => 'Gabung Grup Telegram Gratis',
                    'subtitle' => 'Tips belajar setiap pekan',
                    'url' => 'https://t.me/syariefmaulana',
                    'badge_text' => 'Gratis',
                    'is_active' => true,
                ],
                [
                    'block_type' => 'portfolio',
                    'title' => 'Portofolio Modul & Desain Dakwah',
                    'subtitle' => 'Kumpulan slide & worksheet di Google Drive',
                    'url' => 'https://drive.google.com/drive/folders/demo-portfolio-123',
                    'badge_text' => 'Drive',
                    'is_active' => true,
                ],
            ])
            ->call('saveLinkBio')
            ->assertHasNoErrors();

        $page = CreatorPage::where('slug', 'syarief-maulana')->first();
        $this->assertNotNull($page);
        $this->assertSame(3, $page->blocks()->count());
        $this->assertSame(0, $page->views_count);

        // 3. Public /@syarief-maulana renders profile, banner carousel slides, SVG social icons, product, Drive portfolio, Creator Pixel, and increments views_count
        $this->flushSession();
        $this->get('/@syarief-maulana')
            ->assertStatus(200)
            ->assertSee('Ustadz Syarief Maulana')
            ->assertSee('data-banner-carousel="true"', false)
            ->assertSee('https://example.com/banner-slide-1.jpg')
            ->assertSee('https://example.com/banner-slide-2.jpg')
            ->assertSee('<svg', false)
            ->assertSee('https://instagram.com/syariefmaulana')
            ->assertSee('E-Book Tajwid Edisi Lengkap')
            ->assertSee('/products/ebook-panduan-tajwid-praktis')
            ->assertSee('Gabung Grup Telegram Gratis')
            ->assertSee('Portofolio Modul &amp; Desain Dakwah', false)
            ->assertSee('Google Drive')
            ->assertSee('9988776655443322')
            ->assertSee('creator-pixel-test')
            ->assertSee('creator-pixel-footer-active');

        $this->assertSame(1, $page->fresh()->views_count);

        // 4. Alias /c/syarief-maulana also returns 200 OK
        $this->get('/c/syarief-maulana')->assertStatus(200);
    }

    public function test_missing_or_unpublished_creator_link_bio_returns_404(): void
    {
        $this->get('/@slug-tidak-ada-sama-sekali')->assertStatus(404);

        $creator = User::factory()->create(['name' => 'Draft Creator']);
        CreatorPage::create([
            'user_id' => $creator->id,
            'slug' => 'draft-creator-hidden',
            'display_name' => 'Draft Creator',
            'theme' => 'navy_gold',
            'is_published' => false,
        ]);

        $this->get('/@draft-creator-hidden')->assertStatus(404);
    }

    public function test_product_detail_badge_links_to_creator_storefront_and_displays_full_catalog(): void
    {
        $creator = User::factory()->create([
            'name' => 'Ustadz Hadi Kreator',
            'email' => 'hadi.kreator@example.com',
            'creator_specialty' => 'Spesialis Bahasa Arab Qur\'ani',
        ]);
        $creator->assignRole('creator');

        $product1 = Product::create([
            'creator_id' => $creator->id,
            'name' => 'Kelas Bahasa Arab Dasar E-Learning',
            'slug' => 'kelas-bahasa-arab-dasar-elearning',
            'type' => 'digital_product',
            'price' => 199000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $product2 = Product::create([
            'creator_id' => $creator->id,
            'name' => 'E-Book Kamus Mufrodat Praktis',
            'slug' => 'ebook-kamus-mufrodat-praktis',
            'type' => 'digital_product',
            'digital_file_path' => 'ebooks/kamus.pdf',
            'price' => 79000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        // Even before creator visits /creator/link-bio, opening /products/{slug} auto-generates CreatorPage and links badge directly to /toko/{slug}
        $response = $this->get('/products/' . $product1->slug);
        $response->assertStatus(200);

        $creatorPage = CreatorPage::where('user_id', $creator->id)->first();
        $this->assertNotNull($creatorPage);

        $response->assertSee('/toko/' . $creatorPage->slug)
            ->assertSee('Kunjungi Toko &amp; Katalog Kreator', false);

        // Public /toko/{slug} storefront displays full catalog with BOTH digital products & back button
        $this->get('/toko/' . $creatorPage->slug)
            ->assertStatus(200)
            ->assertSee($product1->name)
            ->assertSee($product2->name)
            ->assertSee('Kembali ke Katalog');
    }

    public function test_custom_styles_banner_slide_block_shop_tab_and_creator_promo_coupons(): void
    {
        $creator = User::factory()->create([
            'name' => 'Kreator Promo Test',
            'email' => 'kreator.promo@example.com',
        ]);
        $creator->assignRole('creator');

        $myProduct = Product::create([
            'creator_id' => $creator->id,
            'name' => 'E-Learning Desain Dakwah Pro',
            'slug' => 'elearning-desain-dakwah-pro',
            'type' => 'digital_product',
            'price' => 250000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        CreatorPixel::create([
            'user_id' => $creator->id,
            'name' => 'Meta Pixel Toko Promo',
            'platform' => 'meta_pixel',
            'pixel_id' => '1122334455667788',
            'is_active' => true,
        ]);

        // 1. Save custom styles, banner_slide block, and Tab 2 Shop settings via Livewire
        Filament::setCurrentPanel(Filament::getPanel('creator'));
        Livewire::actingAs($creator)
            ->test(CreatorLinkBioPage::class)
            ->set('slugInput', 'toko-dakwah-pro')
            ->set('display_name', 'Ustadz Promo')
            ->set('customStyles.use_custom', true)
            ->set('customStyles.bg_type', 'gradient')
            ->set('customStyles.bg_gradient_from', '#112233')
            ->set('customStyles.bg_gradient_to', '#224466')
            ->set('customStyles.button_radius', 'rounded-full')
            ->set('customStyles.button_bg_color', '#EAB308')
            ->set('shop_name', 'Toko Resmi Desain Dakwah')
            ->set('shop_description', 'Semua e-learning & e-book desain dakwah.')
            ->set('shop_accent_color', '#10B981')
            ->set('blocks', [
                [
                    'block_type' => 'banner_slide',
                    'title' => 'Carousel Promo Ramadhan',
                    'meta' => [
                        'slides' => [
                            ['image' => 'https://example.com/slide-a.jpg', 'caption' => 'Promo Slide A', 'url' => 'https://example.com/a'],
                            ['image' => 'https://example.com/slide-b.jpg', 'caption' => 'Promo Slide B', 'url' => 'https://example.com/b'],
                        ],
                    ],
                    'is_active' => true,
                ],
                [
                    'block_type' => 'product',
                    'title' => 'Kelas Desain Dakwah Pro',
                    'subtitle' => 'Lengkap dengan template Canva',
                    'product_id' => (string) $myProduct->id,
                    'meta' => ['layout' => 'large_card'],
                    'is_active' => true,
                ],
            ])
            ->call('saveLinkBio')
            ->assertHasNoErrors();

        // 2. Creator sets Promo Harga Coret & creates Scoped Creator Coupon in /creator/promos-and-coupons
        $this->actingAs($creator)
            ->get('/creator/promos-and-coupons')
            ->assertStatus(200)
            ->assertSee('Promo Harga Coret');

        Livewire::actingAs($creator)
            ->test(CreatorPromoAndCouponPage::class)
            ->set("productPromos.{$myProduct->id}.price", '150000')
            ->set("productPromos.{$myProduct->id}.compare_at_price", '300000')
            ->call('saveProductPromo', $myProduct->id)
            ->set('couponForm.code', 'DAKWAH25')
            ->set('couponForm.discount_type', 'percent')
            ->set('couponForm.discount_value', '25')
            ->set('couponForm.applicable_product_ids', [(string) $myProduct->id])
            ->call('createCoupon')
            ->assertHasNoErrors();

        $myProduct->refresh();
        $this->assertSame(50, $myProduct->discountPercent());

        $coupon = Coupon::where('code', 'DAKWAH25')->first();
        $this->assertNotNull($coupon);
        $this->assertSame($creator->id, $coupon->creator_id);
        $this->assertContains($myProduct->id, $coupon->applicable_product_ids ?? []);

        // 3. Verify /@toko-dakwah-pro renders custom gradient, rounded-full button, banner_slide block, HEMAT 50%, and Creator Pixel
        $this->flushSession();
        $this->get('/@toko-dakwah-pro')
            ->assertStatus(200)
            ->assertSee('#112233')
            ->assertSee('rounded-full')
            ->assertSee('data-banner-slide-block="true"', false)
            ->assertSee('Promo Slide A')
            ->assertSee('HEMAT 50%')
            ->assertSee('1122334455667788');

        // 4. Verify /toko/toko-dakwah-pro renders Shop Name, products, and Creator Pixel
        $this->get('/toko/toko-dakwah-pro')
            ->assertStatus(200)
            ->assertSee('Toko Resmi Desain Dakwah')
            ->assertSee('E-Learning Desain Dakwah Pro')
            ->assertSee('1122334455667788');
    }
}
