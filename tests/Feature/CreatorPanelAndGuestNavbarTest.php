<?php

namespace Tests\Feature;

use App\Filament\Creator\Pages\Auth\Register as CreatorRegister;
use App\Filament\Creator\Pages\CreatorProfileAndPayoutPage;
use App\Filament\Creator\Resources\Products\Pages\CreateCreatorProduct;
use App\Models\CreatorPixel;
use App\Models\Product;
use App\Models\User;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CreatorPanelAndGuestNavbarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_navbar_hides_cart_and_links_bergabung_directly_to_miqans_login_while_auth_shows_cart(): void
    {
        // 1. Guest opening / -> NO Cart button, sees direct Bergabung link to /miqans/login without dropdown, footer has Bergabung and NO /admin
        $guestRes = $this->get('/');
        $guestRes->assertStatus(200)
            ->assertDontSee('Keranjang')
            ->assertSee('Bergabung')
            ->assertSee('href="' . url('/miqans/login') . '"', false)
            ->assertDontSee('openJoin')
            ->assertDontSee('Daftar Kreator')
            ->assertDontSee('Internal ERP')
            ->assertDontSee('href="' . url('/admin') . '"', false);

        // 2. Logged-in MIQANS opening / -> sees Keranjang & Portal MIQANS
        $miqans = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $this->actingAs($miqans)
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Keranjang')
            ->assertSee('Portal MIQANS');

        // 3. Logged-in Creator opening / -> sees Keranjang & Panel Kreator
        $creator = User::where('email', 'creator@miqa.web.id')->firstOrFail();
        $this->flushSession();
        $this->actingAs($creator)
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Keranjang')
            ->assertSee('Panel Kreator');

        // 4. Logged-in Super Admin opening / -> sees Panel Admin pointing to dynamic admin panel URL
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $this->flushSession();
        $this->actingAs($admin)
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Panel Admin')
            ->assertSee('href="' . Filament::getPanel('admin')->getUrl() . '"', false);
    }

    public function test_login_and_register_pages_for_miqans_and_creator_render_role_switcher_and_social_buttons(): void
    {
        $pages = [
            [
                'url' => '/miqans/login',
                'activePanel' => 'miqans',
                'miqansTabUrl' => url('/miqans/login'),
                'creatorTabUrl' => url('/creator/login'),
            ],
            [
                'url' => '/miqans/register',
                'activePanel' => 'miqans',
                'miqansTabUrl' => url('/miqans/register'),
                'creatorTabUrl' => url('/creator/register'),
            ],
            [
                'url' => '/creator/login',
                'activePanel' => 'creator',
                'miqansTabUrl' => url('/miqans/login'),
                'creatorTabUrl' => url('/creator/login'),
            ],
            [
                'url' => '/creator/register',
                'activePanel' => 'creator',
                'miqansTabUrl' => url('/miqans/register'),
                'creatorTabUrl' => url('/creator/register'),
            ],
        ];

        foreach ($pages as $page) {
            $response = $this->get($page['url']);

            $response->assertStatus(200)
                ->assertSee('data-auth-role-switcher="' . $page['activePanel'] . '"', false)
                ->assertSee('MIQANS')
                ->assertSee('Peserta &amp; Alumni', false)
                ->assertSee('Kreator / Tutor')
                ->assertSee('Jual Kelas &amp; E-Book', false)
                ->assertSee('href="' . $page['miqansTabUrl'] . '"', false)
                ->assertSee('href="' . $page['creatorTabUrl'] . '"', false)
                ->assertSee('Atau lanjutkan dengan')
                ->assertSee('Google')
                ->assertSee('Apple')
                ->assertSee('Facebook')
                ->assertSee('/auth/social/google/redirect?panel=' . $page['activePanel'], false)
                ->assertSee('/auth/social/apple/redirect?panel=' . $page['activePanel'], false)
                ->assertSee('/auth/social/facebook/redirect?panel=' . $page['activePanel'], false);
        }
    }

    public function test_creator_self_registration_assigns_creator_role_allows_creator_panel_and_forbids_admin(): void
    {
        $this->get('/creator/login')->assertStatus(200);
        $this->get('/creator/register')->assertStatus(200);

        Filament::setCurrentPanel(Filament::getPanel('creator'));

        Livewire::test(CreatorRegister::class)
            ->fillForm([
                'name' => 'Tutor Baru MIQA',
                'email' => 'tutor.baru@miqa.web.id',
                'phone' => '081234567891',
                'creator_specialty' => 'Desain Grafis Islami',
                'password' => 'Password123!',
                'passwordConfirmation' => 'Password123!',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $newCreator = User::where('email', 'tutor.baru@miqa.web.id')->first();
        $this->assertNotNull($newCreator);
        $this->assertTrue($newCreator->hasRole('creator'));

        // Can access /creator (200 OK)
        $this->actingAs($newCreator)
            ->get('/creator')
            ->assertStatus(200)
            ->assertSee('Analitik Performa Produk Digital Saya');

        // Non-staff gets 404 Not Found on dynamic admin URL (hides panel existence)
        $this->actingAs($newCreator)
            ->get($this->adminUrl())
            ->assertStatus(404);
    }

    public function test_legacy_admin_path_returns_404_and_dynamic_admin_path_returns_404_for_non_staff_and_200_for_super_admin(): void
    {
        $this->get('/admin')->assertStatus(404);
        $this->get('/admin/login')->assertStatus(404);

        $miqans = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $this->actingAs($miqans)
            ->get($this->adminUrl())
            ->assertStatus(404);

        $creator = User::where('email', 'creator@miqa.web.id')->firstOrFail();
        $this->flushSession();
        $this->actingAs($creator)
            ->get($this->adminUrl())
            ->assertStatus(404);

        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $this->flushSession();
        $this->actingAs($superAdmin)
            ->get($this->adminUrl())
            ->assertStatus(200);
    }

    public function test_cms_navbar_cta_changes_reflect_immediately_on_storefront_for_guests(): void
    {
        $settings = app(SiteSettingService::class);
        $settings->setMany([
            'navbar_cta_visible' => '1',
            'navbar_cta_label' => 'Daftar Batch 10',
            'navbar_cta_link_type' => 'internal',
            'navbar_cta_internal_url' => '/creator/login',
            'navbar_cta_url' => '/creator/login',
        ], 'navigation');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Daftar Batch 10')
            ->assertSee('href="' . url('/creator/login') . '"', false);

        $settings->setMany(['navbar_cta_visible' => '0'], 'navigation');

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Daftar Batch 10');
    }

    public function test_creator_creates_strictly_digital_product_and_submits_to_admin_review_queue(): void
    {
        $creator = User::where('email', 'creator@miqa.web.id')->firstOrFail();
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('creator'));
        $this->actingAs($creator);

        Livewire::test(CreateCreatorProduct::class)
            ->fillForm([
                'name' => 'E-Book Strategi Konten Dakwah 2026',
                'slug' => 'e-book-strategi-konten-dakwah-2026',
                'price' => 129000,
                'description' => '<p>Panduan lengkap produksi konten dakwah viral.</p>',
                'type' => 'batch_class', // Attempted override must be ignored & forced to digital_product
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::where('slug', 'e-book-strategi-konten-dakwah-2026')->first();
        $this->assertNotNull($product);
        $this->assertSame($creator->id, $product->creator_id);
        $this->assertSame('digital_product', $product->type);
        $this->assertSame('draft', $product->approval_status);
        $this->assertFalse($product->is_active);

        // Submit for review -> visible in /admin/products
        $product->update(['approval_status' => 'pending_review']);

        $this->flushSession();
        $this->actingAs($admin)
            ->get($this->adminUrl('products'))
            ->assertStatus(200)
            ->assertSee('E-Book Strategi Konten Dakwah 2026');
    }

    public function test_creator_meta_pixel_auto_injects_on_own_product_and_does_not_leak_to_other_products(): void
    {
        $creatorA = User::where('email', 'creator@miqa.web.id')->firstOrFail();
        $creatorB = User::create([
            'name' => 'Kreator Lain B',
            'email' => 'creator.b@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $creatorB->assignRole('creator');

        CreatorPixel::create([
            'user_id' => $creatorA->id,
            'name' => 'Meta Pixel Creator A',
            'platform' => 'meta_pixel',
            'pixel_id' => '999888777666555',
            'header_script' => '<script>window.__creatorAHeadPixel = true;</script>',
            'footer_script' => '<script>window.__creatorAFooterPixel = true;</script>',
            'is_active' => true,
        ]);

        $productA = Product::create([
            'creator_id' => $creatorA->id,
            'name' => 'E-Learning Milik Kreator A',
            'slug' => 'e-learning-milik-kreator-a',
            'type' => 'digital_product',
            'description' => '<p>Produk A</p>',
            'price' => 199000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $productB = Product::create([
            'creator_id' => $creatorB->id,
            'name' => 'E-Learning Milik Kreator B',
            'slug' => 'e-learning-milik-kreator-b',
            'type' => 'digital_product',
            'description' => '<p>Produk B</p>',
            'price' => 199000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        // Product A page fires Creator A's Meta Pixel + custom scripts
        $this->get(route('storefront.show', $productA->slug))
            ->assertStatus(200)
            ->assertSee("fbq('init', '999888777666555')", false)
            ->assertSee('window.__creatorAHeadPixel = true;', false)
            ->assertSee('window.__creatorAFooterPixel = true;', false);

        // Product B page does NOT leak Creator A's pixel!
        $this->get(route('storefront.show', $productB->slug))
            ->assertStatus(200)
            ->assertDontSee('999888777666555')
            ->assertDontSee('window.__creatorAHeadPixel = true;')
            ->assertDontSee('window.__creatorAFooterPixel = true;');
    }

    public function test_admin_creator_require_ktp_toggle_controls_ktp_validation_on_creator_profile(): void
    {
        Storage::fake('public');

        $creator = User::where('email', 'creator@miqa.web.id')->firstOrFail();
        $settings = app(SiteSettingService::class);

        Filament::setCurrentPanel(Filament::getPanel('creator'));
        $this->actingAs($creator);

        // 1. creator_require_ktp = false -> KTP is optional, save succeeds without KTP
        $settings->setMany(['creator_require_ktp' => '0']);

        Livewire::test(CreatorProfileAndPayoutPage::class)
            ->set('name', 'Demo Kreator MIQA')
            ->set('creator_specialty', 'Public Speaking')
            ->set('ktp_number', '')
            ->call('saveProfile')
            ->assertHasNoErrors();

        // 2. creator_require_ktp = true -> KTP becomes required, empty KTP fails validation
        $settings->setMany(['creator_require_ktp' => '1']);

        Livewire::test(CreatorProfileAndPayoutPage::class)
            ->set('name', 'Demo Kreator MIQA')
            ->set('ktp_number', '')
            ->call('saveProfile')
            ->assertHasErrors(['ktp_number', 'ktp_image']);

        // 3. Providing valid NIK & KTP image (1x1 valid PNG, no GD required) passes validation and persists
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Livewire::test(CreatorProfileAndPayoutPage::class)
            ->set('name', 'Demo Kreator MIQA')
            ->set('ktp_number', '3273012345670001')
            ->set('ktp_image', UploadedFile::fake()->createWithContent('ktp.png', $tinyPng))
            ->call('saveProfile')
            ->assertHasNoErrors();

        $creator->refresh();
        $this->assertSame('3273012345670001', $creator->ktp_number);
        $this->assertNotNull($creator->ktp_image_path);
    }

    public function test_creator_dashboard_kpi_and_product_performance_table_are_synchronized(): void
    {
        $creator = User::where('email', 'creator@miqa.web.id')->firstOrFail();
        $buyer = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $product = Product::create([
            'creator_id' => $creator->id,
            'name' => 'Kursus Sync Analytics 2026',
            'slug' => 'kursus-sync-analytics-2026',
            'type' => 'digital_product',
            'description' => '<p>Test sync</p>',
            'price' => 150000,
            'platform_fee_percent' => 20,
            'approval_status' => 'approved',
            'is_active' => true,
        ]);

        // Create a paid order directly (even without pre-created CreatorEarning row)
        $order = \App\Models\Order::create([
            'order_number' => 'ORD-SYNC-CREATOR-01',
            'user_id' => $buyer->id,
            'subtotal' => 150000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 150000,
            'payment_status' => 'paid',
            'fulfillment_status' => 'not_required',
            'paid_at' => now(),
        ]);

        \App\Models\OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 150000,
            'subtotal' => 150000,
        ]);

        $analytics = app(\App\Services\CreatorMarketplaceService::class)->getCreatorProductAnalytics($creator);
        $row = $analytics->firstWhere('product.id', $product->id);

        $this->assertNotNull($row);
        $this->assertSame(1, $row['buyers_count']);
        $this->assertEquals(150000.0, $row['gross_revenue']);
        $this->assertEquals(120000.0, $row['net_creator']);

        $this->actingAs($creator)
            ->get('/creator')
            ->assertStatus(200)
            ->assertSee('Kursus Sync Analytics 2026')
            ->assertSee('1 Siswa')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 120.000');
    }
}
