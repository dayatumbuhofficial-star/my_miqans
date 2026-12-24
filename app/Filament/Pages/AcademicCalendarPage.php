<?php

namespace App\Filament\Pages;

use App\Models\AcademicCalendarEvent;
use App\Models\Batch;
use App\Models\Exam;
use App\Models\LearningSession;
use App\Services\Academic\AcademicSppReminderService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AcademicCalendarPage extends Page
{
    protected static ?string $slug = 'academic-calendar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Kalender Akademik';

    protected static ?string $title = 'Kalender Akademik & Otomasi Pengingat Biaya Pendidikan';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.academic-calendar-page';

    public int $calendarYear;

    public int $calendarMonth;

    public string $batchFilter = 'all';

    public string $typeFilter = 'all'; // 'all', 'learning_session', 'exam', 'spp_reminder', 'exam_uas', 'academic_holiday', 'graduation', 'other'

    // Modal state for Create / Edit AcademicCalendarEvent
    public bool $showEventModal = false;

    public ?int $editingEventId = null;

    /** @var array<string, mixed> */
    public array $eventForm = [
        'batch_id' => '',
        'title' => '',
        'event_type' => 'spp_reminder',
        'event_date' => '',
        'start_time' => '',
        'end_time' => '',
        'description' => '',
        'auto_notify_in_app' => true,
        'notify_days_before' => 0,
        'spp_month_number' => '',
    ];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            'super_admin',
            'admin_internal',
            'mentor',
            'ketua_protokoler',
            'protokoler',
            'finance',
        ]);
    }

    public function mount(): void
    {
        $this->calendarYear = (int) now()->year;
        $this->calendarMonth = (int) now()->month;
        $this->eventForm['event_date'] = now()->toDateString();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add_calendar_event')
                ->label('+ Tambah Jadwal Kalender')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('primary')
                ->action(fn () => $this->openCreateModal()),
        ];
    }

    public function previousMonth(): void
    {
        $date = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->subMonth();
        $this->calendarYear = (int) $date->year;
        $this->calendarMonth = (int) $date->month;
    }

    public function nextMonth(): void
    {
        $date = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->addMonth();
        $this->calendarYear = (int) $date->year;
        $this->calendarMonth = (int) $date->month;
    }

    public function goToToday(): void
    {
        $this->calendarYear = (int) now()->year;
        $this->calendarMonth = (int) now()->month;
    }

    public function openCreateModal(?string $date = null): void
    {
        $this->editingEventId = null;
        $this->eventForm = [
            'batch_id' => $this->batchFilter !== 'all' ? $this->batchFilter : '',
            'title' => '',
            'event_type' => 'spp_reminder',
            'event_date' => $date ?: now()->toDateString(),
            'start_time' => '',
            'end_time' => '',
            'description' => '',
            'auto_notify_in_app' => true,
            'notify_days_before' => 0,
            'spp_month_number' => '',
        ];
        $this->showEventModal = true;
    }

    public function openEditModal(int $eventId): void
    {
        $event = AcademicCalendarEvent::find($eventId);
        if (! $event) {
            return;
        }

        $this->editingEventId = $event->id;
        $this->eventForm = [
            'batch_id' => $event->batch_id ? (string) $event->batch_id : '',
            'title' => $event->title,
            'event_type' => $event->event_type,
            'event_date' => $event->event_date?->format('Y-m-d') ?? now()->toDateString(),
            'start_time' => $event->start_time ? substr((string) $event->start_time, 0, 5) : '',
            'end_time' => $event->end_time ? substr((string) $event->end_time, 0, 5) : '',
            'description' => (string) ($event->description ?? ''),
            'auto_notify_in_app' => (bool) $event->auto_notify_in_app,
            'notify_days_before' => (int) $event->notify_days_before,
            'spp_month_number' => $event->spp_month_number ? (string) $event->spp_month_number : '',
        ];
        $this->showEventModal = true;
    }

    public function closeEventModal(): void
    {
        $this->showEventModal = false;
        $this->editingEventId = null;
    }

    public function saveEvent(): void
    {
        $this->validate([
            'eventForm.title' => ['required', 'string', 'max:200'],
            'eventForm.event_type' => ['required', 'string', 'in:learning_session_extra,exam_uas,spp_reminder,academic_holiday,graduation,other'],
            'eventForm.event_date' => ['required', 'date'],
            'eventForm.batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'eventForm.notify_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
            'eventForm.spp_month_number' => ['nullable', 'integer', 'min:1', 'max:36'],
        ]);

        $payload = [
            'batch_id' => filled($this->eventForm['batch_id'] ?? null) ? (int) $this->eventForm['batch_id'] : null,
            'title' => trim((string) $this->eventForm['title']),
            'event_type' => (string) $this->eventForm['event_type'],
            'event_date' => $this->eventForm['event_date'],
            'start_time' => filled($this->eventForm['start_time'] ?? null) ? $this->eventForm['start_time'] : null,
            'end_time' => filled($this->eventForm['end_time'] ?? null) ? $this->eventForm['end_time'] : null,
            'description' => filled($this->eventForm['description'] ?? null) ? trim((string) $this->eventForm['description']) : null,
            'auto_notify_in_app' => (bool) ($this->eventForm['auto_notify_in_app'] ?? false),
            'notify_days_before' => (int) ($this->eventForm['notify_days_before'] ?? 0),
            'spp_month_number' => filled($this->eventForm['spp_month_number'] ?? null) ? (int) $this->eventForm['spp_month_number'] : null,
        ];

        if ($this->editingEventId) {
            $event = AcademicCalendarEvent::find($this->editingEventId);
            if ($event) {
                $event->update($payload);
            }
            $msg = 'Jadwal kalender akademik berhasil diperbarui!';
        } else {
            $payload['created_by'] = Auth::id();
            AcademicCalendarEvent::create($payload);
            $msg = 'Jadwal kalender akademik berhasil ditambahkan!';
        }

        $this->closeEventModal();

        Notification::make()
            ->title($msg)
            ->success()
            ->send();
    }

    public function deleteEvent(int $eventId): void
    {
        $event = AcademicCalendarEvent::find($eventId);
        if (! $event) {
            return;
        }

        $event->delete();
        $this->closeEventModal();

        Notification::make()
            ->title('Agenda kalender akademik berhasil dihapus.')
            ->success()
            ->send();
    }

    public function runSppReminderNow(int $eventId): void
    {
        $event = AcademicCalendarEvent::find($eventId);
        if (! $event || $event->event_type !== 'spp_reminder') {
            return;
        }

        $result = app(AcademicSppReminderService::class)->dispatchEvent($event, true);

        Notification::make()
            ->title("Notifikasi In-App \"{$event->title}\" Terkirim!")
            ->body("Berhasil dikirim ke {$result['sent']} peserta aktif (murni In-App, tanpa email blasting).")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $firstOfMonth = Carbon::create($this->calendarYear, $this->calendarMonth, 1);
        $startOfGrid = $firstOfMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endOfGrid = $firstOfMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $batchId = $this->batchFilter !== 'all' ? (int) $this->batchFilter : null;

        $itemsByDate = [];
        $pushItem = static function (string $dateKey, array $item) use (&$itemsByDate): void {
            $itemsByDate[$dateKey][] = $item;
        };

        // 1. Learning Sessions (Intensive / Batch)
        if ($this->typeFilter === 'all' || $this->typeFilter === 'learning_session') {
            $sessions = LearningSession::with(['batch', 'product'])
                ->whereNotNull('scheduled_at')
                ->whereBetween('scheduled_at', [$startOfGrid->copy()->startOfDay(), $endOfGrid->copy()->endOfDay()])
                ->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
                ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))
                ->orderBy('scheduled_at')
                ->get();

            foreach ($sessions as $s) {
                $isDone = (bool) ($s->is_completed ?? false);
                $pushItem($s->scheduled_at->format('Y-m-d'), [
                    'source' => 'learning_session',
                    'id' => $s->id,
                    'title' => $s->title . ($isDone ? ' (Selesai)' : ''),
                    'time' => $s->scheduled_at->format('H:i'),
                    'batch' => $s->batch?->name ?? 'Intensive',
                    'badge_class' => $isDone
                        ? 'bg-emerald-100 text-emerald-900 dark:bg-emerald-500/20 dark:text-emerald-200 border border-emerald-300/80'
                        : 'bg-sky-100 text-sky-900 dark:bg-sky-500/20 dark:text-sky-200 border border-sky-200/80',
                    'prefix' => $isDone ? '✅' : '📘',
                    'editable' => false,
                ]);
            }
        }

        // 2. Exams / Tugas / UAS (Intensive / Batch)
        if ($this->typeFilter === 'all' || $this->typeFilter === 'exam') {
            $exams = Exam::with(['batch', 'product'])
                ->whereNotNull('due_at')
                ->whereBetween('due_at', [$startOfGrid->copy()->startOfDay(), $endOfGrid->copy()->endOfDay()])
                ->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
                ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))
                ->orderBy('due_at')
                ->get();

            foreach ($exams as $ex) {
                $pushItem($ex->due_at->format('Y-m-d'), [
                    'source' => 'exam',
                    'id' => $ex->id,
                    'title' => $ex->title,
                    'time' => $ex->due_at->format('H:i'),
                    'batch' => $ex->batch?->name ?? 'Intensive',
                    'badge_class' => 'bg-purple-100 text-purple-900 dark:bg-purple-500/20 dark:text-purple-200 border border-purple-200/80',
                    'prefix' => '📝',
                    'editable' => false,
                ]);
            }
        }

        // 3. AcademicCalendarEvent (UAS, Pengingat SPP Otomatis, Libur, Wisuda, dll.)
        $customEvents = AcademicCalendarEvent::with('batch')
            ->whereBetween('event_date', [$startOfGrid->toDateString(), $endOfGrid->toDateString()])
            ->when($batchId, fn ($q) => $q->where(fn ($sq) => $sq->where('batch_id', $batchId)->orWhereNull('batch_id')))
            ->when(! in_array($this->typeFilter, ['all', 'learning_session', 'exam'], true), fn ($q) => $q->where('event_type', $this->typeFilter))
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get();

        if (! in_array($this->typeFilter, ['learning_session', 'exam'], true)) {
            foreach ($customEvents as $ev) {
                $style = match ($ev->event_type) {
                    'spp_reminder' => ['bg-rose-100 text-rose-900 dark:bg-rose-500/25 dark:text-rose-200 border border-rose-300/80', '🔔'],
                    'exam_uas' => ['bg-amber-100 text-amber-900 dark:bg-amber-500/25 dark:text-amber-200 border border-amber-300/80', '🎓'],
                    'graduation' => ['bg-emerald-100 text-emerald-900 dark:bg-emerald-500/25 dark:text-emerald-200 border border-emerald-300/80', '🏆'],
                    'academic_holiday' => ['bg-slate-200 text-slate-800 dark:bg-white/15 dark:text-slate-200 border border-slate-300/80', '🌴'],
                    default => ['bg-indigo-100 text-indigo-900 dark:bg-indigo-500/25 dark:text-indigo-200 border border-indigo-200/80', '📌'],
                };

                $pushItem($ev->event_date->format('Y-m-d'), [
                    'source' => 'calendar_event',
                    'event_type' => $ev->event_type,
                    'id' => $ev->id,
                    'title' => $ev->title,
                    'time' => $ev->start_time ? substr((string) $ev->start_time, 0, 5) : null,
                    'batch' => $ev->batch?->name ?? 'Semua Batch',
                    'badge_class' => $style[0],
                    'prefix' => $style[1],
                    'editable' => true,
                    'notified' => $ev->notified_at !== null,
                    'auto_notify' => (bool) $ev->auto_notify_in_app,
                    'days_before' => (int) $ev->notify_days_before,
                ]);
            }
        }

        // Build calendar grid cells
        $calendarDays = [];
        $cursor = $startOfGrid->copy();
        while ($cursor->lte($endOfGrid)) {
            $dateKey = $cursor->format('Y-m-d');
            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'isCurrentMonth' => $cursor->month === $this->calendarMonth,
                'isToday' => $cursor->isToday(),
                'items' => $itemsByDate[$dateKey] ?? [],
            ];
            $cursor->addDay();
        }

        // Upcoming SPP Reminder Schedule list
        $sppSchedules = AcademicCalendarEvent::with('batch')
            ->where('event_type', 'spp_reminder')
            ->when($batchId, fn ($q) => $q->where(fn ($sq) => $sq->where('batch_id', $batchId)->orWhereNull('batch_id')))
            ->orderByDesc('event_date')
            ->limit(20)
            ->get();

        return [
            'batches' => Batch::with('product')->orderByDesc('id')->get(),
            'calendarTitle' => $firstOfMonth->translatedFormat('F Y'),
            'calendarDays' => $calendarDays,
            'sppSchedules' => $sppSchedules,
        ];
    }
}
