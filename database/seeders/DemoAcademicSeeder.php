<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\StudentGrade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAcademicSeeder extends Seeder
{
    /**
     * Seed demo academic accounts (Mentor, Ketua Protokoler, Protokoler), active Batch 9 enrollment,
     * learning session with open token MIQA01, 2 learning materials, and 1 graded exam with mentor feedback.
     */
    public function run(): void
    {
        // 1. Buat akun demo Mentor, Ketua Protokoler, dan Protokoler
        $mentor = User::firstOrCreate(
            ['email' => 'mentor@miqa.web.id'],
            [
                'name' => 'Ustadz Mentor MIQA',
                'password' => Hash::make('password'),
            ]
        );
        $mentor->syncRoles(['mentor']);

        $ketuaProtokoler = User::firstOrCreate(
            ['email' => 'ketua.protokoler@miqa.web.id'],
            [
                'name' => 'Ketua Protokoler (Wali Kelas)',
                'password' => Hash::make('password'),
            ]
        );
        $ketuaProtokoler->syncRoles(['ketua_protokoler']);

        $protokoler = User::firstOrCreate(
            ['email' => 'protokoler@miqa.web.id'],
            [
                'name' => 'Staff Protokoler MIQA',
                'password' => Hash::make('password'),
            ]
        );
        $protokoler->syncRoles(['protokoler']);

        $student = User::where('email', 'miqans@miqa.web.id')->first();
        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->first();
        $batch9 = Batch::where('code', 'MIQA-B9')->first();

        if (! $student || ! $batchProduct || ! $batch9) {
            return;
        }

        // Hubungkan Wali Kelas, Mentor, dan Protokoler ke Batch 9
        $batch9->update([
            'ketua_protokoler_id' => $ketuaProtokoler->id,
        ]);
        $batch9->mentors()->syncWithoutDetaching([$mentor->id]);
        $batch9->protokolers()->syncWithoutDetaching([$protokoler->id]);

        // 2. Pastikan akun miqans@miqa.web.id memiliki Enrollment aktif di Batch 9
        $enrollment = Enrollment::firstOrCreate(
            [
                'user_id' => $student->id,
                'product_id' => $batchProduct->id,
                'batch_id' => $batch9->id,
            ],
            [
                'status' => 'active',
                'enrolled_at' => now()->subDays(15),
            ]
        );

        // 3. Buat 1 contoh LearningSession dengan absensi terbuka (token: MIQA01)
        $session = LearningSession::firstOrCreate(
            [
                'batch_id' => $batch9->id,
                'title' => 'Pertemuan 1: Fondasi Retorika & Adab Dakwah Qur\'ani',
            ],
            [
                'product_id' => $batchProduct->id,
                'mentor_id' => $mentor->id,
                'description' => '<p>Pada sesi perdana ini kita membahas fondasi komunikasi Qur\'ani: <em>Qaulan Sadida</em>, <em>Qaulan Baligha</em>, dan struktur pembukaan pidato/dakwah yang menggugah hati audiens.</p>',
                'scheduled_at' => now()->addHours(2),
                'attendance_token' => 'MIQA01',
                'is_attendance_open' => true,
            ]
        );

        // 4. Buat 2 contoh LearningMaterial (Link Video & Teks)
        LearningMaterial::firstOrCreate(
            [
                'learning_session_id' => $session->id,
                'title' => 'Rekaman Video Pertemuan 1 — Retorika Dakwah Qur\'ani',
            ],
            [
                'uploaded_by' => $mentor->id,
                'type' => 'video',
                'content_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'body' => '<p>Silakan simak rekaman video sesi perdana dan catat 3 poin utama struktur retorika.</p>',
            ]
        );

        LearningMaterial::firstOrCreate(
            [
                'learning_session_id' => $session->id,
                'title' => 'Ringkasan Materi & Catatan Adab Public Speaking',
            ],
            [
                'uploaded_by' => $mentor->id,
                'type' => 'text',
                'content_url' => null,
                'body' => '<p><strong>3 Pilar Retorika MIQA:</strong> (1) Luruskan niat karena Allah SWT, (2) Kuasai struktur pembuka-isi-penutup, dan (3) Jaga intonasi serta kontak mata yang santun.</p>',
            ]
        );

        // 5. Buat 1 contoh Exam beserta Nilai & Feedback Mentor untuk miqans@miqa.web.id
        $exam = Exam::firstOrCreate(
            [
                'batch_id' => $batch9->id,
                'title' => 'Evaluasi Praktik Monolog Dakwah 5 Menit',
            ],
            [
                'product_id' => $batchProduct->id,
                'created_by' => $mentor->id,
                'description' => '<p>Praktik penyampaian pesan dakwah tematik berdurasi 5 menit dengan penilaian struktur, artikulasi, dan ketepatan dalil.</p>',
                'max_score' => 100,
                'due_at' => now()->addDays(7),
            ]
        );

        StudentGrade::firstOrCreate(
            [
                'exam_id' => $exam->id,
                'enrollment_id' => $enrollment->id,
                'user_id' => $student->id,
            ],
            [
                'graded_by' => $mentor->id,
                'score' => 92.50,
                'feedback' => 'MasyaAllah, artikulasi sangat jelas, pembukaan menyentuh audiens, dan pengutipan ayat Al-Qur\'an sudah tepat.',
                'graded_at' => now()->subHour(),
            ]
        );
    }
}
