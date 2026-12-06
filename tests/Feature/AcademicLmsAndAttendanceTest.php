<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\StudentGrade;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicLmsAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_mentor_can_create_learning_session_upload_materials_create_exam_and_grade_student(): void
    {
        $mentor = User::where('email', 'mentor@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batch = Batch::where('code', 'MIQA-B9')->firstOrFail();
        $product = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $enrollment = Enrollment::where('user_id', $student->id)->where('batch_id', $batch->id)->firstOrFail();

        $this->actingAs($mentor);

        // Mentor can access LearningSessionResource & ExamResource in /admin
        $this->get($this->adminUrl('learning-sessions'))->assertStatus(200);
        $this->get($this->adminUrl('learning-sessions/create'))->assertStatus(200);
        $this->get($this->adminUrl('exams'))->assertStatus(200);
        $this->get($this->adminUrl('exams/create'))->assertStatus(200);

        // Create new LearningSession & Material
        $session = LearningSession::create([
            'batch_id' => $batch->id,
            'product_id' => $product->id,
            'mentor_id' => $mentor->id,
            'title' => 'Pertemuan 2: Struktur Argumentasi & Tafsir Tematik',
            'description' => '<p>Pembahasan mendalam penyusunan materi dakwah tematik.</p>',
            'scheduled_at' => now()->addDay(),
            'attendance_token' => 'MIQA02',
            'is_attendance_open' => false,
        ]);

        $material = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $mentor->id,
            'title' => 'Modul PDF Pertemuan 2',
            'type' => 'pdf',
            'content_url' => 'lms/materials/pertemuan-2.pdf',
        ]);

        $this->get($this->adminUrl("learning-sessions/{$session->id}/edit"))->assertStatus(200);

        // Create Exam & Grade student with Feedback
        $exam = Exam::create([
            'batch_id' => $batch->id,
            'product_id' => $product->id,
            'created_by' => $mentor->id,
            'title' => 'Ujian Akhir Retorika Batch 9',
            'max_score' => 100,
            'due_at' => now()->addDays(14),
        ]);

        $grade = StudentGrade::create([
            'exam_id' => $exam->id,
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'graded_by' => $mentor->id,
            'score' => 96.00,
            'feedback' => 'Penampilan sangat prima, intonasi terjaga, dan dalil akurat.',
            'graded_at' => now(),
        ]);

        $this->get($this->adminUrl("exams/{$exam->id}/edit"))->assertStatus(200);

        $this->assertDatabaseHas('learning_materials', [
            'id' => $material->id,
            'learning_session_id' => $session->id,
            'type' => 'pdf',
        ]);

        $this->assertDatabaseHas('student_grades', [
            'id' => $grade->id,
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'score' => 96.00,
        ]);
    }

    public function test_protokoler_opens_attendance_and_student_checks_in_with_valid_token_and_fails_with_wrong_token(): void
    {
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $session = LearningSession::where('attendance_token', 'MIQA01')->firstOrFail();

        // Protokoler can access LearningSessions in /admin
        $this->actingAs($protokoler)
            ->get($this->adminUrl('learning-sessions'))
            ->assertStatus(200)
            ->assertSee('MIQA01');

        // Ensure attendance is open with token MIQA01
        $session->update([
            'is_attendance_open' => true,
            'attendance_token' => 'MIQA01',
        ]);

        // Switch to Student
        $this->flushSession();
        $this->actingAs($student);

        // 1. Wrong token should fail validation and NOT create attendance
        $this->post(route('miqans.sessions.checkin', $session), [
            'attendance_token' => 'SALAH9',
        ])->assertSessionHasErrors('attendance_token');

        $this->assertDatabaseMissing('attendances', [
            'learning_session_id' => $session->id,
            'user_id' => $student->id,
        ]);

        // 2. Valid token should succeed and record status 'hadir'
        $this->post(route('miqans.sessions.checkin', $session), [
            'attendance_token' => 'miqa01', // case-insensitive check
        ])->assertSessionHasNoErrors();

        $attendance = Attendance::where('learning_session_id', $session->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertSame('hadir', $attendance->status);
        $this->assertNotNull($attendance->checked_in_at);
    }

    public function test_ketua_protokoler_can_view_enrollment_recap_with_attendance_percentage_and_average_grade(): void
    {
        $ketuaProtokoler = User::where('email', 'ketua.protokoler@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $session = LearningSession::where('attendance_token', 'MIQA01')->firstOrFail();

        Attendance::firstOrCreate(
            [
                'learning_session_id' => $session->id,
                'user_id' => $student->id,
            ],
            [
                'status' => 'hadir',
                'recorded_by' => $ketuaProtokoler->id,
                'checked_in_at' => now(),
            ]
        );

        $this->actingAs($ketuaProtokoler)
            ->get($this->adminUrl('enrollments'))
            ->assertStatus(200)
            ->assertSee($student->name)
            ->assertSee('100% (4/4 Hadir)')
            ->assertSee('92.50 / 100');
    }

    public function test_student_can_view_materials_grades_and_mentor_feedback_in_miqans_learning_portal(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $enrollment = Enrollment::where('user_id', $student->id)->firstOrFail();

        $this->actingAs($student)
            ->get('/miqans/enrollments')
            ->assertStatus(200)
            ->assertSee('MIQA Intensive Batch 9');

        $this->actingAs($student)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Pertemuan 1: Fondasi Retorika')
            ->assertSee('Rekaman Video Pertemuan 1')
            ->assertSee('Ringkasan Materi & Catatan Adab Public Speaking')
            ->assertSee('Evaluasi Praktik Monolog Dakwah 5 Menit')
            ->assertSee('92.5')
            ->assertSee('MasyaAllah, artikulasi sangat jelas');
    }

    public function test_all_admin_and_miqans_menus_from_step_4_to_8_render_in_sidebar_and_return_200_ok(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $this->actingAs($superAdmin);

        // Verify /admin dashboard renders all menu labels in sidebar navigation
        $dashboard = $this->get($this->adminUrl());
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Sesi & Materi Belajar');
        $dashboard->assertSee('Ujian & Penilaian');
        $dashboard->assertSee('Rekap MIQANS');
        $dashboard->assertSee('Mutasi Stok (GA)');
        $dashboard->assertSee('Direktori Staf (HRD)');
        $dashboard->assertSee('Content Planner');

        $adminMenuUrls = [
            $this->adminUrl(),
            $this->adminUrl('products'),
            $this->adminUrl('batches'),
            $this->adminUrl('learning-sessions'),
            $this->adminUrl('exams'),
            $this->adminUrl('enrollments'),
            $this->adminUrl('payment-gateways'),
            $this->adminUrl('orders'),
            $this->adminUrl('billing-invoices'),
            $this->adminUrl('notification-logs'),
            $this->adminUrl('stock-movements'),
            $this->adminUrl('staff-profiles'),
            $this->adminUrl('coupons'),
            $this->adminUrl('content-plans'),
            $this->adminUrl('users'),
            $this->adminUrl('shield/roles'),
        ];

        foreach ($adminMenuUrls as $url) {
            $this->get($url)->assertStatus(200);
        }

        $miqansMenuUrls = [
            '/miqans',
            '/miqans/enrollments',
            '/miqans/billing-invoices',
            '/miqans/orders',
        ];

        foreach ($miqansMenuUrls as $url) {
            $this->get($url)->assertStatus(200);
        }
    }
}
