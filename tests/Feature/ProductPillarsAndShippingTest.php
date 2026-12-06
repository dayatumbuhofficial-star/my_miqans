<?php

namespace Tests\Feature;

use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\Shipping\ShippingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPillarsAndShippingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_product_category_resource_crud_and_four_parent_pillars_relation(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $marketing = User::where('email', 'marketing@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();

        // Authorized roles can access ProductCategoryResource list & create (200 OK)
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('product-categories'))
            ->assertStatus(200)
            ->assertSee('Sub-Kategori Produk')
            ->assertSee('E-Book')
            ->assertSee('Full Stack 6 Bulan')
            ->assertSee('Short Class Intensif')
            ->assertSee('Apparel');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('product-categories/create'))
            ->assertStatus(200);

        $this->flushSession();
        $this->actingAs($marketing)
            ->get($this->adminUrl('product-categories'))
            ->assertStatus(200);

        // Unauthorized role is blocked (403)
        $this->flushSession();
        $this->actingAs($protokoler)
            ->get($this->adminUrl('product-categories'))
            ->assertStatus(403);

        // Create & update & relate sub-category under digital_product pillar
        $category = ProductCategory::create([
            'parent_type' => 'digital_product',
            'name' => 'Template Dakwah',
            'slug' => 'template-dakwah',
            'description' => 'Template slide & worksheet dakwah',
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $this->flushSession();
        $this->actingAs($superAdmin)
            ->get($this->adminUrl("product-categories/{$category->id}/edit"))
            ->assertStatus(200)
            ->assertSee('Template Dakwah');

        $product = Product::create([
            'name' => 'Paket Slide Dakwah Pro',
            'slug' => 'paket-slide-dakwah-pro',
            'type' => 'digital_product',
            'product_category_id' => $category->id,
            'price' => 99000,
            'is_active' => true,
        ]);

        $this->assertSame($category->id, $product->category->id);
        $this->assertSame('Produk Digital', $product->parent_type_label);
        $this->assertSame([
            'batch_class' => 'Kelas Full Stack',
            'short_class' => 'Short Class',
            'digital_product' => 'Produk Digital',
            'merchandise' => 'Produk Fisik',
        ], Product::parentTypeOptions());
    }

    public function test_short_class_checkout_supports_installment_and_full_payment_schemes(): void
    {
        $shortClass = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();
        $autoChannel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        // Verify product detail page shows both payment choices
        $this->get('/products/' . $shortClass->slug)
            ->assertStatus(200)
            ->assertSee('Bayar Lunas Sekaligus')
            ->assertSee('Cicilan / SPP Bulanan')
            ->assertSee('Durasi 2 Bulan');

        // 1. Checkout with payment_scheme = installment -> Enrollment + 2 BillingInvoices
        $installmentBuyer = User::factory()->create();
        $installmentBuyer->assignRole('miqans');

        $this->actingAs($installmentBuyer)
            ->post('/cart/add', [
                'product_id' => $shortClass->id,
                'quantity' => 1,
                'payment_scheme' => 'installment',
            ])
            ->assertRedirect('/cart');

        $this->actingAs($installmentBuyer)
            ->post('/checkout', [
                'payment_channel_id' => $autoChannel->id,
            ]);

        $installmentOrder = Order::where('user_id', $installmentBuyer->id)->latest()->firstOrFail();
        $this->assertSame('installment', $installmentOrder->items()->first()->payment_scheme);

        app(OrderFulfillmentService::class)->markAsPaid($installmentOrder->latestPaymentTransaction);

        $installmentEnrollment = Enrollment::where('order_id', $installmentOrder->id)
            ->where('product_id', $shortClass->id)
            ->firstOrFail();
        $this->assertSame('active', $installmentEnrollment->status);
        $this->assertSame(2, BillingInvoice::where('enrollment_id', $installmentEnrollment->id)->count());

        // 2. Checkout with payment_scheme = full -> Enrollment ONLY (0 BillingInvoices)
        $fullBuyer = User::factory()->create();
        $fullBuyer->assignRole('miqans');

        $this->actingAs($fullBuyer)
            ->post('/cart/add', [
                'product_id' => $shortClass->id,
                'quantity' => 1,
                'payment_scheme' => 'full',
            ])
            ->assertRedirect('/cart');

        $this->actingAs($fullBuyer)
            ->post('/checkout', [
                'payment_channel_id' => $autoChannel->id,
            ]);

        $fullOrder = Order::where('user_id', $fullBuyer->id)->latest()->firstOrFail();
        $this->assertSame('full', $fullOrder->items()->first()->payment_scheme);

        app(OrderFulfillmentService::class)->markAsPaid($fullOrder->latestPaymentTransaction);

        $fullEnrollment = Enrollment::where('order_id', $fullOrder->id)
            ->where('product_id', $shortClass->id)
            ->firstOrFail();
        $this->assertSame('active', $fullEnrollment->status);
        $this->assertSame(0, BillingInvoice::where('enrollment_id', $fullEnrollment->id)->count());
    }

    public function test_digital_product_auto_fulfills_and_enforces_authorized_download_in_miqans(): void
    {
        Storage::fake('public');

        $digitalProduct = Product::where('slug', 'e-book-panduan-public-speaking-qurani')->firstOrFail();
        Storage::disk('public')->put($digitalProduct->digital_file_path, '%PDF-1.4 sample digital content');

        $autoChannel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        $buyer = User::factory()->create();
        $buyer->assignRole('miqans');

        $otherUser = User::factory()->create();
        $otherUser->assignRole('miqans');

        $this->actingAs($buyer)
            ->post('/cart/add', [
                'product_id' => $digitalProduct->id,
                'quantity' => 1,
            ])
            ->assertRedirect('/cart');

        $this->actingAs($buyer)
            ->post('/checkout', [
                'payment_channel_id' => $autoChannel->id,
            ]);

        $order = Order::where('user_id', $buyer->id)->latest()->firstOrFail();
        app(OrderFulfillmentService::class)->markAsPaid($order->latestPaymentTransaction);

        $enrollment = Enrollment::where('order_id', $order->id)
            ->where('product_id', $digitalProduct->id)
            ->firstOrFail();

        $this->assertSame('active', $enrollment->status);

        // Buyer sees download button in /miqans enrollment page and can download (200 OK)
        $this->actingAs($buyer)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Unduh File E-Book / Produk Digital');

        $this->actingAs($buyer)
            ->get(route('miqans.enrollments.digital-download', $enrollment))
            ->assertStatus(200);

        // Non-buyer is rejected (403)
        $this->actingAs($otherUser)
            ->get(route('miqans.enrollments.digital-download', $enrollment))
            ->assertStatus(403);
    }

    public function test_physical_product_shipping_calculates_weight_and_destination_courier_rates(): void
    {
        $merchProduct = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->firstOrFail();
        $variantL = ProductVariant::where('sku', 'MIQA-TSHIRT-NVY-L')->firstOrFail(); // weight_grams = 270
        $autoChannel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        // 5 items * 270g = 1350g => 2 kg billable weight
        $buyer = User::factory()->create();
        $buyer->assignRole('miqans');

        $this->actingAs($buyer)
            ->post('/cart/add', [
                'product_id' => $merchProduct->id,
                'product_variant_id' => $variantL->id,
                'quantity' => 5,
            ])
            ->assertRedirect('/cart');

        // Checkout page displays weight (1.350 gram / 2 kg) and couriers including AnterAja
        $this->actingAs($buyer)
            ->get('/checkout')
            ->assertStatus(200)
            ->assertSee('1.350 gram')
            ->assertSee('JNE REG')
            ->assertSee('J&T Express')
            ->assertSee('SiCepat REG')
            ->assertSee('AnterAja');

        $expectedShipping = app(ShippingService::class)->resolveCourierCost('JNE REG', 1350, 'surabaya');
        // 15,000 * 1.4 (Surabaya) * 2 kg = 42,000
        $this->assertEquals(42000.0, $expectedShipping);

        $this->actingAs($buyer)
            ->post('/checkout', [
                'shipping_destination' => 'surabaya',
                'shipping_address' => 'Jl. Ahmad Yani No. 10, Surabaya, Jawa Timur',
                'courier' => 'JNE REG',
                'payment_channel_id' => $autoChannel->id,
            ]);

        $order = Order::where('user_id', $buyer->id)->latest()->firstOrFail();
        $this->assertEquals(42000.0, (float) $order->shipping_cost);
        $this->assertEquals((165000 * 5) + 42000, (float) $order->grand_total);
        $this->assertSame('JNE REG', $order->courier);
    }

    public function test_shipping_settings_provider_and_courier_checklist_filter_shipping_rates(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        $this->actingAs($superAdmin);

        \Livewire\Livewire::test(\App\Filament\Pages\ShippingSettingsPage::class)
            ->set('data.shipping_provider', 'kiriminaja')
            ->set('data.shipping_enabled_couriers', ['pos', 'jtr', 'gosend'])
            ->call('save')
            ->assertHasNoErrors();

        $rates = app(ShippingService::class)->calculateRates(1000, 'bandung');

        $this->assertArrayHasKey('Pos Indonesia', $rates);
        $this->assertArrayHasKey('JNE Trucking (JTR)', $rates);
        $this->assertArrayHasKey('GoSend', $rates);
        $this->assertArrayHasKey('Pickup MIQA', $rates);

        // Unchecked couriers must NOT appear
        $this->assertArrayNotHasKey('JNE REG', $rates);
        $this->assertArrayNotHasKey('J&T Express', $rates);
    }
}
