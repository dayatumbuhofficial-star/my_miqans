<?php

namespace App\Filament\Miqans\Resources\Enrollments\Pages;

use App\Filament\Miqans\Resources\Enrollments\EnrollmentResource;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningSession;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class ViewEnrollment extends ViewRecord
{
    protected static string $resource = EnrollmentResource::class;

    protected string $view = 'filament.miqans.pages.view-enrollment';

    /**
     * @var array<int, string>
     */
    public array $attendanceTokens = [];

    public function getTitle(): string|Htmlable
    {
        /** @var Enrollment $enrollment */
        $enrollment = $this->getRecord();

        return ($enrollment->product?->name ?? 'Ruang Belajar') . ($enrollment->batch ? " — {$enrollment->batch->name}" : '');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * Submit self-attendance check-in using a 6-character token from Protokoler.
     */
    public function submitSelfAttendance(int $sessionId): void
    {
        /** @var Enrollment $enrollment */
        $enrollment = $this->getRecord();

        $session = LearningSession::query()
            ->where('id', $sessionId)
            ->when(
                $enrollment->batch_id,
                fn ($q) => $q->where('batch_id', $enrollment->batch_id),
                fn ($q) => $q->where('product_id', $enrollment->product_id)
            )
            ->first();

        if (! $session || ! $session->is_attendance_open) {
            Notification::make()
                ->title('Sesi absensi belum dibuka atau sudah ditutup oleh Protokoler.')
                ->danger()
                ->send();

            return;
        }

        $inputToken = strtoupper(trim((string) ($this->attendanceTokens[$sessionId] ?? '')));
        $expectedToken = strtoupper(trim((string) $session->attendance_token));

        if (blank($inputToken) || $inputToken !== $expectedToken) {
            Notification::make()
                ->title('Kode / Token Absensi tidak sesuai! Silakan periksa kembali kode dari Protokoler.')
                ->danger()
                ->send();

            return;
        }

        Attendance::updateOrCreate(
            [
                'learning_session_id' => $session->id,
                'user_id' => Auth::id(),
            ],
            [
                'status' => 'hadir',
                'recorded_by' => Auth::id(),
                'checked_in_at' => now(),
            ]
        );

        Notification::make()
            ->title("Alhamdulillah! Kehadiran Anda pada sesi '{$session->title}' berhasil tercatat HADIR.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var Enrollment $enrollment */
        $enrollment = $this->getRecord();
        $enrollment->loadMissing([
            'product.category',
            'product.creator',
            'batch.ketuaProtokoler',
            'batch.mentors',
            'certificate',
            'studentGrades.exam',
            'studentGrades.grader',
        ]);

        $isIntensiveBatch = $enrollment->isIntensiveBatch();

        $sessions = LearningSession::with([
            'mentor',
            'materials.mentor',
            'attendances' => fn ($q) => $q->where('user_id', $enrollment->user_id),
        ])
            ->when(
                $enrollment->batch_id,
                fn ($q) => $q->where('batch_id', $enrollment->batch_id),
                fn ($q) => $q->where('product_id', $enrollment->product_id)->whereNull('batch_id')
            )
            ->orderByRaw('COALESCE(meeting_number, 999999) ASC')
            ->orderBy('scheduled_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $exams = Exam::with([
            'creator',
            'questions',
            'submissions' => fn ($q) => $q->where('user_id', $enrollment->user_id),
            'studentGrades' => fn ($q) => $q->where('user_id', $enrollment->user_id)->with('grader'),
        ])
            ->where('is_published', true)
            ->when(
                $enrollment->batch_id,
                fn ($q) => $q->where('batch_id', $enrollment->batch_id),
                fn ($q) => $q->where('product_id', $enrollment->product_id)
            )
            ->orderBy('id', 'asc')
            ->get();

        $completedMaterialIds = \Illuminate\Support\Facades\Schema::hasTable('learning_material_completions')
            ? $enrollment->materialCompletions()->pluck('learning_material_id')->all()
            : [];

        $lastActivityAt = \Illuminate\Support\Facades\Schema::hasTable('learning_material_completions')
            ? ($enrollment->materialCompletions()->max('completed_at') ?? $enrollment->enrolled_at)
            : $enrollment->enrolled_at;

        return [
            'enrollment' => $enrollment,
            'isIntensiveBatch' => $isIntensiveBatch,
            'sessions' => $sessions,
            'exams' => $exams,
            'attendanceSummary' => $isIntensiveBatch ? $enrollment->attendanceSummary() : null,
            'averageScore' => $enrollment->averageScore(),
            'completedMaterialIds' => $completedMaterialIds,
            'totalMaterialsCount' => $enrollment->getTotalMaterialsCount(),
            'completedMaterialsCount' => $enrollment->getCompletedMaterialsCount(),
            'progressPercentage' => $enrollment->getProgressPercentage(),
            'nextMaterial' => $enrollment->getNextMaterial(),
            'lastActivityAt' => $lastActivityAt ? \Illuminate\Support\Carbon::parse($lastActivityAt) : null,
            'enrolledStudentsCount' => Enrollment::where('product_id', $enrollment->product_id)->count(),
        ];
    }
}
