<?php

namespace App\Filament\Miqans\Resources\Enrollments\Pages;

use App\Filament\Miqans\Resources\Enrollments\EnrollmentResource;
use App\Models\AcademicCalendarEvent;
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
        $isEbookProduct = $enrollment->isEbookProduct();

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

        $openAttendanceSessions = $isIntensiveBatch
            ? $sessions->filter(function (LearningSession $session): bool {
                $myAtt = $session->attendances->first();
                if (($session->attendance_mode ?? 'per_meeting') === 'per_material') {
                    return $session->materials->contains(function ($mat) use ($session): bool {
                        $matAtt = $session->attendances->firstWhere('learning_material_id', $mat->id);

                        return (bool) $mat->is_attendance_open && ! $matAtt;
                    });
                }

                return (bool) $session->is_attendance_open && ! $myAtt;
            })->values()
            : collect();

        $completedSessionsCount = $isIntensiveBatch
            ? $sessions->filter(fn (LearningSession $s): bool => $s->attendances->isNotEmpty() || ($s->scheduled_at && $s->scheduled_at->isPast() && ! $s->is_attendance_open))->count()
            : 0;

        $calendarEvents = [];
        if ($isIntensiveBatch) {
            foreach ($sessions as $session) {
                if (! $session->scheduled_at) {
                    continue;
                }
                $calendarEvents[] = [
                    'date' => $session->scheduled_at->format('Y-m-d'),
                    'time' => $session->scheduled_at->format('H:i') . ' WIB',
                    'type' => 'session',
                    'title' => $session->title,
                    'meta' => $session->mentor ? 'Mentor: ' . $session->mentor->name : 'Sesi Pertemuan Kelas',
                    'is_open' => (bool) $session->is_attendance_open,
                    'anchor' => 'session-' . $session->id,
                ];
            }

            foreach ($exams as $exam) {
                if (! $exam->due_at) {
                    continue;
                }
                $calendarEvents[] = [
                    'date' => $exam->due_at->format('Y-m-d'),
                    'time' => $exam->due_at->format('H:i') . ' WIB',
                    'type' => 'exam',
                    'title' => $exam->title,
                    'meta' => ($exam->type === 'quiz' ? 'Tenggat Kuis' : ($exam->type === 'assignment' ? 'Tenggat Tugas Online' : 'Jadwal Ujian')),
                    'is_open' => false,
                    'anchor' => 'exam-' . $exam->id,
                    'url' => $exam->type === 'quiz' ? route('miqans.exams.quiz.show', $exam) : null,
                ];
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('academic_calendar_events')) {
                $academicEvents = AcademicCalendarEvent::query()
                    ->where(function ($q) use ($enrollment): void {
                        $q->whereNull('batch_id');
                        if ($enrollment->batch_id) {
                            $q->orWhere('batch_id', $enrollment->batch_id);
                        }
                    })
                    ->orderBy('event_date', 'asc')
                    ->get();

                foreach ($academicEvents as $acEvent) {
                    if (! $acEvent->event_date) {
                        continue;
                    }
                    $calendarEvents[] = [
                        'date' => $acEvent->event_date->format('Y-m-d'),
                        'time' => $acEvent->start_time ? substr((string) $acEvent->start_time, 0, 5) . ' WIB' : 'Sepanjang Hari',
                        'type' => $acEvent->event_type === 'spp_reminder' ? 'spp' : ($acEvent->event_type === 'exam_uas' ? 'exam' : 'academic'),
                        'title' => $acEvent->title,
                        'meta' => $acEvent->typeLabel() . (filled($acEvent->description) ? ' • ' . $acEvent->description : ''),
                        'is_open' => false,
                        'anchor' => null,
                        'url' => $acEvent->event_type === 'spp_reminder' ? url('/miqans/billing-invoices') : null,
                    ];
                }
            }
        }

        $completedMaterialIds = \Illuminate\Support\Facades\Schema::hasTable('learning_material_completions')
            ? $enrollment->materialCompletions()->pluck('learning_material_id')->all()
            : [];

        $lastActivityAt = \Illuminate\Support\Facades\Schema::hasTable('learning_material_completions')
            ? ($enrollment->materialCompletions()->max('completed_at') ?? $enrollment->enrolled_at)
            : $enrollment->enrolled_at;

        return [
            'enrollment' => $enrollment,
            'isIntensiveBatch' => $isIntensiveBatch,
            'isEbookProduct' => $isEbookProduct,
            'sessions' => $sessions,
            'openAttendanceSessions' => $openAttendanceSessions,
            'completedSessionsCount' => $completedSessionsCount,
            'calendarEvents' => $calendarEvents,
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
