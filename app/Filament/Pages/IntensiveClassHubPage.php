<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Models\AcademicCalendarEvent;
use App\Models\AlumniProfile;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Certificate;
use App\Models\CommunityGroup;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningSession;
use App\Models\LearningSessionItem;
use App\Models\Product;
use App\Models\StudentGrade;
use App\Models\User;
use App\Services\Academic\AcademicSppReminderService;
use App\Services\AdminPageActivityLogger;
use App\Services\AttendanceQualityService;
use App\Services\CertificateIssuanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use UnitEnum;

class IntensiveClassHubPage extends Page
{
    use HasAdminDateFilter;
    use WithFileUploads;

    protected static ?string $slug = 'intensive-class';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Intensive Class';

    protected static ?string $title = 'Intensive Class — Master Hub';

    protected static ?int $navigationSort = -1;

    protected string $view = 'filament.pages.intensive-class-hub-page';

    public const VALID_TABS = [
        'program',
        'sessions',
        'calendar',
        'mentors',
        'students',
        'exams',
        'community',
        'certificates',
        'tuition',
    ];

    public ?int $selectedBatchId = null;

    public string $activeTab = 'program';

    public string $search = '';

    // Tab 1: Program, Biaya Pendidikan & Jadwal Paten
    public string $batchName = '';

    public string $batchCode = '';

    public string $batchDescription = '';

    public mixed $batchThumbnailFile = null;

    public bool $batchIsOpen = true;

    public string $batchStatus = 'open';

    public int $batchQuota = 100;

    public string $batchStartDate = '';

    public string $batchEndDate = '';

    public int $batchDurationMonths = 6;

    public float $batchRegistrationFee = 0;

    public float $batchMonthlyTuitionFee = 0;

    public int $batchTuitionDueDay = 5;

    /** @var array<int, array{month: int, label: string, due_date: string, amount: float, locked: bool}> */
    public array $tuitionScheduleRows = [];

    // Tab 2: Jadwal Sesi Belajar & Checklist
    public ?int $editingSessionId = null;

    public string $sessionTitle = '';

    public string $sessionMentorId = '';

    public int $sessionMeetingNumber = 1;

    public int $sessionMonthNumber = 1;

    public string $sessionScheduledAt = '';

    public string $sessionZoomUrl = '';

    public string $sessionDescription = '';

    // Tab 2b: Sub-Materi / Turunan Kelas per Pertemuan (learning_session_items)
    public ?int $itemFormSessionId = null;

    public ?int $editingItemId = null;

    public string $itemTitle = '';

    public string $itemMentorId = '';

    public string $itemStartTime = '';

    public ?int $itemDurationMinutes = null;

    public string $itemMeetingUrl = '';

    public string $itemMaterialUrl = '';

    public string $itemSummary = '';

    public int $itemSortOrder = 1;

    // Tab 3: Kalender Akademik Batch
    public string $calTitle = '';

    public string $calEventType = 'learning_session_extra';

    public string $calEventDate = '';

    public string $calStartTime = '';

    public string $calEndTime = '';

    public string $calDescription = '';

    public bool $calAutoNotify = false;

    public int $calNotifyDaysBefore = 1;

    // Tab 4: Penugasan Mentor / Coach Batch
    public string $assignMentorUserId = '';

    // Tab 6: Ujian & Penilaian Cepat
    public string $examTitle = '';

    public string $examType = 'assignment';

    public string $examSessionId = '';

    public float $examMaxScore = 100;

    public float $examPassingScore = 70;

    public ?int $examDurationMinutes = null;

    public string $examAvailableFrom = '';

    public string $examDueAt = '';

    public string $examDescription = '';

    // Tab 7: Pengumuman Khusus Batch
    public string $annTitle = '';

    public string $annCategory = 'academic';

    public string $annBody = '';

    public bool $annIsPinned = false;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            'super_admin',
            'admin_internal',
            'ketua_protokoler',
            'protokoler',
            'mentor',
            'finance',
        ]);
    }

    public function mount(): void
    {
        $batchParam = request()->query('batch');
        if (is_numeric($batchParam)) {
            $batch = Batch::find((int) $batchParam);
            if ($batch) {
                $this->openBatchHub($batch->id);
            }
        }
    }

    #[On('admin-date-filter-updated')]
    public function refreshOnDateFilter(): void
    {
        // Trigger re-render with updated date range
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_intensive_batch')
                ->label('+ Tambah Batch Intensive Class')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('warning')
                ->visible(fn (): bool => $this->selectedBatchId === null)
                ->modalHeading('Buat Batch Intensive Class Baru')
                ->modalDescription('Otomatis membuat Program Intensive Class, jadwal Biaya Pendidikan bulanan, serta Grup Komunitas khusus batch.')
                ->modalWidth('2xl')
                ->modalSubmitActionLabel('Buat Batch & Kelola')
                ->modalCancelActionLabel('Batal')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Batch Intensive Class')
                        ->placeholder('Contoh: Intensive Class Batch 10 — Public Speaking & Dakwah')
                        ->required()
                        ->maxLength(200),
                    TextInput::make('code')
                        ->label('Kode Batch')
                        ->placeholder('Contoh: MIQA-INT-10')
                        ->required()
                        ->maxLength(60),
                    DatePicker::make('start_date')
                        ->label('Tanggal Mulai Program')
                        ->default(now()->toDateString())
                        ->required(),
                    DatePicker::make('end_date')
                        ->label('Tanggal Selesai Program')
                        ->default(now()->addMonths(6)->toDateString())
                        ->required(),
                    TextInput::make('duration_months')
                        ->label('Durasi Program (Bulan)')
                        ->numeric()
                        ->default(6)
                        ->minValue(1)
                        ->maxValue(36)
                        ->required(),
                    TextInput::make('quota')
                        ->label('Kuota Peserta')
                        ->numeric()
                        ->default(100)
                        ->minValue(1)
                        ->required(),
                    TextInput::make('registration_fee')
                        ->label('Biaya Pendaftaran Awal (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(250000)
                        ->minValue(0)
                        ->required(),
                    TextInput::make('monthly_tuition_fee')
                        ->label('Biaya Pendidikan Bulanan (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(150000)
                        ->minValue(0)
                        ->required(),
                    TextInput::make('tuition_due_day')
                        ->label('Tanggal Jatuh Tempo Rutin (1–28)')
                        ->numeric()
                        ->default(5)
                        ->minValue(1)
                        ->maxValue(28)
                        ->required(),
                    Toggle::make('is_open_registration')
                        ->label('Buka Pendaftaran di Halaman Utama (Beranda)')
                        ->default(true),
                ])
                ->action(function (array $data): void {
                    $code = strtoupper(trim((string) $data['code']));
                    if (Batch::where('code', $code)->exists()) {
                        Notification::make()
                            ->title('Kode Batch Sudah Terdaftar')
                            ->body("Kode {$code} sudah dipakai batch lain.")
                            ->danger()
                            ->send();

                        return;
                    }

                    $name = trim((string) $data['name']);
                    $duration = max(1, (int) ($data['duration_months'] ?? 6));
                    $regFee = max(0, (float) ($data['registration_fee'] ?? 0));
                    $tuitionFee = max(0, (float) ($data['monthly_tuition_fee'] ?? 0));
                    $dueDay = max(1, min(28, (int) ($data['tuition_due_day'] ?? 5)));
                    $isOpen = (bool) ($data['is_open_registration'] ?? true);

                    $slugBase = Str::slug($name) ?: ('intensive-' . strtolower($code));
                    $slug = $slugBase;
                    $i = 1;
                    while (Product::where('slug', $slug)->exists()) {
                        $slug = $slugBase . '-' . (++$i);
                    }

                    $product = Product::create([
                        'name' => $name,
                        'slug' => $slug,
                        'type' => 'batch_class',
                        'price' => $regFee,
                        'has_monthly_billing' => $tuitionFee > 0,
                        'monthly_fee' => $tuitionFee,
                        'billing_months' => $duration,
                        'duration_months' => $duration,
                        'allow_full_payment' => true,
                        'allow_installment' => $tuitionFee > 0,
                        'is_active' => true,
                        'approval_status' => 'approved',
                    ]);

                    $batch = Batch::create([
                        'product_id' => $product->id,
                        'name' => $name,
                        'code' => $code,
                        'quota' => max(1, (int) ($data['quota'] ?? 100)),
                        'start_date' => $data['start_date'],
                        'end_date' => $data['end_date'],
                        'status' => $isOpen ? 'open' : 'draft',
                        'is_open_registration' => $isOpen,
                        'duration_months' => $duration,
                        'registration_fee' => $regFee,
                        'monthly_tuition_fee' => $tuitionFee,
                        'tuition_due_day' => $dueDay,
                    ]);

                    $schedule = $batch->buildTuitionSchedule($duration, $tuitionFee, $dueDay, $batch->start_date, false);
                    $batch->update(['tuition_schedule' => $schedule]);
                    $batch->ensureCommunityGroup();

                    app(AdminPageActivityLogger::class)->log(
                        'intensive-class',
                        'create',
                        "Membuat Batch Intensive Class baru {$batch->name} ({$batch->code})."
                    );

                    Notification::make()
                        ->title('Batch Intensive Class Berhasil Dibuat')
                        ->body("{$batch->name} siap dikelola. Anda bisa mematenkan jadwal Biaya Pendidikan dan menyusun sesi belajar.")
                        ->success()
                        ->send();

                    $this->openBatchHub($batch->id);
                }),
        ];
    }

    public function openBatchHub(int $batchId, string $tab = 'program'): void
    {
        $batch = Batch::with('product')->find($batchId);
        if (! $batch) {
            return;
        }

        $this->selectedBatchId = $batch->id;
        $this->activeTab = in_array($tab, self::VALID_TABS, true) ? $tab : 'program';

        $this->batchName = (string) $batch->name;
        $this->batchCode = (string) $batch->code;
        $this->batchDescription = strip_tags((string) ($batch->product?->description ?? ''));
        $this->batchThumbnailFile = null;
        $this->batchIsOpen = (bool) $batch->is_open_registration;
        $this->batchStatus = (string) ($batch->status ?: 'open');
        $this->batchQuota = (int) ($batch->quota ?: 100);
        $this->batchStartDate = $batch->start_date?->toDateString() ?? now()->toDateString();
        $this->batchEndDate = $batch->end_date?->toDateString() ?? now()->addMonths(6)->toDateString();
        $this->batchDurationMonths = $batch->effectiveDurationMonths();
        $this->batchRegistrationFee = $batch->effectiveRegistrationFee();
        $this->batchMonthlyTuitionFee = $batch->effectiveMonthlyTuitionFee();
        $this->batchTuitionDueDay = max(1, min(28, (int) ($batch->tuition_due_day ?: 5)));

        $schedule = is_array($batch->tuition_schedule) && $batch->tuition_schedule !== []
            ? $batch->tuition_schedule
            : $batch->buildTuitionSchedule(
                $this->batchDurationMonths,
                $this->batchMonthlyTuitionFee,
                $this->batchTuitionDueDay,
                $batch->start_date,
                false
            );
        $this->tuitionScheduleRows = array_values($schedule);

        $this->resetSessionForm($batch->id);
        $this->cancelSessionItemForm();
        $this->resetQuickForms();
    }

    public function backToBatchList(): void
    {
        $this->selectedBatchId = null;
        $this->batchThumbnailFile = null;
    }

    public function setActiveTab(string $tab): void
    {
        if (in_array($tab, self::VALID_TABS, true)) {
            $this->activeTab = $tab;
        }
    }

    protected function resetQuickForms(): void
    {
        $this->calTitle = '';
        $this->calEventType = 'learning_session_extra';
        $this->calEventDate = now()->addDays(2)->toDateString();
        $this->calStartTime = '';
        $this->calEndTime = '';
        $this->calDescription = '';
        $this->calAutoNotify = false;
        $this->calNotifyDaysBefore = 1;

        $this->assignMentorUserId = '';

        $this->examTitle = '';
        $this->examType = 'assignment';
        $this->examSessionId = '';
        $this->examMaxScore = 100;
        $this->examPassingScore = 70;
        $this->examDurationMinutes = null;
        $this->examAvailableFrom = now()->format('Y-m-d\TH:i');
        $this->examDueAt = now()->addDays(7)->setTime(23, 59)->format('Y-m-d\TH:i');
        $this->examDescription = '';

        $this->annTitle = '';
        $this->annCategory = 'academic';
        $this->annBody = '';
        $this->annIsPinned = false;
    }

    public function toggleOpenRegistration(int $batchId): void
    {
        $batch = Batch::find($batchId);
        if (! $batch) {
            return;
        }

        $next = ! (bool) $batch->is_open_registration;
        $updates = ['is_open_registration' => $next];
        if ($next && $batch->status === 'draft') {
            $updates['status'] = 'open';
        }
        $batch->update($updates);

        if ($this->selectedBatchId === $batch->id) {
            $this->batchIsOpen = $next;
            $this->batchStatus = (string) $batch->status;
        }

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            ($next ? 'Membuka' : 'Menutup') . " pendaftaran Intensive Class {$batch->name} di halaman utama beranda."
        );

        Notification::make()
            ->title($next ? 'Pendaftaran Dibuka di Beranda' : 'Pendaftaran Ditutup dari Beranda')
            ->body($next
                ? "{$batch->name} kini otomatis tampil di bagian paling atas halaman utama website."
                : "{$batch->name} otomatis disembunyikan dari halaman utama website.")
            ->success()
            ->send();
    }

    public function saveBatchProgram(): void
    {
        $batch = Batch::with('product')->find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $validated = $this->validate([
            'batchName' => ['required', 'string', 'max:200'],
            'batchCode' => ['required', 'string', 'max:60'],
            'batchDescription' => ['nullable', 'string', 'max:5000'],
            'batchThumbnailFile' => ['nullable', 'image', 'max:4096'],
            'batchStatus' => ['required', 'in:draft,open,ongoing,completed'],
            'batchQuota' => ['required', 'integer', 'min:1'],
            'batchStartDate' => ['required', 'date'],
            'batchEndDate' => ['required', 'date'],
            'batchDurationMonths' => ['required', 'integer', 'min:1', 'max:36'],
            'batchRegistrationFee' => ['required', 'numeric', 'min:0'],
            'batchMonthlyTuitionFee' => ['required', 'numeric', 'min:0'],
            'batchTuitionDueDay' => ['required', 'integer', 'min:1', 'max:28'],
        ]);

        $code = strtoupper(trim($validated['batchCode']));
        $codeConflict = Batch::where('code', $code)->where('id', '!=', $batch->id)->exists();
        if ($codeConflict) {
            $this->addError('batchCode', 'Kode batch sudah dipakai oleh batch lain.');

            return;
        }

        $product = $batch->product;
        $thumbPath = $product?->thumbnail;
        if ($this->batchThumbnailFile) {
            $thumbPath = $this->batchThumbnailFile->store('products/thumbnails', 'public');
            $this->batchThumbnailFile = null;
        }

        if ($product) {
            $product->update([
                'name' => trim($validated['batchName']),
                'description' => $validated['batchDescription'] ?? $product->description,
                'thumbnail' => $thumbPath,
                'price' => (float) $validated['batchRegistrationFee'],
                'has_monthly_billing' => (float) $validated['batchMonthlyTuitionFee'] > 0,
                'monthly_fee' => (float) $validated['batchMonthlyTuitionFee'],
                'billing_months' => (int) $validated['batchDurationMonths'],
                'duration_months' => (int) $validated['batchDurationMonths'],
                'allow_installment' => (float) $validated['batchMonthlyTuitionFee'] > 0,
                'is_active' => true,
            ]);
        }

        $batch->update([
            'name' => trim($validated['batchName']),
            'code' => $code,
            'status' => $validated['batchStatus'],
            'is_open_registration' => $this->batchIsOpen,
            'quota' => (int) $validated['batchQuota'],
            'start_date' => $validated['batchStartDate'],
            'end_date' => $validated['batchEndDate'],
            'duration_months' => (int) $validated['batchDurationMonths'],
            'registration_fee' => (float) $validated['batchRegistrationFee'],
            'monthly_tuition_fee' => (float) $validated['batchMonthlyTuitionFee'],
            'tuition_due_day' => (int) $validated['batchTuitionDueDay'],
        ]);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            "Memperbarui program & rincian Biaya Pendidikan batch {$batch->name}."
        );

        Notification::make()
            ->title('Program & Biaya Batch Disimpan')
            ->body('Pengaturan program, biaya pendaftaran, dan biaya pendidikan berhasil disinkronkan ke sistem checkout.')
            ->success()
            ->send();
    }

    public function regenerateTuitionDraft(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $start = filled($this->batchStartDate) ? Carbon::parse($this->batchStartDate) : ($batch->start_date ?? now());
        $this->tuitionScheduleRows = $batch->buildTuitionSchedule(
            max(1, min(36, (int) $this->batchDurationMonths)),
            max(0, (float) $this->batchMonthlyTuitionFee),
            max(1, min(28, (int) $this->batchTuitionDueDay)),
            $start,
            false
        );

        Notification::make()
            ->title('Draft Jadwal Biaya Pendidikan Disusun')
            ->body('Periksa tanggal jatuh tempo & nominal tiap bulan di bawah, lalu klik "Generate & Patenkan Jadwal".')
            ->info()
            ->send();
    }

    public function generateAndLockTuitionSchedule(): void
    {
        $batch = Batch::with('product')->find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        // First persist current program & fee edits
        $this->saveBatchProgram();

        if ($this->tuitionScheduleRows === []) {
            $start = filled($this->batchStartDate) ? Carbon::parse($this->batchStartDate) : ($batch->start_date ?? now());
            $this->tuitionScheduleRows = $batch->buildTuitionSchedule(
                (int) $this->batchDurationMonths,
                (float) $this->batchMonthlyTuitionFee,
                (int) $this->batchTuitionDueDay,
                $start,
                true
            );
        }

        $lockedRows = [];
        $syncedEvents = 0;
        $autoReminded = 0;
        $reminderService = app(AcademicSppReminderService::class);
        $today = Carbon::today();

        foreach (array_values($this->tuitionScheduleRows) as $idx => $row) {
            $month = (int) ($row['month'] ?? ($idx + 1));
            $dueDate = Carbon::parse($row['due_date'] ?? now()->toDateString())->toDateString();
            $amount = max(0, (float) ($row['amount'] ?? $this->batchMonthlyTuitionFee));
            $label = trim((string) ($row['label'] ?? '')) ?: ("Bulan {$month} - " . Carbon::parse($dueDate)->translatedFormat('M Y'));

            $lockedRows[] = [
                'month' => $month,
                'label' => $label,
                'due_date' => $dueDate,
                'amount' => $amount,
                'locked' => true,
            ];

            AcademicCalendarEvent::updateOrCreate(
                [
                    'batch_id' => $batch->id,
                    'event_type' => 'spp_reminder',
                    'spp_month_number' => $month,
                ],
                [
                    'title' => "Jatuh Tempo Biaya Pendidikan {$label} — {$batch->name}",
                    'event_date' => $dueDate,
                    'description' => 'Tagihan Biaya Pendidikan bulanan sebesar Rp ' . number_format($amount, 0, ',', '.') . ". Otomatis diingatkan ke peserta aktif {$batch->name}.",
                    'auto_notify_in_app' => true,
                    'notify_days_before' => 7,
                    'created_by' => Auth::id(),
                ]
            );
            $syncedEvents++;

            // If this month is already within H-7..H-0 (or past due), auto-issue invoice & send reminder once
            $triggerDate = Carbon::parse($dueDate)->subDays(7)->startOfDay();
            if ($today->greaterThanOrEqualTo($triggerDate) && $amount > 0) {
                $res = $reminderService->issueAndRemindMonth($batch, $month, $amount, $dueDate, $label, false);
                $autoReminded += $res['sent'];
            }
        }

        $this->tuitionScheduleRows = $lockedRows;
        $batch->update(['tuition_schedule' => $lockedRows]);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            "Mematenkan {$syncedEvents} jadwal Biaya Pendidikan batch {$batch->name} & menyinkronkan ke Kalender Akademik."
        );

        Notification::make()
            ->title('Jadwal Biaya Pendidikan Dipatenkan & Tersinkron!')
            ->body("{$syncedEvents} jadwal jatuh tempo dipatenkan ke Kalender Akademik" . ($autoReminded > 0 ? " dan {$autoReminded} pengingat jatuh tempo terdekat otomatis dikirim." : '.'))
            ->success()
            ->send();
    }

    protected function resetSessionForm(?int $batchId = null): void
    {
        $nextNumber = $batchId
            ? ((int) LearningSession::where('batch_id', $batchId)->max('meeting_number') + 1)
            : 1;

        $this->editingSessionId = null;
        $this->sessionTitle = '';
        $this->sessionMentorId = '';
        $this->sessionMeetingNumber = max(1, $nextNumber);
        $this->sessionMonthNumber = max(1, (int) ceil($nextNumber / 4));
        $this->sessionScheduledAt = now()->addDays(1)->setTime(19, 30)->format('Y-m-d\TH:i');
        $this->sessionZoomUrl = '';
        $this->sessionDescription = '';
    }

    public function editSession(int $sessionId): void
    {
        $session = LearningSession::where('batch_id', $this->selectedBatchId)->find($sessionId);
        if (! $session) {
            return;
        }

        $this->editingSessionId = $session->id;
        $this->sessionTitle = (string) $session->title;
        $this->sessionMentorId = $session->mentor_id ? (string) $session->mentor_id : '';
        $this->sessionMeetingNumber = (int) ($session->meeting_number ?: 1);
        $this->sessionMonthNumber = (int) ($session->month_number ?: 1);
        $this->sessionScheduledAt = $session->scheduled_at ? $session->scheduled_at->format('Y-m-d\TH:i') : '';
        $this->sessionZoomUrl = (string) ($session->zoom_url ?? '');
        $this->sessionDescription = strip_tags((string) ($session->description ?? ''));
    }

    public function cancelEditSession(): void
    {
        $this->resetSessionForm($this->selectedBatchId);
    }

    public function saveSession(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $validated = $this->validate([
            'sessionTitle' => ['required', 'string', 'max:255'],
            'sessionMentorId' => ['nullable', 'integer'],
            'sessionMeetingNumber' => ['required', 'integer', 'min:1'],
            'sessionMonthNumber' => ['required', 'integer', 'min:1', 'max:36'],
            'sessionScheduledAt' => ['required', 'date'],
            'sessionZoomUrl' => ['nullable', 'string', 'max:500'],
            'sessionDescription' => ['nullable', 'string', 'max:5000'],
        ]);

        $payload = [
            'batch_id' => $batch->id,
            'product_id' => $batch->product_id,
            'mentor_id' => filled($validated['sessionMentorId'] ?? null) ? (int) $validated['sessionMentorId'] : null,
            'title' => trim($validated['sessionTitle']),
            'meeting_number' => (int) $validated['sessionMeetingNumber'],
            'month_number' => (int) $validated['sessionMonthNumber'],
            'scheduled_at' => Carbon::parse($validated['sessionScheduledAt']),
            'zoom_url' => filled($validated['sessionZoomUrl'] ?? null) ? trim((string) $validated['sessionZoomUrl']) : null,
            'description' => $validated['sessionDescription'] ?? null,
        ];

        if ($this->editingSessionId) {
            $session = LearningSession::where('batch_id', $batch->id)->find($this->editingSessionId);
            if ($session) {
                $session->update($payload);
                app(AdminPageActivityLogger::class)->log(
                    'intensive-class',
                    'update',
                    "Memperbarui sesi \"{$session->title}\" di batch {$batch->name}."
                );
            }
            $msg = 'Sesi belajar diperbarui & tersinkron ke Kalender Akademik.';
        } else {
            $payload['attendance_token'] = strtoupper(Str::random(6));
            $payload['attendance_mode'] = 'per_meeting';
            $payload['is_attendance_open'] = false;
            $session = LearningSession::create($payload);

            app(AdminPageActivityLogger::class)->log(
                'intensive-class',
                'create',
                "Menambahkan sesi baru \"{$session->title}\" di batch {$batch->name}."
            );
            $msg = 'Sesi belajar baru ditambahkan & muncul otomatis di Kalender Akademik.';
        }

        $this->resetSessionForm($batch->id);

        Notification::make()
            ->title($msg)
            ->success()
            ->send();
    }

    public function deleteSession(int $sessionId): void
    {
        $session = LearningSession::where('batch_id', $this->selectedBatchId)->find($sessionId);
        if (! $session) {
            return;
        }

        $title = $session->title;
        $session->delete();

        if ($this->editingSessionId === $sessionId) {
            $this->resetSessionForm($this->selectedBatchId);
        }

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'delete',
            "Menghapus sesi \"{$title}\" dari batch."
        );

        Notification::make()
            ->title("Sesi \"{$title}\" dihapus.")
            ->success()
            ->send();
    }

    public function toggleSessionCompleted(int $sessionId): void
    {
        $session = LearningSession::where('batch_id', $this->selectedBatchId)->find($sessionId);
        if (! $session) {
            return;
        }

        $next = ! (bool) $session->is_completed;
        $session->update([
            'is_completed' => $next,
            'completed_at' => $next ? now() : null,
        ]);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'status_change',
            ($next ? 'Menandai selesai' : 'Membatalkan status selesai') . " sesi \"{$session->title}\"."
        );

        Notification::make()
            ->title($next ? "Sesi \"{$session->title}\" Selesai" : 'Status selesai sesi dibatalkan.')
            ->success()
            ->send();
    }

    // =========================================================================
    // TAB 2B: CRUD & REORDER TURUNAN KELAS / SUB-MATERI (learning_session_items)
    // =========================================================================

    public function openAddSessionItem(int $sessionId): void
    {
        $session = LearningSession::where('batch_id', $this->selectedBatchId)->find($sessionId);
        if (! $session) {
            return;
        }

        $maxOrder = (int) LearningSessionItem::where('learning_session_id', $session->id)->max('sort_order');

        $this->itemFormSessionId = $session->id;
        $this->editingItemId = null;
        $this->itemTitle = '';
        $this->itemMentorId = $session->mentor_id ? (string) $session->mentor_id : '';
        $this->itemStartTime = $session->scheduled_at ? $session->scheduled_at->format('H:i') : '';
        $this->itemDurationMinutes = null;
        $this->itemMeetingUrl = '';
        $this->itemMaterialUrl = '';
        $this->itemSummary = '';
        $this->itemSortOrder = max(1, $maxOrder + 1);
    }

    public function editSessionItem(int $itemId): void
    {
        $item = LearningSessionItem::with('learningSession')->find($itemId);
        if (! $item || (int) $item->learningSession?->batch_id !== (int) $this->selectedBatchId) {
            return;
        }

        $this->itemFormSessionId = $item->learning_session_id;
        $this->editingItemId = $item->id;
        $this->itemTitle = (string) $item->title;
        $this->itemMentorId = $item->mentor_id ? (string) $item->mentor_id : '';
        $this->itemStartTime = (string) ($item->start_time ?? '');
        $this->itemDurationMinutes = $item->duration_minutes !== null ? (int) $item->duration_minutes : null;
        $this->itemMeetingUrl = (string) ($item->meeting_url ?? '');
        $this->itemMaterialUrl = (string) ($item->material_url ?? '');
        $this->itemSummary = (string) ($item->summary ?? '');
        $this->itemSortOrder = max(1, (int) ($item->sort_order ?: 1));
    }

    public function cancelSessionItemForm(): void
    {
        $this->itemFormSessionId = null;
        $this->editingItemId = null;
        $this->itemTitle = '';
        $this->itemMentorId = '';
        $this->itemStartTime = '';
        $this->itemDurationMinutes = null;
        $this->itemMeetingUrl = '';
        $this->itemMaterialUrl = '';
        $this->itemSummary = '';
        $this->itemSortOrder = 1;
    }

    public function saveSessionItem(): void
    {
        $session = LearningSession::where('batch_id', $this->selectedBatchId)->find($this->itemFormSessionId);
        if (! $session) {
            return;
        }

        $validated = $this->validate([
            'itemTitle' => ['required', 'string', 'max:255'],
            'itemMentorId' => ['nullable', 'integer'],
            'itemStartTime' => ['nullable', 'string', 'max:20'],
            'itemDurationMinutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'itemMeetingUrl' => ['nullable', 'url', 'max:500'],
            'itemMaterialUrl' => ['nullable', 'url', 'max:500'],
            'itemSummary' => ['nullable', 'string', 'max:3000'],
            'itemSortOrder' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $payload = [
            'learning_session_id' => $session->id,
            'sort_order' => (int) $validated['itemSortOrder'],
            'title' => trim((string) $validated['itemTitle']),
            'mentor_id' => filled($validated['itemMentorId'] ?? null) ? (int) $validated['itemMentorId'] : null,
            'start_time' => filled($validated['itemStartTime'] ?? null) ? trim((string) $validated['itemStartTime']) : null,
            'duration_minutes' => $validated['itemDurationMinutes'] !== null && $validated['itemDurationMinutes'] !== '' ? (int) $validated['itemDurationMinutes'] : null,
            'meeting_url' => filled($validated['itemMeetingUrl'] ?? null) ? trim((string) $validated['itemMeetingUrl']) : null,
            'material_url' => filled($validated['itemMaterialUrl'] ?? null) ? trim((string) $validated['itemMaterialUrl']) : null,
            'summary' => filled($validated['itemSummary'] ?? null) ? trim((string) $validated['itemSummary']) : null,
        ];

        if ($this->editingItemId) {
            $item = LearningSessionItem::where('learning_session_id', $session->id)->find($this->editingItemId);
            if ($item) {
                $item->update($payload);
                app(AdminPageActivityLogger::class)->log(
                    'intensive-class',
                    'update',
                    "Memperbarui sub-materi \"{$item->title}\" pada sesi \"{$session->title}\"."
                );
            }
            $message = 'Turunan materi diperbarui & tersinkron ke Sesi & Materi Belajar.';
        } else {
            $item = LearningSessionItem::create($payload);
            app(AdminPageActivityLogger::class)->log(
                'intensive-class',
                'create',
                "Menambahkan sub-materi \"{$item->title}\" pada sesi \"{$session->title}\"."
            );
            $message = 'Turunan materi baru ditambahkan & tersinkron 2 arah.';
        }

        $this->cancelSessionItemForm();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function deleteSessionItem(int $itemId): void
    {
        $item = LearningSessionItem::with('learningSession')->find($itemId);
        if (! $item || (int) $item->learningSession?->batch_id !== (int) $this->selectedBatchId) {
            return;
        }

        $sessionId = $item->learning_session_id;
        $title = $item->title;
        $item->delete();

        $remaining = LearningSessionItem::where('learning_session_id', $sessionId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($remaining as $idx => $row) {
            $expected = $idx + 1;
            if ((int) $row->sort_order !== $expected) {
                $row->update(['sort_order' => $expected]);
            }
        }

        if ($this->editingItemId === $itemId) {
            $this->cancelSessionItemForm();
        }

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'delete',
            "Menghapus turunan materi \"{$title}\"."
        );

        Notification::make()
            ->title("Sub-materi \"{$title}\" dihapus.")
            ->success()
            ->send();
    }

    public function toggleSessionItemCompleted(int $itemId): void
    {
        $item = LearningSessionItem::with('learningSession')->find($itemId);
        if (! $item || (int) $item->learningSession?->batch_id !== (int) $this->selectedBatchId) {
            return;
        }

        $next = ! (bool) $item->is_completed;
        $item->update([
            'is_completed' => $next,
            'completed_at' => $next ? now() : null,
        ]);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'status_change',
            ($next ? 'Menandai selesai' : 'Membatalkan status selesai') . " sub-materi \"{$item->title}\"."
        );

        Notification::make()
            ->title($next ? "Sub-materi \"{$item->title}\" ditandai selesai" : 'Status selesai sub-materi dibatalkan.')
            ->success()
            ->send();
    }

    public function moveSessionItem(int $itemId, string $direction): void
    {
        $target = LearningSessionItem::with('learningSession')->find($itemId);
        if (! $target || (int) $target->learningSession?->batch_id !== (int) $this->selectedBatchId) {
            return;
        }

        $items = LearningSessionItem::where('learning_session_id', $target->learning_session_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        $currentIndex = $items->search(fn (LearningSessionItem $row): bool => $row->id === $target->id);
        if ($currentIndex === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
        if ($swapIndex < 0 || $swapIndex >= $items->count()) {
            return;
        }

        $ordered = $items->all();
        $temp = $ordered[$currentIndex];
        $ordered[$currentIndex] = $ordered[$swapIndex];
        $ordered[$swapIndex] = $temp;

        foreach ($ordered as $idx => $row) {
            $row->update(['sort_order' => $idx + 1]);
        }

        Notification::make()
            ->title('Urutan sub-materi diperbarui.')
            ->success()
            ->send();
    }

    // =========================================================================
    // TAB 3: KALENDER AKADEMIK BATCH
    // =========================================================================

    public function saveQuickCalendarEvent(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $validated = $this->validate([
            'calTitle' => ['required', 'string', 'max:200'],
            'calEventType' => ['required', 'string', 'in:' . implode(',', array_keys(AcademicCalendarEvent::EVENT_TYPES))],
            'calEventDate' => ['required', 'date'],
            'calStartTime' => ['nullable', 'string', 'max:20'],
            'calEndTime' => ['nullable', 'string', 'max:20'],
            'calDescription' => ['nullable', 'string', 'max:2000'],
            'calAutoNotify' => ['boolean'],
            'calNotifyDaysBefore' => ['integer', 'min:0', 'max:30'],
        ]);

        $event = AcademicCalendarEvent::create([
            'batch_id' => $batch->id,
            'title' => trim((string) $validated['calTitle']),
            'event_type' => (string) $validated['calEventType'],
            'event_date' => $validated['calEventDate'],
            'start_time' => filled($validated['calStartTime'] ?? null) ? trim((string) $validated['calStartTime']) : null,
            'end_time' => filled($validated['calEndTime'] ?? null) ? trim((string) $validated['calEndTime']) : null,
            'description' => filled($validated['calDescription'] ?? null) ? trim((string) $validated['calDescription']) : null,
            'auto_notify_in_app' => (bool) $validated['calAutoNotify'],
            'notify_days_before' => (int) $validated['calNotifyDaysBefore'],
            'created_by' => Auth::id(),
        ]);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'create',
            "Menambahkan agenda kalender \"{$event->title}\" ke batch {$batch->name}."
        );

        $this->calTitle = '';
        $this->calStartTime = '';
        $this->calEndTime = '';
        $this->calDescription = '';

        Notification::make()
            ->title('Agenda Kalender Akademik Ditambahkan')
            ->body("Agenda \"{$event->title}\" tersimpan dan tersinkron ke Kalender Akademik.")
            ->success()
            ->send();
    }

    public function deleteCalendarEvent(int $eventId): void
    {
        $event = AcademicCalendarEvent::where('batch_id', $this->selectedBatchId)->find($eventId);
        if (! $event) {
            return;
        }

        $title = $event->title;
        $event->delete();

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'delete',
            "Menghapus agenda kalender \"{$title}\" dari batch."
        );

        Notification::make()
            ->title("Agenda \"{$title}\" dihapus.")
            ->success()
            ->send();
    }

    // =========================================================================
    // TAB 4: PENUGASAN MENTOR / COACH BATCH
    // =========================================================================

    public function assignMentorToBatch(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $validated = $this->validate([
            'assignMentorUserId' => ['required', 'integer', 'exists:users,id'],
        ]);

        $mentor = User::find((int) $validated['assignMentorUserId']);
        if (! $mentor) {
            return;
        }

        $batch->mentors()->syncWithoutDetaching([$mentor->id]);
        $this->assignMentorUserId = '';

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            "Menugaskan mentor {$mentor->name} ke batch {$batch->name}."
        );

        Notification::make()
            ->title("Mentor {$mentor->name} Ditugaskan ke Batch")
            ->success()
            ->send();
    }

    public function removeMentorFromBatch(int $userId): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $mentor = User::find($userId);
        $batch->mentors()->detach($userId);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            'Melepas penugasan mentor ' . ($mentor?->name ?? "#{$userId}") . " dari batch {$batch->name}."
        );

        Notification::make()
            ->title('Penugasan mentor dari batch dilepas.')
            ->success()
            ->send();
    }

    // =========================================================================
    // TAB 6: UJIAN & PENILAIAN CEPAT BATCH
    // =========================================================================

    public function saveQuickExam(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $validated = $this->validate([
            'examTitle' => ['required', 'string', 'max:255'],
            'examType' => ['required', 'string', 'in:assignment,quiz,offline'],
            'examSessionId' => ['nullable', 'integer'],
            'examMaxScore' => ['required', 'numeric', 'min:1', 'max:1000'],
            'examPassingScore' => ['required', 'numeric', 'min:0', 'max:1000'],
            'examDurationMinutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'examAvailableFrom' => ['nullable', 'date'],
            'examDueAt' => ['nullable', 'date'],
            'examDescription' => ['nullable', 'string', 'max:5000'],
        ]);

        $sessionId = filled($validated['examSessionId'] ?? null)
            ? LearningSession::where('batch_id', $batch->id)->where('id', (int) $validated['examSessionId'])->value('id')
            : null;

        $exam = Exam::create([
            'batch_id' => $batch->id,
            'product_id' => $batch->product_id,
            'learning_session_id' => $sessionId,
            'created_by' => Auth::id(),
            'title' => trim((string) $validated['examTitle']),
            'type' => (string) $validated['examType'],
            'max_score' => (float) $validated['examMaxScore'],
            'passing_score' => (float) $validated['examPassingScore'],
            'duration_minutes' => $validated['examDurationMinutes'] !== null && $validated['examDurationMinutes'] !== '' ? (int) $validated['examDurationMinutes'] : null,
            'available_from' => filled($validated['examAvailableFrom'] ?? null) ? Carbon::parse($validated['examAvailableFrom']) : null,
            'due_at' => filled($validated['examDueAt'] ?? null) ? Carbon::parse($validated['examDueAt']) : null,
            'description' => filled($validated['examDescription'] ?? null) ? trim((string) $validated['examDescription']) : null,
            'is_published' => true,
        ]);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'create',
            "Membuat evaluasi \"{$exam->title}\" untuk batch {$batch->name}."
        );

        $this->examTitle = '';
        $this->examSessionId = '';
        $this->examDurationMinutes = null;
        $this->examDescription = '';

        Notification::make()
            ->title('Ujian / Tugas Baru Dibuat')
            ->body("\"{$exam->title}\" otomatis tersinkron ke menu Ujian & Penilaian.")
            ->success()
            ->send();
    }

    public function toggleExamPublished(int $examId): void
    {
        $exam = Exam::where('batch_id', $this->selectedBatchId)->find($examId);
        if (! $exam) {
            return;
        }

        $next = ! (bool) $exam->is_published;
        $exam->update(['is_published' => $next]);

        Notification::make()
            ->title($next ? "Ujian \"{$exam->title}\" dipublikasikan." : "Ujian \"{$exam->title}\" dijadikan draft.")
            ->success()
            ->send();
    }

    public function deleteQuickExam(int $examId): void
    {
        $exam = Exam::where('batch_id', $this->selectedBatchId)->find($examId);
        if (! $exam) {
            return;
        }

        $title = $exam->title;
        $exam->delete();

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'delete',
            "Menghapus ujian \"{$title}\" dari batch."
        );

        Notification::make()
            ->title("Ujian \"{$title}\" dihapus.")
            ->success()
            ->send();
    }

    // =========================================================================
    // TAB 7: PENGUMUMAN & KOMUNITAS BATCH
    // =========================================================================

    public function saveQuickAnnouncement(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $validated = $this->validate([
            'annTitle' => ['required', 'string', 'max:255'],
            'annCategory' => ['required', 'string', 'in:info,academic,event,urgent'],
            'annBody' => ['required', 'string', 'max:10000'],
            'annIsPinned' => ['boolean'],
        ]);

        $ann = Announcement::create([
            'title' => trim((string) $validated['annTitle']),
            'category' => (string) $validated['annCategory'],
            'body' => nl2br(e(trim((string) $validated['annBody']))),
            'batch_id' => $batch->id,
            'is_pinned' => (bool) $validated['annIsPinned'],
            'is_published' => true,
            'published_at' => now(),
            'created_by' => Auth::id(),
        ]);

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'create',
            "Menerbitkan pengumuman \"{$ann->title}\" untuk batch {$batch->name}."
        );

        $this->annTitle = '';
        $this->annBody = '';
        $this->annIsPinned = false;

        Notification::make()
            ->title('Pengumuman Batch Diterbitkan')
            ->body("\"{$ann->title}\" langsung tampil di Portal MIQANS peserta batch ini & menu Pengumuman Akademi.")
            ->success()
            ->send();
    }

    public function deleteQuickAnnouncement(int $announcementId): void
    {
        $ann = Announcement::where('batch_id', $this->selectedBatchId)->find($announcementId);
        if (! $ann) {
            return;
        }

        $title = $ann->title;
        $ann->delete();

        Notification::make()
            ->title("Pengumuman \"{$title}\" dihapus.")
            ->success()
            ->send();
    }

    public function toggleBatchGroupLock(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $group = $batch->ensureCommunityGroup();
        $next = ! (bool) $group->is_locked;
        $group->update(['is_locked' => $next]);

        Notification::make()
            ->title($next ? 'Grup Komunitas Dikunci (Hanya Admin/Mentor)' : 'Grup Komunitas Dibuka untuk Diskusi Peserta')
            ->success()
            ->send();
    }

    // =========================================================================
    // TAB 8: E-SERTIFIKAT & ALUMNI
    // =========================================================================

    public function graduateAndIssueCertificate(int $enrollmentId): void
    {
        $enrollment = Enrollment::with(['user', 'product', 'batch'])
            ->where('batch_id', $this->selectedBatchId)
            ->find($enrollmentId);
        if (! $enrollment) {
            return;
        }

        $certificate = app(CertificateIssuanceService::class)->issueForEnrollment(
            enrollment: $enrollment,
            notes: null,
            issuedBy: Auth::user(),
        );

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            "Meluluskan & menerbitkan E-Sertifikat {$certificate->certificate_number} untuk " . ($enrollment->user?->name ?? '-') . '.'
        );

        Notification::make()
            ->title('Peserta Lulus & E-Sertifikat Diterbitkan')
            ->body(($enrollment->user?->name ?? 'Peserta') . " ditetapkan Lulus ({$certificate->predicate}) • No: {$certificate->certificate_number} & tersinkron ke Database Alumni.")
            ->success()
            ->send();
    }

    public function bulkIssueBatchCertificates(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $res = app(CertificateIssuanceService::class)->bulkIssueForBatch($batch, Auth::user());

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            "Menerbitkan massal {$res['issued_count']} E-Sertifikat kelulusan untuk batch {$batch->name}."
        );

        Notification::make()
            ->title('Penerbitan Massal E-Sertifikat Selesai')
            ->body("{$res['issued_count']} peserta batch telah diterbitkan sertifikatnya dan otomatis tersinkron ke Database Alumni.")
            ->success()
            ->send();
    }

    public function syncBatchCommunityGroup(): void
    {
        $batch = Batch::find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $added = $batch->syncCommunityMembers();

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'update',
            "Menyinkronkan peserta batch {$batch->name} ke Grup Komunitas (+{$added} anggota baru)."
        );

        Notification::make()
            ->title('Grup Komunitas Tersinkron')
            ->body($added > 0 ? "{$added} peserta aktif baru otomatis dimasukkan ke grup komunitas batch." : 'Seluruh peserta aktif sudah terdaftar di grup komunitas batch.')
            ->success()
            ->send();
    }

    public function issueAndRemindTuitionMonth(int $monthNumber): void
    {
        $batch = Batch::with('product')->find($this->selectedBatchId);
        if (! $batch) {
            return;
        }

        $scheduleItem = collect($this->tuitionScheduleRows)->firstWhere('month', $monthNumber)
            ?? collect($batch->tuition_schedule ?? [])->firstWhere('month', $monthNumber);

        $amount = (float) ($scheduleItem['amount'] ?? $batch->effectiveMonthlyTuitionFee());
        $dueDate = (string) ($scheduleItem['due_date'] ?? now()->day(max(1, min(28, (int) ($batch->tuition_due_day ?: 5))))->toDateString());
        $label = (string) ($scheduleItem['label'] ?? "Bulan ke-{$monthNumber}");

        $result = app(AcademicSppReminderService::class)->issueAndRemindMonth(
            batch: $batch,
            monthNumber: $monthNumber,
            amount: $amount,
            dueDate: $dueDate,
            label: $label,
            forceNotify: true
        );

        app(AdminPageActivityLogger::class)->log(
            'intensive-class',
            'notify',
            "Menerbitkan tagihan ({$result['invoices_created']} baru) & mengirim {$result['sent']} pengingat Biaya Pendidikan {$label} batch {$batch->name}."
        );

        Notification::make()
            ->title("Pengingat Biaya Pendidikan {$label} Terkirim!")
            ->body("{$result['invoices_created']} tagihan baru diterbitkan & {$result['sent']} notifikasi dikirim ke Admin MIQA DM, Lonceng Portal, dan Halaman Tagihan.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$start, $end] = $this->resolveDateRange();

        $batches = Batch::with([
            'product',
            'communityGroup',
        ])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', 'active'),
                'learningSessions as total_sessions_count',
                'learningSessions as completed_sessions_count' => fn ($q) => $q->where('is_completed', true),
            ])
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->orderByDesc('id')
            ->get();

        $q = strtolower(trim($this->search));
        $filteredBatches = $q === ''
            ? $batches
            : $batches->filter(function (Batch $b) use ($q): bool {
                $haystack = strtolower($b->name . ' ' . $b->code . ' ' . ($b->product?->name ?? ''));

                return str_contains($haystack, $q);
            })->values();

        $totalSessionsAll = (int) $batches->sum('total_sessions_count');
        $completedSessionsAll = (int) $batches->sum('completed_sessions_count');

        $kpi = [
            'total_batches' => $batches->count(),
            'open_batches' => $batches->where('is_open_registration', true)->whereIn('status', ['open', 'ongoing'])->count(),
            'active_students' => (int) $batches->sum('active_students_count'),
            'completed_sessions' => $completedSessionsAll,
            'total_sessions' => $totalSessionsAll,
            'session_pct' => $totalSessionsAll > 0 ? round(($completedSessionsAll / $totalSessionsAll) * 100, 1) : 0.0,
        ];

        $selectedBatch = null;
        $batchSessions = collect();
        $batchEnrollments = collect();
        $batchInvoices = collect();
        $batchGroup = null;
        $batchGroupMembersCount = 0;
        $mentorOptions = [];
        $monthBillingSummary = [];
        $attendanceStatsByUser = [];
        $batchAttendanceAvg = 0.0;
        $batchCalendarTimeline = [];
        $batchMentors = collect();
        $availableMentorCandidates = collect();
        $batchExams = collect();
        $avgScoresByExam = collect();
        $batchAnnouncements = collect();
        $avgScoreByEnrollment = collect();
        $certificateStats = [
            'total_students' => 0,
            'graduated_count' => 0,
            'certificates_count' => 0,
            'alumni_count' => 0,
        ];

        if ($this->selectedBatchId) {
            $selectedBatch = Batch::with(['product', 'communityGroup', 'mentors'])->find($this->selectedBatchId);
            if ($selectedBatch) {
                $batchSessions = LearningSession::with(['mentor', 'items.mentor'])
                    ->withCount(['attendances', 'items'])
                    ->where('batch_id', $selectedBatch->id)
                    ->orderBy('meeting_number')
                    ->orderBy('scheduled_at')
                    ->get();

                $batchEnrollments = Enrollment::with(['user.alumniProfile', 'certificate'])
                    ->where('batch_id', $selectedBatch->id)
                    ->orderByDesc('id')
                    ->get();

                $sessionIds = $batchSessions->pluck('id')->all();
                $studentUserIds = $batchEnrollments->pluck('user_id')->filter()->unique()->all();

                $rawAttendances = ($sessionIds !== [] && $studentUserIds !== [] && Schema::hasTable('attendances'))
                    ? Attendance::query()
                        ->whereIn('learning_session_id', $sessionIds)
                        ->whereIn('user_id', $studentUserIds)
                        ->get(['user_id', 'learning_session_id', 'status'])
                    : collect();

                $groupedAttendances = $rawAttendances->groupBy('user_id');
                $totalSessionsCount = max(0, $batchSessions->count());
                $rateSum = 0.0;

                foreach ($batchEnrollments as $enr) {
                    $uAtts = $groupedAttendances->get($enr->user_id, collect());
                    $hadir = $uAtts->where('status', 'hadir')->count();
                    $izin = $uAtts->where('status', 'izin')->count();
                    $sakit = $uAtts->where('status', 'sakit')->count();
                    $alpha = $uAtts->where('status', 'alpha')->count();
                    $recorded = $uAtts->count();
                    $denominator = $recorded > 0 ? $recorded : $totalSessionsCount;
                    $rate = $denominator > 0 ? round(($hadir / $denominator) * 100, 1) : 0.0;
                    $badge = AttendanceQualityService::qualityBadge($rate);

                    $attendanceStatsByUser[(int) $enr->user_id] = [
                        'hadir' => $hadir,
                        'izin' => $izin,
                        'sakit' => $sakit,
                        'alpha' => $alpha,
                        'total' => $recorded,
                        'rate' => $rate,
                        'quality_label' => $badge['label'],
                        'quality_classes' => $badge['classes'],
                    ];
                    $rateSum += $rate;
                    $enr->setAttribute('present_count', $uAtts->whereIn('status', ['hadir', 'present', 'late'])->pluck('learning_session_id')->unique()->count());
                }

                $batchAttendanceAvg = $batchEnrollments->count() > 0
                    ? round($rateSum / $batchEnrollments->count(), 1)
                    : 0.0;

                $enrollmentIds = $batchEnrollments->pluck('id')->all();
                $batchInvoices = $enrollmentIds !== []
                    ? BillingInvoice::with('user')
                        ->whereIn('enrollment_id', $enrollmentIds)
                        ->orderBy('month_number')
                        ->orderBy('due_date')
                        ->get()
                    : collect();

                $batchGroup = $selectedBatch->communityGroup
                    ?: CommunityGroup::where('batch_id', $selectedBatch->id)->where('type', 'batch')->first();
                $batchGroupMembersCount = $batchGroup ? $batchGroup->members()->count() : 0;

                $mentorOptions = User::whereHas('roles', fn ($rq) => $rq->whereIn('name', ['mentor', 'ketua_protokoler', 'super_admin', 'admin_internal']))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all();

                $activeCount = $batchEnrollments->where('status', 'active')->count();
                foreach ($this->tuitionScheduleRows as $row) {
                    $m = (int) ($row['month'] ?? 0);
                    $forMonth = $batchInvoices->where('month_number', $m);
                    $monthBillingSummary[$m] = [
                        'issued' => $forMonth->count(),
                        'paid' => $forMonth->where('status', 'paid')->count(),
                        'unpaid' => $forMonth->whereIn('status', ['unpaid', 'overdue'])->count(),
                        'target_students' => $activeCount,
                    ];
                }

                // Tab 6: Exams & Avg StudentGrade
                $batchExams = Exam::with('learningSession')
                    ->withCount(['submissions', 'studentGrades'])
                    ->where('batch_id', $selectedBatch->id)
                    ->orderByDesc('id')
                    ->get();

                $examIds = $batchExams->pluck('id')->all();
                $avgScoresByExam = $examIds !== []
                    ? StudentGrade::whereIn('exam_id', $examIds)
                        ->selectRaw('exam_id, AVG(LEAST(100, score + COALESCE(bonus_score, 0))) as avg_score')
                        ->groupBy('exam_id')
                        ->pluck('avg_score', 'exam_id')
                    : collect();

                // Tab 3: Merged Academic Calendar Timeline for this Batch
                $events = AcademicCalendarEvent::where('batch_id', $selectedBatch->id)
                    ->orderBy('event_date')
                    ->orderBy('start_time')
                    ->get();

                $sppMonthsInEvents = $events->where('event_type', 'spp_reminder')
                    ->pluck('spp_month_number')
                    ->filter()
                    ->map(fn ($v): int => (int) $v)
                    ->all();

                $timeline = [];
                foreach ($events as $ev) {
                    $timeline[] = [
                        'id' => $ev->id,
                        'source' => 'event',
                        'deletable' => true,
                        'date' => $ev->event_date?->toDateString() ?? '',
                        'time' => trim(($ev->start_time ?? '') . (filled($ev->end_time) ? ' - ' . $ev->end_time : '')),
                        'type_key' => (string) $ev->event_type,
                        'type_label' => $ev->typeLabel(),
                        'title' => (string) $ev->title,
                        'description' => (string) ($ev->description ?? ''),
                        'auto_notify' => (bool) $ev->auto_notify_in_app,
                    ];
                }
                foreach ($batchSessions as $sess) {
                    if ($sess->scheduled_at) {
                        $timeline[] = [
                            'id' => $sess->id,
                            'source' => 'session',
                            'deletable' => false,
                            'date' => $sess->scheduled_at->toDateString(),
                            'time' => $sess->scheduled_at->format('H:i') . ' WIB',
                            'type_key' => 'session',
                            'type_label' => 'Sesi Belajar #' . ($sess->meeting_number ?: '-'),
                            'title' => (string) $sess->title,
                            'description' => $sess->mentor ? ('Mentor: ' . $sess->mentor->name) : '',
                            'auto_notify' => false,
                        ];
                    }
                }
                foreach ($batchExams as $ex) {
                    $exDate = $ex->due_at ?? $ex->available_from;
                    if ($exDate) {
                        $timeline[] = [
                            'id' => $ex->id,
                            'source' => 'exam',
                            'deletable' => false,
                            'date' => $exDate->toDateString(),
                            'time' => $exDate->format('H:i') . ' WIB',
                            'type_key' => 'exam_uas',
                            'type_label' => $ex->due_at ? 'Batas Ujian / Tugas' : 'Jadwal Ujian',
                            'title' => (string) $ex->title,
                            'description' => 'KKM: ' . number_format((float) $ex->passing_score, 0) . ' • Max: ' . number_format((float) $ex->max_score, 0),
                            'auto_notify' => false,
                        ];
                    }
                }
                foreach ($this->tuitionScheduleRows as $row) {
                    $m = (int) ($row['month'] ?? 0);
                    if (! empty($row['due_date']) && ! in_array($m, $sppMonthsInEvents, true)) {
                        $timeline[] = [
                            'id' => null,
                            'source' => 'tuition',
                            'deletable' => false,
                            'date' => (string) $row['due_date'],
                            'time' => 'Jatuh Tempo',
                            'type_key' => 'spp_reminder',
                            'type_label' => ! empty($row['locked']) ? 'Biaya Pendidikan (Paten)' : 'Biaya Pendidikan (Draft)',
                            'title' => 'Jatuh Tempo Biaya Pendidikan ' . ($row['label'] ?? "Bulan {$m}"),
                            'description' => 'Nominal: Rp ' . number_format((float) ($row['amount'] ?? 0), 0, ',', '.'),
                            'auto_notify' => false,
                        ];
                    }
                }
                usort($timeline, fn (array $a, array $b): int => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);
                $batchCalendarTimeline = $timeline;

                // Tab 4: Mentors connected via batch_mentors, sessions, or session items
                $assignedMentorIds = $selectedBatch->mentors->pluck('id')->all();
                $sessionMentorCounts = $batchSessions->whereNotNull('mentor_id')->groupBy('mentor_id')->map->count();
                $itemMentorCounts = $batchSessions->flatMap->items->whereNotNull('mentor_id')->groupBy('mentor_id')->map->count();

                $involvedMentorIds = array_values(array_unique(array_merge(
                    $assignedMentorIds,
                    $sessionMentorCounts->keys()->all(),
                    $itemMentorCounts->keys()->all()
                )));

                $batchMentors = $involvedMentorIds !== []
                    ? User::with('mentorProfile')
                        ->whereIn('id', $involvedMentorIds)
                        ->orderBy('name')
                        ->get()
                        ->map(function (User $u) use ($assignedMentorIds, $sessionMentorCounts, $itemMentorCounts): User {
                            $u->setAttribute('is_assigned_to_batch', in_array($u->id, $assignedMentorIds, true));
                            $u->setAttribute('sessions_handled_count', (int) ($sessionMentorCounts[$u->id] ?? 0));
                            $u->setAttribute('items_handled_count', (int) ($itemMentorCounts[$u->id] ?? 0));

                            return $u;
                        })
                    : collect();

                $availableMentorCandidates = User::with('mentorProfile')
                    ->where(function ($q): void {
                        $q->whereHas('mentorProfile')
                            ->orWhereHas('roles', fn ($rq) => $rq->whereIn('name', ['mentor', 'ketua_protokoler', 'super_admin', 'admin_internal']));
                    })
                    ->orderBy('name')
                    ->get();

                // Tab 7: Batch Announcements
                $batchAnnouncements = Announcement::with('creator')
                    ->where('batch_id', $selectedBatch->id)
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->get();

                // Tab 8: Certificates & Alumni
                $avgScoreByEnrollment = $enrollmentIds !== []
                    ? StudentGrade::whereIn('enrollment_id', $enrollmentIds)
                        ->selectRaw('enrollment_id, AVG(LEAST(100, score + COALESCE(bonus_score, 0))) as avg_score')
                        ->groupBy('enrollment_id')
                        ->pluck('avg_score', 'enrollment_id')
                    : collect();

                $certificateStats = [
                    'total_students' => $batchEnrollments->count(),
                    'graduated_count' => $batchEnrollments->where('status', 'graduated')->count(),
                    'certificates_count' => $batchEnrollments->filter(fn (Enrollment $e): bool => $e->certificate !== null)->count(),
                    'alumni_count' => $batchEnrollments->filter(fn (Enrollment $e): bool => $e->status === 'graduated' || $e->user?->alumniProfile !== null)->count(),
                ];
            }
        }

        return [
            'kpi' => $kpi,
            'batches' => $filteredBatches,
            'selectedBatch' => $selectedBatch,
            'batchSessions' => $batchSessions,
            'batchEnrollments' => $batchEnrollments,
            'batchInvoices' => $batchInvoices,
            'batchGroup' => $batchGroup,
            'batchGroupMembersCount' => $batchGroupMembersCount,
            'mentorOptions' => $mentorOptions,
            'monthBillingSummary' => $monthBillingSummary,
            'attendanceStatsByUser' => $attendanceStatsByUser,
            'batchAttendanceAvg' => $batchAttendanceAvg,
            'batchCalendarTimeline' => $batchCalendarTimeline,
            'batchMentors' => $batchMentors,
            'availableMentorCandidates' => $availableMentorCandidates,
            'batchExams' => $batchExams,
            'avgScoresByExam' => $avgScoresByExam,
            'batchAnnouncements' => $batchAnnouncements,
            'avgScoreByEnrollment' => $avgScoreByEnrollment,
            'certificateStats' => $certificateStats,
        ];
    }
}
