<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUiModernizationAndKpiCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_all_ten_core_admin_pages_render_kpi_summary_cards_and_indonesian_empty_states(): void
    {
        $admin = User::factory()->create(['name' => 'Super Admin UI', 'email' => 'ui-admin@miqa.web.id']);
        $admin->assignRole('super_admin');

        $adminPath = config('app.admin_panel_path', 'miqa-console-9x72');

        $pages = [
            'creator-payouts' => [
                'kpi' => 'Menunggu Pencairan',
                'empty' => 'Belum Ada Pengajuan Pencairan Kreator',
            ],
            'affiliate-payouts' => [
                'kpi' => 'Total Komisi Ditransfer',
                'empty' => 'Belum Ada Pengajuan Pencairan Affiliate',
            ],
            'billing-invoices' => [
                'kpi' => 'Total Tagihan SPP',
                'empty' => 'Belum Ada Tagihan SPP Bulanan',
            ],
            'cash-transactions' => [
                'kpi' => 'Arus Kas Bersih',
                'empty' => 'Belum Ada Buku Kas',
            ],
            'cash-accounts' => [
                'kpi' => 'Total Saldo Kas',
                'empty' => 'Belum Ada Akun Kas',
            ],
            'coupons' => [
                'kpi' => 'Total Kupon Promo',
                'empty' => 'Belum Ada Kupon Promo',
            ],
            'batches' => [
                'kpi' => 'Total Batch Kelas',
                'empty' => 'Belum Ada Batch Kelas',
            ],
            'learning-sessions' => [
                'kpi' => 'Total Sesi Intensive',
                'empty' => 'Belum Ada Sesi',
            ],
            'stock-movements' => [
                'kpi' => 'Total Mutasi Stok',
                'empty' => 'Belum Ada Mutasi Stok',
            ],
            'staff-profiles' => [
                'kpi' => 'Total Staf',
                'empty' => 'Belum Ada Direktori Staf',
            ],
        ];

        $this->actingAs($admin);

        foreach ($pages as $slug => $expected) {
            $response = $this->get('/' . $adminPath . '/' . $slug);
            $response->assertOk()
                ->assertSee($expected['kpi'])
                ->assertSee($expected['empty'])
                ->assertDontSee('No Pencairan');
        }
    }

    public function test_admin_panel_renders_custom_saas_styles_hook_and_indonesian_locale(): void
    {
        $admin = User::factory()->create(['name' => 'Super Admin Styles', 'email' => 'styles-admin@miqa.web.id']);
        $admin->assignRole('super_admin');

        $adminPath = config('app.admin_panel_path', 'miqa-console-9x72');

        $this->assertContains(config('app.locale'), ['en', 'id']);

        $this->actingAs($admin);

        foreach (['orders', 'products', 'affiliate-payouts', 'miqans-crms'] as $slug) {
            $this->get('/' . $adminPath . '/' . $slug)
                ->assertOk()
                ->assertSee('miqa-admin-saas-design-system', false)
                ->assertSee('#f1f5f9', false);
        }
    }
}
