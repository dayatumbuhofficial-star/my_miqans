<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\LearningSessionsRelationManager;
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
use Livewire\Livewire;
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

        // Verify E-Learning certificate template renders E-Learning labels (NO Kehadiran / NO Ketua Protokoler)
        $cert->load(['user', 'product.creator', 'batch.ketuaProtokoler', 'issuer']);
        $renderedHtml = view('pdf.certificate', [
            'certificate' => $cert,
            'student' => $cert->user,
            'product' => $cert->product,
            'batch' => $cert->batch,
            'verifyUrl' => route('certificates.verify', $cert->certificate_number),
            'qrDataUri' => 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=',
            'logoDataUri' => null,
            'brandName' => 'My MIQANS',
            'brandTagline' => "Muslim Qur'anic Academy Aqsyanna",
        ])->render();

        $this->assertStringContainsString('Progres Materi: 100% Selesai', $renderedHtml);
        $this->assertStringContainsString('Instruktur / Koordinator Akademik', $renderedHtml);
        $this->assertStringNotContainsString('Kehadiran:', $renderedHtml);
        $this->assertStringNotContainsString('Ketua Protokoler', $renderedHtml);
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

    public function test_saving_video_material_in_product_learning_sessions_relation_manager_preserves_content_url(): void
    {
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $product = Product::create([
            'name' => 'Kelas Video Integrity Test',
            'slug' => 'kelas-video-integrity-test',
            'type' => 'digital_product',
            'price' => 150000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($admin);

        Livewire::test(LearningSessionsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass' => EditProduct::class,
        ])
            ->callTableAction('create', data: [
                'title' => 'Modul 1: Channel Digital',
                'mentor_id' => $admin->id,
                'materials' => [
                    [
                        'uploaded_by' => $admin->id,
                        'title' => 'Channel Digital Marketing',
                        'type' => 'video',
                        'video_source' => 'url',
                        'content_url' => 'https://www.youtube.com/watch?v=rNpi3uDvOH4',
                        'body' => '<p>Catatan materi video.</p>',
                    ],
                ],
            ])
            ->assertHasNoTableActionErrors();

        $savedMaterial = LearningMaterial::where('title', 'Channel Digital Marketing')->first();
        $this->assertNotNull($savedMaterial);
        $this->assertSame('video', $savedMaterial->type);
        $this->assertSame('url', $savedMaterial->video_source);
        $this->assertSame('https://www.youtube.com/watch?v=rNpi3uDvOH4', $savedMaterial->content_url);
    }

    public function test_focus_lesson_player_supports_three_video_sources_empty_notice_and_local_pdf_storage_url(): void
    {
        $admin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $student = User::create([
            'name' => 'Peserta Multi Video & PDF',
            'email' => 'multivideo.pdf@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $student->assignRole('miqans');

        $product = Product::create([
            'name' => 'Kelas Multi Media E-Learning',
            'slug' => 'kelas-multi-media-e-learning',
            'type' => 'digital_product',
            'price' => 200000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $session = LearningSession::create([
            'product_id' => $product->id,
            'batch_id' => null,
            'mentor_id' => $admin->id,
            'title' => 'Modul 1: Semua Format Media',
            'meeting_number' => 1,
        ]);

        $driveVideo = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $admin->id,
            'title' => 'Video Google Drive',
            'type' => 'video',
            'video_source' => 'url',
            'content_url' => 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/view?usp=sharing',
            'sort_order' => 1,
        ]);

        $uploadVideo = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $admin->id,
            'title' => 'Video Upload MP4',
            'type' => 'video',
            'video_source' => 'upload',
            'video_file_path' => 'lms/videos/demo-lesson.mp4',
            'sort_order' => 2,
        ]);

        $embedVideo = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $admin->id,
            'title' => 'Video Embed Code',
            'type' => 'video',
            'video_source' => 'embed',
            'video_embed_code' => '<iframe src="https://player.vimeo.com/video/123456789" allowfullscreen></iframe>',
            'sort_order' => 3,
        ]);

        $emptyVideo = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $admin->id,
            'title' => 'Video Belum Diisi',
            'type' => 'video',
            'video_source' => 'url',
            'content_url' => null,
            'sort_order' => 4,
        ]);

        $localPdf = LearningMaterial::create([
            'learning_session_id' => $session->id,
            'uploaded_by' => $admin->id,
            'title' => 'Modul PDF Upload Lokal',
            'type' => 'pdf',
            'content_url' => 'lms/materials/modul-panduan.pdf',
            'sort_order' => 5,
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'product_id' => $product->id,
            'batch_id' => null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // 1. Google Drive URL -> /preview iframe
        $this->actingAs($student)
            ->get(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $driveVideo->id]))
            ->assertStatus(200)
            ->assertSee('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/preview');

        // 2. Upload MP4 -> HTML5 <video controls> with storage URL
        $this->actingAs($student)
            ->get(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $uploadVideo->id]))
            ->assertStatus(200)
            ->assertSee('<video controls', false)
            ->assertSee('storage/lms/videos/demo-lesson.mp4');

        // 3. Embed Code -> renders custom iframe
        $this->actingAs($student)
            ->get(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $embedVideo->id]))
            ->assertStatus(200)
            ->assertSee('https://player.vimeo.com/video/123456789');

        // 4. Empty Video -> friendly notice instead of blank white box
        $this->actingAs($student)
            ->get(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $emptyVideo->id]))
            ->assertStatus(200)
            ->assertSee('Video Pembelajaran Belum Tersedia');

        // 5. Local PDF -> resolved to asset('storage/lms/materials/modul-panduan.pdf')
        $this->actingAs($student)
            ->get(route('miqans.learn', ['enrollment' => $enrollment, 'material' => $localPdf->id]))
            ->assertStatus(200)
            ->assertSee('storage/lms/materials/modul-panduan.pdf');
    }
}
