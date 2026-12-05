<?php

namespace App\Services;

use App\Models\AlumniProfile;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Auth;

class CertificateIssuanceService
{
    /**
     * Issue or update a graduation e-certificate for the given enrollment idempotently,
     * calculating attendance rate, final score, and predicate automatically, and marking
     * the enrollment as 'graduated'.
     */
    public function issueForEnrollment(
        Enrollment $enrollment,
        ?string $notes = null,
        ?User $issuedBy = null
    ): Certificate {
        $enrollment->loadMissing(['user', 'product', 'batch']);

        if ($enrollment->user) {
            app(NimGeneratorService::class)->ensureAssigned($enrollment->user);
        }

        $isElearning = ! $enrollment->isIntensiveBatch();

        $attendanceSummary = $enrollment->attendanceSummary();
        $attendanceRate = $isElearning
            ? (float) $enrollment->getProgressPercentage()
            : (float) ($attendanceSummary['percentage'] ?? 0.0);

        $averageScore = $enrollment->averageScore();
        $finalScore = $averageScore !== null
            ? (float) $averageScore
            : ($isElearning ? 100.0 : 0.0);

        $predicate = $this->resolvePredicate($finalScore);

        $enrollment->update([
            'status' => 'graduated',
        ]);

        if ($enrollment->user_id) {
            AlumniProfile::firstOrCreate(
                ['user_id' => $enrollment->user_id],
                [
                    'graduation_batch' => $enrollment->batch?->name ?? $enrollment->product?->name,
                    'is_directory_visible' => true,
                    'verified_at' => now(),
                ]
            );

            if ($enrollment->user) {
                app(CommunityMembershipService::class)->syncAlumniGroup($enrollment->user->fresh());
            }
        }

        $existing = Certificate::where('enrollment_id', $enrollment->id)->first();
        $certificateNumber = $existing?->certificate_number ?? $this->generateNextCertificateNumber();

        return Certificate::updateOrCreate(
            ['enrollment_id' => $enrollment->id],
            [
                'certificate_number' => $certificateNumber,
                'user_id' => $enrollment->user_id,
                'product_id' => $enrollment->product_id,
                'batch_id' => $enrollment->batch_id,
                'final_score' => $finalScore,
                'attendance_rate' => $attendanceRate,
                'predicate' => $predicate,
                'notes' => $notes !== null ? $notes : $existing?->notes,
                'issued_at' => $existing?->issued_at ?? now(),
                'issued_by' => $issuedBy?->id ?? Auth::id() ?? $existing?->issued_by,
            ]
        );
    }

    /**
     * Automatically issue an E-Learning graduation certificate idempotently when the enrollment
     * reaches 100% material completion (and passes optional published quizzes if any exist).
     */
    public function issueIfEligibleForElearning(Enrollment $enrollment): ?Certificate
    {
        $enrollment->loadMissing(['product', 'certificate']);

        if ($enrollment->isIntensiveBatch()) {
            return null;
        }

        if ($enrollment->certificate) {
            return $enrollment->certificate;
        }

        if (! $enrollment->isEligibleForElearningCertificate()) {
            return null;
        }

        return $this->issueForEnrollment(
            enrollment: $enrollment,
            notes: 'Lulus program E-Learning Mandiri My MIQANS (100% materi selesai).',
            issuedBy: null,
        );
    }

    /**
     * Resolve graduation predicate based on final score.
     */
    public function resolvePredicate(float $finalScore): string
    {
        if ($finalScore >= 90) {
            return 'Mumtaz';
        }

        if ($finalScore >= 80) {
            return 'Jayyid Jiddan';
        }

        if ($finalScore >= 70) {
            return 'Jayyid';
        }

        return 'Lulus';
    }

    /**
     * Generate sequential unique certificate number formatted as CERT-MIQA-YYYY-0001.
     */
    public function generateNextCertificateNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "CERT-MIQA-{$year}-";

        $latest = Certificate::query()
            ->where('certificate_number', 'like', "{$prefix}%")
            ->orderByDesc('certificate_number')
            ->value('certificate_number');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/^CERT-MIQA-\d{4}-(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = sprintf('%s%04d', $prefix, $nextNumber);
            $exists = Certificate::where('certificate_number', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Generate a base64 SVG data URI for QR code verification in DomPDF.
     */
    public function qrDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'imageBase64' => true,
            'svgAddXmlHeader' => true,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'connectPaths' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }

    /**
     * Resolve base64 data URI for the MIQA brand logo so DomPDF renders it reliably without HTTP calls.
     * Returns an SVG data URI fallback when PHP GD extension is not enabled so DomPDF never throws "The PHP GD extension is required".
     */
    public function brandLogoDataUri(): ?string
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="48" viewBox="0 0 160 48">'
                . '<rect width="160" height="48" rx="8" fill="#061E3A" stroke="#D4AF37" stroke-width="2"/>'
                . '<text x="80" y="31" font-family="DejaVu Sans, sans-serif" font-size="18" font-weight="bold" fill="#F4D57B" text-anchor="middle">MIQANS</text>'
                . '</svg>';

            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        }

        $settings = app(SiteSettingService::class);
        $customLogo = $settings->get('brand_logo');

        $candidates = [];
        if (is_string($customLogo) && filled($customLogo) && ! str_starts_with($customLogo, 'http')) {
            $candidates[] = storage_path('app/public/' . ltrim($customLogo, '/'));
        }
        $candidates[] = public_path('images/logo-miqa.png');

        foreach ($candidates as $filePath) {
            if (is_file($filePath) && is_readable($filePath)) {
                $mime = mime_content_type($filePath) ?: 'image/png';
                $base64 = base64_encode((string) file_get_contents($filePath));

                return "data:{$mime};base64,{$base64}";
            }
        }

        return null;
    }
}
