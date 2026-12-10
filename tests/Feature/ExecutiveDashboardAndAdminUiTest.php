<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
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
            ->assertSee('Pendapatan & Arus Kas')
            ->assertSee('Ekosistem MIQANS & Alumni')
            ->assertSee('Transaksi & Verifikasi')
            ->assertSee('Kreator, Affiliate & Leads')
            ->assertSee('Tren Pendapatan & Arus Kas')
            ->assertSee('Breakdown 4 Pilar Produk')
            ->assertSee('Marketing, Funnel & Broadcast')
            ->assertSee('Akademik & LMS Pulse')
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
}
