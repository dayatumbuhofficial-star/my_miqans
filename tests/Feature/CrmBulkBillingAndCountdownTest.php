<?php

namespace Tests\Feature;

use App\Mail\BillingReminderMail;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\NotificationLog;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\BulkBillingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CrmBulkBillingAndCountdownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_crm_resource_and_billing_countdown_page_respond_200_ok_for_authorized_roles(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $finance = User::where('email', 'finance@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();
        $demoStudent = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        // Super Admin: CRM List, CRM View Detail, and Billing Countdown Page
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('miqans-crms'))
            ->assertStatus(200)
            ->assertSee('CRM Database MIQANS Terpusat')
            ->assertSee('Demo Peserta MIQANS');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl("miqans-crms/{$demoStudent->id}"))
            ->assertStatus(200)
            ->assertSee('Detail CRM')
            ->assertSee('Demo Peserta MIQANS');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('billing-countdown'))
            ->assertStatus(200)
            ->assertSee('Papan Hitung Mundur Pengingat Tagihan SPP (H-7)');

        // Finance: CRM List & Billing Countdown Page
        $this->flushSession();
        $this->actingAs($finance)
            ->get($this->adminUrl('miqans-crms'))
            ->assertStatus(200);

        $this->actingAs($finance)
            ->get($this->adminUrl('billing-countdown'))
            ->assertStatus(200);

        // Protokoler: forbidden (403)
        $this->flushSession();
        $this->actingAs($protokoler)
            ->get($this->adminUrl('miqans-crms'))
            ->assertStatus(403);

        $this->actingAs($protokoler)
            ->get($this->adminUrl('billing-countdown'))
            ->assertStatus(403);
    }

    public function test_bulk_billing_service_issues_spp_invoices_idempotently_and_logs_emails(): void
    {
        Mail::fake();

        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();

        $student1 = User::factory()->create(['email' => 'bulk1@miqa.web.id']);
        $student1->assignRole('miqans');
        $student2 = User::factory()->create(['email' => 'bulk2@miqa.web.id']);
        $student2->assignRole('miqans');

        Enrollment::create([
            'user_id' => $student1->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        Enrollment::create([
            'user_id' => $student2->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        /** @var BulkBillingService $bulkService */
        $bulkService = app(BulkBillingService::class);

        // Run #1: issues Month 5 invoices for student1 & student2 (and any other active enrollment in Batch 9)
        $firstRun = $bulkService->issueBulkSppInvoices(
            productId: $batchProduct->id,
            batchId: $batch->id,
            monthNumber: 5,
            amount: 250000,
            dueDate: now()->addDays(7)->toDateString(),
            sendEmail: true,
            userIds: [$student1->id, $student2->id],
        );

        $this->assertSame(2, $firstRun['created']);
        $this->assertSame(0, $firstRun['skipped']);
        $this->assertSame(2, $firstRun['emails_sent']);

        Mail::assertSent(BillingReminderMail::class, 2);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $student1->id,
            'type' => 'billing_bulk_invoice',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $student2->id,
            'type' => 'billing_bulk_invoice',
            'status' => 'sent',
        ]);

        // Run #2 (Idempotency check): running again for Month 5 creates 0 duplicates and skips both
        $secondRun = $bulkService->issueBulkSppInvoices(
            productId: $batchProduct->id,
            batchId: $batch->id,
            monthNumber: 5,
            amount: 250000,
            dueDate: now()->addDays(7)->toDateString(),
            sendEmail: true,
            userIds: [$student1->id, $student2->id],
        );

        $this->assertSame(0, $secondRun['created']);
        $this->assertSame(2, $secondRun['skipped']);
        $this->assertSame(0, $secondRun['emails_sent']);

        // Bulk reminder for unpaid invoices logs reminders for both students
        $reminderResult = $bulkService->sendBulkUnpaidReminders(
            userIds: [$student1->id, $student2->id]
        );
        $this->assertSame(2, $reminderResult['total']);
        $this->assertSame(2, $reminderResult['sent']);
        $this->assertSame(2, NotificationLog::where('type', 'billing_reminder_bulk')->whereIn('user_id', [$student1->id, $student2->id])->count());
    }

    public function test_countdown_badges_and_h7_automated_reminder_command_work_accurately(): void
    {
        Mail::fake();

        $today = Carbon::today();
        $student = User::factory()->create([
            'name' => 'Peserta Countdown Test',
            'email' => 'countdown@miqa.web.id',
            'phone' => '081298765432',
        ]);
        $student->assignRole('miqans');

        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $invH7 = BillingInvoice::create([
            'invoice_number' => 'INV-CD-H7',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 11,
            'amount' => 250000,
            'due_date' => $today->copy()->addDays(7)->toDateString(),
            'status' => 'unpaid',
        ]);

        $invH5 = BillingInvoice::create([
            'invoice_number' => 'INV-CD-H5',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 12,
            'amount' => 250000,
            'due_date' => $today->copy()->addDays(5)->toDateString(),
            'status' => 'unpaid',
        ]);

        $invH0 = BillingInvoice::create([
            'invoice_number' => 'INV-CD-H0',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 13,
            'amount' => 250000,
            'due_date' => $today->toDateString(),
            'status' => 'unpaid',
        ]);

        $invOverdue = BillingInvoice::create([
            'invoice_number' => 'INV-CD-OVERDUE',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 14,
            'amount' => 250000,
            'due_date' => $today->copy()->subDays(2)->toDateString(),
            'status' => 'unpaid',
        ]);

        // Verify countdown badge calculations (H-7, H-5, HARI H, Telat 2 Hari)
        $this->assertSame('H-7', $invH7->countdownMeta($today)['label']);
        $this->assertSame('h4_h7', $invH7->countdownMeta($today)['bucket']);

        $this->assertSame('H-5', $invH5->countdownMeta($today)['label']);
        $this->assertSame('h4_h7', $invH5->countdownMeta($today)['bucket']);

        $this->assertSame('HARI H', $invH0->countdownMeta($today)['label']);
        $this->assertSame('h0', $invH0->countdownMeta($today)['bucket']);

        $this->assertSame('Telat 2 Hari', $invOverdue->countdownMeta($today)['label']);
        $this->assertSame('overdue', $invOverdue->countdownMeta($today)['bucket']);

        // Verify WhatsApp reminder link generation
        $waUrl = $invH7->whatsappReminderUrl();
        $this->assertNotNull($waUrl);
        $this->assertStringStartsWith('https://wa.me/6281298765432?text=', $waUrl);

        // Verify Countdown Board page renders all badges & WA button
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('billing-countdown'))
            ->assertStatus(200)
            ->assertSee('H-7')
            ->assertSee('H-5')
            ->assertSee('HARI H')
            ->assertSee('Telat 2 Hari')
            ->assertSee('Chat WA');

        // Run miqa:send-billing-reminders -> H-7 invoice gets reminded_h7_at set and logged
        $this->artisan('miqa:send-billing-reminders')->assertExitCode(0);

        $invH7->refresh();
        $invH0->refresh();
        $invOverdue->refresh();

        $this->assertNotNull($invH7->reminded_h7_at);
        $this->assertNotNull($invH0->reminded_h0_at);
        $this->assertSame('overdue', $invOverdue->status);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $student->id,
            'type' => 'billing_reminder_h7',
            'status' => 'sent',
        ]);

        // Idempotency: re-running command does not duplicate H-7 log
        $h7LogsBefore = NotificationLog::where('user_id', $student->id)->where('type', 'billing_reminder_h7')->count();
        $this->artisan('miqa:send-billing-reminders')->assertExitCode(0);
        $h7LogsAfter = NotificationLog::where('user_id', $student->id)->where('type', 'billing_reminder_h7')->count();
        $this->assertSame($h7LogsBefore, $h7LogsAfter);
    }
}
