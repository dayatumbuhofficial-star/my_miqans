<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoAnnouncementSeeder extends Seeder
{
    /**
     * Seed 2 realistic academy announcements (1 Global pinned event, 1 Batch 9 academic notice).
     */
    public function run(): void
    {
        $batch9 = Batch::where('code', 'MIQA-B9')->first();
        $creator = User::where('email', 'ketua.protokoler@miqa.web.id')->first()
            ?? User::where('email', 'admin@miqa.web.id')->first();

        // 1. Pengumuman Global (Pinned, Event)
        Announcement::firstOrCreate(
            [
                'title' => 'Agenda Silaturahmi & Orientasi Akbar Komunitas MIQANS 2026',
            ],
            [
                'body' => '<p>Assalamu\'alaikum Warahmatullahi Wabarakatuh. Selamat datang seluruh peserta dan alumni di portal resmi <strong>My MIQANS</strong>. Pastikan Anda telah mengunduh <strong>Kartu Digital MIQANS (NIM &amp; QR Code)</strong> untuk digunakan pada sesi kelas dan agenda komunitas MIQA.</p>',
                'batch_id' => null,
                'category' => 'event',
                'is_pinned' => true,
                'is_published' => true,
                'published_at' => now()->subHours(3),
                'created_by' => $creator?->id,
            ]
        );

        // 2. Pengumuman Khusus Batch 9 (Academic)
        if ($batch9) {
            Announcement::firstOrCreate(
                [
                    'title' => 'Panduan Absensi QR & Tenggat Kuis Evaluasi Batch 9',
                ],
                [
                    'body' => '<p>Perhatian kepada seluruh peserta <strong>Batch 9</strong>: Sesi Pertemuan 1 telah dibuka. Silakan lakukan <strong>Absensi Digital QR</strong> serta kerjakan <em>Kuis Evaluasi Dasar Public Speaking Qur\'ani</em> dan <em>Tugas Praktik Rekaman Video 2 Menit</em> sebelum batas waktu berakhir.</p>',
                    'batch_id' => $batch9->id,
                    'category' => 'academic',
                    'is_pinned' => false,
                    'is_published' => true,
                    'published_at' => now()->subHour(),
                    'created_by' => $creator?->id,
                ]
            );
        }
    }
}
