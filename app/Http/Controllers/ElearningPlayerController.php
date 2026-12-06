<?php

namespace App\Http\Controllers;

use App\Filament\Miqans\Resources\Enrollments\EnrollmentResource;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialCompletion;
use App\Models\User;
use App\Services\CertificateIssuanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ElearningPlayerController extends Controller
{
    /**
     * Authorize owner of enrollment or super_admin.
     */
    protected function authorizeEnrollment(Enrollment $enrollment): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $isOwner = (int) $enrollment->user_id === (int) $user->id;
        $isSuperAdmin = $user->hasRole('super_admin');

        abort_unless($isOwner || $isSuperAdmin, 403, 'Anda tidak memiliki akses ke kelas ini.');
    }

    /**
     * Convert YouTube / Vimeo / Google Drive URLs into responsive embed URLs.
     */
    public static function resolveVideoEmbedUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $trimmed = trim($url);

        // YouTube watch?v=..., youtu.be/..., youtube.com/embed/..., youtube.com/shorts/...
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $trimmed, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1] . '?rel=0';
        }

        // Vimeo
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $trimmed, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1];
        }

        // Google Drive (/file/d/{id}/view or /preview)
        if (preg_match('~drive\.google\.com/file/d/([A-Za-z0-9_-]+)~i', $trimmed, $matches)) {
            return 'https://drive.google.com/file/d/' . $matches[1] . '/preview';
        }

        return null;
    }

    /**
     * Resolve a PDF URL: supports both external http(s) URLs and local public disk storage paths.
     */
    public static function resolvePdfUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $trimmed = trim($path);
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        return asset('storage/' . ltrim($trimmed, '/'));
    }

    /**
     * Display Focus Mode Lesson Player (/miqans/learn/{enrollment}/{material?}).
     */
    public function show(Enrollment $enrollment, ?LearningMaterial $material = null): View|RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);

        $enrollment->loadMissing(['product.category', 'product.creator', 'certificate']);

        $sessions = $enrollment->orderedLearningSessions();
        $orderedMaterials = $sessions->flatMap(fn ($s) => $s->materials)->values();

        if ($orderedMaterials->isEmpty()) {
            return redirect()
                ->to(url("/miqans/enrollments/{$enrollment->id}"))
                ->with('error', 'Kelas ini belum memiliki materi pembelajaran.');
        }

        $currentMaterial = null;
        if ($material) {
            $currentMaterial = $orderedMaterials->firstWhere('id', $material->id);
        }

        if (! $currentMaterial) {
            $currentMaterial = $enrollment->getNextMaterial() ?? $orderedMaterials->first();
        }

        $currentIndex = $orderedMaterials->search(fn (LearningMaterial $item): bool => $item->id === $currentMaterial->id);
        $currentIndex = is_int($currentIndex) ? $currentIndex : 0;

        $prevMaterial = $currentIndex > 0 ? $orderedMaterials->get($currentIndex - 1) : null;
        $nextMaterial = $currentIndex < ($orderedMaterials->count() - 1) ? $orderedMaterials->get($currentIndex + 1) : null;

        $currentSession = $sessions->firstWhere('id', $currentMaterial->learning_session_id);

        $completedMaterialIds = $enrollment->materialCompletions()
            ->pluck('learning_material_id')
            ->all();

        $isCurrentCompleted = in_array($currentMaterial->id, $completedMaterialIds, true);
        $totalMaterials = $orderedMaterials->count();
        $completedCount = count(array_intersect($orderedMaterials->pluck('id')->all(), $completedMaterialIds));
        $progressPercentage = $totalMaterials > 0 ? (int) min(100, round(($completedCount / $totalMaterials) * 100)) : 0;

        $videoSource = (string) ($currentMaterial->video_source ?: 'url');
        $embedUrl = ($currentMaterial->type === 'video' && $videoSource === 'url')
            ? self::resolveVideoEmbedUrl($currentMaterial->content_url)
            : null;
        $videoFileUrl = ($currentMaterial->type === 'video' && filled($currentMaterial->video_file_path))
            ? (str_starts_with((string) $currentMaterial->video_file_path, 'http')
                ? (string) $currentMaterial->video_file_path
                : asset('storage/' . ltrim((string) $currentMaterial->video_file_path, '/')))
            : null;
        $videoEmbedCode = ($currentMaterial->type === 'video' && filled($currentMaterial->video_embed_code))
            ? (string) $currentMaterial->video_embed_code
            : null;
        $pdfUrl = $currentMaterial->type === 'pdf'
            ? self::resolvePdfUrl($currentMaterial->content_url)
            : null;

        $exams = Exam::with([
            'studentGrades' => fn ($q) => $q->where('user_id', $enrollment->user_id),
        ])
            ->where('is_published', true)
            ->when(
                $enrollment->batch_id,
                fn ($q) => $q->where('batch_id', $enrollment->batch_id),
                fn ($q) => $q->where('product_id', $enrollment->product_id)
            )
            ->orderBy('id', 'asc')
            ->get();

        return view('miqans.learn-player', [
            'enrollment' => $enrollment,
            'sessions' => $sessions,
            'currentSession' => $currentSession,
            'currentMaterial' => $currentMaterial,
            'currentPosition' => $currentIndex + 1,
            'totalMaterials' => $totalMaterials,
            'completedCount' => $completedCount,
            'progressPercentage' => $progressPercentage,
            'completedMaterialIds' => $completedMaterialIds,
            'isCurrentCompleted' => $isCurrentCompleted,
            'prevMaterial' => $prevMaterial,
            'nextMaterial' => $nextMaterial,
            'embedUrl' => $embedUrl,
            'videoSource' => $videoSource,
            'videoFileUrl' => $videoFileUrl,
            'videoEmbedCode' => $videoEmbedCode,
            'pdfUrl' => $pdfUrl,
            'exams' => $exams,
            'overviewUrl' => url("/miqans/enrollments/{$enrollment->id}"),
        ]);
    }

    /**
     * Mark a material as completed, auto-issue E-Certificate if 100% eligible, and advance to next lesson.
     */
    public function complete(Request $request, Enrollment $enrollment, LearningMaterial $material): RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);

        $orderedMaterials = $enrollment->orderedCurriculumMaterials();
        $currentIndex = $orderedMaterials->search(fn (LearningMaterial $item): bool => $item->id === $material->id);
        abort_unless(is_int($currentIndex), 404, 'Materi tidak ditemukan pada kurikulum kelas ini.');

        LearningMaterialCompletion::firstOrCreate(
            [
                'enrollment_id' => $enrollment->id,
                'learning_material_id' => $material->id,
            ],
            [
                'user_id' => $enrollment->user_id,
                'completed_at' => now(),
            ]
        );

        $issuedCert = app(CertificateIssuanceService::class)->issueIfEligibleForElearning($enrollment->fresh());

        $nextMaterial = $currentIndex < ($orderedMaterials->count() - 1)
            ? $orderedMaterials->get($currentIndex + 1)
            : null;

        if ($nextMaterial) {
            return redirect()
                ->route('miqans.learn', ['enrollment' => $enrollment, 'material' => $nextMaterial->id])
                ->with('success', "Materi \"{$material->title}\" ditandai selesai! Melanjutkan ke materi berikutnya.");
        }

        $message = $issuedCert
            ? "Alhamdulillah! Seluruh materi telah selesai 100% dan E-Sertifikat Anda ({$issuedCert->certificate_number}) telah otomatis diterbitkan!"
            : "Alhamdulillah! Materi \"{$material->title}\" selesai. Pastikan kuis evaluasi kelas juga telah lulus KKM untuk menerbitkan E-Sertifikat.";

        return redirect()
            ->route('miqans.learn', ['enrollment' => $enrollment, 'material' => $material->id])
            ->with('success', $message);
    }
}
