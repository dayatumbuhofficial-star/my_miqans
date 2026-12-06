<?php

namespace Tests\Feature;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Resources\Exams\ExamResource;
use App\Filament\Resources\LearningSessions\LearningSessionResource;
use App\Models\AlumniProfile;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CommunityGroup;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\StudentGrade;
use App\Models\User;
use App\Services\CertificateIssuanceService;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcademicLmsIntensiveAndCertificatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_akademik_lms_resources_strictly_scope_to_intensive_batch_class_only(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();
        $digitalProduct = Product::where('type', 'digital_product')->firstOrFail();

        $batchSession = LearningSession::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'title' => 'Sesi Intensive Scope Test',
            'scheduled_at' => now()->addDay(),
        ]);

        $digitalSession = LearningSession::create([
            'product_id' => $digitalProduct->id,
            'batch_id' => null,
            'title' => 'Modul E-Learning Should Be Hidden',
            'scheduled_at' => null,
        ]);

        $batchExam = Exam::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'created_by' => $superAdmin->id,
            'title' => 'Ujian Intensive Scope Test',
            'type' => 'assignment',
            'max_score' => 100,
            'passing_score' => 70,
            'is_published' => true,
        ]);

        $digitalExam = Exam::create([
            'product_id' => $digitalProduct->id,
            'batch_id' => null,
            'created_by' => $superAdmin->id,
            'title' => 'Kuis E-Learning Should Be Hidden',
            'type' => 'quiz',
            'max_score' => 100,
            'passing_score' => 70,
            'is_published' => true,
        ]);

        // Query scopes strictly include batch_class and exclude digital_product
        $this->assertTrue(LearningSessionResource::getEloquentQuery()->where('id', $batchSession->id)->exists());
        $this->assertFalse(LearningSessionResource::getEloquentQuery()->where('id', $digitalSession->id)->exists());

        $this->assertTrue(ExamResource::getEloquentQuery()->where('id', $batchExam->id)->exists());
        $this->assertFalse(ExamResource::getEloquentQuery()->where('id', $digitalExam->id)->exists());

        // Pages render 200 OK without E-Learning / Short Class tabs
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('learning-sessions'))
            ->assertStatus(200)
            ->assertSee('Sesi Intensive Scope Test')
            ->assertDontSee('Modul E-Learning Should Be Hidden');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('exams'))
            ->assertStatus(200)
            ->assertSee('Ujian Intensive Scope Test')
            ->assertDontSee('Kuis E-Learning Should Be Hidden');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('certificates'))
            ->assertStatus(200)
            ->assertSee('Pengaturan Format &amp; Predikat', false)
            ->assertSee('Generate Kelulusan &amp; Sertifikat Massal', false)
            ->assertSee('Luluskan Manual');
    }

    public function test_student_assignment_file_upload_and_mentor_grading_with_bonus_score(): void
    {
        Storage::fake('public');

        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $student->id, 'product_id' => $batchProduct->id, 'batch_id' => $batch->id],
            ['status' => 'active', 'enrolled_at' => now()]
        );

        $session = LearningSession::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'title' => 'Pertemuan Praktik Dakwah',
            'scheduled_at' => now()->addDay(),
        ]);

        $exam = Exam::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'learning_session_id' => $session->id,
            'created_by' => $superAdmin->id,
            'title' => 'Tugas Upload Naskah Khutbah',
            'type' => 'assignment',
            'max_score' => 100,
            'passing_score' => 70,
            'available_from' => now()->subHour(),
            'due_at' => now()->addDays(3),
            'is_published' => true,
        ]);

        $file = UploadedFile::fake()->create('naskah-khutbah.pdf', 120, 'application/pdf');

        $this->actingAs($student)
            ->post(route('miqans.exams.assignment.submit', $exam), [
                'submission_text' => 'Berikut naskah khutbah saya.',
                'attachment' => $file,
            ])
            ->assertRedirect();

        $submission = ExamSubmission::where('exam_id', $exam->id)->where('user_id', $student->id)->firstOrFail();
        $this->assertNotNull($submission->attachment_path);
        Storage::disk('public')->assertExists($submission->attachment_path);

        // Mentor grades submission with main score 88 + bonus 8 = 96
        $grade = StudentGrade::create([
            'exam_id' => $exam->id,
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'graded_by' => $superAdmin->id,
            'score' => 88,
            'bonus_score' => 8,
            'feedback' => 'Sangat baik + bonus keaktifan.',
            'graded_at' => now(),
        ]);

        $this->assertEquals(96.0, $grade->effectiveScore());
    }

    public function test_custom_certificate_format_six_tier_predicates_bulk_generate_and_manual_graduation_sync_alumni(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        // 1. Configure custom format & verify 6-tier default predicates
        app(SiteSettingService::class)->setMany([
            'certificate_number_format' => 'MIQA/{BATCH}/{YEAR}/{MONTH}/{SEQ}',
        ], 'certificate');

        $service = app(CertificateIssuanceService::class);
        $this->assertCount(6, $service->predicateRules());
        $this->assertSame('Mumtaz Syaraf (Cumlaude)', $service->resolvePredicate(97.0, 95.0));
        $this->assertSame('Mumtaz', $service->resolvePredicate(92.0, 88.0));
        $this->assertSame('Jayyid Jiddan', $service->resolvePredicate(84.0, 82.0));
        $this->assertSame('Jayyid', $service->resolvePredicate(75.0, 76.0));
        $this->assertSame('Maqbul (Lulus Bersyarat)', $service->resolvePredicate(65.0, 72.0));
        $this->assertSame('Lulus Partisipasi', $service->resolvePredicate(55.0, 62.0));

        // 2. Create 2 fresh students in the batch for Bulk Generate
        $studentA = User::factory()->create(['name' => 'Peserta Bulk A']);
        $studentA->assignRole('miqans');
        $enrollA = Enrollment::create([
            'user_id' => $studentA->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'bonus_score' => 5.0,
            'enrolled_at' => now(),
        ]);

        $studentB = User::factory()->create(['name' => 'Peserta Manual B']);
        $studentB->assignRole('miqans');
        $enrollB = Enrollment::create([
            'user_id' => $studentB->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // Bulk generate for batch
        $bulkResult = $service->bulkIssueForBatch($batch, $superAdmin, 'Lulus Batch Massal');
        $this->assertGreaterThanOrEqual(2, $bulkResult['issued_count']);

        $certA = Certificate::where('enrollment_id', $enrollA->id)->firstOrFail();
        $this->assertStringStartsWith('MIQA/' . strtoupper($batch->code) . '/' . now()->format('Y') . '/' . now()->format('m') . '/', $certA->certificate_number);
        $this->assertSame('graduated', $enrollA->fresh()->status);

        // Idempotent re-run does not duplicate AlumniProfile or Certificate
        $service->bulkIssueForBatch($batch, $superAdmin, 'Lulus Batch Massal');
        $this->assertSame(1, AlumniProfile::where('user_id', $studentA->id)->count());
        $this->assertSame(1, Certificate::where('enrollment_id', $enrollA->id)->count());

        // 3. Manual graduation with custom final_score=96, bonus_score=4, attendance=95 -> Mumtaz Syaraf (Cumlaude)
        $certB = $service->issueForEnrollment(
            enrollment: $enrollB,
            notes: 'Lulus manual dengan prestasi cumlaude.',
            issuedBy: $superAdmin,
            overrideFinalScore: 96.0,
            overrideBonusScore: 4.0,
            overrideAttendanceRate: 95.0,
        );

        $this->assertSame('Mumtaz Syaraf (Cumlaude)', $certB->predicate);
        $this->assertEquals(96.0, (float) $certB->final_score);
        $this->assertEquals(4.0, (float) $certB->bonus_score);
        $this->assertSame('graduated', $enrollB->fresh()->status);
        $this->assertDatabaseHas('alumni_profiles', ['user_id' => $studentB->id]);

        $alumniGroup = CommunityGroup::where('type', 'alumni')->first();
        $this->assertNotNull($alumniGroup);
        $this->assertDatabaseHas('community_group_members', [
            'community_group_id' => $alumniGroup->id,
            'user_id' => $studentA->id,
        ]);
        $this->assertDatabaseHas('community_group_members', [
            'community_group_id' => $alumniGroup->id,
            'user_id' => $studentB->id,
        ]);

        // CertificateResource query only shows batch_class certificates
        $this->assertTrue(CertificateResource::getEloquentQuery()->where('id', $certB->id)->exists());
    }
}
