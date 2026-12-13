<?php

namespace Tests\Feature;

use App\Livewire\AdminGlobalDatePicker;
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
            'name' => 'Super Admin Global Picker',
            'email' => 'global-picker@miqa.web.id',
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    public function test_global_date_picker_renders_across_dashboard_resources_and_custom_pages(): void
    {
        $admin = $this->createSuperAdmin();

        $paths = [
            '',
            'orders',
            'leads',
            'cash-transactions',
            'products',
            'financial-report',
            'billing-countdown',
            'attendance-quality',
            'affiliates',
            'creators',
            'content-plans',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)
                ->get($this->adminUrl($path))
                ->assertOk()
                ->assertSee('admin-global-date-picker-trigger')
                ->assertSee('Semua Waktu')
                ->assertSee('Terapkan');
        }
    }

    public function test_selecting_presets_and_custom_range_persists_to_session(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // Preset: 7 Hari Terakhir
        Livewire::test(AdminGlobalDatePicker::class)
            ->call('selectPreset', AdminDateFilter::PRESET_7D)
            ->assertSet('preset', AdminDateFilter::PRESET_7D)
            ->assertSet('label', '7 Hari Terakhir');

        $this->assertSame(AdminDateFilter::PRESET_7D, session('admin_date_filter.preset'));
        $this->assertSame('7 Hari Terakhir', session('admin_date_filter.label'));

        // Preset: Bulan Ini
        Livewire::test(AdminGlobalDatePicker::class)
            ->call('selectPreset', AdminDateFilter::PRESET_MTD)
            ->assertSet('preset', AdminDateFilter::PRESET_MTD)
            ->assertSet('label', 'Bulan Ini');

        // Preset: Bulan Lalu
        Livewire::test(AdminGlobalDatePicker::class)
            ->call('selectPreset', AdminDateFilter::PRESET_LAST_MONTH)
            ->assertSet('preset', AdminDateFilter::PRESET_LAST_MONTH)
            ->assertSet('label', 'Bulan Lalu');

        // Custom range: 01 Des 2026 - 31 Des 2026
        Livewire::test(AdminGlobalDatePicker::class)
            ->call('applyRange', AdminDateFilter::PRESET_D2D, '2026-12-01', '2026-12-31')
            ->assertSet('preset', AdminDateFilter::PRESET_D2D)
            ->assertSet('startDate', '2026-12-01')
            ->assertSet('endDate', '2026-12-31')
            ->assertSet('label', '01 Des - 31 Des 2026');

        $this->assertSame('2026-12-01', session('admin_date_filter.start_date'));
        $this->assertSame('2026-12-31', session('admin_date_filter.end_date'));
        $this->assertSame('01 Des - 31 Des 2026', session('admin_date_filter.label'));
    }

    public function test_global_session_date_filter_filters_dashboard_orders_leads_and_cash_transactions_without_blocking_edit_page(): void
    {
        $admin = $this->createSuperAdmin();
        $buyer = User::factory()->create(['email' => 'buyer-range@miqa.web.id']);
        $buyer->assignRole('miqans');

        // Create 2 Orders: one in Dec 2026, one in Oct 2026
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

        // Create 2 Leads: one in Dec 2026, one in Oct 2026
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

        // Create 2 CashTransactions: one in Dec 2026, one in Oct 2026
        $account = CashAccount::create([
            'name' => 'Kas Utama Range',
            'code' => 'KAS-RANGE',
            'opening_balance' => 0,
            'is_active' => true,
        ]);
        $category = FinancialCategory::create([
            'name' => 'Pemasukan Range',
            'slug' => 'pemasukan-range',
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

        // Set global session filter to 01 Des 2026 - 31 Des 2026
        $sessionState = [
            'admin_date_filter' => [
                'preset' => AdminDateFilter::PRESET_D2D,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'label' => '01 Des - 31 Des 2026',
            ],
        ];

        // 1. Dashboard shows Dec revenue (750.000) and active label
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl())
            ->assertOk()
            ->assertSee('01 Des - 31 Des 2026')
            ->assertSee('750.000');

        // 2. Orders list shows Dec order and hides Oct order
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('orders'))
            ->assertOk()
            ->assertSee('ORD-DEC-2026-001')
            ->assertDontSee('ORD-OCT-2026-001');

        // 3. Leads list shows Dec lead and hides Oct lead
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('leads'))
            ->assertOk()
            ->assertSee('Lead Desember 2026')
            ->assertDontSee('Lead Oktober 2026');

        // 4. CashTransactions list shows Dec tx and hides Oct tx
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('cash-transactions'))
            ->assertOk()
            ->assertSee('Transaksi Desember Unik')
            ->assertDontSee('Transaksi Oktober Unik');

        // 5. Opening Edit page for the Oct order (outside global date range) MUST NOT be blocked (HTTP 200)
        $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('orders/' . $octOrder->id . '/edit'))
            ->assertOk();
    }
}
