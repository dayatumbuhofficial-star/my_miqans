<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\Batch;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\FinancialCategory;
use App\Models\Lead;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExecutiveDashboardAndAdminUiTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'creator', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);

        $admin = User::factory()->create([
            'name' => 'Super Admin MIQA',
            'email' => 'executive@miqa.web.id',
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    public function test_executive_dashboard_renders_cleanly_without_default_account_or_stacked_resource_widgets(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->get($this->adminUrl());

        $response->assertOk()
            ->assertSee('Executive Command Center')
            ->assertSee('Ringkasan Eksekutif')
            ->assertSee('Keuangan &amp; Pembayaran', false)
            ->assertSee('Marketing &amp; Channel', false)
            ->assertSee('Akademik, MIQANS &amp; Alumni', false)
            ->assertSee('Omzet Order Lunas')
            ->assertSee('Pemasukan SPP Lunas')
            ->assertSee('Total Pemasukan Kas')
            ->assertSee('Total Pengeluaran Kas')
            ->assertSee('Arus Kas Bersih (Net Cashflow)')
            ->assertSee('Saldo Total Kas & Bank')
            ->assertSee('Order Lunas')
            ->assertSee('Order Menunggu Verifikasi')
            ->assertSee('Tagihan SPP Belum Lunas')
            ->assertSee('Pengajuan Pencairan Pending')
            ->assertSee('Total MIQANS Terdaftar')
            ->assertSee('Peserta Intensive Aktif')
            ->assertSee('Alumni Terverifikasi')
            ->assertSee('E-Sertifikat Diterbitkan')
            ->assertSee('Total Kreator / Tutor')
            ->assertSee('Total Affiliate Aktif')
            ->assertSee('Leads Umum Masuk')
            ->assertSee('Konversi Leads (%)')
            ->assertSee('Top Channel Marketing')
            ->assertSee('Performa Channel Marketing')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Grafik Arus Kas: Pemasukan vs Pengeluaran')
            ->assertSee('Grafik Sumber Pendapatan: Omzet Order vs Pemasukan SPP')
            ->assertSee('Breakdown 4 Pilar Produk')
            ->assertSee('Funnel Bisnis & Performa Ekosistem')
            ->assertSee('Action Center')
            ->assertSee('Analitik Produk Terlaris & Performa Layanan')
            ->assertDontSee('fi-wi-account')
            ->assertDontSee('Total Database Alumni')
            ->assertDontSee('Total Katalog Produk');
    }

    public function test_executive_dashboard_period_filter_switches_without_error(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin);

        Livewire::test(Dashboard::class)
            ->assertSet('period', 'all')
            ->call('setPeriod', 'today')
            ->assertSet('period', 'today')
            ->call('setPeriod', '7d')
            ->assertSet('period', '7d')
            ->call('setPeriod', '30d')
            ->assertSet('period', '30d');
    }

    public function test_all_major_admin_pages_render_http_200_with_modern_design_system(): void
    {
        $admin = $this->createSuperAdmin();

        $paths = [
            '',
            'orders',
            'products',
            'miqans-crms',
            'billing-invoices',
            'learning-sessions',
            'academic-calendar',
            'billing-countdown',
            'leads',
            'affiliates',
            'creators',
            'financial-report',
            'pages',
        ];

        foreach ($paths as $path) {
            $url = $this->adminUrl($path);
            $response = $this->actingAs($admin)->get($url);
            $response->assertOk();
        }
    }

    public function test_executive_dashboard_handles_real_exam_submissions_and_cash_transactions_without_sql_error(): void
    {
        $admin = $this->createSuperAdmin();

        $student = User::factory()->create(['email' => 'student-exec@miqa.web.id']);
        $student->assignRole('miqans');

        $product = Product::create([
            'name' => 'Intensive Executive Test',
            'slug' => 'intensive-exec-test',
            'type' => 'batch_class',
            'price' => 1500000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $batch = Batch::create([
            'product_id' => $product->id,
            'name' => 'Batch Exec Test',
            'code' => 'BATCH-EXEC-99',
            'batch_number' => 99,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(25)->toDateString(),
            'is_active' => true,
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'status' => 'active',
        ]);

        $exam = Exam::create([
            'batch_id' => $batch->id,
            'title' => 'Tugas Uji Dashboard',
            'type' => 'assignment',
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        ExamSubmission::create([
            'exam_id' => $exam->id,
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'submission_text' => 'Jawaban tugas untuk uji dashboard',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $cashAccount = CashAccount::create([
            'name' => 'Bank BSI Operasional',
            'code' => 'BSI-TEST',
            'opening_balance' => 1000000,
            'is_active' => true,
        ]);

        $finCat = FinancialCategory::create([
            'name' => 'Pendapatan Kelas',
            'slug' => 'pendapatan-kelas-exec-test',
            'type' => 'income',
        ]);

        CashTransaction::create([
            'transaction_date' => today()->toDateString(),
            'cash_account_id' => $cashAccount->id,
            'financial_category_id' => $finCat->id,
            'type' => 'income',
            'amount' => 500000,
            'description' => 'Pembayaran test',
        ]);

        $response = $this->actingAs($admin)->get($this->adminUrl());

        $response->assertOk()
            ->assertSee('Executive Command Center')
            ->assertSee('1.500.000');
    }

    public function test_executive_dashboard_ranks_marketing_channels_and_payment_methods_accurately(): void
    {
        $admin = $this->createSuperAdmin();
        $buyer = User::factory()->create(['email' => 'channel-buyer@miqa.web.id']);
        $buyer->assignRole('miqans');

        $gateway = PaymentGateway::create([
            'name' => 'Gateway Uji',
            'code' => 'gateway_uji',
            'driver_class' => 'App\\Services\\Payment\\ManualTransferDriver',
            'is_active' => true,
        ]);

        $qrisChannel = PaymentChannel::create([
            'payment_gateway_id' => $gateway->id,
            'name' => 'QRIS Statis MIQA',
            'code' => 'qris_statis',
            'type' => 'qris',
            'is_active' => true,
        ]);

        $vaChannel = PaymentChannel::create([
            'payment_gateway_id' => $gateway->id,
            'name' => 'Transfer VA BSI',
            'code' => 'va_bsi',
            'type' => 'va',
            'is_active' => true,
        ]);

        // 2 paid orders from Instagram via QRIS
        for ($i = 1; $i <= 2; $i++) {
            $o = Order::create([
                'order_number' => 'ORD-IG-' . $i,
                'user_id' => $buyer->id,
                'subtotal' => 500000,
                'discount_amount' => 0,
                'shipping_cost' => 0,
                'grand_total' => 500000,
                'payment_status' => 'paid',
                'utm_source' => 'instagram',
                'paid_at' => now(),
            ]);
            PaymentTransaction::create([
                'reference_code' => 'PAY-IG-' . $i,
                'payable_type' => Order::class,
                'payable_id' => $o->id,
                'payment_gateway_id' => $gateway->id,
                'payment_channel_id' => $qrisChannel->id,
                'amount' => 500000,
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        // 1 paid order from TikTok via VA
        $ttOrder = Order::create([
            'order_number' => 'ORD-TT-1',
            'user_id' => $buyer->id,
            'subtotal' => 300000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 300000,
            'payment_status' => 'paid',
            'utm_source' => 'tiktok',
            'paid_at' => now(),
        ]);
        PaymentTransaction::create([
            'reference_code' => 'PAY-TT-1',
            'payable_type' => Order::class,
            'payable_id' => $ttOrder->id,
            'payment_gateway_id' => $gateway->id,
            'payment_channel_id' => $vaChannel->id,
            'amount' => 300000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        Lead::create([
            'source_page_slug' => 'ig-landing',
            'form_name' => 'Lead IG',
            'name' => 'Lead Instagram',
            'utm_source' => 'instagram',
            'status' => 'new',
        ]);

        $response = $this->actingAs($admin)->get($this->adminUrl());
        $response->assertOk()
            ->assertSee('Instagram')
            ->assertSee('TikTok')
            ->assertSee('QRIS Statis MIQA')
            ->assertSee('Transfer VA BSI')
            ->assertSeeInOrder(['Instagram', 'TikTok'])
            ->assertSeeInOrder(['QRIS Statis MIQA', 'Transfer VA BSI']);
    }
}
