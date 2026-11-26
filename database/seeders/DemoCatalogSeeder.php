<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    /**
     * Seed realistic MIQA hybrid catalog data (Batch Class, Short Class, Merchandise + Variants, Batch 9, Coupon).
     */
    public function run(): void
    {
        // 1. Kelas Batch dengan Opsi Tagihan Bulanan (SPP)
        $batchProduct = Product::firstOrCreate(
            ['slug' => 'miqa-intensive-batch-9'],
            [
                'name' => 'MIQA Intensive Batch 9',
                'type' => 'batch_class',
                'description' => '<p>Program intensif unggulan Muslim Qur\'anic Academy Aqsyanna (MIQA) selama 4 bulan mencakup pembinaan kepemimpinan, retorika dakwah, dan karakter Qur\'ani.</p>',
                'price' => 350000,
                'has_monthly_billing' => true,
                'monthly_fee' => 250000,
                'billing_months' => 4,
                'is_active' => true,
            ]
        );

        $superAdmin = User::where('email', 'admin@miqa.web.id')->first();

        Batch::firstOrCreate(
            ['code' => 'MIQA-B9'],
            [
                'product_id' => $batchProduct->id,
                'name' => 'Batch 9',
                'ketua_protokoler_id' => $superAdmin?->id,
                'quota' => 120,
                'start_date' => now()->addWeeks(2)->toDateString(),
                'end_date' => now()->addWeeks(2)->addMonths(4)->toDateString(),
                'status' => 'open',
            ]
        );

        // 2. Short Class (Sekali Bayar)
        Product::firstOrCreate(
            ['slug' => 'short-class-public-speaking-qurani'],
            [
                'name' => 'Short Class Public Speaking Qur\'ani',
                'type' => 'short_class',
                'description' => '<p>Kelas singkat praktis teknik komunikasi dan public speaking berbasis nilai-nilai Al-Qur\'an bersama mentor MIQA.</p>',
                'price' => 149000,
                'has_monthly_billing' => false,
                'monthly_fee' => null,
                'billing_months' => null,
                'is_active' => true,
            ]
        );

        // 3. Merchandise beserta 2 Varian Ukuran (M & L)
        $merchProduct = Product::firstOrCreate(
            ['slug' => 'kaos-eksklusif-miqans-navy-gold'],
            [
                'name' => 'Kaos Eksklusif MIQANS Navy Gold',
                'type' => 'merchandise',
                'description' => '<p>Kaos official komunitas MIQANS bahan Cotton Combed 24s Premium warna Deep Royal Navy dengan sablon plastisol Metallic Gold.</p>',
                'price' => 165000,
                'has_monthly_billing' => false,
                'monthly_fee' => null,
                'billing_months' => null,
                'is_active' => true,
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'MIQA-TSHIRT-NVY-M'],
            [
                'product_id' => $merchProduct->id,
                'name' => 'Size M / Navy Gold',
                'price_adjustment' => 0,
                'stock' => 30,
                'weight_grams' => 250,
                'is_active' => true,
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'MIQA-TSHIRT-NVY-L'],
            [
                'product_id' => $merchProduct->id,
                'name' => 'Size L / Navy Gold',
                'price_adjustment' => 0,
                'stock' => 45,
                'weight_grams' => 270,
                'is_active' => true,
            ]
        );

        // 4. Contoh Kupon Promo (MIQANS10)
        Coupon::firstOrCreate(
            ['code' => 'MIQANS10'],
            [
                'discount_type' => 'percent',
                'discount_value' => 10,
                'max_uses' => 100,
                'used_count' => 0,
                'valid_from' => now()->subDay(),
                'valid_until' => now()->addMonths(3),
                'is_active' => true,
            ]
        );
    }
}
