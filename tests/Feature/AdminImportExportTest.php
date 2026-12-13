<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Support\AdminDateFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminImportExportTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): void
    {
        foreach (['super_admin', 'finance', 'marketing', 'creator', 'miqans', 'mentor'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function createSuperAdmin(): User
    {
        $this->seedRoles();
        $admin = User::factory()->create(['email' => 'import-export-admin@miqa.web.id']);
        $admin->assignRole('super_admin');

        return $admin;
    }

    public function test_import_and_export_buttons_render_beside_date_picker_on_dashboard_resources_and_custom_pages(): void
    {
        $admin = $this->createSuperAdmin();

        $pages = [
            '',
            'orders',
            'leads',
            'coupons',
            'products',
            'cash-transactions',
            'financial-report',
            'billing-countdown',
            'affiliates',
            'creators',
            'content-plans',
        ];

        foreach ($pages as $path) {
            $this->actingAs($admin)
                ->get($this->adminUrl($path))
                ->assertOk()
                ->assertSee('page-date-range-picker-trigger')
                ->assertSee('page-data-export-trigger')
                ->assertSee('page-data-import-trigger')
                ->assertSee('Export CSV (.csv)')
                ->assertSee('Export Excel (.xlsx)')
                ->assertSee('Unduh Template CSV')
                ->assertSee('Unduh Template XLSX')
                ->assertSee('Import Sekarang');
        }

        // Must NOT render on Create form
        $this->actingAs($admin)
            ->get($this->adminUrl('orders/create'))
            ->assertOk()
            ->assertDontSee('page-data-export-trigger')
            ->assertDontSee('page-data-import-trigger');
    }

    public function test_export_and_template_csv_and_xlsx_downloads_work_and_respect_page_date_filter(): void
    {
        $admin = $this->createSuperAdmin();

        $decLead = Lead::create([
            'name' => 'Lead Export Desember',
            'email' => 'dec-export@example.com',
            'phone' => '081200001111',
            'form_name' => 'Form Desember',
            'source_page_slug' => 'beranda',
            'status' => 'new',
        ]);
        $decLead->forceFill(['created_at' => '2026-12-12 10:00:00'])->save();

        $octLead = Lead::create([
            'name' => 'Lead Export Oktober',
            'email' => 'oct-export@example.com',
            'phone' => '081200002222',
            'form_name' => 'Form Oktober',
            'source_page_slug' => 'beranda',
            'status' => 'new',
        ]);
        $octLead->forceFill(['created_at' => '2026-10-12 10:00:00'])->save();

        $sessionState = [
            'admin_page_date_filter' => [
                'leads' => [
                    'preset' => AdminDateFilter::PRESET_D2D,
                    'start_date' => '2026-12-01',
                    'end_date' => '2026-12-31',
                    'label' => '01 Des - 31 Des 2026',
                ],
            ],
        ];

        // 1. Export CSV respects Dec 2026 filter
        $csvRes = $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('data-tools/leads/export/csv'));

        $csvRes->assertOk();
        $this->assertStringContainsString('.csv', (string) $csvRes->headers->get('content-disposition'));
        $csvContent = file_get_contents($csvRes->getFile()->getPathname());
        $this->assertStringContainsString('Lead Export Desember', (string) $csvContent);
        $this->assertStringNotContainsString('Lead Export Oktober', (string) $csvContent);

        // 2. Export XLSX respects Dec 2026 filter and produces readable XLSX
        $xlsxRes = $this->actingAs($admin)
            ->withSession($sessionState)
            ->get($this->adminUrl('data-tools/leads/export/xlsx'));

        $xlsxRes->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsxRes->headers->get('content-disposition'));

        $reader = new XlsxReader();
        $reader->open($xlsxRes->getFile()->getPathname());
        $flatText = '';
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $flatText .= implode('|', $row->toArray()) . "\n";
            }
        }
        $reader->close();
        $this->assertStringContainsString('Lead Export Desember', $flatText);
        $this->assertStringNotContainsString('Lead Export Oktober', $flatText);

        // 3. Template CSV & Template XLSX
        $tplCsv = $this->actingAs($admin)->get($this->adminUrl('data-tools/leads/template/csv'));
        $tplCsv->assertOk();
        $this->assertStringContainsString('template.csv', (string) $tplCsv->headers->get('content-disposition'));

        $tplXlsx = $this->actingAs($admin)->get($this->adminUrl('data-tools/coupons/template/xlsx'));
        $tplXlsx->assertOk();
        $this->assertStringContainsString('template.xlsx', (string) $tplXlsx->headers->get('content-disposition'));
    }

    public function test_import_csv_for_leads_and_import_xlsx_for_coupons_and_products_insert_into_database(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Import CSV into Leads (2 valid rows + 1 invalid blank Nama row)
        $csvLines = implode("\n", [
            'Nama,Email,No WhatsApp,Nama Form,Slug Halaman Asal,Status,UTM Source,Catatan',
            'Zaidan Import CSV,zaidan@example.com,081234500001,Form Import,promo,new,instagram,Catatan 1',
            'Nabila Import CSV,nabila@example.com,081234500002,Form Import,promo,qualified,tiktok,Catatan 2',
            ',invalid@example.com,081234500003,Form Import,promo,new,google,Nama Kosong',
        ]);
        $csvUpload = UploadedFile::fake()->createWithContent('leads-import.csv', $csvLines);

        $leadImportRes = $this->actingAs($admin)
            ->postJson($this->adminUrl('data-tools/leads/import'), [
                'import_file' => $csvUpload,
            ]);

        $leadImportRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('imported', 2)
            ->assertJsonPath('skipped', 1);

        $this->assertDatabaseHas('leads', ['email' => 'zaidan@example.com', 'utm_source' => 'instagram']);
        $this->assertDatabaseHas('leads', ['email' => 'nabila@example.com', 'status' => 'qualified']);

        // 2. Import XLSX into Coupons
        $tempCouponXlsx = storage_path('app/test-coupons-import.xlsx');
        $writer = new XlsxWriter();
        $writer->openToFile($tempCouponXlsx);
        $writer->addRow(Row::fromValues(['Kode Kupon', 'Tipe Diskon', 'Nilai Diskon', 'Batas Kuota', 'Terpakai', 'Khusus Alumni', 'Aktif']));
        $writer->addRow(Row::fromValues(['XLSXHEMAT25', 'percent', 25, 50, 0, 'Tidak', 'Ya']));
        $writer->close();

        $couponUpload = new UploadedFile(
            $tempCouponXlsx,
            'coupons.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $couponImportRes = $this->actingAs($admin)
            ->postJson($this->adminUrl('data-tools/coupons/import'), [
                'import_file' => $couponUpload,
            ]);

        $couponImportRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('imported', 1);

        $this->assertTrue(Coupon::where('code', 'XLSXHEMAT25')->where('discount_value', 25)->exists());
        @unlink($tempCouponXlsx);

        // 3. Import XLSX into Products
        $tempProdXlsx = storage_path('app/test-products-import.xlsx');
        $pWriter = new XlsxWriter();
        $pWriter->openToFile($tempProdXlsx);
        $pWriter->addRow(Row::fromValues(['Nama Produk', 'Slug', 'Induk Produk', 'Harga', 'Stok', 'Aktif', 'Status Approval']));
        $pWriter->addRow(Row::fromValues(['E-Book Import XLSX Sukses', 'ebook-import-xlsx-sukses', 'digital_product', 129000, '', 'Ya', 'approved']));
        $pWriter->close();

        $prodUpload = new UploadedFile(
            $tempProdXlsx,
            'products.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin)
            ->postJson($this->adminUrl('data-tools/products/import'), [
                'import_file' => $prodUpload,
            ])
            ->assertOk()
            ->assertJsonPath('imported', 1);

        $this->assertTrue(Product::where('slug', 'ebook-import-xlsx-sukses')->where('price', 129000)->exists());
        @unlink($tempProdXlsx);
    }

    public function test_guest_and_non_admin_users_cannot_access_export_template_or_import_endpoints(): void
    {
        $this->seedRoles();

        $miqans = User::factory()->create(['email' => 'miqans-block@miqa.web.id']);
        $miqans->assignRole('miqans');

        $creator = User::factory()->create(['email' => 'creator-block@miqa.web.id']);
        $creator->assignRole('creator');

        // Guest -> 401 on JSON or 302 redirect
        $this->getJson($this->adminUrl('data-tools/leads/export/csv'))->assertUnauthorized();
        $this->postJson($this->adminUrl('data-tools/leads/import'))->assertUnauthorized();

        // Pure MIQANS & Creator -> 403 Forbidden
        foreach ([$miqans, $creator] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get($this->adminUrl('data-tools/leads/export/csv'))->assertForbidden();
            $this->actingAs($nonAdmin)->get($this->adminUrl('data-tools/leads/template/xlsx'))->assertForbidden();
            $this->actingAs($nonAdmin)->postJson($this->adminUrl('data-tools/leads/import'), [
                'import_file' => UploadedFile::fake()->createWithContent('x.csv', "Nama\nTes"),
            ])->assertForbidden();
        }
    }
}
