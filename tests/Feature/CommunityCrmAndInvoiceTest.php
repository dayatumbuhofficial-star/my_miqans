<?php

namespace Tests\Feature;

use App\Models\AlumniProfile;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\LearningSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityCrmAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_same_phone_number_across_two_checkouts_keeps_one_unique_miqans_crm_profile_with_two_orders(): void
    {
        $this->assertSame('6281299887766', PhoneNormalizer::normalize('0812-9988-7766'));
        $this->assertSame('6281299887766', PhoneNormalizer::normalize('+62 812 9988 7766'));

        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();
        $digitalProduct = Product::where('slug', 'e-book-panduan-public-speaking-qurani')->firstOrFail();
        $channel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        // Checkout #1 (Guest with 0812-9988-7766 -> Full Stack)
        $this->post('/cart/add', [
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'quantity' => 1,
        ])->assertRedirect('/cart');

        $this->post('/checkout', [
            'name' => 'Zaid Satu Nomor',
            'phone' => '0812-9988-7766',
            'email' => 'zaid.first@miqa.web.id',
            'password' => 'password123',
            'payment_channel_id' => $channel->id,
        ]);

        // Log out guest before Checkout #2 with same phone in +62 format & different email
        auth()->logout();
        $this->flushSession();

        // Checkout #2 (Guest with +62 812 9988 7766 -> Produk Digital)
        $this->post('/cart/add', [
            'product_id' => $digitalProduct->id,
            'quantity' => 1,
        ])->assertRedirect('/cart');

        $this->post('/checkout', [
            'name' => 'Zaid Satu Nomor',
            'phone' => '+62 812 9988 7766',
            'email' => 'zaid.second@miqa.web.id',
            'password' => 'password123',
            'payment_channel_id' => $channel->id,
        ]);

        // Only 1 unique User with phone 6281299887766, and 2 separate Orders!
        $users = User::where('phone', '6281299887766')->get();
        $this->assertCount(1, $users);

        $uniqueUser = $users->first();
        $this->assertSame(2, Order::where('user_id', $uniqueUser->id)->count());
    }

    public function test_crm_and_order_resources_respond_200_ok_with_kpi_cards_and_followup_invoice_actions(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $buyer = User::factory()->create([
            'name' => 'Pembeli Follow Up WA',
            'phone' => '6281311223344',
        ]);
        $buyer->assignRole('miqans');

        $product = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-KPI-001',
            'user_id' => $buyer->id,
            'subtotal' => 149000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 149000,
            'payment_status' => 'pending',
            'fulfillment_status' => 'not_required',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 149000,
            'subtotal' => 149000,
            'payment_scheme' => 'full',
        ]);

        // Verify status-aware WhatsApp Follow Up URL
        $waUrl = $order->whatsappFollowUpUrl();
        $this->assertNotNull($waUrl);
        $this->assertStringStartsWith('https://wa.me/6281311223344?text=', $waUrl);
        $this->assertStringContainsString('ORD-KPI-001', urldecode($waUrl));

        // CRM page 200 OK with KPI Cards
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('miqans-crms'))
            ->assertStatus(200)
            ->assertSee('Total Database MIQANS Unik')
            ->assertSee('MIQANS Full Stack Aktif')
            ->assertSee('Pembeli Short Class & Digital');

        // Orders page 200 OK with KPI Cards + Follow Up & Invoice buttons
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('orders'))
            ->assertStatus(200)
            ->assertSee('Total Pesanan')
            ->assertSee('Total Omzet Lunas')
            ->assertSee('Menunggu Bayar / Verifikasi')
            ->assertSee('Follow Up')
            ->assertSee('Invoice');
    }

    public function test_order_pdf_invoice_enforces_authorization_and_returns_application_pdf(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $owner = User::factory()->create(['phone' => '6281200001111']);
        $owner->assignRole('miqans');

        $otherUser = User::factory()->create(['phone' => '6281200002222']);
        $otherUser->assignRole('miqans');

        $product = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-INV-PDF-001',
            'user_id' => $owner->id,
            'subtotal' => 149000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 149000,
            'payment_status' => 'paid',
            'fulfillment_status' => 'not_required',
            'paid_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 149000,
            'subtotal' => 149000,
            'payment_scheme' => 'full',
        ]);

        // 1. Admin can download PDF (200 OK, application/pdf)
        $adminRes = $this->actingAs($superAdmin)->get(route('orders.invoice', $order));
        $adminRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $adminRes->headers->get('content-type'));

        // 2. Order owner can download PDF (200 OK, application/pdf)
        $this->flushSession();
        $ownerRes = $this->actingAs($owner)->get(route('orders.invoice', $order));
        $ownerRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $ownerRes->headers->get('content-type'));

        // 3. Another user is rejected (403)
        $this->flushSession();
        $this->actingAs($otherUser)
            ->get(route('orders.invoice', $order))
            ->assertStatus(403);
    }

    public function test_protokoler_duty_roster_and_alumni_phone_display_work_properly(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();

        // Save duty_roster on a LearningSession
        $session = LearningSession::create([
            'product_id' => $batch->product_id,
            'batch_id' => $batch->id,
            'mentor_id' => $superAdmin->id,
            'title' => 'Pertemuan Protokoler Duty Roster',
            'scheduled_at' => now()->addDays(2),
            'duty_roster' => [
                ['role' => 'MC', 'assignee_name' => 'Ustadz Fatih', 'notes' => 'Buka acara tepat waktu'],
                ['role' => 'Fotografer', 'assignee_name' => 'Raka Dokumentasi', 'notes' => 'Bawa kamera DSLR'],
            ],
        ]);

        $session->refresh();
        $this->assertCount(2, $session->duty_roster);
        $this->assertSame('MC', $session->duty_roster[0]['role']);
        $this->assertSame('Raka Dokumentasi', $session->duty_roster[1]['assignee_name']);

        // Duty roster renders in MIQANS Portal enrollment view
        $enrollment = Enrollment::where('user_id', $student->id)
            ->where('batch_id', $batch->id)
            ->firstOrFail();

        $this->actingAs($student)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Petugas Sesi:')
            ->assertSee('Ustadz Fatih')
            ->assertSee('Raka Dokumentasi');

        // Alumni phone displays in AlumniProfileResource
        $alumniUser = User::where('email', 'alumni.batch7@miqa.web.id')->firstOrFail();
        $alumniUser->update(['phone' => '6281777888999']);
        AlumniProfile::firstOrCreate(['user_id' => $alumniUser->id], ['graduation_batch' => 'Batch 7']);

        $this->flushSession();
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('alumni-profiles'))
            ->assertStatus(200)
            ->assertSee('6281777888999')
            ->assertSee('Chat WA');

        // Rekap MIQANS label check
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('enrollments'))
            ->assertStatus(200)
            ->assertSee('Rekap MIQANS');
    }
}
