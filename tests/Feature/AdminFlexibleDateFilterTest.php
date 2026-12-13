<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Support\AdminDateFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminFlexibleDateFilterTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'creator', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'mentor', 'guard_name' => 'web']);

        $admin = User::factory()->create([
            'name' => 'Super Admin Date Filter',
            'email' => 'datefilter-admin@miqa.web.id',
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    public function test_admin_date_filter_resolves_date_to_date_month_to_date_and_month_to_month_accurately(): void
    {
        $ref = Carbon::create(2026, 12, 13, 14, 30, 0);

        // Month-to-Date: Dec 1, 2026 -> Dec 13, 2026
        [$mtdStart, $mtdEnd] = AdminDateFilter::resolveRange(AdminDateFilter::PRESET_MTD, [], $ref);
        $this->assertSame('2026-12-01', $mtdStart?->toDateString());
        $this->assertSame('2026-12-13', $mtdEnd?->toDateString());
        $this->assertSame('Periode: 01 Dec 2026 - 13 Dec 2026', AdminDateFilter::describe(AdminDateFilter::PRESET_MTD, [], $ref));

        // Last Month: Nov 1, 2026 -> Nov 30, 2026
        [$lastStart, $lastEnd] = AdminDateFilter::resolveRange(AdminDateFilter::PRESET_LAST_MONTH, [], $ref);
        $this->assertSame('2026-11-01', $lastStart?->toDateString());
        $this->assertSame('2026-11-30', $lastEnd?->toDateString());

        // Month-to-Month: Oct 2026 -> Dec 2026
        [$mtmStart, $mtmEnd] = AdminDateFilter::resolveRange(AdminDateFilter::PRESET_MTM, [
            'from_month' => 10,
            'from_year' => 2026,
            'to_month' => 12,
            'to_year' => 2026,
        ], $ref);
        $this->assertSame('2026-10-01', $mtmStart?->toDateString());
        $this->assertSame('2026-12-31', $mtmEnd?->toDateString());

        // Date-to-Date custom range (also checks auto-swap when reversed)
        [$d2dStart, $d2dEnd] = AdminDateFilter::resolveRange(AdminDateFilter::PRESET_D2D, [
            'date_from' => '2026-12-10',
            'date_until' => '2026-12-05',
        ], $ref);
        $this->assertSame('2026-12-05', $d2dStart?->toDateString());
        $this->assertSame('2026-12-10', $d2dEnd?->toDateString());
    }

    public function test_admin_dashboard_handles_month_to_date_month_to_month_and_date_to_date_filters(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        Livewire::test(Dashboard::class)
            ->call('setPeriod', AdminDateFilter::PRESET_MTD)
            ->assertSet('period', AdminDateFilter::PRESET_MTD)
            ->call('setPeriod', AdminDateFilter::PRESET_LAST_MONTH)
            ->assertSet('period', AdminDateFilter::PRESET_LAST_MONTH)
            ->set('fromMonth', 10)
            ->set('fromYear', 2026)
            ->set('toMonth', 12)
            ->set('toYear', 2026)
            ->call('setPeriod', AdminDateFilter::PRESET_MTM)
            ->assertSet('period', AdminDateFilter::PRESET_MTM)
            ->set('dateFrom', '2026-12-01')
            ->set('dateUntil', '2026-12-13')
            ->call('setPeriod', AdminDateFilter::PRESET_D2D)
            ->assertSet('period', AdminDateFilter::PRESET_D2D);

        $this->get($this->adminUrl())
            ->assertOk()
            ->assertDontSee('admin-global-date-picker-trigger')
            ->assertSee('page-date-range-picker-trigger')
            ->assertSee('7 Hari Terakhir')
            ->assertSee('Bulan Ini')
            ->assertSee('Terapkan');
    }

    public function test_admin_resources_and_custom_pages_across_all_groups_render_200_with_date_filters(): void
    {
        $admin = $this->createSuperAdmin();

        $paths = [
            // Marketing & CRM
            'miqans-crms',
            'orders',
            'coupons',
            'affiliate-payouts',
            'content-plans',
            'leads',
            'billing-countdown',
            'affiliates',
            'creators',
            // Produk & Program
            'products',
            'product-categories',
            'batches',
            // Akademik & LMS
            'mentors',
            'enrollments',
            'learning-sessions',
            'exams',
            'announcements',
            'certificates',
            'alumni-profiles',
            'community-groups',
            'attendance-quality',
            // Keuangan
            'billing-invoices',
            'cash-accounts',
            'cash-transactions',
            'creator-payouts',
            'financial-report',
            // Operasional
            'stock-movements',
            'staff-profiles',
            // Web Setup & Akses
            'notification-logs',
            'users',
            'pages',
        ];

        foreach ($paths as $path) {
            $response = $this->actingAs($admin)->get($this->adminUrl($path));
            $response->assertOk();
        }
    }
}
