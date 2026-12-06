<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HybridCheckoutAndFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_and_product_detail_pages_load_and_capture_utm_parameters(): void
    {
        $response = $this->get('/?utm_source=instagram&utm_campaign=ramadhan_miqa');
        $response->assertStatus(200);
        $response->assertSee('MIQA Intensive Batch 9');
        $response->assertSee('Short Class Public Speaking');
        $response->assertSee('Kaos Eksklusif MIQANS Navy Gold');

        $this->assertSame('instagram', session('miqa_utm_source'));
        $this->assertSame('ramadhan_miqa', session('miqa_utm_campaign'));

        $detail = $this->get('/products/miqa-intensive-batch-9');
        $detail->assertStatus(200);
        $detail->assertSee('Batch 9');
    }

    public function test_hybrid_checkout_via_automatic_payment_gateway_fulfills_enrollment_spp_and_stock(): void
    {
        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();
        $shortProduct = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();
        $merchProduct = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->firstOrFail();
        $variantL = ProductVariant::where('sku', 'MIQA-TSHIRT-NVY-L')->firstOrFail();
        $initialStock = $variantL->stock; // 45

        // 1. Add Batch Class, Short Class, and 2x Merchandise to Hybrid Cart
        $this->get('/?utm_source=tiktok&utm_campaign=batch9_promo');

        $this->post('/cart/add', [
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'quantity' => 1,
        ])->assertRedirect('/cart');

        $this->post('/cart/add', [
            'product_id' => $shortProduct->id,
            'quantity' => 1,
        ])->assertRedirect('/cart');

        $this->post('/cart/add', [
            'product_id' => $merchProduct->id,
            'product_variant_id' => $variantL->id,
            'quantity' => 2,
        ])->assertRedirect('/cart');

        // 2. Apply Coupon MIQANS10 (10% discount)
        $this->post('/checkout/coupon', [
            'coupon_code' => 'MIQANS10',
        ])->assertRedirect('/checkout');

        // Subtotal = 350,000 + 149,000 + (165,000 * 2) = 829,000
        // Discount 10% = 82,900
        // Shipping JNE REG = 15,000
        // Grand Total = 761,100
        $autoChannel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        $checkoutRes = $this->post('/checkout', [
            'name' => 'Ahmad Peserta Hybrid',
            'email' => 'ahmad.hybrid@miqa.web.id',
            'password' => 'password123',
            'shipping_address' => 'Jl. Dakwah No. 99, Bandung, Jawa Barat',
            'courier' => 'JNE REG',
            'payment_channel_id' => $autoChannel->id,
            'coupon_code' => 'MIQANS10',
        ]);

        $order = Order::whereHas('user', fn ($q) => $q->where('email', 'ahmad.hybrid@miqa.web.id'))->firstOrFail();
        $transaction = $order->latestPaymentTransaction;

        $this->assertNotNull($transaction);
        $checkoutRes->assertRedirect(route('payment.simulate', ['reference_code' => $transaction->reference_code]));

        $this->assertEquals(829000.00, (float) $order->subtotal);
        $this->assertEquals(82900.00, (float) $order->discount_amount);
        $this->assertEquals(15000.00, (float) $order->shipping_cost);
        $this->assertEquals(761100.00, (float) $order->grand_total);
        $this->assertSame('tiktok', $order->utm_source);
        $this->assertSame('batch9_promo', $order->utm_campaign);

        // 3. Simulate payment success on Sandbox Simulator page
        $this->get(route('payment.simulate', ['reference_code' => $transaction->reference_code]))
            ->assertStatus(200)
            ->assertSee('Simulasikan Bayar Lunas');

        $this->post(route('payment.simulate.process', ['reference_code' => $transaction->reference_code]), [
            'action' => 'paid',
        ])->assertRedirect(route('payment.status', ['reference_code' => $transaction->reference_code]));

        // 4. Verify Auto-Fulfillment results
        $order->refresh();
        $transaction->refresh();
        $variantL->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $transaction->status);
        $this->assertSame('unfulfilled', $order->fulfillment_status);

        // Coupon used_count incremented
        $coupon = Coupon::where('code', 'MIQANS10')->firstOrFail();
        $this->assertSame(1, $coupon->used_count);

        // 2 Enrollments created (Batch Class & Short Class)
        $enrollments = Enrollment::where('order_id', $order->id)->get();
        $this->assertCount(2, $enrollments);

        // 4 Monthly BillingInvoices (SPP) created for the Batch Class enrollment
        $batchEnrollment = $enrollments->where('product_id', $batchProduct->id)->firstOrFail();
        $sppInvoices = BillingInvoice::where('enrollment_id', $batchEnrollment->id)->orderBy('month_number')->get();
        $this->assertCount(4, $sppInvoices);
        $this->assertEquals([1, 2, 3, 4], $sppInvoices->pluck('month_number')->all());
        $this->assertEquals(250000.00, (float) $sppInvoices->first()->amount);

        // Merchandise stock reduced by 2 and StockMovement recorded
        $this->assertSame($initialStock - 2, $variantL->stock);
        $this->assertDatabaseHas('stock_movements', [
            'order_id' => $order->id,
            'product_variant_id' => $variantL->id,
            'type' => 'out',
            'quantity' => -2,
        ]);
    }

    public function test_hybrid_checkout_via_manual_transfer_and_qris_upload_proof_and_finance_verification(): void
    {
        Storage::fake('public');

        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();
        $merchProduct = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->firstOrFail();
        $variantM = ProductVariant::where('sku', 'MIQA-TSHIRT-NVY-M')->firstOrFail();
        $initialStockM = $variantM->stock; // 30

        // 1. Login as student & add Batch Class + Merchandise to Cart
        $this->actingAs($student);

        $this->post('/cart/add', [
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'quantity' => 1,
        ]);

        $this->post('/cart/add', [
            'product_id' => $merchProduct->id,
            'product_variant_id' => $variantM->id,
            'quantity' => 1,
        ]);

        // 2. Checkout with Manual Channel (Transfer Bank BSI Manual / QRIS Statis)
        $manualChannel = PaymentChannel::where('is_manual', true)->where('code', 'bsi_manual')->firstOrFail();

        $checkoutRes = $this->post('/checkout', [
            'shipping_address' => 'Jl. Pesantren No. 12, Depok',
            'courier' => 'Pickup MIQA',
            'payment_channel_id' => $manualChannel->id,
        ]);

        $order = Order::where('user_id', $student->id)->latest('id')->firstOrFail();
        $transaction = $order->latestPaymentTransaction;

        $checkoutRes->assertRedirect(route('payment.manual', ['reference_code' => $transaction->reference_code]));

        // Verify Manual Instruction page loads
        $this->get(route('payment.manual', ['reference_code' => $transaction->reference_code]))
            ->assertStatus(200)
            ->assertSee($manualChannel->account_number);

        // 3. Upload Proof of Transfer
        $proofFile = UploadedFile::fake()->create('bukti-transfer-bsi.jpg', 250, 'image/jpeg');

        $this->post(route('payment.manual.proof', ['reference_code' => $transaction->reference_code]), [
            'proof_file' => $proofFile,
        ])->assertRedirect(route('payment.manual', ['reference_code' => $transaction->reference_code]));

        $order->refresh();
        $transaction->refresh();

        $this->assertSame('waiting_verification', $order->payment_status);
        $this->assertSame('waiting_verification', $transaction->status);
        $this->assertNotNull($transaction->proof_image_path);
        Storage::disk('public')->assertExists($transaction->proof_image_path);

        // 4. Finance User accesses OrderResource in /admin and verifies payment
        $this->flushSession();
        $financeUser = User::factory()->create(['name' => 'Staff Finance MIQA', 'email' => 'staff.finance@miqa.web.id']);
        $financeUser->assignRole('finance');

        $this->actingAs($financeUser)
            ->get($this->adminUrl('orders'))
            ->assertStatus(200)
            ->assertSee($order->order_number);

        $this->actingAs($financeUser)
            ->get($this->adminUrl("orders/{$order->id}/edit"))
            ->assertStatus(200);

        // Execute verification via OrderFulfillmentService
        app(OrderFulfillmentService::class)->markAsPaid($transaction, $financeUser);

        $order->refresh();
        $transaction->refresh();
        $variantM->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $transaction->status);
        $this->assertSame($financeUser->id, $transaction->verified_by);
        $this->assertNotNull($transaction->verified_at);

        // Verify Enrollment, 4 SPP BillingInvoices, and Stock deduction
        $enrollment = Enrollment::where('order_id', $order->id)->where('product_id', $batchProduct->id)->firstOrFail();
        $this->assertSame('active', $enrollment->status);
        $this->assertCount(4, $enrollment->billingInvoices);

        $this->assertSame($initialStockM - 1, $variantM->stock);
        $this->assertDatabaseHas('stock_movements', [
            'order_id' => $order->id,
            'product_variant_id' => $variantM->id,
            'type' => 'out',
            'quantity' => -1,
        ]);
    }

    public function test_updating_order_to_paid_syncs_paid_at_payment_transaction_enrollment_manual_view_and_digital_invoice(): void
    {
        $digitalProduct = Product::where('type', 'digital_product')->where('is_active', true)->firstOrFail();
        $manualChannel = PaymentChannel::where('is_manual', true)->where('code', 'bsi_manual')->firstOrFail();
        $buyer = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $this->actingAs($buyer)
            ->post('/cart/add', [
                'product_id' => $digitalProduct->id,
                'quantity' => 1,
            ])
            ->assertRedirect('/cart');

        $this->actingAs($buyer)
            ->post('/checkout', [
                'payment_channel_id' => $manualChannel->id,
            ]);

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $transaction = $order->latestPaymentTransaction;
        $this->assertNotNull($transaction);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('pending', $transaction->status);
        $this->assertNull($order->paid_at);

        // Simulate admin changing Order status directly to 'paid' (e.g. via EditOrder)
        $order->update(['payment_status' => 'paid']);

        $order->refresh();
        $transaction->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('paid', $transaction->status);
        $this->assertNotNull($transaction->paid_at);

        // Enrollment auto-created
        $this->assertDatabaseHas('enrollments', [
            'order_id' => $order->id,
            'user_id' => $buyer->id,
            'product_id' => $digitalProduct->id,
            'status' => 'active',
        ]);

        // Manual payment instruction page now shows Paid Confirmation + Digital Invoice links (NO pending/upload form)
        $this->actingAs($buyer)
            ->get(route('payment.manual', $transaction->reference_code))
            ->assertStatus(200)
            ->assertSee('Pembayaran Lunas (Terverifikasi)')
            ->assertSee(route('orders.invoice.view', $order), false)
            ->assertSee(route('orders.invoice', $order), false)
            ->assertDontSee('name="proof_file"', false)
            ->assertDontSee('Status: PENDING');

        // Digital Invoice Web View (200 OK)
        $this->actingAs($buyer)
            ->get(route('orders.invoice.view', $order))
            ->assertStatus(200)
            ->assertSee('INVOICE DIGITAL')
            ->assertSee('LUNAS (PAID)')
            ->assertSee($order->order_number);

        // Digital Invoice PDF (200 OK application/pdf)
        $pdfRes = $this->actingAs($buyer)->get(route('orders.invoice', $order));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }
}
