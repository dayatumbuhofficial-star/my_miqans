<?php

namespace Tests\Feature;

use App\Filament\Resources\Mentors\Pages\CreateMentor;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\MentorProfile;
use App\Models\User;
use App\Services\AttendanceQualityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MentorAndDualAttendanceQualityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_create_mentor_via_mentor_resource_with_role_profile_and_batch_sync(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $batch9 = Batch::where('code', 'MIQA-B9')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('mentors'))
            ->assertStatus(200)
            ->assertSee('Manajemen Mentor & Coach');

        Livewire::test(CreateMentor::class)
            ->fillForm([
                'name' => 'Coach Ustadz Salman',
                'email' => 'coach.salman@miqa.web.id',
                'phone' => '0812-5566-7788',
                'password' => 'CoachMiqa2026!',
                'specialty' => 'Leadership & Manajemen Dakwah',
                'bio' => 'Coach senior kepemimpinan pemuda Qur\'ani.',
                'is_active' => true,
                'batch_ids' => [$batch9->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $newMentor = User::where('email', 'coach.salman@miqa.web.id')->firstOrFail();
        $this->assertTrue($newMentor->hasRole('mentor'));
        $this->assertSame('6281255667788', $newMentor->phone);
        $this->assertDatabaseHas('mentor_profiles', [
            'user_id' => $newMentor->id,
            'specialty' => 'Leadership & Manajemen Dakwah',
            'is_active' => true,
        ]);
        $this->assertTrue($newMentor->mentoredBatches()->where('batches.id', $batch9->id)->exists());
    }

    public function test_dual_attendance_modes_record_per_material_separately_and_per_meeting_without_conflict(): void
    {
        $mentor = User::where('email', 'mentor@miqa.web.id')->firstOrFail();
        $student = User::factory()->create(['nim' => 'MQ-2026-8881']);
        $student->assignRole('miqans');

        $batch9 = Batch::where('code', 'MIQA-B9')->firstOrFail();

        Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $batch9->product_id,
            'batch_id' => $batch9->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // 1. Per-Material mode: 1 Meeting with 2 Materials -> student checks in to BOTH separately
        $sessionPerMat = LearningSession::create([
            'product_id' => $batch9->product_id,
            'batch_id' => $batch9->id,
            'mentor_id' => $mentor->id,
            'title' => 'Pertemuan Dual Mode Test',
            'meeting_number' => 10,
            'month_number' => 2,
            'attendance_mode' => 'per_material',
            'scheduled_at' => now(),
        ]);

        $matA = LearningMaterial::create([
            'learning_session_id' => $sessionPerMat->id,
            'uploaded_by' => $mentor->id,
            'mentor_id' => $mentor->id,
            'title' => 'Materi A: Tafsir',
            'type' => 'text',
            'attendance_token' => 'TOKMATA',
            'is_attendance_open' => true,
            'sort_order' => 1,
        ]);

        $matB = LearningMaterial::create([
            'learning_session_id' => $sessionPerMat->id,
            'uploaded_by' => $mentor->id,
            'mentor_id' => $mentor->id,
            'title' => 'Materi B: Fiqih',
            'type' => 'text',
            'attendance_token' => 'TOKMATB',
            'is_attendance_open' => true,
            'sort_order' => 2,
        ]);

        $this->actingAs($student)
            ->post(route('miqans.sessions.checkin', $sessionPerMat), [
                'learning_material_id' => $matA->id,
                'attendance_token' => 'TOKMATA',
            ])
            ->assertRedirect();

        $this->actingAs($student)
            ->post(route('miqans.sessions.checkin', $sessionPerMat), [
                'learning_material_id' => $matB->id,
                'attendance_token' => 'TOKMATB',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'learning_session_id' => $sessionPerMat->id,
            'learning_material_id' => $matA->id,
            'user_id' => $student->id,
            'status' => 'hadir',
        ]);
        $this->assertDatabaseHas('attendances', [
            'learning_session_id' => $sessionPerMat->id,
            'learning_material_id' => $matB->id,
            'user_id' => $student->id,
            'status' => 'hadir',
        ]);
        $this->assertSame(2, Attendance::where('learning_session_id', $sessionPerMat->id)->where('user_id', $student->id)->count());

        // 2. Per-Meeting mode: 1 Attendance with learning_material_id = null
        $sessionPerMeet = LearningSession::create([
            'product_id' => $batch9->product_id,
            'batch_id' => $batch9->id,
            'mentor_id' => $mentor->id,
            'title' => 'Pertemuan Single Mode Test',
            'meeting_number' => 11,
            'month_number' => 2,
            'attendance_mode' => 'per_meeting',
            'attendance_token' => 'MEET11',
            'is_attendance_open' => true,
            'scheduled_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('miqans.sessions.checkin', $sessionPerMeet), [
                'attendance_token' => 'MEET11',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'learning_session_id' => $sessionPerMeet->id,
            'learning_material_id' => null,
            'user_id' => $student->id,
            'status' => 'hadir',
        ]);
    }

    public function test_mentor_can_access_materials_all_miqans_and_only_own_scoped_attendance_quality(): void
    {
        $mentor = User::where('email', 'mentor@miqa.web.id')->firstOrFail();

        // 1. Mentor can access Learning Sessions & Materials
        $this->actingAs($mentor)
            ->get($this->adminUrl('learning-sessions'))
            ->assertStatus(200);

        // 2. Mentor can view all MIQANS in CRM & Rekap MIQANS
        $this->actingAs($mentor)
            ->get($this->adminUrl('miqans-crms'))
            ->assertStatus(200)
            ->assertSee('Demo Peserta MIQANS');

        $this->actingAs($mentor)
            ->get($this->adminUrl('enrollments'))
            ->assertStatus(200);

        // 3. Mentor AttendanceQualityPage is 200 OK and scoped ONLY to mentor's own materials/sessions
        $this->actingAs($mentor)
            ->get($this->adminUrl('attendance-quality'))
            ->assertStatus(200)
            ->assertSee('Mode Mentor Aktif');

        $report = app(AttendanceQualityService::class)->buildReport(viewer: $mentor);
        $this->assertTrue($report['is_mentor_scoped']);

        $materialTitles = collect($report['by_material'])->pluck('title')->all();
        $this->assertContains('Materi 1: Aqidah & Tauhid Praktis', $materialTitles);
        // Materi 2 is taught by superAdmin, NOT mentor -> must NOT appear in mentor's scoped report!
        $this->assertNotContains('Materi 2: Retorika Public Speaking Qur\'ani', $materialTitles);
    }

    public function test_super_admin_attendance_quality_page_and_csv_export_respond_200_ok(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('attendance-quality'))
            ->assertStatus(200)
            ->assertSee('Kualitas per Pertemuan')
            ->assertSee('Kualitas per Materi / Pelajaran')
            ->assertSee('Detail per MIQANS')
            ->assertSee('Pertemuan 1 — Fondasi Aqidah');

        $report = app(AttendanceQualityService::class)->buildReport(viewer: $superAdmin);
        $this->assertFalse($report['is_mentor_scoped']);

        $materialTitles = collect($report['by_material'])->pluck('title')->all();
        $this->assertContains('Materi 1: Aqidah & Tauhid Praktis', $materialTitles);
        $this->assertContains('Materi 2: Retorika Public Speaking Qur\'ani', $materialTitles);

        // CSV Export responds 200 OK with text/csv
        $csvRes = $this->actingAs($superAdmin)->get(route('admin.attendance-quality.csv'));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
    }
}
