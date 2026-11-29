<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\LearningSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DigitalAttendanceAndIdCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_assigning_miqans_role_automatically_generates_unique_nim_and_member_qr_token(): void
    {
        $seededStudent = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $this->assertNotNull($seededStudent->nim);
        $this->assertMatchesRegularExpression('/^MQ-\d{4}-\d{4}$/', $seededStudent->nim);
        $this->assertNotNull($seededStudent->member_qr_token);
        $this->assertStringStartsWith('MIQANS-', $seededStudent->member_qr_token);

        // Creating a new student and assigning 'miqans' role generates distinct sequential NIM and QR token
        $newStudent = User::create([
            'name' => 'Fatimah Az-Zahra',
            'email' => 'fatimah@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $newStudent->assignRole('miqans');
        $newStudent->refresh();

        $this->assertNotNull($newStudent->nim);
        $this->assertMatchesRegularExpression('/^MQ-\d{4}-\d{4}$/', $newStudent->nim);
        $this->assertNotEquals($seededStudent->nim, $newStudent->nim);
        $this->assertNotNull($newStudent->member_qr_token);
        $this->assertNotEquals($seededStudent->member_qr_token, $newStudent->member_qr_token);
    }

    public function test_student_id_card_page_in_miqans_panel_responds_200_and_renders_nim_and_qr_code(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $response = $this->actingAs($student)->get('/miqans/student-id-card');

        $response->assertStatus(200);
        $response->assertSee('Kartu Digital MIQANS');
        $response->assertSee($student->name);
        $response->assertSee($student->nim);
        $response->assertSee($student->member_qr_token);
        $response->assertSee('<svg', false);
        $response->assertSee('Cetak / Simpan Kartu (Print/PDF)');
    }

    public function test_protokoler_can_scan_student_qr_token_or_nim_and_duplicates_are_prevented(): void
    {
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $session = LearningSession::firstOrFail();

        // 1. Protokoler opens the QR Scanner UI page
        $this->actingAs($protokoler)
            ->get(route('admin.learning-sessions.scan', $session))
            ->assertStatus(200)
            ->assertSee('Scanner Absensi QR Protokoler')
            ->assertSee($session->title);

        // 2. Protokoler scans student's member_qr_token via AJAX POST
        $scanResponse = $this->actingAs($protokoler)
            ->postJson(route('admin.learning-sessions.scan.checkin', $session), [
                'identifier' => $student->member_qr_token,
            ]);

        $scanResponse->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'duplicate' => false,
                'student' => [
                    'id' => $student->id,
                    'nim' => $student->nim,
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'learning_session_id' => $session->id,
            'user_id' => $student->id,
            'status' => 'hadir',
            'recorded_by' => $protokoler->id,
        ]);

        // 3. Scanning again with NIM returns duplicate warning and does not create a second record
        $duplicateResponse = $this->actingAs($protokoler)
            ->postJson(route('admin.learning-sessions.scan.checkin', $session), [
                'identifier' => $student->nim,
            ]);

        $duplicateResponse->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'duplicate' => true,
            ]);

        $this->assertStringContainsString('Sudah tercatat hadir pada', (string) $duplicateResponse->json('message'));

        $this->assertEquals(
            1,
            Attendance::where('learning_session_id', $session->id)
                ->where('user_id', $student->id)
                ->count()
        );
    }

    public function test_student_can_check_in_via_session_qr_link_when_open_and_is_rejected_when_closed(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $session = LearningSession::firstOrFail();

        $session->update([
            'is_attendance_open' => true,
            'attendance_token' => 'QR2026',
        ]);

        // 1. Student scans session QR URL while attendance is open
        $openResponse = $this->actingAs($student)
            ->get(route('miqans.attendance.qr-checkin', ['token' => 'QR2026']));

        $openResponse->assertStatus(200)
            ->assertSee('Absensi Berhasil Tercatat!')
            ->assertSee($student->nim)
            ->assertSee($session->title);

        $this->assertDatabaseHas('attendances', [
            'learning_session_id' => $session->id,
            'user_id' => $student->id,
            'status' => 'hadir',
        ]);

        // 2. When attendance is closed, scanning the session QR URL is rejected (422)
        Attendance::where('learning_session_id', $session->id)->delete();
        $session->update(['is_attendance_open' => false]);

        $closedResponse = $this->actingAs($student)
            ->get(route('miqans.attendance.qr-checkin', ['token' => 'QR2026']));

        $closedResponse->assertStatus(422)
            ->assertSee('Sesi Absensi Telah Ditutup');

        $this->assertDatabaseMissing('attendances', [
            'learning_session_id' => $session->id,
            'user_id' => $student->id,
        ]);
    }
}
