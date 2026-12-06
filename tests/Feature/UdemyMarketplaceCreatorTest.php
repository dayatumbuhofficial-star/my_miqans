<?php

namespace Tests\Feature;

use App\Filament\Miqans\Pages\CreatorStudioPage;
use App\Models\CashTransaction;
use App\Models\CommunityGroup;
use App\Models\CommunityGroupMember;
use App\Models\CreatorEarning;
use App\Models\CreatorPayout;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\CreatorMarketplaceService;
use App\Services\Orders\OrderFulfillmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UdemyMarketplaceCreatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_miqans_member_creates_course_with_modules_and_submits_for_review_hidden_until_approved(): void
    {
        $creator = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $otherMember = User::where('email', 'alumni.batch8@miqa.web.id')->firstOrFail();

        $this->actingAs($creator)
            ->get('/miqans/creator-studio')
            ->assertStatus(200)
            ->assertSee('Creator Studio MIQANS');

        Livewire::test(CreatorStudioPage::class)
            ->call('startNewCourse')
            ->set('course_name', 'Masterclass Public Speaking Dakwah Gen-Z')
            ->set('course_type', 'digital_product')
            ->set('course_price', 300000)
            ->set('course_description', 'Panduan lengkap menyusun materi dakwah dan presentasi yang memukau audiens muda.')
            ->set('modules', [
                [
                    'id' => null,
                    'title' => 'Modul 1: Struktur Retorika Modern',
                    'description' => 'Memahami hook, isi, dan penutup yang berkesan.',
                    'materials' => [
                        [
                            'id' => null,
                            'title' => 'Video 1.1: Teknik Opening 30 Detik',
                            'type' => 'video',
                            'content_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                            'body' => 'Pelajari 3 pola opening paling efektif.',
                        ],
                    ],
                ],
                [
                    'id' => null,
                    'title' => 'Modul 2: Storytelling Islami',
                    'description' => 'Menghidupkan kisah inspiratif.',
                    'materials' => [
                        [
                            'id' => null,
                            'title' => 'PDF 2.1: Worksheet Storytelling',
                            'type' => 'pdf',
                            'content_url' => 'https://example.com/worksheet.pdf',
                            'body' => 'Unduh worksheet latihan.',
                        ],
                    ],
                ],
            ])
            ->call('submitForReview')
            ->assertHasNoErrors();

        $course = Product::where('creator_id', $creator->id)
            ->where('name', 'Masterclass Public Speaking Dakwah Gen-Z')
            ->first();

        $this->assertNotNull($course);
        $this->assertSame('pending_review', $course->approval_status);
        $this->assertFalse($course->is_active);
        $this->assertCount(2, $course->learningSessions);

        // Must NOT be visible on public storefront or direct slug before Admin approval
        $this->flushSession();
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Masterclass Public Speaking Dakwah Gen-Z');

        $this->get(route('storefront.show', $course->slug))
            ->assertStatus(404);

        // Another creator cannot edit this course (strict 403)
        $this->actingAs($otherMember);
        Livewire::test(CreatorStudioPage::class)
            ->call('editCourse', $course->id)
            ->assertForbidden();
    }

    public function test_admin_approves_creator_course_and_publishes_to_storefront_with_creator_name(): void
    {
        $creator = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $course = Product::create([
            'creator_id' => $creator->id,
            'name' => 'Kelas Desain Dakwah Kreatif Canva',
            'slug' => 'kelas-desain-dakwah-kreatif-canva',
            'type' => 'digital_product',
            'description' => '<p>Belajar desain poster dakwah modern.</p>',
            'price' => 250000,
            'is_active' => false,
            'approval_status' => 'pending_review',
            'platform_fee_percent' => 20,
        ]);

        // Admin Products page renders 200 OK with review tabs
        $this->actingAs($admin)
            ->get($this->adminUrl('products'))
            ->assertStatus(200)
            ->assertSee('Menunggu Review Kreator');

        app(CreatorMarketplaceService::class)->approveCourse($course, 20.0);

        $course->refresh();
        $this->assertSame('approved', $course->approval_status);
        $this->assertTrue($course->is_active);
        $this->assertEquals(20.00, (float) $course->platform_fee_percent);

        // Community group automatically created for the approved course
        $this->assertTrue(
            CommunityGroup::where('product_id', $course->id)->whereNull('batch_id')->exists()
        );

        // Now visible on public homepage (/) and product detail page with creator name
        $this->flushSession();
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Kelas Desain Dakwah Kreatif Canva')
            ->assertSee($creator->name);

        $this->get(route('storefront.show', $course->slug))
            ->assertStatus(200)
            ->assertSee('Kelas Kreator')
            ->assertSee($creator->name);
    }

    public function test_buyer_purchases_creator_course_records_80_20_revenue_share_and_grants_module_access_in_miqans(): void
    {
        $creator = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $buyer = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $this->actingAs($creator);
        Livewire::test(CreatorStudioPage::class)
            ->call('startNewCourse')
            ->set('course_name', 'Kelas Podcast Dakwah Profesional')
            ->set('course_type', 'digital_product')
            ->set('course_price', 300000)
            ->set('course_description', 'Langkah praktis membangun podcast dakwah dari nol sampai monetisasi.')
            ->set('modules', [
                [
                    'id' => null,
                    'title' => 'Modul 1: Setup Audio & Script',
                    'description' => 'Peralatan dan naskah episode pertama.',
                    'materials' => [
                        [
                            'id' => null,
                            'title' => 'Video 1.1: Memilih Mic & Ruangan',
                            'type' => 'video',
                            'content_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                            'body' => 'Tips rekaman jernih di rumah.',
                        ],
                    ],
                ],
            ])
            ->call('submitForReview')
            ->assertHasNoErrors();

        $course = Product::where('name', 'Kelas Podcast Dakwah Profesional')->firstOrFail();
        app(CreatorMarketplaceService::class)->approveCourse($course, 20.0);

        $channel = PaymentChannel::where('is_active', true)->firstOrFail();

        // Buyer adds to cart & checks out
        $this->flushSession();
        $this->actingAs($buyer)
            ->post(route('cart.add'), [
                'product_id' => $course->id,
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

        // 1. CreatorEarning recorded accurately: 20% platform fee (60,000), 80% net creator (240,000)
        $earning = CreatorEarning::where('creator_id', $creator->id)
            ->where('product_id', $course->id)
            ->where('order_id', $order->id)
            ->first();

        $this->assertNotNull($earning);
        $this->assertEquals(300000.00, (float) $earning->gross_amount);
        $this->assertEquals(20.00, (float) $earning->platform_fee_percent);
        $this->assertEquals(60000.00, (float) $earning->platform_fee_amount);
        $this->assertEquals(240000.00, (float) $earning->net_creator_amount);
        $this->assertSame('approved', $earning->status);

        // 2. Buyer has active enrollment, joined course community group, and can view module/material in /miqans
        $enrollment = Enrollment::where('user_id', $buyer->id)
            ->where('product_id', $course->id)
            ->first();
        $this->assertNotNull($enrollment);
        $this->assertSame('active', $enrollment->status);

        $courseGroup = CommunityGroup::where('product_id', $course->id)->whereNull('batch_id')->firstOrFail();
        $this->assertTrue(
            CommunityGroupMember::where('community_group_id', $courseGroup->id)
                ->where('user_id', $buyer->id)
                ->exists()
        );

        $this->actingAs($buyer)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Modul 1: Setup Audio & Script')
            ->assertSee('Video 1.1: Memilih Mic & Ruangan');
    }

    public function test_creator_requests_withdraw_and_admin_approval_syncs_expense_to_cash_book(): void
    {
        $creator = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $buyer = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $financeUser = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $course = Product::create([
            'creator_id' => $creator->id,
            'name' => 'Kelas Konten Reels Dakwah',
            'slug' => 'kelas-konten-reels-dakwah',
            'type' => 'digital_product',
            'description' => '<p>Strategi video pendek islami.</p>',
            'price' => 300000,
            'is_active' => true,
            'approval_status' => 'approved',
            'platform_fee_percent' => 20,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-CREATOR-TEST-001',
            'user_id' => $buyer->id,
            'subtotal' => 300000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 300000,
            'payment_status' => 'paid',
            'fulfillment_status' => 'not_required',
            'paid_at' => now(),
        ]);

        $earning = CreatorEarning::create([
            'creator_id' => $creator->id,
            'product_id' => $course->id,
            'order_id' => $order->id,
            'buyer_user_id' => $buyer->id,
            'gross_amount' => 300000,
            'platform_fee_percent' => 20,
            'platform_fee_amount' => 60000,
            'net_creator_amount' => 240000,
            'status' => 'approved',
        ]);

        // 1. Creator submits Withdraw in Creator Studio (/miqans/creator-studio)
        $this->actingAs($creator);
        Livewire::test(CreatorStudioPage::class)
            ->set('activeTab', 'earnings')
            ->set('bank_name', 'Bank BSI')
            ->set('bank_account_number', '7009876543')
            ->set('bank_account_name', 'Alumni Batch 7 MIQA')
            ->call('requestWithdraw')
            ->assertHasNoErrors();

        $payout = CreatorPayout::where('creator_id', $creator->id)->latest('id')->first();
        $this->assertNotNull($payout);
        $this->assertSame('pending', $payout->status);
        $this->assertEquals(240000.00, (float) $payout->amount);
        $this->assertSame($payout->id, $earning->fresh()->payout_id);

        // 2. Admin / Finance accesses /admin/creator-payouts (200 OK) & approves payout
        $this->flushSession();
        $this->actingAs($financeUser)
            ->get($this->adminUrl('creator-payouts'))
            ->assertStatus(200)
            ->assertSee($payout->payout_number);

        app(CreatorMarketplaceService::class)->approvePayout(
            payout: $payout,
            processor: $financeUser,
            notes: 'Transfer bagi hasil kreator via BSI'
        );

        $payout->refresh();
        $earning->refresh();
        $this->assertSame('paid', $payout->status);
        $this->assertSame('paid', $earning->status);
        $this->assertSame($financeUser->id, $payout->processed_by);

        // 3. Automatically recorded in Cash Book (cash_transactions) as 'Bagi Hasil Kreator / Instructor' expense
        $cashTx = CashTransaction::with('category')
            ->where('reference_type', CreatorPayout::class)
            ->where('reference_id', $payout->id)
            ->first();

        $this->assertNotNull($cashTx);
        $this->assertSame('expense', $cashTx->type);
        $this->assertEquals(240000.00, (float) $cashTx->amount);
        $this->assertSame('Bagi Hasil Kreator / Instructor', $cashTx->category?->name);
    }
}
