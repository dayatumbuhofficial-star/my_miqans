<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\HybridCartService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantsAndModernDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_product_with_multiple_variants_renders_modern_detail_page_with_tabs_and_related_products(): void
    {
        $creator = User::where('email', 'creator@miqa.web.id')->firstOrFail();

        $product = Product::create([
            'creator_id' => $creator->id,
            'name' => 'Masterclass Public Speaking Dakwah',
            'slug' => 'masterclass-public-speaking-dakwah',
            'type' => 'digital_product',
            'description' => '<p>Belajar komunikasi publik yang menginspirasi.</p>',
            'price' => 150000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Paket Basic',
            'price' => 150000,
            'description' => 'Akses video materi selamanya + e-sertifikat.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Paket VIP + Mentoring',
            'price' => 350000,
            'compare_at_price' => 500000,
            'description' => 'Semua fitur Basic + 3x sesi mentoring eksklusif.',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $response = $this->get(route('storefront.show', $product->slug));

        $response->assertStatus(200)
            ->assertSee('Beranda')
            ->assertSee('Masterclass Public Speaking Dakwah')
            ->assertSee('Paket Basic')
            ->assertSee('Paket VIP + Mentoring')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 350.000')
            ->assertSee('Rp 500.000')
            ->assertSee('Semua fitur Basic + 3x sesi mentoring eksklusif.')
            ->assertSee('Deskripsi Produk')
            ->assertSee('Kurikulum / Materi')
            ->assertSee('Info Kreator / Penyelenggara')
            ->assertSee('Produk &amp; Program Terkait', false)
            ->assertSee('Beli Sekarang');
    }

    public function test_cart_checkout_order_and_digital_invoice_use_selected_variant_price_and_name(): void
    {
        $buyer = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $channel = PaymentChannel::where('is_manual', true)->where('code', 'bsi_manual')->firstOrFail();

        $product = Product::create([
            'name' => 'Belajar Digital Marketing Expert',
            'slug' => 'belajar-digital-marketing-expert-variant',
            'type' => 'digital_product',
            'description' => '<p>Kelas strategi marketing modern.</p>',
            'price' => 120000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $basicVariant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Paket Basic',
            'price' => 120000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $vipVariant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Paket VIP',
            'price' => 275000,
            'compare_at_price' => 400000,
            'description' => 'Termasuk review campaign 1-on-1.',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Adding two different variants of the same product creates 2 distinct cart rows
        $this->actingAs($buyer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'product_variant_id' => $basicVariant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'product_variant_id' => $vipVariant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $cartItems = app(HybridCartService::class)->items();
        $this->assertCount(2, $cartItems);

        // Clear and checkout with ONLY Paket VIP
        app(HybridCartService::class)->clear();

        $this->actingAs($buyer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'product_variant_id' => $vipVariant->id,
                'quantity' => 1,
                'redirect_to' => 'checkout',
            ])
            ->assertRedirect(route('checkout.index'));

        $this->actingAs($buyer)
            ->post(route('checkout.process'), [
                'payment_channel_id' => $channel->id,
            ]);

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertEquals(275000.0, (float) $order->subtotal);
        $this->assertEquals(275000.0, (float) $order->grand_total);

        $item = $order->items()->firstOrFail();
        $this->assertSame($vipVariant->id, $item->product_variant_id);
        $this->assertSame('Paket VIP', $item->variant_name);
        $this->assertEquals(275000.0, (float) $item->unit_price);

        // Digital Invoice Web View displays "Product Name — Variant Name"
        $this->actingAs($buyer)
            ->get(route('orders.invoice.view', $order))
            ->assertStatus(200)
            ->assertSee('Belajar Digital Marketing Expert — Paket VIP')
            ->assertSee('Rp 275.000');

        // Digital Invoice PDF returns 200 application/pdf
        $pdfRes = $this->actingAs($buyer)->get(route('orders.invoice', $order));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }

    public function test_product_without_variants_uses_base_price_normally(): void
    {
        $buyer = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $channel = PaymentChannel::where('is_manual', true)->where('code', 'bsi_manual')->firstOrFail();

        $product = Product::create([
            'name' => 'E-Book Panduan Produktivitas Muslim',
            'slug' => 'e-book-panduan-produktivitas-muslim',
            'type' => 'digital_product',
            'description' => '<p>E-Book tanpa varian paket.</p>',
            'price' => 89000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->get(route('storefront.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('E-Book Panduan Produktivitas Muslim')
            ->assertSee('Rp 89.000')
            ->assertDontSee('Pilih Paket / Varian');

        $this->actingAs($buyer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer)
            ->post(route('checkout.process'), [
                'payment_channel_id' => $channel->id,
            ]);

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertEquals(89000.0, (float) $order->grand_total);
        $this->assertNull($order->items()->firstOrFail()->product_variant_id);
    }
}
