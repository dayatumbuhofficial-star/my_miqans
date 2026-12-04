<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoMentorAndAttendanceQualitySeeder extends Seeder
{
    /**
     * Seed MentorProfile, multi-material Pertemuan 1 (per_material) + Pertemuan 2 (per_meeting), and sample attendances.
     */
    public function run(): void
    {
        $mentor = User::where('email', 'mentor@miqa.web.id')->first();
        $superAdmin = User::where('email', 'admin@miqa.web.id')->first();
        $demoStudent = User::where('email', 'miqans@miqa.web.id')->first();
        $batch9 = Batch::where('code', 'MIQA-B9')->first();

        if ($mentor) {
            MentorProfile::updateOrCreate(
                ['user_id' => $mentor->id],
                [
                    'specialty' => 'Aqidah & Retorika Dakwah Qur\'ani',
                    'bio' => 'Mentor senior pembinaan karakter dan komunikasi dakwah MIQA.',
                    'is_active' => true,
                ]
            );

            if ($batch9) {
                $mentor->mentoredBatches()->syncWithoutDetaching([$batch9->id]);
            }
        }

        if (! $batch9 || ! $mentor || ! $superAdmin) {
            return;
        }

        // Pertemuan 1 (Multi-Materi, mode per_material)
        $meeting1 = LearningSession::firstOrCreate(
            [
                'batch_id' => $batch9->id,
                'title' => 'Pertemuan 1 — Fondasi Aqidah & Public Speaking (Multi-Materi)',
            ],
            [
                'product_id' => $batch9->product_id,
                'mentor_id' => $mentor->id,
                'meeting_number' => 1,
                'month_number' => 1,
                'description' => '<p>Pertemuan pembuka Batch 9 dengan 2 sesi materi terpisah dan absensi per materi.</p>',
                'scheduled_at' => now()->subDays(7),
                'attendance_mode' => 'per_material',
                'is_attendance_open' => false,
                'duty_roster' => [
                    ['role' => 'MC', 'assignee_name' => 'Protokoler MIQA', 'notes' => 'Pembukaan & Ice Breaking'],
                    ['role' => 'Fotografer', 'assignee_name' => 'Tim Dokumentasi', 'notes' => 'Foto sesi pembukaan'],
                ],
            ]
        );

        $mat1 = LearningMaterial::firstOrCreate(
            [
                'learning_session_id' => $meeting1->id,
                'title' => 'Materi 1: Aqidah & Tauhid Praktis',
            ],
            [
                'uploaded_by' => $mentor->id,
                'mentor_id' => $mentor->id,
                'type' => 'text',
                'body' => '<p>Penguatan fondasi tauhid sebagai landasan aktivis dakwah Qur\'ani.</p>',
                'attendance_token' => 'MAT1AQ',
                'is_attendance_open' => true,
                'sort_order' => 1,
            ]
        );

        $mat2 = LearningMaterial::firstOrCreate(
            [
                'learning_session_id' => $meeting1->id,
                'title' => 'Materi 2: Retorika Public Speaking Qur\'ani',
            ],
            [
                'uploaded_by' => $superAdmin->id,
                'mentor_id' => $superAdmin->id,
                'type' => 'video',
                'content_url' => 'https://youtube.com/watch?v=miqa-retorika',
                'body' => '<p>Teknik vokal, gestur, dan struktur penyampaian pesan dakwah.</p>',
                'attendance_token' => 'MAT2PS',
                'is_attendance_open' => true,
                'sort_order' => 2,
            ]
        );

        // Pertemuan 2 (Mode per_meeting)
        $meeting2 = LearningSession::firstOrCreate(
            [
                'batch_id' => $batch9->id,
                'title' => 'Pertemuan 2 — Kepemimpinan & Manajemen Komunitas',
            ],
            [
                'product_id' => $batch9->product_id,
                'mentor_id' => $mentor->id,
                'meeting_number' => 2,
                'month_number' => 1,
                'description' => '<p>Pertemuan kedua Batch 9 dengan absensi tunggal per pertemuan.</p>',
                'scheduled_at' => now()->subDays(2),
                'attendance_mode' => 'per_meeting',
                'attendance_token' => 'MTG2KP',
                'is_attendance_open' => true,
            ]
        );

        // Sample attendances so AttendanceQualityPage immediately shows rich data
        if ($demoStudent) {
            Attendance::firstOrCreate(
                [
                    'learning_session_id' => $meeting1->id,
                    'learning_material_id' => $mat1->id,
                    'user_id' => $demoStudent->id,
                ],
                [
                    'status' => 'hadir',
                    'recorded_by' => $mentor->id,
                    'checked_in_at' => now()->subDays(7),
                ]
            );

            Attendance::firstOrCreate(
                [
                    'learning_session_id' => $meeting1->id,
                    'learning_material_id' => $mat2->id,
                    'user_id' => $demoStudent->id,
                ],
                [
                    'status' => 'hadir',
                    'recorded_by' => $superAdmin->id,
                    'checked_in_at' => now()->subDays(7)->addHours(2),
                ]
            );

            Attendance::firstOrCreate(
                [
                    'learning_session_id' => $meeting2->id,
                    'learning_material_id' => null,
                    'user_id' => $demoStudent->id,
                ],
                [
                    'status' => 'hadir',
                    'recorded_by' => $mentor->id,
                    'checked_in_at' => now()->subDays(2),
                ]
            );
        }
    }
}
