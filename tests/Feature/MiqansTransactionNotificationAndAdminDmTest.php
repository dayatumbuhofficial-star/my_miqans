<?php

namespace Tests\Feature;

use App\Models\AcademicCalendarEvent;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\CommunityGroup;
use App\Models\CommunityMessage;
use App\Models\Enrollment;
use App\Models\NotificationCampaignRecipient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Academic\AcademicSppReminderService;
use App\Services\MiqansNotificationService;
use App\Services\Notifications\BillingNotificationService;
use App\Services\Notifications\MiqansUnreadBadgeService;
use App\Services\Notifications\PushCampaignService;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MiqansTransactionNotificationAndAdminDmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'finance', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
    }

    public function test_spp_reminder_creates_admin_dm_increments_unread_and_sends_database_notification(): void
    {
        $admin = User::factory()->create(['name' => 'Admin MIQA', 'email' => 'admin-dm@miqa.web.id']);
        $admin->assignRole('super_admin');

        $student = User::factory()->create(['name' => 'Peserta A', 'email' => 'peserta-a@miqa.web.id']);
        $student->assignRole('miqans');

        $product = Product::create([
            'name' => 'Kelas Full Stack Intensive',
            'slug' => 'kelas-full-stack-dm-test',
            'type' => 'batch_class',
            'price' => 1500000,
            'monthly_fee' => 350000,
            'is_active' => true,
        ]);

        $batch = Batch::create([
            'product_id' => $product->id,
            'name' => 'Batch 9 DM Test',
            'code' => 'B9-DM-TEST',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $invoice = BillingInvoice::create([
            'invoice_number' => 'INV-SPP-DM-001',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 2,
            'amount' => 350000,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'unpaid',
        ]);

        // Clear the invoice-created notification so we verify the SPP reminder notification cleanly
        DB::table('notifications')->where('notifiable_id', $student->id)->delete();

        $this->actingAs($admin);
        app(BillingNotificationService::class)->sendInAppReminder($invoice);

        // 1. DM room created for student
        $dmGroup = CommunityGroup::where('type', CommunityGroup::TYPE_DIRECT_ADMIN)
            ->where('direct_user_id', $student->id)
            ->first();

        $this->assertNotNull($dmGroup);
        $this->assertSame('Admin MIQA (Resmi)', $dmGroup->name);

        // 2. Private message posted with invoice details and /miqans/billing-invoices link
        $dmMessage = CommunityMessage::where('community_group_id', $dmGroup->id)->latest('id')->first();
        $this->assertNotNull($dmMessage);
        $this->assertStringContainsString('INV-SPP-DM-001', (string) $dmMessage->body);
        $this->assertStringContainsString('Rp 350.000', (string) $dmMessage->body);
        $this->assertStringContainsString('/miqans/billing-invoices', (string) $dmMessage->body);

        // 3. Unread Komunitas badge count incremented
        $unreadCount = app(MiqansUnreadBadgeService::class)->unreadCommunityCount($student);
        $this->assertGreaterThanOrEqual(1, $unreadCount);

        // 4. Database notification stored for student
        $notifCount = DB::table('notifications')
            ->where('notifiable_id', $student->id)
            ->where('data', 'like', '%INV-SPP-DM-001%')
            ->count();
        $this->assertSame(1, $notifCount);

        // 5. Academic Calendar SPP reminder & Push Campaign SPP reminder also post to Admin DM
        $event = AcademicCalendarEvent::create([
            'batch_id' => $batch->id,
            'title' => 'Pengingat SPP Kalender Bulan 2',
            'event_type' => 'spp_reminder',
            'event_date' => now()->toDateString(),
            'auto_notify_in_app' => true,
            'notify_days_before' => 0,
            'spp_month_number' => 2,
        ]);

        app(AcademicSppReminderService::class)->dispatchEvent($event);

        $this->assertGreaterThanOrEqual(2, CommunityMessage::where('community_group_id', $dmGroup->id)->count());

        app(PushCampaignService::class)->launchCampaign([
            'title' => 'Blast SPP Bulan 2',
            'category' => 'spp_reminder',
            'audience_type' => 'unpaid_spp',
            'message_title' => 'Segera Lunasi SPP Bulan 2',
            'message_body' => 'Mohon selesaikan tagihan SPP Anda sebelum jatuh tempo.',
            'channels' => ['in_app'],
        ], $admin);

        $this->assertGreaterThanOrEqual(3, CommunityMessage::where('community_group_id', $dmGroup->id)->count());
    }

    public function test_admin_dm_is_strictly_private_and_visible_in_miqans_and_admin_chat(): void
    {
        $admin = User::factory()->create(['name' => 'Finance MIQA', 'email' => 'finance-dm@miqa.web.id']);
        $admin->assignRole('finance');

        $studentA = User::factory()->create(['name' => 'Siswa Rahasia A', 'email' => 'siswa-a@miqa.web.id']);
        $studentA->assignRole('miqans');

        $studentB = User::factory()->create(['name' => 'Siswa Lain B', 'email' => 'siswa-b@miqa.web.id']);
        $studentB->assignRole('miqans');

        $secretMessage = 'Pesan SPP Rahasia Khusus Siswa A #SECRET-9988';
        $dmMessage = app(MiqansNotificationService::class)->sendAdminDmMessage($studentA, $secretMessage, $admin);
        $dmGroupA = $dmMessage->group;

        // Access control checks
        $this->assertTrue($dmGroupA->canUserAccess($studentA));
        $this->assertTrue($dmGroupA->canUserAccess($admin));
        $this->assertFalse($dmGroupA->canUserAccess($studentB));
        $this->assertFalse($dmGroupA->canUserPost($studentB));

        // Student B trying to open Student A's DM via ?group={id} MUST NOT see the secret message
        $this->actingAs($studentB)
            ->get('/miqans/community?group=' . $dmGroupA->id)
            ->assertOk()
            ->assertDontSee($secretMessage);

        // Student A sees PESAN PRIBADI -> Admin MIQA (Resmi), the secret message, and read-only footer (no composer)
        $this->actingAs($studentA)
            ->get('/miqans/community?group=' . $dmGroupA->id)
            ->assertOk()
            ->assertSee('PESAN PRIBADI')
            ->assertSee('Admin MIQA (Resmi)')
            ->assertSee($secretMessage)
            ->assertSee('Saluran notifikasi resmi satu arah dari Admin MIQA.')
            ->assertDontSee('Share Kelas:')
            ->assertDontSee('wire:submit="sendMessage"', false);

        // Backend blocks MIQANS from posting into direct_admin
        $this->assertFalse($dmGroupA->canUserPost($studentA));
        $beforeCount = CommunityMessage::where('community_group_id', $dmGroupA->id)->count();
        \Livewire\Livewire::actingAs($studentA)
            ->test(\App\Filament\Miqans\Pages\CommunityPage::class)
            ->set('activeGroupId', $dmGroupA->id)
            ->set('messageBody', 'Peserta mencoba membalas DM satu arah')
            ->call('sendMessage');
        $this->assertSame($beforeCount, CommunityMessage::where('community_group_id', $dmGroupA->id)->count());

        // Finance/Admin sees DM MIQANS tab and Student A's DM room
        $adminPath = config('app.admin_panel_path', 'miqa-console-9x72');
        $this->actingAs($admin)
            ->get('/' . $adminPath . '/community-chat?tab=direct_admin&group=' . $dmGroupA->id)
            ->assertOk()
            ->assertSee('DM MIQANS')
            ->assertSee('Siswa Rahasia A')
            ->assertSee($secretMessage);
    }

    public function test_all_six_transaction_and_spp_events_create_database_notifications_and_render_on_dashboard(): void
    {
        $student = User::factory()->create(['name' => 'Pembeli MIQANS', 'email' => 'pembeli@miqa.web.id']);
        $student->assignRole('miqans');

        $product = Product::create([
            'name' => 'Buku Panduan & Merchandise MIQA',
            'slug' => 'merch-notif-test',
            'type' => 'merchandise',
            'price' => 250000,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-NOTIF-2026-01',
            'user_id' => $student->id,
            'subtotal' => 250000,
            'discount_amount' => 0,
            'shipping_cost' => 15000,
            'grand_total' => 265000,
            'payment_status' => 'pending',
            'fulfillment_status' => 'unfulfilled',
            'courier' => 'JNE REG',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 250000,
            'subtotal' => 250000,
        ]);

        $notifService = app(MiqansNotificationService::class);

        // 1. Order created
        $notifService->notifyOrderCreated($order);

        // 2. Payment proof uploaded
        $notifService->notifyPaymentProofUploaded($order);

        // 3. Order paid via OrderFulfillmentService
        app(OrderFulfillmentService::class)->fulfillOrder($order);

        // 4. New SPP invoice created (via BillingInvoiceObserver)
        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $invoice = BillingInvoice::create([
            'invoice_number' => 'INV-SPP-EVENT-01',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 1,
            'amount' => 300000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'unpaid',
        ]);

        // 5. SPP invoice paid (via BillingInvoiceObserver)
        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // 6. Merchandise shipped (via OrderObserver when tracking_number is filled)
        $this->travel(5)->seconds();
        $order->fresh()->update([
            'fulfillment_status' => 'shipped',
            'tracking_number' => 'JNE-RESI-889900',
        ]);

        $allNotifData = DB::table('notifications')
            ->where('notifiable_id', $student->id)
            ->pluck('data')
            ->implode("\n");

        $this->assertStringContainsString('Pesanan #ORD-NOTIF-2026-01 Berhasil Dibuat', $allNotifData);
        $this->assertStringContainsString('Bukti Pembayaran #ORD-NOTIF-2026-01 Diterima', $allNotifData);
        $this->assertStringContainsString('Pembayaran #ORD-NOTIF-2026-01 LUNAS!', $allNotifData);
        $this->assertStringContainsString('Tagihan SPP Bulan ke-1 Terbit', $allNotifData);
        $this->assertStringContainsString('Pembayaran SPP Bulan ke-1 Lunas', $allNotifData);
        $this->assertStringContainsString('Pesanan #ORD-NOTIF-2026-01 Sedang Dikirim', $allNotifData);
        $this->assertStringContainsString('JNE-RESI-889900', $allNotifData);

        // Render /miqans Dashboard and confirm recent notifications panel displays
        $this->actingAs($student)
            ->get('/miqans')
            ->assertOk()
            ->assertSee('Notifikasi &amp; Informasi Transaksi Terbaru', false)
            ->assertSee('Pesanan #ORD-NOTIF-2026-01 Sedang Dikirim');
    }

    public function test_push_campaign_spp_reminder_blasts_batch_including_users_without_unpaid_invoice(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Blast', 'email' => 'admin-blast@miqa.web.id']);
        $admin->assignRole('super_admin');

        $product = Product::create([
            'name' => 'Kelas Batch Blast SPP',
            'slug' => 'kelas-batch-blast-spp',
            'type' => 'batch_class',
            'price' => 1200000,
            'monthly_fee' => 300000,
            'is_active' => true,
        ]);

        $batch = Batch::create([
            'product_id' => $product->id,
            'name' => 'Batch 9 Blast Test',
            'code' => 'B9-BLAST-TEST',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        $studentWithInvoice = User::factory()->create(['name' => 'Peserta Punya Tagihan', 'email' => 'punya@miqa.web.id']);
        $studentWithInvoice->assignRole('miqans');

        $studentWithoutInvoice = User::factory()->create(['name' => 'Peserta Tanpa Tagihan', 'email' => 'tanpa@miqa.web.id']);
        $studentWithoutInvoice->assignRole('miqans');

        $enr1 = Enrollment::create([
            'user_id' => $studentWithInvoice->id,
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        Enrollment::create([
            'user_id' => $studentWithoutInvoice->id,
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        BillingInvoice::create([
            'invoice_number' => 'INV-BLAST-001',
            'enrollment_id' => $enr1->id,
            'user_id' => $studentWithInvoice->id,
            'month_number' => 1,
            'amount' => 300000,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'unpaid',
        ]);

        DB::table('notifications')->delete();

        $this->actingAs($admin);

        $campaign = app(PushCampaignService::class)->launchCampaign([
            'title' => 'Pengingat SPP Batch 9',
            'category' => 'spp_reminder',
            'audience_type' => 'batch_intensive',
            'audience_filter' => ['batch_id' => $batch->id],
            'message_title' => 'Halo {nama}, Yuk Lunasi SPP Batch 9',
            'message_body' => 'Mohon segera melunasi tagihan SPP bulan ini melalui portal My MIQANS.',
            'cta_label' => 'Bayar SPP Sekarang',
            'cta_url' => '/miqans/billing-invoices',
            'channels' => ['in_app'],
            'send_admin_dm' => true,
        ], $admin);

        $this->assertSame(2, $campaign->total_recipients);
        $this->assertSame(2, $campaign->sent_count);

        foreach ([$studentWithInvoice, $studentWithoutInvoice] as $participant) {
            $dmGroup = CommunityGroup::where('type', CommunityGroup::TYPE_DIRECT_ADMIN)
                ->where('direct_user_id', $participant->id)
                ->first();

            $this->assertNotNull($dmGroup);
            $dmMsg = CommunityMessage::where('community_group_id', $dmGroup->id)
                ->where('body', 'like', '%Yuk Lunasi SPP Batch 9%')
                ->latest('id')
                ->first();

            $this->assertNotNull($dmMsg);
            $this->assertIsArray($dmMsg->card_payload);
            $this->assertSame('spp_reminder', $dmMsg->card_payload['type']);
            $this->assertSame(300000, (int) $dmMsg->card_payload['amount']);
            $this->assertNotEmpty($dmMsg->card_payload['cta_url']);

            $this->assertTrue(
                DB::table('notifications')
                    ->where('notifiable_id', $participant->id)
                    ->where('data', 'like', '%Yuk Lunasi SPP Batch 9%')
                    ->exists()
            );
        }

        // Opening Admin MIQA DM in /miqans/community renders Rich Card & marks read_at on NotificationCampaignRecipient
        $dmGroupWithoutInvoice = CommunityGroup::where('type', CommunityGroup::TYPE_DIRECT_ADMIN)
            ->where('direct_user_id', $studentWithoutInvoice->id)
            ->firstOrFail();

        $recipientBefore = NotificationCampaignRecipient::where('campaign_id', $campaign->id)
            ->where('user_id', $studentWithoutInvoice->id)
            ->firstOrFail();
        $this->assertNull($recipientBefore->read_at);

        $this->actingAs($studentWithoutInvoice)
            ->get('/miqans/community?group=' . $dmGroupWithoutInvoice->id)
            ->assertOk()
            ->assertSee('PENGINGAT SPP')
            ->assertSee('Nominal SPP')
            ->assertSee('Rp 300.000')
            ->assertSee('Bayar SPP Sekarang');

        $this->assertNotNull($recipientBefore->fresh()->read_at);
        $this->assertGreaterThanOrEqual(1, $campaign->fresh()->read_count);

        // /miqans/billing-invoices shows SPP reminder card & pay button for both users
        $this->actingAs($studentWithInvoice)
            ->get('/miqans/billing-invoices')
            ->assertOk()
            ->assertSee('PENGINGAT TAGIHAN SPP')
            ->assertSee('Rp 300.000')
            ->assertSee('Bayar SPP Sekarang');

        $this->actingAs($studentWithoutInvoice)
            ->get('/miqans/billing-invoices')
            ->assertOk()
            ->assertSee('PENGINGAT TAGIHAN SPP')
            ->assertSee('Rp 300.000')
            ->assertSee('Buat &amp; Bayar Tagihan SPP Sekarang', false);
    }
}
