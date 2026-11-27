<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageWidget;
use Illuminate\Database\Seeder;

class DemoCmsPageSeeder extends Seeder
{
    /**
     * Run the database seeds for default MIQA Homepage and landing pages.
     */
    public function run(): void
    {
        // 1. Create or update Default Homepage
        $homepage = Page::updateOrCreate(
            ['slug' => 'beranda'],
            [
                'title' => 'Beranda My MIQANS',
                'is_homepage' => true,
                'meta_title' => 'Muslim Qur\'anic Academy Aqsyanna — Official Portal & Catalog',
                'meta_description' => 'Platform resmi pembinaan retorika dakwah, kelas batch Al-Qur\'an intensif, short class tematik, dan official merchandise MIQA.',
                'is_published' => true,
            ]
        );

        // Clear existing sections to avoid duplicates on re-seed
        $homepage->sections()->delete();

        // Section 1: Hero Banner (Navy Background)
        $section1 = PageSection::create([
            'page_id' => $homepage->id,
            'name' => 'Hero Utama MIQANS',
            'background_style' => 'navy',
            'padding_size' => 'spacious',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section1->id,
            'type' => 'hero_banner',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'badge' => 'Pendaftaran Batch 9 Resmi Dibuka',
                'title' => "Membangun Generasi Dai & Pemimpin Qur'ani Berintegritas",
                'subtitle' => "Bergabunglah bersama ribuan pembelajar Al-Qur'an di ekosistem terpadu MIQA. Dapatkan pembinaan intensif, bimbingan mentor berpengalaman, dan sistem manajemen belajar modern.",
                'cta_primary_text' => 'Daftar Kelas Batch 9',
                'cta_primary_url' => '/?type=batch_class',
                'cta_secondary_text' => 'Jelajahi Semua Program',
                'cta_secondary_url' => '/?type=all',
                'image' => null,
            ],
        ]);

        // Section 2: Statistik Komunitas (White Background)
        $section2 = PageSection::create([
            'page_id' => $homepage->id,
            'name' => 'Statistik Komunitas & Alumni',
            'background_style' => 'white',
            'padding_size' => 'compact',
            'sort_order' => 2,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section2->id,
            'type' => 'stats_grid',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'stats' => [
                    ['number' => '300+', 'label' => 'Alumni Pembina Qur\'an'],
                    ['number' => 'Batch 9', 'label' => 'Pendaftaran Dibuka'],
                    ['number' => '100%', 'label' => 'Kurikulum Terstandar'],
                    ['number' => '24/7', 'label' => 'Portal Belajar MIQANS'],
                ],
            ],
        ]);

        // Section 3: Katalog Program & Merchandise (Soft Gray Background)
        $section3 = PageSection::create([
            'page_id' => $homepage->id,
            'name' => 'Katalog Program Unggulan',
            'background_style' => 'soft_gray',
            'padding_size' => 'normal',
            'sort_order' => 3,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section3->id,
            'type' => 'product_catalog',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'title' => 'Program Akademik & Official Merchandise',
                'subtitle' => 'Pilih kelas batch intensif, short class tematik, atau merchandise eksklusif MIQA.',
                'filter_type' => 'all',
                'limit' => 8,
            ],
        ]);

        // Section 4: CTA Gabung MIQANS (Navy Background)
        $section4 = PageSection::create([
            'page_id' => $homepage->id,
            'name' => 'Ajakan Bergabung MIQANS',
            'background_style' => 'navy',
            'padding_size' => 'normal',
            'sort_order' => 4,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section4->id,
            'type' => 'cta_banner',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'title' => 'Mulai Langkah Anda Bersama MIQA Hari Ini',
                'description' => 'Akses materi pembelajaran interaktif, evaluasi berkala mentor, dan jaringan alumni yang tersebar di seluruh Indonesia.',
                'button_text' => 'Masuk / Daftar Portal MIQANS',
                'button_url' => '/miqans/register',
            ],
        ]);
    }
}
