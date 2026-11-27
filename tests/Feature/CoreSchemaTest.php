<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\ContentPlan;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StaffProfile;
use App\Models\StockMovement;
use App\Models\StudentGrade;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_core_erp_lms_commerce_and_payment_tables_exist(): void
    {
        $tables = [
            'products',
            'product_variants',
            'batches',
            'coupons',
            'orders',
            'order_items',
            'payment_gateways',
            'payment_channels',
            'payment_transactions',
            'billing_invoices',
            'notification_logs',
            'enrollments',
            'batch_mentors',
            'batch_protokolers',
            'learning_sessions',
            'learning_materials',
            'exams',
            'student_grades',
            'attendances',
            'stock_movements',
            'staff_profiles',
            'content_plans',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Table '{$table}' should exist in database schema."
            );
        }
    }

    public function test_payment_gateway_seeder_seeds_midtrans_and_ipaymu_with_encrypted_credentials(): void
    {
        $midtrans = PaymentGateway::with('channels')->where('code', 'midtrans')->firstOrFail();
        $ipaymu = PaymentGateway::with('channels')->where('code', 'ipaymu')->firstOrFail();

        $this->assertSame('sandbox', $midtrans->mode);
        $this->assertIsArray($midtrans->credentials);
        $this->assertArrayHasKey('server_key', $midtrans->credentials);
        $this->assertCount(2, $midtrans->channels);
        $this->assertEqualsCanonicalizing(['bca_va', 'qris'], $midtrans->channels->pluck('code')->all());

        $this->assertSame('sandbox', $ipaymu->mode);
        $this->assertIsArray($ipaymu->credentials);
        $this->assertArrayHasKey('api_key', $ipaymu->credentials);
        $this->assertCount(2, $ipaymu->channels);
        $this->assertEqualsCanonicalizing(['qris', 'shopeepay'], $ipaymu->channels->pluck('code')->all());
    }

    public function test_hybrid_order_to_order_item_and_polymorphic_payment_transaction_relations(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $merchProduct = Product::create([
            'name' => 'Kaos Official MIQANS',
            'slug' => 'kaos-official-miqans',
            'type' => 'merchandise',
            'description' => 'Merchandise resmi MIQANS',
            'price' => 150000,
            'has_monthly_billing' => false,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $merchProduct->id,
            'name' => 'L / Navy',
            'sku' => 'MIQA-TSHIRT-L-NVY',
            'price_adjustment' => 10000,
            'stock' => 25,
            'weight_grams' => 250,
            'is_active' => true,
        ]);

        $coupon = Coupon::create([
            'code' => 'MIQAHEMAT',
            'discount_type' => 'fixed',
            'discount_value' => 20000,
            'max_uses' => 100,
            'used_count' => 1,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-20261127-001',
            'user_id' => $student->id,
            'coupon_id' => $coupon->id,
            'subtotal' => 160000,
            'discount_amount' => 20000,
            'shipping_cost' => 15000,
            'grand_total' => 155000,
            'payment_status' => 'paid',
            'fulfillment_status' => 'packing',
            'shipping_address' => 'Jl. Pendidikan No. 10, Jakarta',
            'courier' => 'JNE REG',
            'utm_source' => 'instagram',
            'utm_campaign' => 'batch9_launch',
            'paid_at' => now(),
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $merchProduct->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 160000,
            'subtotal' => 160000,
        ]);

        StockMovement::create([
            'product_variant_id' => $variant->id,
            'order_id' => $order->id,
            'type' => 'out',
            'quantity' => -1,
            'notes' => 'Penjualan Order ORD-20261127-001',
            'created_by' => $admin->id,
        ]);

        $midtrans = PaymentGateway::where('code', 'midtrans')->firstOrFail();
        $qrisChannel = $midtrans->channels()->where('code', 'qris')->firstOrFail();

        $tx = $order->paymentTransactions()->create([
            'reference_code' => 'TRX-ORD-001',
            'payment_gateway_id' => $midtrans->id,
            'payment_channel_id' => $qrisChannel->id,
            'external_id' => 'MID-99887766',
            'amount' => 155000,
            'status' => 'paid',
            'payload' => ['transaction_status' => 'settlement'],
            'paid_at' => now(),
        ]);

        $this->assertCount(1, $order->items);
        $this->assertTrue($order->coupon->is($coupon));
        $this->assertTrue($orderItem->productVariant->is($variant));
        $this->assertTrue($tx->payable->is($order));
        $this->assertCount(1, $variant->stockMovements);
    }

    public function test_enrollment_to_monthly_billing_invoice_and_lms_session_attendance_and_grade_relations(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $mentor = User::firstOrCreate(
            ['email' => 'mentor.schema@miqa.web.id'],
            ['name' => 'Ustadz Mentor', 'password' => bcrypt('password')]
        );
        $mentor->assignRole('mentor');

        $ketuaProtokoler = User::firstOrCreate(
            ['email' => 'kp.schema@miqa.web.id'],
            ['name' => 'Ketua Protokoler', 'password' => bcrypt('password')]
        );
        $ketuaProtokoler->assignRole('ketua_protokoler');

        $protokoler = User::firstOrCreate(
            ['email' => 'protokoler.schema@miqa.web.id'],
            ['name' => 'Staff Protokoler', 'password' => bcrypt('password')]
        );
        $protokoler->assignRole('protokoler');

        $batchProduct = Product::create([
            'name' => 'Kelas Reguler Public Speaking & Dakwah',
            'slug' => 'kelas-reguler-public-speaking-dakwah',
            'type' => 'batch_class',
            'price' => 500000,
            'has_monthly_billing' => true,
            'monthly_fee' => 250000,
            'billing_months' => 4,
            'is_active' => true,
        ]);

        $batch = Batch::create([
            'product_id' => $batchProduct->id,
            'name' => 'Batch 10',
            'code' => 'MIQA-B10',
            'ketua_protokoler_id' => $ketuaProtokoler->id,
            'quota' => 100,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'status' => 'ongoing',
        ]);

        $batch->mentors()->attach($mentor->id);
        $batch->protokolers()->attach($protokoler->id);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $invoice = BillingInvoice::create([
            'invoice_number' => 'INV-SPP-202611-001',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 1,
            'amount' => 250000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'unpaid',
        ]);

        $ipaymu = PaymentGateway::where('code', 'ipaymu')->firstOrFail();
        $invoiceTx = $invoice->paymentTransactions()->create([
            'reference_code' => 'TRX-INV-001',
            'payment_gateway_id' => $ipaymu->id,
            'amount' => 250000,
            'status' => 'pending',
        ]);

        NotificationLog::create([
            'user_id' => $student->id,
            'channel' => 'whatsapp',
            'type' => 'billing_reminder_h3',
            'recipient' => '6281234567890',
            'subject' => 'Pengingat SPP Bulan ke-1',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $session = LearningSession::create([
            'batch_id' => $batch->id,
            'product_id' => $batchProduct->id,
            'mentor_id' => $mentor->id,
            'title' => 'Pertemuan 1: Adab & Retorika Dakwah',
            'scheduled_at' => now()->addDay(),
            'attendance_token' => 'MIQAB9P1',
            'is_attendance_open' => true,
        ]);

        $material = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $mentor->id,
            'title' => 'Modul PDF Pertemuan 1',
            'type' => 'pdf',
            'content_url' => 'https://my.miqa.web.id/storage/materials/p1.pdf',
        ]);

        $attendance = Attendance::create([
            'learning_session_id' => $session->id,
            'user_id' => $student->id,
            'status' => 'hadir',
            'recorded_by' => $protokoler->id,
            'checked_in_at' => now(),
        ]);

        $exam = Exam::create([
            'batch_id' => $batch->id,
            'product_id' => $batchProduct->id,
            'created_by' => $mentor->id,
            'title' => 'Ujian Tengah Batch 9',
            'max_score' => 100,
            'due_at' => now()->addWeeks(2),
        ]);

        $grade = StudentGrade::create([
            'exam_id' => $exam->id,
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'graded_by' => $mentor->id,
            'score' => 94.50,
            'feedback' => 'Penyampaian sangat terstruktur dan jelas.',
            'graded_at' => now(),
        ]);

        // HRD & Marketing models check
        $staffProfile = StaffProfile::create([
            'user_id' => $ketuaProtokoler->id,
            'division' => 'program',
            'job_title' => 'Lead Protokoler Akademi',
            'phone' => '08123456789',
            'joined_at' => now()->subYear()->toDateString(),
            'is_active' => true,
        ]);

        $contentPlan = ContentPlan::create([
            'title' => 'Teaser Pembukaan Batch 9',
            'platform' => 'instagram',
            'pic_id' => $ketuaProtokoler->id,
            'brief' => 'Reels 60 detik testimoni alumni',
            'scheduled_date' => now()->addDays(3)->toDateString(),
            'status' => 'approved',
        ]);

        // Assert relationships
        $this->assertTrue($batch->ketuaProtokoler->is($ketuaProtokoler));
        $this->assertCount(1, $batch->mentors);
        $this->assertCount(1, $batch->protokolers);
        $this->assertCount(1, $enrollment->billingInvoices);
        $this->assertTrue($invoiceTx->payable->is($invoice));
        $this->assertCount(1, $session->materials);
        $this->assertTrue($material->uploader->is($mentor));
        $this->assertCount(1, $session->attendances);
        $this->assertTrue($attendance->learningSession->is($session));
        $this->assertCount(1, $enrollment->studentGrades);
        $this->assertTrue($grade->exam->is($exam));
        $this->assertTrue($ketuaProtokoler->staffProfile->is($staffProfile));
        $this->assertCount(1, $ketuaProtokoler->contentPlans);
        $this->assertTrue($contentPlan->pic->is($ketuaProtokoler));
    }
}
