<?php

namespace Tests\Feature;

use App\Filament\Miqans\Pages\AffiliatePage;
use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
use App\Models\Batch;
use App\Models\CashTransaction;
use App\Models\CommunityGroup;
use App\Models\CommunityGroupMember;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\AffiliateCommissionService;
use App\Services\CertificateIssuanceService;
use App\Services\Orders\OrderFulfillmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class BatchAutoCommunityAndAffiliateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_creating_batch_10_auto_creates_community_group_and_syncs_paid_buyer_and_graduated_alumni(): void
    {
        $ketuaProtokoler = User::where('email', 'ketua.protokoler@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->where('is_active', true)->firstOrFail();

        // 1. Creating Batch 10 triggers BatchObserver -> auto-creates Batch 10 community group & adds Ketua Protokoler as moderator
        $batch10 = Batch::create([
            'product_id' => $batchProduct->id,
            'name' => 'Batch 10',
            'code' => 'MIQA-B10',
            'ketua_protokoler_id' => $ketuaProtokoler->id,
            'quota' => 50,
            'start_date' => now()->addDays(7),
            'end_date' => now()->addMonths(3),
            'status' => 'open',
        ]);

        $batchGroup = CommunityGroup::where('batch_id', $batch10->id)->first();
        $this->assertNotNull($batchGroup);
        $this->assertSame('# ' . $batchProduct->name . ' — Batch 10', $batchGroup->name);
        $this->assertSame('batch', $batchGroup->type);
        $this->assertSame($batchProduct->id, $batchGroup->product_id);
        $this->assertTrue($batchGroup->is_active);

        $this->assertTrue(
            CommunityGroupMember::where('community_group_id', $batchGroup->id)
                ->where('user_id', $ketuaProtokoler->id)
                ->where('role', 'moderator')
                ->exists()
        );

        $lobby = CommunityGroup::where('slug', 'lobby-umum-miqans')->firstOrFail();
        $this->assertTrue(
            CommunityGroupMember::where('community_group_id', $lobby->id)
                ->where('user_id', $ketuaProtokoler->id)
                ->exists()
        );

        // 2. Paid buyer of Batch 10 is automatically added to Batch 10 group + Lobby Umum MIQANS
        $buyer = User::create([
            'name' => 'Peserta Baru Batch 10',
            'email' => 'peserta.batch10@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $buyer->assignRole('miqans');

        $channel = PaymentChannel::where('is_active', true)->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('cart.add'), [
                'product_id' => $batchProduct->id,
                'batch_id' => $batch10->id,
                'quantity' => 1,
                'redirect_to' => 'checkout',
            ])
            ->assertRedirect(route('checkout.index'));

        $this->actingAs($buyer)
            ->post(route('checkout.process'), [
                'payment_channel_id' => $channel->id,
            ])
            ->assertRedirect();

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $tx = PaymentTransaction::where('payable_type', Order::class)
            ->where('payable_id', $order->id)
            ->firstOrFail();

        app(OrderFulfillmentService::class)->markAsPaid($tx);

        $this->assertTrue(
            CommunityGroupMember::where('community_group_id', $batchGroup->id)
                ->where('user_id', $buyer->id)
                ->exists()
        );
        $this->assertTrue(
            CommunityGroupMember::where('community_group_id', $lobby->id)
                ->where('user_id', $buyer->id)
                ->exists()
        );

        // 3. Graduating the buyer automatically adds them to Forum Alumni MIQANS
        $enrollment = Enrollment::where('user_id', $buyer->id)
            ->where('batch_id', $batch10->id)
            ->firstOrFail();

        app(CertificateIssuanceService::class)->issueForEnrollment($enrollment);

        $alumniForum = CommunityGroup::where('slug', 'forum-alumni-miqans')->firstOrFail();
        $this->assertTrue(
            CommunityGroupMember::where('community_group_id', $alumniForum->id)
                ->where('user_id', $buyer->id)
                ->exists()
        );
    }

    public function test_referral_link_tracking_records_affiliate_commission_on_paid_order_and_blocks_self_referral(): void
    {
        $affiliate = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $this->assertNotEmpty($affiliate->affiliate_code);

        $product = Product::where('type', 'short_class')->where('is_active', true)->firstOrFail();
        $product->update([
            'price' => 600000,
            'affiliate_commission_type' => 'percent',
            'affiliate_commission_value' => 15, // 15% of 600,000 = 90,000
        ]);

        $channel = PaymentChannel::where('is_active', true)->firstOrFail();

        // 1. Another buyer visits /products/{slug}?ref={code}, checks out, and pays
        $buyer = User::create([
            'name' => 'Pembeli Referral MIQA',
            'email' => 'pembeli.referral@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $buyer->assignRole('miqans');

        $this->actingAs($buyer)
            ->get(route('storefront.show', $product->slug) . '?ref=' . $affiliate->affiliate_code)
            ->assertStatus(200)
            ->assertCookie(AffiliateCommissionService::COOKIE_REF_KEY, $affiliate->affiliate_code);

        $this->actingAs($buyer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 1,
                'redirect_to' => 'checkout',
            ])
            ->assertRedirect(route('checkout.index'));

        $this->actingAs($buyer)
            ->post(route('checkout.process'), [
                'payment_channel_id' => $channel->id,
            ])
            ->assertRedirect();

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertSame($affiliate->id, $order->referred_by_user_id);
        $this->assertSame($affiliate->affiliate_code, $order->referral_code);

        $tx = PaymentTransaction::where('payable_type', Order::class)
            ->where('payable_id', $order->id)
            ->firstOrFail();

        app(OrderFulfillmentService::class)->markAsPaid($tx);

        $commission = AffiliateCommission::where('affiliate_user_id', $affiliate->id)
            ->where('order_id', $order->id)
            ->first();

        $this->assertNotNull($commission);
        $this->assertSame('approved', $commission->status);
        $this->assertEquals(90000.00, (float) $commission->commission_amount);

        // 2. Self-referral is strictly rejected
        $this->flushSession();
        $this->actingAs($affiliate)
            ->get(route('storefront.show', $product->slug) . '?ref=' . $affiliate->affiliate_code)
            ->assertStatus(200);

        $this->actingAs($affiliate)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 1,
                'redirect_to' => 'checkout',
            ])
            ->assertRedirect(route('checkout.index'));

        $this->actingAs($affiliate)
            ->post(route('checkout.process'), [
                'payment_channel_id' => $channel->id,
            ])
            ->assertRedirect();

        $selfOrder = Order::where('user_id', $affiliate->id)->latest('id')->firstOrFail();
        $this->assertNull($selfOrder->referred_by_user_id);
        $this->assertNull($selfOrder->referral_code);

        $selfTx = PaymentTransaction::where('payable_type', Order::class)
            ->where('payable_id', $selfOrder->id)
            ->firstOrFail();

        app(OrderFulfillmentService::class)->markAsPaid($selfTx);

        $this->assertDatabaseMissing('affiliate_commissions', [
            'order_id' => $selfOrder->id,
        ]);
    }

    public function test_affiliate_withdraw_in_miqans_and_admin_approval_syncs_expense_to_cash_book(): void
    {
        $affiliate = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $buyer = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $financeUser = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-AFF-TEST-001',
            'user_id' => $buyer->id,
            'referred_by_user_id' => $affiliate->id,
            'referral_code' => $affiliate->affiliate_code,
            'subtotal' => 1000000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 1000000,
            'payment_status' => 'paid',
            'fulfillment_status' => 'not_required',
            'paid_at' => now(),
        ]);

        $commission = AffiliateCommission::create([
            'affiliate_user_id' => $affiliate->id,
            'order_id' => $order->id,
            'buyer_user_id' => $buyer->id,
            'order_amount' => 1000000,
            'commission_amount' => 125000,
            'status' => 'approved',
        ]);

        // 1. Affiliate accesses /miqans/affiliate (200 OK) and submits Withdraw
        $this->actingAs($affiliate)
            ->get('/miqans/affiliate')
            ->assertStatus(200)
            ->assertSee($affiliate->affiliate_code)
            ->assertSee('125.000');

        Livewire::test(AffiliatePage::class)
            ->set('bank_name', 'Bank BSI')
            ->set('bank_account_number', '7001234567')
            ->set('bank_account_name', 'Alumni Batch 7 MIQA')
            ->call('requestWithdraw')
            ->assertHasNoErrors();

        $payout = AffiliatePayout::where('user_id', $affiliate->id)->latest('id')->first();
        $this->assertNotNull($payout);
        $this->assertSame('pending', $payout->status);
        $this->assertEquals(125000.00, (float) $payout->amount);
        $this->assertSame($payout->id, $commission->fresh()->payout_id);

        // 2. Admin / Finance accesses /admin/affiliate-payouts (200 OK) and approves payout
        $this->flushSession();
        $this->actingAs($financeUser)
            ->get($this->adminUrl('affiliate-payouts'))
            ->assertStatus(200)
            ->assertSee($payout->payout_number);

        app(AffiliateCommissionService::class)->approvePayout(
            payout: $payout,
            processor: $financeUser,
            notes: 'Sudah ditransfer via BSI Mobile'
        );

        $payout->refresh();
        $commission->refresh();

        $this->assertSame('paid', $payout->status);
        $this->assertSame('paid', $commission->status);
        $this->assertSame($financeUser->id, $payout->processed_by);
        $this->assertNotNull($payout->processed_at);

        // 3. Automatically recorded as 'Komisi Affiliate' expense in Cash Book (cash_transactions)
        $cashTx = CashTransaction::with('category')
            ->where('reference_type', AffiliatePayout::class)
            ->where('reference_id', $payout->id)
            ->first();

        $this->assertNotNull($cashTx);
        $this->assertSame('expense', $cashTx->type);
        $this->assertEquals(125000.00, (float) $cashTx->amount);
        $this->assertSame('Pencairan Komisi Affiliate', $cashTx->category?->name);
    }
}
