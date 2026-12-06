<?php

namespace Tests\Feature;

use App\Filament\Widgets\ProductPerformanceAnalyticsWidget;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageWidget;
use App\Models\Product;
use App\Models\User;
use App\Services\InternalLinkOptionsService;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SidebarAnalyticsAndSmartLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_dashboard_responds_200_ok_with_collapsible_sidebar_and_product_performance_analytics_widget(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $finance = User::where('email', 'finance@miqa.web.id')->firstOrFail();
        $marketing = User::where('email', 'marketing@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();

        // Verify panel collapsible configuration and 6 ordered navigation groups
        $adminPanel = Filament::getPanel('admin');
        $this->assertTrue($adminPanel->isSidebarCollapsibleOnDesktop());
        $this->assertTrue($adminPanel->isSidebarFullyCollapsibleOnDesktop());
        $this->assertTrue($adminPanel->hasCollapsibleNavigationGroups());

        $groupLabels = array_map(
            fn ($group) => $group->getLabel(),
            array_values($adminPanel->getNavigationGroups())
        );

        $this->assertSame([
            'Marketing & CRM',
            'Produk & Program',
            'Akademik & LMS',
            'Keuangan',
            'Operasional (GA & HRD)',
            'Web Setup & Akses',
        ], $groupLabels);

        // Seed distinct paid order + paid SPP + active enrollment for deterministic analytics assertion
        $buyerA = User::factory()->create();
        $buyerB = User::factory()->create();

        $topProduct = Product::create([
            'name' => 'Program Full Stack Super Laris',
            'slug' => 'program-full-stack-super-laris',
            'type' => 'batch_class',
            'price' => 1500000,
            'has_monthly_billing' => true,
            'monthly_fee' => 300000,
            'billing_months' => 3,
            'is_active' => true,
        ]);

        $orderA = Order::create([
            'order_number' => 'ORD-ANALYTICS-001',
            'user_id' => $buyerA->id,
            'subtotal' => 1500000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 1500000,
            'payment_status' => 'paid',
            'fulfillment_status' => 'delivered',
            'paid_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $orderA->id,
            'product_id' => $topProduct->id,
            'quantity' => 1,
            'unit_price' => 1500000,
            'subtotal' => 1500000,
        ]);

        $orderB = Order::create([
            'order_number' => 'ORD-ANALYTICS-002',
            'user_id' => $buyerB->id,
            'subtotal' => 1500000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 1500000,
            'payment_status' => 'paid',
            'fulfillment_status' => 'delivered',
            'paid_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $orderB->id,
            'product_id' => $topProduct->id,
            'quantity' => 1,
            'unit_price' => 1500000,
            'subtotal' => 1500000,
        ]);

        $enrollmentA = Enrollment::create([
            'user_id' => $buyerA->id,
            'product_id' => $topProduct->id,
            'order_id' => $orderA->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        BillingInvoice::create([
            'invoice_number' => 'INV-ANALYTICS-001',
            'enrollment_id' => $enrollmentA->id,
            'user_id' => $buyerA->id,
            'month_number' => 1,
            'amount' => 300000,
            'due_date' => now()->addDays(7),
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Dashboard renders 200 OK with ProductPerformanceAnalyticsWidget & expected metrics (Rp 3.300.000, 2 Orang, 1 Aktif)
        $this->actingAs($superAdmin)
            ->get($this->adminUrl())
            ->assertStatus(200)
            ->assertSee('Analitik Produk Terlaris & Performa Layanan')
            ->assertSee('Program Full Stack Super Laris')
            ->assertSee('Rp 3.300.000')
            ->assertSee('2 Orang')
            ->assertSee('1 Aktif')
            ->assertSee('Marketing & CRM')
            ->assertSee('Web Setup & Akses');

        // Livewire filter test: filtering by short_class excludes batch_class topProduct
        $this->actingAs($superAdmin);
        Livewire::test(ProductPerformanceAnalyticsWidget::class)
            ->assertSee('Program Full Stack Super Laris')
            ->set('productType', 'short_class')
            ->assertDontSee('Program Full Stack Super Laris')
            ->set('productType', 'batch_class')
            ->set('dateRange', 'this_month')
            ->assertSee('Program Full Stack Super Laris')
            ->assertSee('Rp 3.300.000');

        // RBAC check for widget visibility
        $this->actingAs($finance);
        $this->assertTrue(ProductPerformanceAnalyticsWidget::canView());

        $this->actingAs($marketing);
        $this->assertTrue(ProductPerformanceAnalyticsWidget::canView());

        $this->actingAs($protokoler);
        $this->assertFalse(ProductPerformanceAnalyticsWidget::canView());
    }

    public function test_internal_link_options_service_includes_new_cms_pages_and_active_products(): void
    {
        $publishedPage = Page::create([
            'title' => 'Profil Akademi MIQA',
            'slug' => 'profil-akademi-miqa',
            'is_homepage' => false,
            'is_published' => true,
        ]);

        $draftPage = Page::create([
            'title' => 'Halaman Draft Rahasia',
            'slug' => 'halaman-draft-rahasia',
            'is_homepage' => false,
            'is_published' => false,
        ]);

        $activeProduct = Product::create([
            'name' => 'Tahsin Intensif Ramadhan',
            'slug' => 'tahsin-intensif-ramadhan',
            'type' => 'short_class',
            'price' => 250000,
            'is_active' => true,
        ]);

        $inactiveProduct = Product::create([
            'name' => 'Produk Arsip Lama',
            'slug' => 'produk-arsip-lama',
            'type' => 'merchandise',
            'price' => 100000,
            'is_active' => false,
        ]);

        $options = app(InternalLinkOptionsService::class)->options();

        // System pages exist
        $this->assertArrayHasKey('/', $options);
        $this->assertArrayHasKey('/cart', $options);
        $this->assertArrayHasKey('/miqans', $options);
        $this->assertArrayHasKey('/miqans/login', $options);
        $this->assertArrayHasKey('/miqans/register', $options);

        // Published CMS page is included; draft is excluded
        $this->assertArrayHasKey('/p/' . $publishedPage->slug, $options);
        $this->assertStringContainsString('Halaman CMS: Profil Akademi MIQA', $options['/p/' . $publishedPage->slug]);
        $this->assertArrayNotHasKey('/p/' . $draftPage->slug, $options);

        // Active product is included; inactive is excluded
        $this->assertArrayHasKey('/products/' . $activeProduct->slug, $options);
        $this->assertStringContainsString('Produk: Tahsin Intensif Ramadhan', $options['/products/' . $activeProduct->slug]);
        $this->assertArrayNotHasKey('/products/' . $inactiveProduct->slug, $options);
    }

    public function test_navbar_footer_and_cms_cta_widgets_render_internal_external_and_legacy_urls_correctly(): void
    {
        $cmsPage = Page::create([
            'title' => 'Tentang MIQANS',
            'slug' => 'tentang-miqans',
            'is_homepage' => false,
            'is_published' => true,
        ]);

        /** @var SiteSettingService $settings */
        $settings = app(SiteSettingService::class);
        $settings->setMany([
            'navbar_items' => [
                [
                    'label' => 'Menu Internal CMS',
                    'link_type' => 'internal',
                    'internal_url' => '/p/' . $cmsPage->slug,
                    'external_url' => null,
                    'open_in_new_tab' => false,
                    'is_active' => true,
                ],
                [
                    'label' => 'Menu Eksternal WA',
                    'link_type' => 'external',
                    'internal_url' => null,
                    'external_url' => 'https://wa.me/6281234567890',
                    'open_in_new_tab' => true,
                    'is_active' => true,
                ],
                [
                    // Legacy item without link_type
                    'label' => 'Menu Legacy Lama',
                    'url' => '/cart',
                    'open_in_new_tab' => false,
                    'is_active' => true,
                ],
            ],
            'navbar_cta_label' => 'Gabung Sekarang',
            'navbar_cta_link_type' => 'external',
            'navbar_cta_internal_url' => '/miqans',
            'navbar_cta_external_url' => 'https://daftar.miqa.web.id/event',
            'navbar_cta_visible' => true,
            'footer_links' => [
                [
                    'label' => 'Footer Internal CMS',
                    'link_type' => 'internal',
                    'internal_url' => '/p/' . $cmsPage->slug,
                    'external_url' => null,
                ],
                [
                    'label' => 'Footer Eksternal Docs',
                    'link_type' => 'external',
                    'internal_url' => null,
                    'external_url' => 'https://docs.miqa.web.id',
                ],
            ],
        ], 'navigation');

        // Configure Homepage CMS with Hero Banner (internal + external) & CTA Banner (external)
        $homepage = Page::where('is_homepage', true)->firstOrFail();
        $section = PageSection::create([
            'page_id' => $homepage->id,
            'name' => 'Smart Link Test Section',
            'background_style' => 'navy',
            'padding_size' => 'normal',
            'sort_order' => 0,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'hero_banner',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'title' => 'Hero Smart Link Test',
                'cta_primary_text' => 'Buka Halaman Internal',
                'cta_primary_link_type' => 'internal',
                'cta_primary_internal_url' => '/p/' . $cmsPage->slug,
                'cta_secondary_text' => 'Kunjungi Link Eksternal',
                'cta_secondary_link_type' => 'external',
                'cta_secondary_external_url' => 'https://youtube.com/@miqaofficial',
            ],
        ]);

        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'cta_banner',
            'sort_order' => 2,
            'is_visible' => true,
            'settings' => [
                'title' => 'CTA Smart Link External',
                'button_text' => 'Daftar via Eksternal',
                'button_link_type' => 'external',
                'button_external_url' => 'https://forms.gle/miqa-batch-9',
            ],
        ]);

        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'cta_banner',
            'sort_order' => 3,
            'is_visible' => true,
            'settings' => [
                'title' => 'CTA Legacy Backward Compat',
                'button_text' => 'Daftar Legacy',
                'button_url' => '/miqans/register',
            ],
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        // Navbar items (internal, external, legacy)
        $response->assertSee('href="/p/tentang-miqans"', false);
        $response->assertSee('href="https://wa.me/6281234567890"', false);
        $response->assertSee('href="/cart"', false);

        // Navbar CTA (external)
        $response->assertSee('href="https://daftar.miqa.web.id/event"', false);

        // Footer links (internal + external)
        $response->assertSee('Footer Internal CMS');
        $response->assertSee('href="https://docs.miqa.web.id"', false);

        // Hero & CTA widgets (internal, external, legacy)
        $response->assertSee(url('/p/tentang-miqans'), false);
        $response->assertSee('href="https://youtube.com/@miqaofficial"', false);
        $response->assertSee('href="https://forms.gle/miqa-batch-9"', false);
        $response->assertSee(url('/miqans/register'), false);
    }
}
