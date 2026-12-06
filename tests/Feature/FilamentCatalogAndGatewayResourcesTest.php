<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Batch;
use App\Models\Coupon;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentCatalogAndGatewayResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_demo_catalog_seeder_populates_products_variants_batch_and_coupon(): void
    {
        $this->assertDatabaseHas('products', [
            'slug' => 'miqa-intensive-batch-9',
            'type' => 'batch_class',
            'has_monthly_billing' => true,
        ]);

        $this->assertDatabaseHas('products', [
            'slug' => 'short-class-public-speaking-qurani',
            'type' => 'short_class',
        ]);

        $merch = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->firstOrFail();
        $this->assertSame('merchandise', $merch->type);
        $this->assertCount(2, $merch->variants);

        $this->assertDatabaseHas('batches', [
            'code' => 'MIQA-B9',
            'name' => 'Batch 9',
        ]);

        $this->assertDatabaseHas('coupons', [
            'code' => 'MIQANS10',
            'discount_type' => 'percent',
        ]);
    }

    public function test_super_admin_and_admin_internal_can_access_all_new_filament_resources(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $adminInternal = User::factory()->create(['email' => 'internal@miqa.web.id']);
        $adminInternal->assignRole('admin_internal');

        $product = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();
        $gateway = PaymentGateway::where('code', 'midtrans')->firstOrFail();
        $coupon = Coupon::where('code', 'MIQANS10')->firstOrFail();

        $urls = [
            $this->adminUrl('products'),
            $this->adminUrl('products/create'),
            $this->adminUrl("products/{$product->id}/edit"),
            $this->adminUrl('batches'),
            $this->adminUrl('batches/create'),
            $this->adminUrl("batches/{$batch->id}/edit"),
            $this->adminUrl('payment-gateways'),
            $this->adminUrl('payment-gateways/create'),
            $this->adminUrl("payment-gateways/{$gateway->id}/edit"),
            $this->adminUrl('coupons'),
            $this->adminUrl('coupons/create'),
            $this->adminUrl("coupons/{$coupon->id}/edit"),
        ];

        foreach ([$superAdmin, $adminInternal] as $user) {
            $this->flushSession();

            foreach ($urls as $url) {
                $this->actingAs($user)
                    ->get($url)
                    ->assertStatus(200);
            }
        }
    }

    public function test_variants_relation_manager_only_shows_for_merchandise_products(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $this->actingAs($superAdmin);

        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $shortProduct = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();
        $merchProduct = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->firstOrFail();

        $this->assertFalse(VariantsRelationManager::canViewForRecord($batchProduct, EditProduct::class));
        $this->assertFalse(VariantsRelationManager::canViewForRecord($shortProduct, EditProduct::class));
        $this->assertTrue(VariantsRelationManager::canViewForRecord($merchProduct, EditProduct::class));
    }

    public function test_role_specific_permissions_for_finance_marketing_and_ketua_protokoler(): void
    {
        $finance = User::firstOrCreate(
            ['email' => 'finance@miqa.web.id'],
            ['name' => 'Staff Finance', 'password' => bcrypt('password')]
        );
        $finance->assignRole('finance');

        $marketing = User::firstOrCreate(
            ['email' => 'marketing@miqa.web.id'],
            ['name' => 'Staff Marketing', 'password' => bcrypt('password')]
        );
        $marketing->assignRole('marketing');

        $ketuaProtokoler = User::firstOrCreate(
            ['email' => 'ketua.protokoler@miqa.web.id'],
            ['name' => 'Ketua Protokoler', 'password' => bcrypt('password')]
        );
        $ketuaProtokoler->assignRole('ketua_protokoler');

        // Finance can access PaymentGateways, denied on Coupons
        $this->flushSession();
        $this->actingAs($finance)->get($this->adminUrl('payment-gateways'))->assertStatus(200);
        $this->actingAs($finance)->get($this->adminUrl('coupons'))->assertStatus(403);

        // Marketing can access Coupons, denied on PaymentGateways
        $this->flushSession();
        $this->actingAs($marketing)->get($this->adminUrl('coupons'))->assertStatus(200);
        $this->actingAs($marketing)->get($this->adminUrl('payment-gateways'))->assertStatus(403);

        // Ketua Protokoler can access Batches, denied on PaymentGateways
        $this->flushSession();
        $this->actingAs($ketuaProtokoler)->get($this->adminUrl('batches'))->assertStatus(200);
        $this->actingAs($ketuaProtokoler)->get($this->adminUrl('payment-gateways'))->assertStatus(403);
    }
}
