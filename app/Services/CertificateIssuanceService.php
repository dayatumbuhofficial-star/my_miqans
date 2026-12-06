<?php

namespace App\Services;

use App\Models\AlumniProfile;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Auth;

class CertificateIssuanceService
{
    public const DEFAULT_NUMBER_FORMAT = 'CERT-MIQA-{BATCH}-{YEAR}-{SEQ}';

    /**
     * Default 6-tier graduation predicate rules based on final score & minimum attendance percentage.
     *
     * @return list<array{name: string, min_score: float, max_score: float, min_attendance: float}>
     */
    public static function defaultPredicateRules(): array
    {
        return [
            ['name' => 'Mumtaz Syaraf (Cumlaude)', 'min_score' => 95.0, 'max_score' => 100.0, 'min_attendance' => 90.0],
            ['name' => 'Mumtaz', 'min_score' => 90.0, 'max_score' => 94.99, 'min_attendance' => 85.0],
            ['name' => 'Jayyid Jiddan', 'min_score' => 80.0, 'max_score' => 89.99, 'min_attendance' => 80.0],
            ['name' => 'Jayyid', 'min_score' => 70.0, 'max_score' => 79.99, 'min_attendance' => 75.0],
            ['name' => 'Maqbul (Lulus Bersyarat)', 'min_score' => 60.0, 'max_score' => 69.99, 'min_attendance' => 70.0],
            ['name' => 'Lulus Partisipasi', 'min_score' => 50.0, 'max_score' => 59.99, 'min_attendance' => 60.0],
        ];
    }

    /**
     * Fetch active predicate rules from settings (sorted descending by min_score).
     *
     * @return list<array{name: string, min_score: float, max_score: float, min_attendance: float}>
     */
    public function predicateRules(): array
    {
        $raw = app(SiteSettingService::class)->array('certificate_predicate_rules', self::defaultPredicateRules());
        $normalized = [];

        foreach ($raw as $rule) {
            if (! is_array($rule) || blank($rule['name'] ?? null)) {
                continue;
            }
            $normalized[] = [
                'name' => trim((string) $rule['name']),
                'min_score' => (float) ($rule['min_score'] ?? 0),
                'max_score' => (float) ($rule['max_score'] ?? 100),
                'min_attendance' => (float) ($rule['min_attendance'] ?? 0),
            ];
        }

        if ($normalized === []) {
            $normalized = self::defaultPredicateRules();
        }

        usort($normalized, fn (array $a, array $b): int => $b['min_score'] <=> $a['min_score']);

        return $normalized;
    }

    /**
     * Fetch configured certificate number format template.
     */
    public function numberFormat(): string
    {
        $format = trim((string) app(SiteSettingService::class)->get('certificate_number_format', self::DEFAULT_NUMBER_FORMAT));

        return filled($format) ? $format : self::DEFAULT_NUMBER_FORMAT;
    }

    /**
     * Preview what a certificate number looks like for a given format template.
     */
    public function previewCertificateNumber(?string $format = null, ?string $batchCode = 'B9', int $seq = 1): string
    {
        $template = filled($format) ? trim((string) $format) : $this->numberFormat();
        $cleanBatch = $this->sanitizeBatchCode($batchCode);

        $rendered = str_replace(
            ['{BATCH}', '{YEAR}', '{MONTH}', '{SEQ}'],
            [$cleanBatch, now()->format('Y'), now()->format('m'), sprintf('%04d', $seq)],
            $template
        );

        if (! str_contains($template, '{SEQ}')) {
            $rendered .= '-' . sprintf('%04d', $seq);
        }

        return $rendered;
    }

    /**
     * Issue or update a graduation e-certificate for the given enrollment idempotently,
     * calculating attendance rate, final score (including bonus), and predicate automatically,
     * marking the enrollment as 'graduated', and syncing AlumniProfile + # Forum Alumni MIQANS.
     */
    public function issueForEnrollment(
        Enrollment $enrollment,
        ?string $notes = null,
        ?User $issuedBy = null,
        ?float $overrideFinalScore = null,
        ?float $overrideBonusScore = null,
        ?float $overrideAttendanceRate = null,
        ?string $overridePredicate = null
    ): Certificate {
        $enrollment->loadMissing(['user', 'product', 'batch']);

        if ($enrollment->user) {
            app(NimGeneratorService::class)->ensureAssigned($enrollment->user);
        }

        $isElearning = ! $enrollment->isIntensiveBatch();

        $attendanceSummary = $enrollment->attendanceSummary();
        $computedAttendance = $isElearning
            ? (float) $enrollment->getProgressPercentage()
            : (float) ($attendanceSummary['percentage'] ?? 0.0);
        $attendanceRate = $overrideAttendanceRate !== null
            ? round(max(0.0, min(100.0, $overrideAttendanceRate)), 2)
            : $computedAttendance;

        $bonusScore = $overrideBonusScore !== null
            ? round(max(0.0, $overrideBonusScore), 2)
            : (float) ($enrollment->bonus_score ?? 0.0);

        $averageScore = $enrollment->averageScore();
        $baseScore = $averageScore !== null
            ? (float) $averageScore
            : ($isElearning ? 100.0 : 0.0);

        $finalScore = $overrideFinalScore !== null
            ? round(max(0.0, min(100.0, $overrideFinalScore)), 2)
            : round(min(100.0, $baseScore + $bonusScore), 2);

        $predicate = filled($overridePredicate)
            ? trim((string) $overridePredicate)
            : $this->resolvePredicate($finalScore, $attendanceRate);

        $enrollmentUpdate = ['status' => 'graduated'];
        if ($overrideBonusScore !== null) {
            $enrollmentUpdate['bonus_score'] = $bonusScore;
        }
        $enrollment->update($enrollmentUpdate);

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
        $certificateNumber = $existing?->certificate_number ?? $this->generateNextCertificateNumber($enrollment->batch?->code);

        return Certificate::updateOrCreate(
            ['enrollment_id' => $enrollment->id],
            [
                'certificate_number' => $certificateNumber,
                'user_id' => $enrollment->user_id,
                'product_id' => $enrollment->product_id,
                'batch_id' => $enrollment->batch_id,
                'final_score' => $finalScore,
                'bonus_score' => $bonusScore,
                'attendance_rate' => $attendanceRate,
                'predicate' => $predicate,
                'notes' => $notes !== null ? $notes : $existing?->notes,
                'issued_at' => $existing?->issued_at ?? now(),
                'issued_by' => $issuedBy?->id ?? Auth::id() ?? $existing?->issued_by,
            ]
        );
    }

    /**
     * Bulk graduate and issue certificates for all active/graduated Intensive enrollments in a Batch.
     *
     * @return array{issued_count: int, certificates: list<Certificate>}
     */
    public function bulkIssueForBatch(Batch $batch, ?User $issuedBy = null, ?string $defaultNotes = null): array
    {
        $enrollments = Enrollment::with(['user', 'product', 'batch'])
            ->where('batch_id', $batch->id)
            ->whereIn('status', ['active', 'graduated'])
            ->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
            ->orderBy('id')
            ->get();

        $certificates = [];
        foreach ($enrollments as $enrollment) {
            $certificates[] = $this->issueForEnrollment(
                enrollment: $enrollment,
                notes: $defaultNotes,
                issuedBy: $issuedBy,
            );
        }

        return [
            'issued_count' => count($certificates),
            'certificates' => $certificates,
        ];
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
     * Resolve graduation predicate based on final score and optional attendance percentage
     * using Admin-configurable predicate rules.
     */
    public function resolvePredicate(float $finalScore, ?float $attendanceRate = null): string
    {
        $rules = $this->predicateRules();

        // First pass: exact min/max range & attendance check
        foreach ($rules as $rule) {
            $meetsScore = $finalScore >= $rule['min_score'] && $finalScore <= $rule['max_score'];
            $meetsAttendance = $attendanceRate === null || $attendanceRate >= $rule['min_attendance'];

            if ($meetsScore && $meetsAttendance) {
                return $rule['name'];
            }
        }

        // Second pass: if score exceeded a higher tier's min_score but attendance was below its threshold,
        // fall down to the highest tier whose min_score and min_attendance are both satisfied.
        foreach ($rules as $rule) {
            $meetsScore = $finalScore >= $rule['min_score'];
            $meetsAttendance = $attendanceRate === null || $attendanceRate >= $rule['min_attendance'];

            if ($meetsScore && $meetsAttendance) {
                return $rule['name'];
            }
        }

        return 'Lulus';
    }

    /**
     * Generate sequential unique certificate number using the Admin-configured format template.
     */
    public function generateNextCertificateNumber(?string $batchCode = null): string
    {
        $template = $this->numberFormat();
        $cleanBatch = $this->sanitizeBatchCode($batchCode);
        $year = now()->format('Y');
        $month = now()->format('m');

        $seq = 1;
        $basePrefix = str_replace(
            ['{BATCH}', '{YEAR}', '{MONTH}'],
            [$cleanBatch, $year, $month],
            explode('{SEQ}', $template)[0]
        );

        $existingCount = Certificate::where('certificate_number', 'like', "{$basePrefix}%")->count();
        if ($existingCount > 0) {
            $seq = $existingCount + 1;
        }

        do {
            $candidate = $this->previewCertificateNumber($template, $cleanBatch, $seq);
            $exists = Certificate::where('certificate_number', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    protected function sanitizeBatchCode(?string $batchCode): string
    {
        $cleaned = preg_replace('/[^A-Z0-9-]/', '', strtoupper(trim((string) $batchCode)));

        return filled($cleaned) ? $cleaned : 'GEN';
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
