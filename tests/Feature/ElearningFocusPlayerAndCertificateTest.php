<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ElearningFocusPlayerAndCertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    protected function createElearningCourseWithTwoMaterials(string $name, string $slug): array
    {
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $product = Product::create([
            'name' => $name,
            'slug' => $slug,
            'type' => 'digital_product',
            'description' => '<p>Program E-Learning mandiri interaktif My MIQANS.</p>',
            'price' => 199000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $session = LearningSession::create([
            'product_id' => $product->id,
            'batch_id' => null,
            'mentor_id' => $admin->id,
            'title' => 'Modul 1: Fondasi Praktis',
            'meeting_number' => 1,
        ]);

        $material1 = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $admin->id,
            'mentor_id' => $admin->id,
            'title' => 'Video 1: Pengenalan Materi',
            'type' => 'video',
            'content_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'body' => '<p>Ringkasan materi pertama.</p>',
            'sort_order' => 1,
        ]);

        $material2 = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $admin->id,
            'mentor_id' => $admin->id,
            'title' => 'Materi 2: Panduan Praktik',
            'type' => 'text',
            'body' => '<p>Langkah-langkah praktik di lapangan.</p>',
            'sort_order' => 2,
        ]);

        return [$product, $session, $material1, $material2];
    }

    public function test_miqans_dashboard_displays_elearning_quick_access_widget(): void
    {
        $student = User::create([
            'name' => 'Peserta E-Learning Widget',
            'email' => 'elearning.widget@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $student->assignRole('miqans');

        [$product] = $this->createElearningCourseWithTwoMaterials(
            'Kelas Copywriting Dakwah Modern',
            'kelas-copywriting-dakwah-modern'
        );

        Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->get('/miqans')
            ->assertStatus(200)
            ->assertSee('Lanjutkan Belajar Mandiri Anda')
            ->assertSee('Kelas Copywriting Dakwah Modern')
            ->assertSee('0% Selesai')
            ->assertSee('Mulai Belajar');
    }

    public function test_elearning_course_overview_shows_progress_and_curriculum_without_attendance_ui(): void
    {
        $student = User::create([
            'name' => 'Peserta Overview',
            'email' => 'elearning.overview@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $student->assignRole('miqans');

        [$product, $session, $material1, $material2] = $this->createElearningCourseWithTwoMaterials(
            'Kelas Funnel & Digital Marketing',
            'kelas-funnel-digital-marketing'
        );

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Kelas Funnel & Digital Marketing')
            ->assertSee('0% Complete')
            ->assertSee('Course Content / Kurikulum Kelas')
            ->assertSee($material1->title)
            ->assertSee($material2->title)
            ->assertDontSee('Absensi Ditutup')
            ->assertDontSee('Protokoler')
            ->assertDontSee('Alpha');
    }

    public function test_focus_lesson_player_renders_youtube_embed_and_mark_complete_advances_progress(): void
    {
        $student = User::create([
            'name' => 'Peserta Player',
            'email' => 'elearning.player@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $student->assignRole('miqans');

        [$product, $session, $material1, $material2] = $this->createElearningCourseWithTwoMaterials(
            'Kelas Video Editing Dakwah',
            'kelas-video-editing-dakwah'
        );

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // Focus Lesson Player renders 200 OK with YouTube embed iframe
        $this->actingAs($student)
            ->get(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $material1->id]))
            ->assertStatus(200)
            ->assertSee('MATERI 1 DARI 2')
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0')
            ->assertSee('Tandai Selesai');

        // Mark Complete material 1 -> advances to material 2 and raises progress to 50%
        $this->actingAs($student)
            ->post(route('miqans.learn.complete', ['enrollment' => $enrollment, 'material' => $material1->id]))
            ->assertRedirect(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $material2->id]));

        $this->assertSame(1, $enrollment->getCompletedMaterialsCount());
        $this->assertSame(50, $enrollment->getProgressPercentage());
    }

    public function test_completing_100_percent_elearning_without_quiz_auto_issues_downloadable_pdf_certificate(): void
    {
        $student = User::create([
            'name' => 'Peserta Lulus Tanpa Kuis',
            'email' => 'elearning.noquiz@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $student->assignRole('miqans');

        [$product, $session, $material1, $material2] = $this->createElearningCourseWithTwoMaterials(
            'Kelas Storytelling Tanpa Kuis',
            'kelas-storytelling-tanpa-kuis'
        );

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('miqans.learn.complete', ['enrollment' => $enrollment, 'material' => $material1->id]));

        $this->assertNull(Certificate::where('enrollment_id', $enrollment->id)->first());

        // Complete final material -> 100% -> Certificate auto-issued!
        $this->actingAs($student)
            ->post(route('miqans.learn.complete', ['enrollment' => $enrollment, 'material' => $material2->id]))
            ->assertRedirect(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $material2->id]));

        $enrollment->refresh();
        $this->assertSame(100, $enrollment->getProgressPercentage());
        $this->assertSame('graduated', $enrollment->status);

        $cert = Certificate::where('enrollment_id', $enrollment->id)->first();
        $this->assertNotNull($cert);

        // Downloadable as PDF (200 OK, application/pdf)
        $pdfResponse = $this->actingAs($student)
            ->get(route('miqans.certificates.download', $cert));

        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_completing_100_percent_elearning_with_quiz_issues_certificate_only_after_passing_quiz_kkm(): void
    {
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $student = User::create([
            'name' => 'Peserta Lulus Dengan Kuis',
            'email' => 'elearning.withquiz@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $student->assignRole('miqans');

        [$product, $session, $material1, $material2] = $this->createElearningCourseWithTwoMaterials(
            'Kelas Retorika Dengan Kuis Evaluasi',
            'kelas-retorika-dengan-kuis'
        );

        $exam = Exam::create([
            'product_id' => $product->id,
            'batch_id' => null,
            'created_by' => $admin->id,
            'title' => 'Kuis Akhir Retorika',
            'type' => 'quiz',
            'max_score' => 100,
            'passing_score' => 70,
            'duration_minutes' => 15,
            'is_published' => true,
        ]);

        $question = ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_text' => 'Apa prinsip utama retorika dakwah?',
            'option_a' => 'Hikmah dan mauizhah hasanah',
            'option_b' => 'Berbicara tanpa tujuan',
            'option_c' => 'Mengabaikan audiens',
            'option_d' => 'Menghindari evaluasi',
            'correct_option' => 'a',
            'points' => 10,
            'sort_order' => 1,
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // Complete 100% materials first
        $this->actingAs($student)
            ->post(route('miqans.learn.complete', ['enrollment' => $enrollment, 'material' => $material1->id]));
        $this->actingAs($student)
            ->post(route('miqans.learn.complete', ['enrollment' => $enrollment, 'material' => $material2->id]));

        $this->assertSame(100, $enrollment->getProgressPercentage());

        // Quiz not yet passed -> NO certificate issued yet!
        $this->assertNull(Certificate::where('enrollment_id', $enrollment->id)->first());

        // Student submits quiz with correct answer (score 100 >= KKM 70) -> Certificate auto-issued!
        $this->actingAs($student)
            ->post(route('miqans.exams.quiz.submit', $exam), [
                'answers' => [
                    $question->id => 'a',
                ],
            ])
            ->assertRedirect(route('miqans.exams.quiz.show', $exam));

        $cert = Certificate::where('enrollment_id', $enrollment->id)->first();
        $this->assertNotNull($cert);
        $this->assertSame('graduated', $enrollment->fresh()->status);
    }
}
