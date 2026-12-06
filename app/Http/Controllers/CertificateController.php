<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\User;
use App\Services\CertificateIssuanceService;
use App\Services\NimGeneratorService;
use App\Services\SiteSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class CertificateController extends Controller
{
    /**
     * Public verification page for a graduation e-certificate (GET /verify/{certificate_number}).
     */
    public function verify(string $certificate_number): View|Response
    {
        $normalized = strtoupper(trim($certificate_number));

        $certificate = Certificate::with(['user', 'product', 'batch.ketuaProtokoler', 'issuer'])
            ->whereRaw('UPPER(certificate_number) = ?', [$normalized])
            ->first();

        if (! $certificate) {
            return response()->view('certificates.verify', [
                'verified' => false,
                'searchedNumber' => $certificate_number,
                'certificate' => null,
            ], 404);
        }

        return view('certificates.verify', [
            'verified' => true,
            'searchedNumber' => $certificate->certificate_number,
            'certificate' => $certificate,
        ]);
    }

    /**
     * Download E-Certificate PDF (landscape A4) — authorized only for certificate owner or internal staff.
     */
    public function downloadCertificate(
        Certificate $certificate,
        CertificateIssuanceService $certService,
        SiteSettingService $siteSettings,
        NimGeneratorService $nimService
    ): Response {
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_unless($this->canAccessStudentDocument($actor, (int) $certificate->user_id), 403);

        $certificate->loadMissing(['user', 'product.creator', 'batch.ketuaProtokoler', 'issuer']);

        if ($certificate->user) {
            $nimService->ensureAssigned($certificate->user);
        }

        $verifyUrl = route('certificates.verify', $certificate->certificate_number);
        $qrDataUri = $certService->qrDataUri($verifyUrl);
        $logoDataUri = $certService->brandLogoDataUri();

        $pdf = Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate,
            'student' => $certificate->user,
            'product' => $certificate->product,
            'batch' => $certificate->batch,
            'verifyUrl' => $verifyUrl,
            'qrDataUri' => $qrDataUri,
            'logoDataUri' => $logoDataUri,
            'brandName' => (string) $siteSettings->get('brand_name', 'My MIQANS'),
            'brandTagline' => (string) $siteSettings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna"),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("Sertifikat-{$certificate->certificate_number}.pdf");
    }

    /**
     * Download Batch Academic Transcript / Report Card PDF (portrait A4) — authorized only for owner or internal staff.
     */
    public function downloadTranscript(
        Enrollment $enrollment,
        CertificateIssuanceService $certService,
        SiteSettingService $siteSettings,
        NimGeneratorService $nimService
    ): Response {
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_unless($this->canAccessStudentDocument($actor, (int) $enrollment->user_id), 403);

        $enrollment->loadMissing([
            'user',
            'product',
            'batch.ketuaProtokoler',
            'certificate',
            'studentGrades.exam',
            'studentGrades.grader',
        ]);

        if ($enrollment->user) {
            $nimService->ensureAssigned($enrollment->user);
        }

        $attendanceSummary = $enrollment->attendanceSummary();
        $averageScore = $enrollment->averageScore() ?? 0.0;
        $predicate = $enrollment->certificate?->predicate ?? $certService->resolvePredicate((float) $averageScore);

        $exams = Exam::with([
            'studentGrades' => fn ($q) => $q->where('user_id', $enrollment->user_id)->with('grader'),
            'submissions' => fn ($q) => $q->where('user_id', $enrollment->user_id),
        ])
            ->when(
                $enrollment->batch_id,
                fn ($q) => $q->where('batch_id', $enrollment->batch_id),
                fn ($q) => $q->where('product_id', $enrollment->product_id)
            )
            ->orderBy('id', 'asc')
            ->get();

        $logoDataUri = $certService->brandLogoDataUri();

        $pdf = Pdf::loadView('pdf.transcript', [
            'enrollment' => $enrollment,
            'student' => $enrollment->user,
            'product' => $enrollment->product,
            'batch' => $enrollment->batch,
            'certificate' => $enrollment->certificate,
            'attendanceSummary' => $attendanceSummary,
            'averageScore' => $averageScore,
            'predicate' => $predicate,
            'exams' => $exams,
            'logoDataUri' => $logoDataUri,
            'brandName' => (string) $siteSettings->get('brand_name', 'My MIQANS'),
            'brandTagline' => (string) $siteSettings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna"),
        ])->setPaper('a4', 'portrait');

        $nimSlug = $enrollment->user?->nim ?? "ENR-{$enrollment->id}";

        return $pdf->download("Rapor-Transkrip-{$nimSlug}.pdf");
    }

    /**
     * Check if the authenticated user is the owner of the document or holds an internal staff role.
     */
    protected function canAccessStudentDocument(?User $actor, int $ownerUserId): bool
    {
        if (! $actor) {
            return false;
        }

        if ((int) $actor->id === $ownerUserId) {
            return true;
        }

        return $actor->hasAnyRole(User::INTERNAL_ROLES);
    }
}
