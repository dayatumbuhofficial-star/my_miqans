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
            ->assertSee('Peserta Intensive / Full Stack Aktif')
            ->assertSee('Alumni Terverifikasi')
            ->assertSee('E-Sertifikat Diterbitkan')
            ->assertSee('Total Kreator / Tutor')
            ->assertSee('Total Affiliate Aktif')
            ->assertSee('Leads Umum Masuk')
            ->assertSee('Konversi Leads (%)')
            ->assertSee('Grafik Arus Kas: Pemasukan vs Pengeluaran')
            ->assertSee('Grafik Sumber Pendapatan: Omzet Order vs Pemasukan SPP')
            ->assertSee('Breakdown Penjualan 4 Pilar Produk')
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
}
