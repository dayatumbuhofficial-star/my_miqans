<?php

namespace Tests\Feature;

use App\Filament\Creator\Pages\CreatorLinkBioPage;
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

        // Even before creator visits /creator/link-bio, opening /products/{slug} auto-generates CreatorPage and links to /@{slug}
        $response = $this->get('/products/' . $product1->slug);
        $response->assertStatus(200);

        $creatorPage = CreatorPage::where('user_id', $creator->id)->first();
        $this->assertNotNull($creatorPage);

        $response->assertSee('/@' . $creatorPage->slug)
            ->assertSee('Kunjungi Toko &amp; Katalog Kreator', false);

        // Public creator storefront displays full store catalog with BOTH digital products
        $this->get('/@' . $creatorPage->slug)
            ->assertStatus(200)
            ->assertSee('Semua Produk Toko')
            ->assertSee($product1->name)
            ->assertSee($product2->name)
            ->assertSee('Kembali ke Katalog');
    }
}
