<?php

namespace Tests\Feature;

use App\Models\AdminPageActivityLog;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Support\AdminDateFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'creator', 'guard_name' => 'web']);
    }

    public function test_customer_master_data_list_and_detail_pages_work_with_all_new_features(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Master', 'email' => 'admin-cmd@miqa.web.id']);
        $admin->assignRole('super_admin');

        // Customer without any role (e.g. direct registrant/buyer) MUST appear in Customer Master Data
        $plainCustomer = User::factory()->create([
            'name' => 'Customer Umum Tanpa Role',
            'email' => 'umum@miqa.web.id',
            'phone' => '081299988877',
        ]);

        // Repeat customer with 2 products + duplicate enrollment/order for same product + 2x QRIS payments
        $repeatCustomer = User::factory()->create([
            'name' => 'Siti Customer Repeat',
            'email' => 'siti-repeat@miqa.web.id',
            'phone' => '081233344455',
            'nim' => 'MIQA-2026-8801',
        ]);
        $repeatCustomer->assignRole('miqans');

        $prod1 = Product::create([
            'name' => 'Kelas Full Stack Pro',
            'slug' => 'kelas-full-stack-pro-cmd',
            'type' => 'batch_class',
            'price' => 1000000,
            'is_active' => true,
        ]);
        $prod2 = Product::create([
            'name' => 'E-Book Panduan Tajwid',
            'slug' => 'ebook-panduan-tajwid-cmd',
            'type' => 'digital_product',
            'price' => 200000,
            'is_active' => true,
        ]);

        $batch = Batch::create([
            'product_id' => $prod1->id,
            'name' => 'Batch 9',
            'code' => 'B9-CMD',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'status' => 'ongoing',
        ]);

        Enrollment::create([
            'user_id' => $repeatCustomer->id,
            'product_id' => $prod1->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $gateway = PaymentGateway::create([
            'name' => 'Manual MIQA',
            'code' => 'manual_cmd',
            'driver_class' => \App\Services\Payments\Drivers\ManualTransferDriver::class,
            'is_active' => true,
        ]);

        $qrisChannel = PaymentChannel::create([
            'payment_gateway_id' => $gateway->id,
            'name' => 'QRIS Statis MIQA',
            'code' => 'qris_cmd',
            'is_manual' => true,
            'is_active' => true,
        ]);

        foreach ([[$prod1, 1000000, 'ORD-CMD-001'], [$prod2, 200000, 'ORD-CMD-002']] as [$prod, $amt, $ordNum]) {
            $order = Order::create([
                'order_number' => $ordNum,
                'user_id' => $repeatCustomer->id,
                'subtotal' => $amt,
                'discount_amount' => 0,
                'shipping_cost' => 0,
                'grand_total' => $amt,
                'payment_status' => 'paid',
                'fulfillment_status' => 'not_required',
                'shipping_address' => 'Jl. Braga No. 10, Bandung',
                'paid_at' => now(),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $prod->id,
                'quantity' => 1,
                'unit_price' => $amt,
                'subtotal' => $amt,
            ]);

            PaymentTransaction::create([
                'reference_code' => 'TRX-' . $ordNum,
                'payable_type' => Order::class,
                'payable_id' => $order->id,
                'payment_gateway_id' => $gateway->id,
                'payment_channel_id' => $qrisChannel->id,
                'amount' => $amt,
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        $adminPath = config('app.admin_panel_path', 'miqa-console-9x72');

        // 1. List page renders Customer Master Data with Excel Column Header AutoFilters (NO Filters box above table)
        $this->actingAs($admin)
            ->get('/' . $adminPath . '/miqans-crms')
            ->assertOk()
            ->assertSee('Customer Master Data')
            ->assertSee('Customer Umum Tanpa Role')
            ->assertSee('Siti Customer Repeat')
            ->assertSee('+1 lainnya')
            ->assertSee('Log Aktivitas')
            ->assertSee('excel-filter-name', false)
            ->assertSee('excel-filter-phone', false)
            ->assertSee('excel-filter-email', false)
            ->assertSee('excel-filter-orders_count', false)
            ->assertSee('excel-filter-programs_summary', false)
            ->assertSee('excel-filter-ltv_total', false)
            ->assertSee('excel-filter-created_at', false)
            ->assertDontSee('class="fi-ta-filters-above-content-ctn', false)
            ->assertDontSee('Apply filters')
            ->assertDontSee('Status SPP')
            ->assertDontSee('Punya Tunggakan SPP')
            ->assertDontSee('Terbitkan &amp; Tagih SPP Massal', false)
            ->assertDontSee('Kirim Pengingat Massal (SPP Belum Lunas)');

        // 1b. Livewire Excel Multi-Select Column AutoFilter & Sort works instantaneously
        $lw = \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\MiqansCrm\Pages\ListMiqansCrms::class)
            ->call('setExcelFilter', 'orders_count', ['selected' => ['2'], 'search' => ''])
            ->assertSee('reset-excel-filters-btn', false);

        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $lw->html(), $tbodyMatch);
        $tbody = $tbodyMatch[1] ?? '';
        $this->assertStringContainsString('Siti Customer Repeat', $tbody);
        $this->assertStringNotContainsString('Customer Umum Tanpa Role', $tbody);

        // Multi-select OR: selecting both 0 and 2 orders shows BOTH customers
        $lw->call('setExcelFilter', 'orders_count', ['selected' => ['0', '2'], 'search' => '']);
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $lw->html(), $tbodyMultiMatch);
        $tbodyMulti = $tbodyMultiMatch[1] ?? '';
        $this->assertStringContainsString('Customer Umum Tanpa Role', $tbodyMulti);
        $this->assertStringContainsString('Siti Customer Repeat', $tbodyMulti);

        $lw->call('setExcelSort', 'ltv_total', 'desc')
            ->call('resetExcelFilters');

        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $lw->html(), $tbodyAfterReset);
        $tbodyReset = $tbodyAfterReset[1] ?? '';
        $this->assertStringContainsString('Customer Umum Tanpa Role', $tbodyReset);
        $this->assertStringContainsString('Siti Customer Repeat', $tbodyReset);

        // 2. Detail page renders Favorite Payment Method, Full Profile, AOV, no SPP sections, and logs view_detail activity
        $this->actingAs($admin)
            ->get('/' . $adminPath . '/miqans-crms/' . $repeatCustomer->id)
            ->assertOk()
            ->assertSee('Detail Customer')
            ->assertSee('Profil Lengkap Customer')
            ->assertSee('QRIS Statis MIQA (2x)')
            ->assertSee('Rp 600.000') // AOV = (1.000.000 + 200.000) / 2
            ->assertSee('Chat WhatsApp')
            ->assertDontSee('Tunggakan SPP')
            ->assertDontSee('Daftar Tagihan SPP Bulanan');

        $this->assertTrue(
            AdminPageActivityLog::where('page_key', 'miqans-crms')
                ->where('action', 'view_detail')
                ->where('user_id', $admin->id)
                ->exists()
        );

        // 3. Export endpoint logs export activity for miqans-crms
        $this->actingAs($admin)
            ->get(route('admin.data-tools.export', ['pageKey' => 'miqans-crms', 'format' => 'csv']))
            ->assertOk();

        $this->assertTrue(
            AdminPageActivityLog::where('page_key', 'miqans-crms')
                ->where('action', 'export')
                ->where('user_id', $admin->id)
                ->exists()
        );
    }

    public function test_date_picker_persists_during_livewire_ajax_filter_updates(): void
    {
        $adminPath = trim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/');

        // Simulate Livewire AJAX POST /livewire/update with Referer pointing to Customer Master Data
        $livewireRequest = Request::create('/livewire-12704352/update', 'POST', [], [], [], [
            'HTTP_X_LIVEWIRE' => '1',
            'HTTP_REFERER' => 'http://127.0.0.1:8002/' . $adminPath . '/miqans-crms',
        ]);

        $this->app->instance('request', $livewireRequest);

        $this->assertSame('miqans-crms', AdminDateFilter::resolvePageKey());
        $this->assertTrue(AdminDateFilter::shouldRenderHeaderPicker());
    }
}
