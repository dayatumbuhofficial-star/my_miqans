<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\NotificationLog;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BillingAndEmailAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_student_can_pay_monthly_spp_billing_invoice_via_gateway_simulator_and_manual_transfer(): void
    {
        Storage::fake('public');

        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $product = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // Invoice 1: Pay via Automatic Gateway Simulator
        $invoiceMonth1 = BillingInvoice::create([
            'invoice_number' => 'INV-SPP-M1-TEST',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 1,
            'amount' => 250000,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'unpaid',
        ]);

        // Invoice 2: Pay via Manual Bank Transfer / Static QRIS
        $invoiceMonth2 = BillingInvoice::create([
            'invoice_number' => 'INV-SPP-M2-TEST',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 2,
            'amount' => 250000,
            'due_date' => now()->addMonth()->toDateString(),
            'status' => 'unpaid',
        ]);

        $this->actingAs($student);

        // 1. Open /billing/{invoice}/pay page
        $this->get(route('billing.pay', $invoiceMonth1))
            ->assertStatus(200)
            ->assertSee('INV-SPP-M1-TEST');

        $autoChannel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        $payRes1 = $this->post(route('billing.pay.process', $invoiceMonth1), [
            'payment_channel_id' => $autoChannel->id,
        ]);

        $tx1 = $invoiceMonth1->fresh()->latestPaymentTransaction;
        $this->assertNotNull($tx1);
        $payRes1->assertRedirect(route('payment.simulate', ['reference_code' => $tx1->reference_code]));

        // Simulate paid
        $this->post(route('payment.simulate.process', ['reference_code' => $tx1->reference_code]), [
            'action' => 'paid',
        ])->assertRedirect(route('payment.status', ['reference_code' => $tx1->reference_code]));

        $invoiceMonth1->refresh();
        $this->assertSame('paid', $invoiceMonth1->status);
        $this->assertNotNull($invoiceMonth1->paid_at);

        // Verify payment confirmation email was logged in notification_logs
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $student->id,
            'channel' => 'email',
            'type' => 'spp_payment_confirmed',
            'status' => 'sent',
        ]);

        // 2. Pay Invoice Month 2 via Manual Bank Transfer -> Upload Proof -> Finance Verification
        $manualChannel = PaymentChannel::where('is_manual', true)->where('code', 'bsi_manual')->firstOrFail();

        $payRes2 = $this->post(route('billing.pay.process', $invoiceMonth2), [
            'payment_channel_id' => $manualChannel->id,
        ]);

        $tx2 = $invoiceMonth2->fresh()->latestPaymentTransaction;
        $this->assertNotNull($tx2);
        $payRes2->assertRedirect(route('payment.manual', ['reference_code' => $tx2->reference_code]));

        $proof = UploadedFile::fake()->create('bukti-spp-bulan2.jpg', 200, 'image/jpeg');

        $this->post(route('payment.manual.proof', ['reference_code' => $tx2->reference_code]), [
            'proof_file' => $proof,
        ])->assertRedirect(route('payment.manual', ['reference_code' => $tx2->reference_code]));

        $invoiceMonth2->refresh();
        $tx2->refresh();
        $this->assertSame('waiting_verification', $invoiceMonth2->status);
        $this->assertSame('waiting_verification', $tx2->status);

        // Finance verifies & approves
        $finance = User::factory()->create(['email' => 'finance.spp@miqa.web.id']);
        $finance->assignRole('finance');

        app(OrderFulfillmentService::class)->markAsPaid($tx2, $finance);

        $invoiceMonth2->refresh();
        $tx2->refresh();

        $this->assertSame('paid', $invoiceMonth2->status);
        $this->assertSame('paid', $tx2->status);
        $this->assertSame($finance->id, $tx2->verified_by);
    }

    public function test_send_billing_reminders_command_handles_h3_h0_hplus3_overdue_and_is_idempotent(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $product = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // H-3 Invoice (due in 3 days)
        $invH3 = BillingInvoice::create([
            'invoice_number' => 'INV-H3-001',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 1,
            'amount' => 250000,
            'due_date' => today()->addDays(3)->toDateString(),
            'status' => 'unpaid',
        ]);

        // H0 Invoice (due today)
        $invH0 = BillingInvoice::create([
            'invoice_number' => 'INV-H0-002',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 2,
            'amount' => 250000,
            'due_date' => today()->toDateString(),
            'status' => 'unpaid',
        ]);

        // H+3 Invoice (due 3 days ago, currently 'unpaid' -> should become 'overdue' AND receive H+3 reminder)
        $invHPlus3 = BillingInvoice::create([
            'invoice_number' => 'INV-HPLUS3-003',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 3,
            'amount' => 250000,
            'due_date' => today()->subDays(3)->toDateString(),
            'status' => 'unpaid',
        ]);

        // Run command first time
        $this->artisan('miqa:send-billing-reminders')
            ->assertExitCode(0);

        $invH3->refresh();
        $invH0->refresh();
        $invHPlus3->refresh();
        $enrollment->refresh();

        $this->assertNotNull($invH3->reminded_h3_at);
        $this->assertNotNull($invH0->reminded_h0_at);
        $this->assertNotNull($invHPlus3->reminded_hplus3_at);

        // Overdue invoice marked as 'overdue', while enrollment remains 'active'
        $this->assertSame('overdue', $invHPlus3->status);
        $this->assertSame('active', $enrollment->status);

        $this->assertDatabaseHas('notification_logs', ['type' => 'billing_reminder_h3', 'status' => 'sent']);
        $this->assertDatabaseHas('notification_logs', ['type' => 'billing_reminder_h0', 'status' => 'sent']);
        $this->assertDatabaseHas('notification_logs', ['type' => 'billing_reminder_hplus3', 'status' => 'sent']);

        $countAfterFirstRun = NotificationLog::count();
        $this->assertSame(3, $countAfterFirstRun);

        // Run command second time -> idempotent (no duplicate emails sent)
        $this->artisan('miqa:send-billing-reminders')
            ->assertExitCode(0);

        $this->assertSame(3, NotificationLog::count());
    }

    public function test_admin_and_miqans_billing_and_notification_log_resources_respond_200_ok(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $finance = User::factory()->create(['email' => 'fin.admin@miqa.web.id']);
        $finance->assignRole('finance');
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        // Super Admin & Finance on /admin/billing-invoices and /admin/notification-logs
        foreach ([$superAdmin, $finance] as $adminUser) {
            $this->flushSession();
            $this->actingAs($adminUser)->get($this->adminUrl('billing-invoices'))->assertStatus(200);
            $this->actingAs($adminUser)->get($this->adminUrl('notification-logs'))->assertStatus(200);
        }

        // Student on /miqans/billing-invoices and /miqans/orders
        $this->flushSession();
        $this->actingAs($student)->get('/miqans/billing-invoices')->assertStatus(200);
        $this->actingAs($student)->get('/miqans/orders')->assertStatus(200);
    }
}
