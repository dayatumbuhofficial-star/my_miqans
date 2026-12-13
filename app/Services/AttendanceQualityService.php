<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\User;
use Illuminate\Support\Carbon;

class AttendanceQualityService
{
    public static function isScopedMentor(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->hasRole('mentor')
            && ! $user->hasAnyRole(['super_admin', 'admin_internal', 'ketua_protokoler', 'protokoler']);
    }

    /**
     * @return array{label: string, classes: string}
     */
    public static function qualityBadge(float $rate): array
    {
        if ($rate >= 85.0) {
            return [
                'label' => 'Sangat Baik',
                'classes' => 'bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-200',
            ];
        }

        if ($rate >= 75.0) {
            return [
                'label' => 'Cukup',
                'classes' => 'bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-500/20 dark:text-amber-200',
            ];
        }

        return [
            'label' => 'Perlu Perhatian',
            'classes' => 'bg-rose-100 text-rose-800 border border-rose-300 dark:bg-rose-500/20 dark:text-rose-200',
        ];
    }

    /**
     * Build complete attendance quality analytics (KPIs, by meeting, by material, by MIQANS).
     *
     * @return array<string, mixed>
     */
    public function buildReport(
        ?User $viewer = null,
        ?int $batchId = null,
        ?int $productId = null,
        ?int $mentorId = null,
        ?int $monthNumber = null,
        ?string $attendanceMode = null,
        ?Carbon $dateStart = null,
        ?Carbon $dateEnd = null
    ): array {
        $scopedMentorId = static::isScopedMentor($viewer) ? (int) $viewer->id : $mentorId;

        $sessionsQuery = LearningSession::with(['product', 'batch', 'mentor', 'materials.mentor'])
            ->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($dateStart, fn ($q) => $q->where('scheduled_at', '>=', $dateStart))
            ->when($dateEnd, fn ($q) => $q->where('scheduled_at', '<=', $dateEnd))
            ->when($monthNumber, fn ($q) => $q->where('month_number', $monthNumber))
            ->when($attendanceMode && $attendanceMode !== 'all', fn ($q) => $q->where('attendance_mode', $attendanceMode))
            ->when($scopedMentorId, function ($q) use ($scopedMentorId): void {
                $q->where(function ($sub) use ($scopedMentorId): void {
                    $sub->where('mentor_id', $scopedMentorId)
                        ->orWhereHas('materials', fn ($mq) => $mq->where('mentor_id', $scopedMentorId));
                });
            })
            ->orderBy('month_number')
            ->orderBy('meeting_number')
            ->orderBy('id');

        $sessions = $sessionsQuery->get();
        $sessionIds = $sessions->pluck('id')->all();

        $attendances = Attendance::with(['user', 'learningMaterial.mentor', 'learningSession'])
            ->whereIn('learning_session_id', $sessionIds)
            ->get();

        // Filter attendances when scoped to a specific mentor
        if ($scopedMentorId) {
            $mentorMaterialIds = LearningMaterial::whereIn('learning_session_id', $sessionIds)
                ->where('mentor_id', $scopedMentorId)
                ->pluck('id')
                ->all();

            $mentorSessionIds = $sessions->where('mentor_id', $scopedMentorId)->pluck('id')->all();

            $attendances = $attendances->filter(function (Attendance $att) use ($mentorMaterialIds, $mentorSessionIds): bool {
                if ($att->learning_material_id !== null) {
                    return in_array($att->learning_material_id, $mentorMaterialIds, true);
                }

                return in_array($att->learning_session_id, $mentorSessionIds, true);
            })->values();
        }

        // 1. By Meeting
        $byMeeting = [];
        foreach ($sessions as $session) {
            $sessionAtts = $attendances->where('learning_session_id', $session->id);
            $hadir = $sessionAtts->where('status', 'hadir')->count();
            $izin = $sessionAtts->where('status', 'izin')->count();
            $sakit = $sessionAtts->where('status', 'sakit')->count();
            $alpha = $sessionAtts->where('status', 'alpha')->count();
            $total = $sessionAtts->count();
            $rate = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;
            $badge = static::qualityBadge($rate);

            $byMeeting[] = [
                'session_id' => $session->id,
                'meeting_number' => $session->meeting_number,
                'month_number' => $session->month_number,
                'title' => $session->title,
                'program_name' => $session->product?->name ?? '-',
                'batch_name' => $session->batch?->name ?? '-',
                'attendance_mode' => $session->attendance_mode ?? 'per_meeting',
                'mentor_name' => $session->mentor?->name ?? '-',
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpha' => $alpha,
                'total' => $total,
                'rate' => $rate,
                'quality_label' => $badge['label'],
                'quality_classes' => $badge['classes'],
            ];
        }

        // 2. By Material
        $materials = LearningMaterial::with(['mentor', 'learningSession.batch', 'learningSession.product'])
            ->whereIn('learning_session_id', $sessionIds)
            ->when($scopedMentorId, fn ($q) => $q->where('mentor_id', $scopedMentorId))
            ->orderBy('learning_session_id')
            ->orderBy('sort_order')
            ->get();

        $byMaterial = [];
        foreach ($materials as $material) {
            $matAtts = $attendances->where('learning_material_id', $material->id);
            $hadir = $matAtts->where('status', 'hadir')->count();
            $izin = $matAtts->where('status', 'izin')->count();
            $sakit = $matAtts->where('status', 'sakit')->count();
            $alpha = $matAtts->where('status', 'alpha')->count();
            $total = $matAtts->count();
            $rate = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;
            $badge = static::qualityBadge($rate);

            $byMaterial[] = [
                'material_id' => $material->id,
                'title' => $material->title,
                'mentor_name' => $material->mentor?->name ?? ($material->learningSession?->mentor?->name ?? '-'),
                'session_title' => $material->learningSession?->title ?? '-',
                'meeting_number' => $material->learningSession?->meeting_number,
                'month_number' => $material->learningSession?->month_number,
                'batch_name' => $material->learningSession?->batch?->name ?? '-',
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpha' => $alpha,
                'total' => $total,
                'rate' => $rate,
                'quality_label' => $badge['label'],
                'quality_classes' => $badge['classes'],
            ];
        }

        // 3. By MIQANS
        $byMiqans = [];
        $groupedByUser = $attendances->groupBy('user_id');

        foreach ($groupedByUser as $userId => $userAtts) {
            $user = $userAtts->first()?->user;
            if (! $user) {
                continue;
            }

            $hadir = $userAtts->where('status', 'hadir')->count();
            $izin = $userAtts->where('status', 'izin')->count();
            $sakit = $userAtts->where('status', 'sakit')->count();
            $alpha = $userAtts->where('status', 'alpha')->count();
            $total = $userAtts->count();
            $rate = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;
            $badge = static::qualityBadge($rate);

            $byMiqans[] = [
                'user_id' => (int) $userId,
                'name' => $user->name,
                'nim' => $user->nim ?? '-',
                'phone' => $user->phone ?? '-',
                'email' => $user->email,
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpha' => $alpha,
                'total' => $total,
                'rate' => $rate,
                'quality_label' => $badge['label'],
                'quality_classes' => $badge['classes'],
            ];
        }

        usort($byMiqans, fn (array $a, array $b): int => [$a['rate'], $a['name']] <=> [$b['rate'], $b['name']]);

        // 4. Overall KPIs
        $totalHadir = $attendances->where('status', 'hadir')->count();
        $totalIzin = $attendances->where('status', 'izin')->count();
        $totalSakit = $attendances->where('status', 'sakit')->count();
        $totalAlpha = $attendances->where('status', 'alpha')->count();
        $totalRecords = $attendances->count();
        $averageRate = $totalRecords > 0 ? round(($totalHadir / $totalRecords) * 100, 1) : 0.0;
        $lowAttendanceCount = collect($byMiqans)->filter(fn (array $row): bool => $row['total'] > 0 && $row['rate'] < 75.0)->count();

        return [
            'is_mentor_scoped' => static::isScopedMentor($viewer),
            'kpi' => [
                'average_rate' => $averageRate,
                'total_hadir' => $totalHadir,
                'total_izin' => $totalIzin,
                'total_sakit' => $totalSakit,
                'total_alpha' => $totalAlpha,
                'total_records' => $totalRecords,
                'low_attendance_count' => $lowAttendanceCount,
            ],
            'by_meeting' => $byMeeting,
            'by_material' => $byMaterial,
            'by_miqans' => $byMiqans,
        ];
    }
}
