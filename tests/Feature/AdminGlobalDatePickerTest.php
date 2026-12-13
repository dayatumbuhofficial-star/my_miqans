<?php

namespace Tests\Feature;

use App\Livewire\PageDateRangePicker;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\FinancialCategory;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use App\Support\AdminDateFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminGlobalDatePickerTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'creator', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'mentor', 'guard_name' => 'web']);

        $admin = User::factory()->create([
            'name' => 'Super Admin Page Picker',
            'email' => 'page-picker@miqa.web.id',
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    public function test_page_date_range_picker_renders_inside_pages_not_topbar_and_not_create_edit_forms(): void
    {
        $admin = $this->createSuperAdmin();

        $paths = [
            '' => 'dashboard',
            'miqans-crms' => 'miqans-crms',
            'orders' => 'orders',
            'coupons' => 'coupons',
            'affiliate-payouts' => 'affiliate-payouts',
            'content-plans' => 'content-plans',
            'leads' => 'leads',
            'billing-countdown' => 'billing-countdown',
            'affiliates' => 'affiliates',
            'creators' => 'creators',
            'products' => 'products',
            'product-categories' => 'product-categories',
            'batches' => 'batches',
            'mentors' => 'mentors',
            'enrollments' => 'enrollments',
            'learning-sessions' => 'learning-sessions',
            'exams' => 'exams',
            'announcements' => 'announcements',
            'certificates' => 'certificates',
            'alumni-profiles' => 'alumni-profiles',
            'community-groups' => 'community-groups',
            'attendance-quality' => 'attendance-quality',
            'billing-invoices' => 'billing-invoices',
            'cash-accounts' => 'cash-accounts',
            'cash-transactions' => 'cash-transactions',
            'creator-payouts' => 'creator-payouts',
            'financial-report' => 'financial-report',
            'stock-movements' => 'stock-movements',
            'staff-profiles' => 'staff-profiles',
            'notification-logs' => 'notification-logs',
            'users' => 'users',
            'pages' => 'pages',
            'payment-gateways' => 'payment-gateways',
            'tracking-pixels' => 'tracking-pixels',
        ];

        foreach ($paths as $path => $expectedPageKey) {
            $this->actingAs($admin)
                ->get($this->adminUrl($path))
                ->assertOk()
                ->assertDontSee('admin-global-date-picker-trigger')
                ->assertDontSee('Month-to-Date')
                ->assertDontSee('Date-to-Date')
                ->assertDontSee('Periode Analitik')
                ->assertDontSee('Daftar Dari')
                ->assertSee('page-date-range-picker-trigger')
                ->assertSee('data-page-key="' . $expectedPageKey . '"', false)
                ->assertSee('miqa-drp-popover')
                ->assertSee('getBoundingClientRect')
                ->assertSee('Semua Waktu')
                ->assertSee('Terapkan');
        }

        // Academic Calendar keeps its own monthly calendar without conflicting PageDateRangePicker
        $this->actingAs($admin)
            ->get($this->adminUrl('academic-calendar'))
            ->assertOk()
            ->assertDontSee('page-date-range-picker-trigger');

        // Create form must NOT show PageDateRangePicker
        $this->actingAs($admin)
            ->get($this->adminUrl('orders/create'))
            ->assertOk()
            ->assertDontSee('page-date-range-picker-trigger');
    }

    public function test_selecting_presets_and_custom_range_persists_independently_per_page(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // Set Orders page to 7 Hari Terakhir
        Livewire::test(PageDateRangePicker::class, ['pageKey' => 'orders'])
            ->call('selectPreset', AdminDateFilter::PRESET_7D)
            ->assertSet('preset', AdminDateFilter::PRESET_7D)
            ->assertSet('label', '7 Hari Terakhir');

        $this->assertSame(AdminDateFilter::PRESET_7D, session('admin_page_date_filter.orders.preset'));
        $this->assertSame('7 Hari Terakhir', session('admin_page_date_filter.orders.label'));

        // Leads page remains independent (Semua Waktu)
        $this->assertNull(session('admin_page_date_filter.leads'));

        // Set Leads page to custom range 01 Des - 31 Des 2026
        Livewire::test(PageDateRangePicker::class, ['pageKey' => 'leads'])
            ->call('applyRange', AdminDateFilter::PRESET_D2D, '2026-12-01', '2026-12-31')
            ->assertSet('preset', AdminDateFilter::PRESET_D2D)
            ->assertSet('startDate', '2026-12-01')
            ->assertSet('endDate', '2026-12-31')
            ->assertSet('label', '01 Des - 31 Des 2026');

        // Both pages retain their own independent session state
        $this->assertSame(AdminDateFilter::PRESET_7D, session('admin_page_date_filter.orders.preset'));
        $this->assertSame(AdminDateFilter::PRESET_D2D, session('admin_page_date_filter.leads.preset'));
        $this->assertSame('01 Des - 31 Des 2026', session('admin_page_date_filter.leads.label'));
    }

    public function test_per_page_session_filter_filters_independently_without_blocking_edit_page(): void
    {
        $admin = $this->createSuperAdmin();
        $buyer = User::factory()->create(['email' => 'buyer-page-range@miqa.web.id']);
        $buyer->assignRole('miqans');

        // Orders: Dec 2026 & Oct 2026
        $decOrder = Order::create([
            'order_number' => 'ORD-DEC-2026-001',
            'user_id' => $buyer->id,
            'subtotal' => 750000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 750000,
            'payment_status' => 'paid',
            'paid_at' => '2026-12-10 10:00:00',
        ]);
        $decOrder->forceFill(['created_at' => '2026-12-10 10:00:00'])->save();

        $octOrder = Order::create([
            'order_number' => 'ORD-OCT-2026-001',
            'user_id' => $buyer->id,
            'subtotal' => 999000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 999000,
            'payment_status' => 'paid',
            'paid_at' => '2026-10-05 10:00:00',
        ]);
        $octOrder->forceFill(['created_at' => '2026-10-05 10:00:00'])->save();

        // Leads: Dec 2026 & Oct 2026
        $decLead = Lead::create([
            'source_page_slug' => 'promo-des',
            'form_name' => 'Form Desember',
            'name' => 'Lead Desember 2026',
            'email' => 'lead-dec@example.com',
            'phone' => '081234567890',
            'status' => 'new',
        ]);
        $decLead->forceFill(['created_at' => '2026-12-08 09:00:00'])->save();

        $octLead = Lead::create([
            'source_page_slug' => 'promo-okt',
            'form_name' => 'Form Oktober',
            'name' => 'Lead Oktober 2026',
            'email' => 'lead-oct@example.com',
            'phone' => '081234567891',
            'status' => 'new',
        ]);
        $octLead->forceFill(['created_at' => '2026-10-08 09:00:00'])->save();

        // CashTransactions: Dec 2026 & Oct 2026
        $account = CashAccount::create([
            'name' => 'Kas Utama Page Range',
            'code' => 'KAS-PAGE-RANGE',
            'opening_balance' => 0,
            'is_active' => true,
        ]);
        $category = FinancialCategory::create([
            'name' => 'Pemasukan Page Range',
            'slug' => 'pemasukan-page-range',
            'type' => 'income',
        ]);

        CashTransaction::create([
            'transaction_date' => '2026-12-11',
            'cash_account_id' => $account->id,
            'financial_category_id' => $category->id,
            'type' => 'income',
            'amount' => 450000,
            'description' => 'Transaksi Desember Unik',
        ]);

        CashTransaction::create([
            'transaction_date' => '2026-10-11',
            'cash_account_id' => $account->id,
            'financial_category_id' => $category->id,
            'type' => 'income',
            'amount' => 320000,
            'description' => 'Transaksi Oktober Unik',
        ]);

        // Set filter ONLY for 'orders' and 'dashboard' to Dec 2026 — leave 'leads' and 'cash-transactions' unfiltered!
        $sessionState = [
            'admin_page_date_filter' => [
                'dashboard' => [
                    'preset' => AdminDateFilter::PRESET_D2D,
                    'start_date' => '2026-12-01',
                    'end_date' => '2026-12-31',
                    'label' => '01 Des - 31 Des 2026',
                ],
                'orders' => [
                    'preset' => AdminDateFilter::PRESET_D2D,
                    'start_date' => '2026-12-01',
                    'end_date' => '2026-12-31',
                    'label' => '01 Des - 31 Des 2026',
                ],
            ],
        ];

        // 1. Dashboard uses its own filter (Dec 2026 -> 750.000)
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl())
            ->assertOk()
            ->assertSee('01 Des - 31 Des 2026')
            ->assertSee('750.000');

        // 2. Orders list AND its OrderStatsWidget KPI card are filtered to Dec 2026 (only 1 paid order Rp 750.000, not 1.749.000)
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('orders'))
            ->assertOk()
            ->assertSee('ORD-DEC-2026-001')
            ->assertDontSee('ORD-OCT-2026-001')
            ->assertSee('Rp 750.000')
            ->assertDontSee('Rp 1.749.000');

        // 2b. Filtering Leads page to Dec 2026 also filters LeadStatsWidget KPI card (1 lead, not 2)
        $leadsDecSession = [
            'admin_page_date_filter' => [
                'leads' => [
                    'preset' => AdminDateFilter::PRESET_D2D,
                    'start_date' => '2026-12-01',
                    'end_date' => '2026-12-31',
                    'label' => '01 Des - 31 Des 2026',
                ],
            ],
        ];
        $this->actingAs($admin)
            ->withSession($leadsDecSession)
            ->get($this->adminUrl('leads'))
            ->assertOk()
            ->assertSee('Lead Desember 2026')
            ->assertDontSee('Lead Oktober 2026');

        // 2c. Filtering MiqansCrm page to Dec 2026 filters MiqansCrmStatsWidget KPI card
        $buyer->forceFill(['created_at' => '2026-10-01 10:00:00'])->save();
        $decStudent = User::factory()->create(['name' => 'Peserta Desember CRM', 'email' => 'dec-crm@miqa.web.id']);
        $decStudent->assignRole('miqans');
        $decStudent->forceFill(['created_at' => '2026-12-10 10:00:00'])->save();

        $crmDecSession = [
            'admin_page_date_filter' => [
                'miqans-crms' => [
                    'preset' => AdminDateFilter::PRESET_D2D,
                    'start_date' => '2026-12-01',
                    'end_date' => '2026-12-31',
                    'label' => '01 Des - 31 Des 2026',
                ],
            ],
        ];
        $this->actingAs($admin)
            ->withSession($crmDecSession)
            ->get($this->adminUrl('miqans-crms'))
            ->assertOk()
            ->assertSee('Peserta Desember CRM')
            ->assertDontSee('buyer-page-range@miqa.web.id');

        // 3. Leads list is NOT affected by Orders/Dashboard filter -> shows BOTH Dec and Oct leads!
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('leads'))
            ->assertOk()
            ->assertSee('Lead Desember 2026')
            ->assertSee('Lead Oktober 2026');

        // 4. CashTransactions list is NOT affected -> shows BOTH Dec and Oct transactions!
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('cash-transactions'))
            ->assertOk()
            ->assertSee('Transaksi Desember Unik')
            ->assertSee('Transaksi Oktober Unik');

        // 5. Opening Edit page for the Oct order (outside orders filter) MUST NOT be blocked and MUST NOT show picker
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('orders/' . $octOrder->id . '/edit'))
            ->assertOk()
            ->assertDontSee('page-date-range-picker-trigger');
    }
}
