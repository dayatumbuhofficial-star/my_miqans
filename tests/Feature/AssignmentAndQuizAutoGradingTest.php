<?php

namespace Tests\Feature;

use App\Filament\Resources\Exams\Pages\EditExam;
use App\Filament\Resources\Exams\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\Exams\RelationManagers\SubmissionsRelationManager;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\StudentGrade;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AssignmentAndQuizAutoGradingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_student_submits_online_assignment_and_mentor_grades_it_in_admin_panel(): void
    {
        Storage::fake('public');

        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $mentor = User::where('email', 'mentor@miqa.web.id')->firstOrFail();
        $enrollment = Enrollment::where('user_id', $student->id)->firstOrFail();

        $assignment = Exam::where('type', 'assignment')
            ->where('title', 'Tugas Praktik Rekaman Video 2 Menit')
            ->firstOrFail();

        // 1. Student submits online assignment (text + link + PDF attachment)
        $pdfFile = UploadedFile::fake()->create('naskah-dakwah-2menit.pdf', 150, 'application/pdf');

        $response = $this->actingAs($student)
            ->from("/miqans/enrollments/{$enrollment->id}")
            ->post(route('miqans.exams.assignment.submit', $assignment), [
                'submission_text' => 'Berikut naskah muqaddimah dakwah saya beserta dalil QS. Al-Ahzab ayat 70.',
                'submission_url' => 'https://drive.google.com/file/d/demo-video-miqans/view',
                'attachment' => $pdfFile,
            ]);

        $response->assertRedirect("/miqans/enrollments/{$enrollment->id}");

        $submission = ExamSubmission::where('exam_id', $assignment->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertEquals('submitted', $submission->status);
        $this->assertEquals('https://drive.google.com/file/d/demo-video-miqans/view', $submission->submission_url);
        $this->assertNotNull($submission->attachment_path);
        Storage::disk('public')->assertExists($submission->attachment_path);

        // 2. Mentor grades the submission via SubmissionsRelationManager action 'grade_submission'
        $this->flushSession();
        $this->actingAs($mentor);

        Livewire::test(SubmissionsRelationManager::class, [
            'ownerRecord' => $assignment,
            'pageClass' => EditExam::class,
        ])
            ->callTableAction('grade_submission', $submission, data: [
                'score' => 94.5,
                'feedback' => 'Alhamdulillah, intonasi video sangat baik dan naskah terstruktur rapi.',
            ])
            ->assertHasNoTableActionErrors();

        $submission->refresh();
        $this->assertEquals('graded', $submission->status);

        $grade = StudentGrade::where('exam_id', $assignment->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertEquals(94.50, (float) $grade->score);
        $this->assertEquals($mentor->id, $grade->graded_by);
        $this->assertStringContainsString('intonasi video sangat baik', (string) $grade->feedback);
    }

    public function test_student_takes_interactive_quiz_auto_grades_accurately_and_blocks_duplicate_submission(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $quiz = Exam::with('questions')
            ->where('type', 'quiz')
            ->where('title', "Kuis Evaluasi Dasar Public Speaking Qur'ani")
            ->firstOrFail();

        $this->assertCount(3, $quiz->questions);

        // 1. Student opens the interactive quiz page -> 200 OK
        $this->actingAs($student)
            ->get(route('miqans.exams.quiz.show', $quiz))
            ->assertStatus(200)
            ->assertSee($quiz->title)
            ->assertSee('Submit Kuis & Lihat Nilai Otomatis', false);

        // 2. Student submits answers: Q1 correct ('a', 30 pts), Q2 correct ('b', 35 pts), Q3 wrong ('a' instead of 'c', 35 pts)
        // Expected score = (65 / 100) * 100 = 65.00
        $q1 = $quiz->questions[0];
        $q2 = $quiz->questions[1];
        $q3 = $quiz->questions[2];

        $submitResponse = $this->actingAs($student)
            ->post(route('miqans.exams.quiz.submit', $quiz), [
                'answers' => [
                    $q1->id => 'a',
                    $q2->id => 'b',
                    $q3->id => 'a',
                ],
            ]);

        $submitResponse->assertRedirect(route('miqans.exams.quiz.show', $quiz));

        $submission = ExamSubmission::where('exam_id', $quiz->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertEquals('graded', $submission->status);
        $this->assertEquals(65.00, (float) $submission->auto_score);
        $this->assertEquals(2, $submission->answers_json['correct_count']);
        $this->assertEquals(1, $submission->answers_json['wrong_count']);
        $this->assertFalse($submission->answers_json['passed']);

        $grade = StudentGrade::where('exam_id', $quiz->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertEquals(65.00, (float) $grade->score);

        // 3. Attempting to submit the same quiz a second time is blocked and preserves original score
        $secondSubmit = $this->actingAs($student)
            ->post(route('miqans.exams.quiz.submit', $quiz), [
                'answers' => [
                    $q1->id => 'a',
                    $q2->id => 'b',
                    $q3->id => 'c',
                ],
            ]);

        $secondSubmit->assertRedirect(route('miqans.exams.quiz.show', $quiz));
        $this->assertEquals(65.00, (float) $submission->fresh()->auto_score);
        $this->assertEquals(
            1,
            ExamSubmission::where('exam_id', $quiz->id)->where('user_id', $student->id)->count()
        );
    }

    public function test_exam_resource_and_student_enrollment_portal_pages_respond_200_ok(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $enrollment = Enrollment::where('user_id', $student->id)->firstOrFail();

        $quiz = Exam::where('type', 'quiz')->firstOrFail();
        $assignment = Exam::where('type', 'assignment')->firstOrFail();

        // Admin / Mentor ExamResource index & edit pages
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('exams'))
            ->assertStatus(200)
            ->assertSee($quiz->title)
            ->assertSee($assignment->title);

        $this->actingAs($superAdmin)
            ->get($this->adminUrl("exams/{$quiz->id}/edit"))
            ->assertStatus(200)
            ->assertSee('Daftar Soal Kuis Pilihan Ganda');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl("exams/{$assignment->id}/edit"))
            ->assertStatus(200)
            ->assertSee('Kiriman Tugas & Hasil Pengerjaan Kuis Murid');

        // QuestionsRelationManager only visible for 'quiz'
        $this->assertTrue(QuestionsRelationManager::canViewForRecord($quiz, EditExam::class));
        $this->assertFalse(QuestionsRelationManager::canViewForRecord($assignment, EditExam::class));

        // Student ViewEnrollment page shows both Assignment form and Quiz button
        $this->flushSession();
        $this->actingAs($student)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee($quiz->title)
            ->assertSee('Mulai Kuis')
            ->assertSee($assignment->title)
            ->assertSee('Kumpulkan Tugas');
    }
}
