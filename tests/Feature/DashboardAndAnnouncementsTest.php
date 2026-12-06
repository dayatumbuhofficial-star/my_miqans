<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndAnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_announcement_resource_responds_200_ok_for_super_admin_and_ketua_protokoler(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $ketuaProtokoler = User::where('email', 'ketua.protokoler@miqa.web.id')->firstOrFail();
        $ga = User::where('email', 'ga@miqa.web.id')->firstOrFail();

        $announcement = Announcement::firstOrFail();

        // 1. Super Admin can access list, create, and edit pages
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('announcements'))
            ->assertStatus(200)
            ->assertSee('Papan Pengumuman Akademi')
            ->assertSee('Agenda Silaturahmi & Orientasi Akbar Komunitas MIQANS 2026');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('announcements/create'))
            ->assertStatus(200);

        $this->actingAs($superAdmin)
            ->get($this->adminUrl("announcements/{$announcement->id}/edit"))
            ->assertStatus(200);

        // 2. Ketua Protokoler can access AnnouncementResource
        $this->flushSession();
        $this->actingAs($ketuaProtokoler)
            ->get($this->adminUrl('announcements'))
            ->assertStatus(200)
            ->assertSee('Panduan Absensi QR & Tenggat Kuis Evaluasi Batch 9');

        // 3. General Affair (GA) is forbidden from AnnouncementResource
        $this->flushSession();
        $this->actingAs($ga)
            ->get($this->adminUrl('announcements'))
            ->assertStatus(403);
    }

    public function test_miqans_dashboard_renders_student_nim_announcements_upcoming_sessions_and_active_exams(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $response = $this->actingAs($student)->get('/miqans');

        $response->assertStatus(200);

        // Widget 1: Welcome Banner + NIM + Quick Buttons
        $response->assertSee($student->name);
        $response->assertSee($student->nim);
        $response->assertSee('Kartu & QR Saya', false);
        $response->assertSee('Beranda / Katalog', false);

        // Widget 2: Stats Overview
        $response->assertSee('Kelas Aktif');
        $response->assertSee('Persentase Kehadiran');
        $response->assertSee('Tugas / Kuis Belum Dikerjakan');
        $response->assertSee('Tagihan SPP Belum Lunas');

        // Widget 3: Papan Pengumuman Resmi (Global & Batch 9)
        $response->assertSee('Papan Pengumuman Resmi Akademi');
        $response->assertSee('Agenda Silaturahmi & Orientasi Akbar Komunitas MIQANS 2026');
        $response->assertSee('Panduan Absensi QR & Tenggat Kuis Evaluasi Batch 9');

        // Widget 4: Jadwal Sesi & Absen Cepat
        $response->assertSee('Jadwal Sesi & Absen Cepat', false);
        $response->assertSee('Pertemuan 1: Fondasi Retorika & Adab Dakwah Qur\'ani');
        $response->assertSee('Absensi Dibuka');

        // Widget 5: Tugas & Kuis Aktif
        $response->assertSee('Tugas & Kuis Aktif', false);
        $response->assertSee('Kuis Evaluasi Dasar Public Speaking Qur\'ani');
        $response->assertSee('Tugas Praktik Rekaman Video 2 Menit');
        $response->assertSee('Mulai Kuis');
        $response->assertSee('Kumpulkan Tugas');
    }

    public function test_internal_admin_dashboard_renders_academic_and_pending_actions_widgets_without_error(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $mentor = User::where('email', 'mentor@miqa.web.id')->firstOrFail();

        $adminResponse = $this->actingAs($superAdmin)->get($this->adminUrl());
        $adminResponse->assertStatus(200)
            ->assertSee('Total Murid MIQANS Aktif')
            ->assertSee('Tugas Online Menunggu Dinilai')
            ->assertSee('Sesi Absensi Sedang Terbuka')
            ->assertSee('Total Batch Aktif')
            ->assertSee('Antrean Tugas Menunggu Penilaian Mentor')
            ->assertSee('Antrean Pengiriman Merchandise (GA)');

        $this->flushSession();
        $mentorResponse = $this->actingAs($mentor)->get($this->adminUrl());
        $mentorResponse->assertStatus(200)
            ->assertSee('Total Murid MIQANS Aktif')
            ->assertSee('Antrean Tugas Menunggu Penilaian Mentor');
    }
}
