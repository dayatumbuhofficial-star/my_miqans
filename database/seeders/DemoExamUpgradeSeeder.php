<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoExamUpgradeSeeder extends Seeder
{
    /**
     * Seed 1 Multiple-Choice Quiz (with 3 questions) and 1 Online Assignment on Batch 9.
     */
    public function run(): void
    {
        $batch9 = Batch::where('code', 'MIQA-B9')->first();
        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->first();
        $mentor = User::where('email', 'mentor@miqa.web.id')->first();

        if (! $batch9 || ! $batchProduct || ! $mentor) {
            return;
        }

        // 1. Contoh Kuis Pilihan Ganda (Auto-Grading) dengan 3 soal
        $quiz = Exam::firstOrCreate(
            [
                'batch_id' => $batch9->id,
                'title' => 'Kuis Evaluasi Dasar Public Speaking Qur\'ani',
            ],
            [
                'product_id' => $batchProduct->id,
                'created_by' => $mentor->id,
                'type' => 'quiz',
                'description' => '<p>Kerjakan 3 soal pilihan ganda berikut untuk menguji pemahaman Anda tentang prinsip komunikasi Qur\'ani dan struktur pembukaan retorika dakwah.</p>',
                'max_score' => 100,
                'duration_minutes' => 15,
                'passing_score' => 70,
                'due_at' => now()->addDays(10),
                'is_published' => true,
            ]
        );

        $questions = [
            [
                'sort_order' => 1,
                'question_text' => 'Prinsip komunikasi dalam Al-Qur\'an yang bermakna perkataan yang benar, jujur, dan tepat sasaran adalah...',
                'option_a' => 'Qaulan Sadida',
                'option_b' => 'Qaulan Layyina',
                'option_c' => 'Qaulan Maysura',
                'option_d' => 'Qaulan Karima',
                'correct_option' => 'a',
                'points' => 30,
            ],
            [
                'sort_order' => 2,
                'question_text' => 'Urutan struktur dasar retorika dakwah MIQA yang sistematis terdiri dari...',
                'option_a' => 'Penutup — Isi — Pembuka',
                'option_b' => 'Muqaddimah (Pembuka) — Isi / Dalil — Khatimah (Penutup)',
                'option_c' => 'Kesimpulan — Tanya Jawab — Pembuka',
                'option_d' => 'Ice Breaking — Penutup — Salam',
                'correct_option' => 'b',
                'points' => 35,
            ],
            [
                'sort_order' => 3,
                'question_text' => 'Perkataan yang membekas di dalam jiwa dan menyentuh hati audiens disebut dalam istilah Al-Qur\'an sebagai...',
                'option_a' => 'Qaulan Ma\'rufa',
                'option_b' => 'Qaulan Thaqila',
                'option_c' => 'Qaulan Baligha',
                'option_d' => 'Qaulan Azhima',
                'correct_option' => 'c',
                'points' => 35,
            ],
        ];

        foreach ($questions as $qData) {
            ExamQuestion::firstOrCreate(
                [
                    'exam_id' => $quiz->id,
                    'sort_order' => $qData['sort_order'],
                ],
                $qData
            );
        }

        // 2. Contoh Tugas Online (Assignment)
        Exam::firstOrCreate(
            [
                'batch_id' => $batch9->id,
                'title' => 'Tugas Praktik Rekaman Video 2 Menit',
            ],
            [
                'product_id' => $batchProduct->id,
                'created_by' => $mentor->id,
                'type' => 'assignment',
                'description' => '<p>Buatlah rekaman video berdurasi 2 menit yang mempraktikkan pembukaan pidato/dakwah (Muqaddimah) beserta 1 kutipan ayat Al-Qur\'an. Kumpulkan ringkasan naskah, tautan video (Drive/YouTube), atau unggah file PDF naskah Anda.</p>',
                'max_score' => 100,
                'duration_minutes' => null,
                'passing_score' => 75,
                'due_at' => now()->addDays(14),
                'is_published' => true,
            ]
        );
    }
}
