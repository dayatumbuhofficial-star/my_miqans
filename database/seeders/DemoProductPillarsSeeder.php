<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoProductPillarsSeeder extends Seeder
{
    /**
     * Seed 4 product pillars sub-categories, flexible Short Class installment options, and sample Digital Product.
     */
    public function run(): void
    {
        $categories = [
            [
                'parent_type' => 'batch_class',
                'name' => 'Full Stack 6 Bulan',
                'slug' => 'full-stack-6-bulan',
                'description' => 'Program pembinaan intensif komprehensif lintas bulan dengan jadwal batch & SPP bulanan.',
                'sort_order' => 1,
            ],
            [
                'parent_type' => 'short_class',
                'name' => 'Short Class Intensif',
                'slug' => 'short-class-intensif',
                'description' => 'Kelas tematik praktis berdurasi fleksibel (1-3 bulan) dengan opsi lunas atau cicilan.',
                'sort_order' => 2,
            ],
            [
                'parent_type' => 'digital_product',
                'name' => 'E-Book',
                'slug' => 'e-book',
                'description' => 'Buku digital (PDF) panduan praktis MIQA dengan akses unduh instan setelah lunas.',
                'sort_order' => 3,
            ],
            [
                'parent_type' => 'digital_product',
                'name' => 'E-Learning Mandiri',
                'slug' => 'e-learning-mandiri',
                'description' => 'Modul video & materi pembelajaran mandiri yang dapat diakses kapan saja.',
                'sort_order' => 4,
            ],
            [
                'parent_type' => 'merchandise',
                'name' => 'Apparel',
                'slug' => 'apparel',
                'description' => 'Kaos, jaket, dan pakaian resmi komunitas MIQANS.',
                'sort_order' => 5,
            ],
            [
                'parent_type' => 'merchandise',
                'name' => 'Merchandise',
                'slug' => 'merchandise',
                'description' => 'Buku cetak, tumbler, totebag, dan official merchandise MIQA.',
                'sort_order' => 6,
            ],
        ];

        $seededCategories = [];
        foreach ($categories as $catData) {
            $seededCategories[$catData['slug']] = ProductCategory::updateOrCreate(
                ['slug' => $catData['slug']],
                array_merge($catData, ['is_active' => true])
            );
        }

        // Attach categories & flexible attributes to existing demo products
        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->first();
        if ($batchProduct) {
            $batchProduct->update([
                'product_category_id' => $seededCategories['full-stack-6-bulan']->id,
                'duration_months' => 4,
                'allow_full_payment' => true,
                'allow_installment' => true,
                'has_monthly_billing' => true,
            ]);
        }

        $shortClass = Product::where('slug', 'short-class-public-speaking-qurani')->first();
        if ($shortClass) {
            $shortClass->update([
                'product_category_id' => $seededCategories['short-class-intensif']->id,
                'duration_months' => 2,
                'allow_full_payment' => true,
                'allow_installment' => true,
                'has_monthly_billing' => true,
                'monthly_fee' => 80000,
                'billing_months' => 2,
            ]);
        }

        $merchProduct = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->first();
        if ($merchProduct) {
            $merchProduct->update([
                'product_category_id' => $seededCategories['apparel']->id,
            ]);
        }

        // Ensure safe placeholder PDF exists on public disk for sample Digital Product
        $samplePdfPath = 'products/digital/ebook-panduan-public-speaking-qurani.pdf';
        if (! Storage::disk('public')->exists($samplePdfPath)) {
            $minimalPdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>endobj\nxref\n0 4\n0000000000 65535 f \n0000000010 00000 n \n0000000060 00000 n \n0000000117 00000 n \ntrailer<< /Size 4 /Root 1 0 R >>\nstartxref\n189\n%%EOF";
            Storage::disk('public')->put($samplePdfPath, $minimalPdf);
        }

        // Seed 1 sample Digital Product
        Product::updateOrCreate(
            ['slug' => 'e-book-panduan-public-speaking-qurani'],
            [
                'name' => 'E-Book Panduan Public Speaking Qur\'ani',
                'type' => 'digital_product',
                'product_category_id' => $seededCategories['e-book']->id,
                'description' => '<p>Panduan komprehensif berbentuk E-Book (PDF) teknik retorika dakwah, penyusunan materi, dan manajemen panggung berbasis nilai Al-Qur\'an. Akses instan langsung di Panel MIQANS begitu pembayaran lunas.</p>',
                'price' => 75000,
                'has_monthly_billing' => false,
                'monthly_fee' => null,
                'billing_months' => null,
                'duration_months' => null,
                'allow_full_payment' => true,
                'allow_installment' => false,
                'digital_file_path' => $samplePdfPath,
                'digital_access_url' => 'https://miqa.web.id/elearning/public-speaking-qurani',
                'is_active' => true,
                'is_alumni_only' => false,
            ]
        );
    }
}
