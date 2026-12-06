<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiqansPortalUxRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_miqans_portal_has_beranda_katalog_navigation_back_to_storefront(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $this->actingAs($student)
            ->get('/miqans')
            ->assertStatus(200)
            ->assertSee('Beranda / Katalog')
            ->assertSee('href="' . url('/') . '"', false);
    }

    public function test_miqans_enrollments_index_renders_visual_card_grid_and_category_filter_tabs(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $ebook = Product::create([
            'name' => 'E-Book Strategi Dakwah Digital',
            'slug' => 'e-book-strategi-dakwah-digital',
            'type' => 'digital_product',
            'description' => '<p>Panduan lengkap dakwah di era digital.</p>',
            'price' => 75000,
            'digital_file_path' => 'products/digital/dakwah-digital.pdf',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $ebook->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->get('/miqans/enrollments')
            ->assertStatus(200)
            ->assertSee('Semua (')
            ->assertSee('Intensive / Full Stack (')
            ->assertSee('E-Learning (')
            ->assertSee('E-Book (')
            ->assertSee('Short Class (')
            ->assertSee('E-Book Strategi Dakwah Digital')
            ->assertSee('E-Book • Siap Dibaca &amp; Diunduh', false)
            ->assertSee('Baca &amp; Unduh E-Book', false)
            ->assertDontSee('0% (0/0 Materi)');
    }

    public function test_ebook_enrollment_renders_dedicated_reader_view_without_video_course_empty_states(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $ebook = Product::create([
            'name' => 'E-Book Tadabbur Qurani Praktis',
            'slug' => 'e-book-tadabbur-qurani-praktis',
            'type' => 'digital_product',
            'description' => '<p>Sinopsis lengkap e-book tadabbur harian.</p>',
            'price' => 65000,
            'digital_file_path' => 'products/digital/tadabbur-praktis.pdf',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $ebook->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('E-Book Digital • Akses Selamanya')
            ->assertSee('E-Book Tadabbur Qurani Praktis')
            ->assertSee('Unduh File E-Book / Produk Digital')
            ->assertSee('Baca Langsung (PDF Reader)')
            ->assertDontSee('0% Complete')
            ->assertDontSee('0 Modul Pembelajaran')
            ->assertDontSee('Belum ada modul materi');
    }

    public function test_intensive_batch_enrollment_renders_redesigned_ui_open_attendance_banner_and_calendar_data(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        $enrollment = Enrollment::firstOrCreate(
            [
                'user_id' => $student->id,
                'product_id' => $batchProduct->id,
                'batch_id' => $batch->id,
            ],
            [
                'status' => 'active',
                'enrolled_at' => now(),
            ]
        );

        $sessionDate = now()->addDays(2);
        LearningSession::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'title' => 'Pertemuan 1 — Orientasi & Adab Penuntut Ilmu',
            'meeting_number' => 1,
            'scheduled_at' => $sessionDate,
            'is_attendance_open' => true,
            'attendance_token' => 'MIQA01',
        ]);

        $examDate = now()->addDays(5);
        Exam::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'created_by' => $student->id,
            'title' => 'Ujian Tengah Batch 9',
            'type' => 'offline',
            'max_score' => 100,
            'passing_score' => 70,
            'due_at' => $examDate,
            'is_published' => true,
        ]);

        $this->actingAs($student)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Absensi Sedang Dibuka')
            ->assertSee('Isi Absen Sekarang')
            ->assertSee('Daftar Sesi &amp; Materi', false)
            ->assertSee('Kalender Belajar Interaktif')
            ->assertSee('Ujian &amp; Tugas', false)
            ->assertSee($sessionDate->format('Y-m-d'))
            ->assertSee($examDate->format('Y-m-d'))
            ->assertSee('Pertemuan 1 — Orientasi &amp; Adab Penuntut Ilmu', false)
            ->assertSee('Ujian Tengah Batch 9');
    }
}
