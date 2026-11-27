<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\ContentPlan;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StaffProfile;
use App\Models\StockMovement;
use App\Models\StudentGrade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAcademicSeeder extends Seeder
{
    /**
     * Seed demo academic & operational accounts, active Batch 9 enrollment,
     * learning session, materials, graded exam, staff profiles, stock movement, and content plan.
     */
    public function run(): void
    {
        // 1. Buat akun demo tiap peran internal
        $mentor = User::firstOrCreate(
            ['email' => 'mentor@miqa.web.id'],
            ['name' => 'Ustadz Mentor MIQA', 'password' => Hash::make('password')]
        );
        $mentor->syncRoles(['mentor']);

        $ketuaProtokoler = User::firstOrCreate(
            ['email' => 'ketua.protokoler@miqa.web.id'],
            ['name' => 'Ketua Protokoler (Wali Kelas)', 'password' => Hash::make('password')]
        );
        $ketuaProtokoler->syncRoles(['ketua_protokoler']);

        $protokoler = User::firstOrCreate(
            ['email' => 'protokoler@miqa.web.id'],
            ['name' => 'Staff Protokoler MIQA', 'password' => Hash::make('password')]
        );
        $protokoler->syncRoles(['protokoler']);

        $finance = User::firstOrCreate(
            ['email' => 'finance@miqa.web.id'],
            ['name' => 'Staff Finance MIQA', 'password' => Hash::make('password')]
        );
        $finance->syncRoles(['finance']);

        $ga = User::firstOrCreate(
            ['email' => 'ga@miqa.web.id'],
            ['name' => 'Staff General Affair (GA)', 'password' => Hash::make('password')]
        );
        $ga->syncRoles(['general_affair']);

        $hrd = User::firstOrCreate(
            ['email' => 'hrd@miqa.web.id'],
            ['name' => 'Staff HRD MIQA', 'password' => Hash::make('password')]
        );
        $hrd->syncRoles(['hrd']);

        $marketing = User::firstOrCreate(
            ['email' => 'marketing@miqa.web.id'],
            ['name' => 'Staff Marketing MIQA', 'password' => Hash::make('password')]
        );
        $marketing->syncRoles(['marketing']);

        // 2. Seed Staff Profiles (HRD)
        $staffData = [
            [$mentor, 'program', 'Lead Mentor Public Speaking & Dakwah', '081210001001'],
            [$ketuaProtokoler, 'program', 'Ketua Protokoler Batch 9', '081210001002'],
            [$finance, 'operasional', 'Finance & Billing Officer', '081210001003'],
            [$ga, 'operasional', 'General Affair & Merchandise Logistics', '081210001004'],
            [$hrd, 'operasional', 'Human Resource Development', '081210001005'],
            [$marketing, 'marketing', 'Digital Marketing & Content Specialist', '081210001006'],
        ];

        foreach ($staffData as [$staffUser, $division, $jobTitle, $phone]) {
            StaffProfile::firstOrCreate(
                ['user_id' => $staffUser->id],
                [
                    'division' => $division,
                    'job_title' => $jobTitle,
                    'phone' => $phone,
                    'joined_at' => today()->subMonths(6)->toDateString(),
                    'is_active' => true,
                ]
            );
        }

        // 3. Seed Sample Stock Movement (GA)
        $variantM = ProductVariant::where('sku', 'MIQA-TSHIRT-NVY-M')->first();
        if ($variantM) {
            StockMovement::firstOrCreate(
                [
                    'product_variant_id' => $variantM->id,
                    'notes' => 'Stok Awal Konveksi Kaos MIQANS Size M',
                ],
                [
                    'type' => 'in',
                    'quantity' => 30,
                    'created_by' => $ga->id,
                ]
            );
        }

        // 4. Seed Sample Content Plan (Marketing)
        ContentPlan::firstOrCreate(
            ['title' => 'Reels Grand Launching MIQA Intensive Batch 9'],
            [
                'platform' => 'instagram',
                'pic_id' => $marketing->id,
                'brief' => 'Highlight kurikulum 4 bulan, fasilitas mentor, dan kode promo MIQANS10.',
                'asset_url' => 'https://miqa.web.id',
                'scheduled_date' => today()->addDays(2)->toDateString(),
                'status' => 'approved',
            ]
        );

        $student = User::where('email', 'miqans@miqa.web.id')->first();
        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->first();
        $batch9 = Batch::where('code', 'MIQA-B9')->first();

        if (! $student || ! $batchProduct || ! $batch9) {
            return;
        }

        $batch9->update([
            'ketua_protokoler_id' => $ketuaProtokoler->id,
        ]);
        $batch9->mentors()->syncWithoutDetaching([$mentor->id]);
        $batch9->protokolers()->syncWithoutDetaching([$protokoler->id]);

        // 5. Pastikan akun miqans@miqa.web.id memiliki Enrollment aktif di Batch 9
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

        // 6. Buat 1 contoh LearningSession dengan absensi terbuka (token: MIQA01)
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

        // 7. Buat 2 contoh LearningMaterial (Link Video & Teks)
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

        // 8. Buat 1 contoh Exam beserta Nilai & Feedback Mentor untuk miqans@miqa.web.id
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
