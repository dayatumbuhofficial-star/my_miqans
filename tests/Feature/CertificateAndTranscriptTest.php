<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\LearningSession;
use App\Models\User;
use App\Services\CertificateIssuanceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CertificateAndTranscriptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_issuing_certificate_graduates_enrollment_and_calculates_predicate_and_number(): void
    {
        $ketuaProtokoler = User::where('email', 'ketua.protokoler@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $enrollment = Enrollment::where('user_id', $student->id)->firstOrFail();
        $session = LearningSession::where('batch_id', $enrollment->batch_id)->firstOrFail();

        // Mark student present in the session so attendance rate = 100%
        Attendance::updateOrCreate(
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

        // Seeded DemoAcademicSeeder gave student a score of 92.50 (>= 90 -> Mumtaz)
        $service = app(CertificateIssuanceService::class);
        $certificate = $service->issueForEnrollment(
            enrollment: $enrollment,
            notes: 'MasyaAllah, lulus dengan predikat sangat memuaskan.',
            issuedBy: $ketuaProtokoler,
        );

        $enrollment->refresh();
        $this->assertEquals('graduated', $enrollment->status);
        $this->assertMatchesRegularExpression('/^CERT-MIQA-[A-Z0-9-]+-\d{4}-\d{4}$/', $certificate->certificate_number);
        $this->assertEquals(92.50, (float) $certificate->final_score);
        $this->assertEquals(100.00, (float) $certificate->attendance_rate);
        $this->assertEquals('Mumtaz', $certificate->predicate);
        $this->assertEquals($ketuaProtokoler->id, $certificate->issued_by);

        // Calling issueForEnrollment a second time is idempotent and keeps the same certificate_number
        $reissued = $service->issueForEnrollment($enrollment, 'Catatan diperbarui.');
        $this->assertEquals($certificate->id, $reissued->id);
        $this->assertEquals($certificate->certificate_number, $reissued->certificate_number);
        $this->assertEquals('Catatan diperbarui.', $reissued->notes);
    }

    public function test_certificate_and_transcript_pdf_downloads_respond_200_application_pdf_for_owner_and_403_for_other_student(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $enrollment = Enrollment::where('user_id', $student->id)->firstOrFail();

        $certificate = app(CertificateIssuanceService::class)->issueForEnrollment($enrollment);

        $otherStudent = User::create([
            'name' => 'Peserta Lain',
            'email' => 'peserta.lain@miqa.web.id',
            'password' => Hash::make('password'),
        ]);
        $otherStudent->assignRole('miqans');

        // 1. Owner can download E-Certificate PDF (200 OK + application/pdf)
        $certPdfResponse = $this->actingAs($student)
            ->get(route('miqans.certificates.download', $certificate));

        $certPdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $certPdfResponse->headers->get('content-type'));

        // 2. Owner can download Batch Transcript PDF (200 OK + application/pdf)
        $transcriptPdfResponse = $this->actingAs($student)
            ->get(route('miqans.enrollments.transcript', $enrollment));

        $transcriptPdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $transcriptPdfResponse->headers->get('content-type'));

        // 3. Student Certificates & Transcripts page in /miqans responds 200 OK
        $this->actingAs($student)
            ->get('/miqans/certificates-and-transcripts')
            ->assertStatus(200)
            ->assertSee($certificate->certificate_number)
            ->assertSee('Unduh E-Sertifikat (PDF)');

        // 4. Another student is forbidden (403) from downloading this student's certificate & transcript
        $this->flushSession();
        $this->actingAs($otherStudent)
            ->get(route('miqans.certificates.download', $certificate))
            ->assertStatus(403);

        $this->actingAs($otherStudent)
            ->get(route('miqans.enrollments.transcript', $enrollment))
            ->assertStatus(403);
    }

    public function test_public_certificate_verification_page_responds_200_with_student_nim_and_predicate_and_404_when_invalid(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $enrollment = Enrollment::where('user_id', $student->id)->firstOrFail();

        $certificate = app(CertificateIssuanceService::class)->issueForEnrollment($enrollment);

        // Public verification page works without login
        $verifyResponse = $this->get(route('certificates.verify', $certificate->certificate_number));

        $verifyResponse->assertStatus(200)
            ->assertSee('Terverifikasi Asli')
            ->assertSee($certificate->certificate_number)
            ->assertSee($student->name)
            ->assertSee($student->nim)
            ->assertSee($certificate->predicate);

        // Invalid certificate number returns 404
        $invalidResponse = $this->get(route('certificates.verify', 'CERT-MIQA-INVALID-9999'));
        $invalidResponse->assertStatus(404)
            ->assertSee('Sertifikat Tidak Ditemukan');
    }
}
