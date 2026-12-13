<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Models\Batch;
use App\Models\User;
use App\Services\AttendanceQualityService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AttendanceQualityPage extends Page
{
    use HasAdminDateFilter;

    protected static ?string $slug = 'attendance-quality';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Kualitas Absensi MIQANS';

    protected static ?string $title = 'Kualitas Absensi MIQANS (Per Pertemuan, Materi & Peserta)';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.attendance-quality-page';

    public string $activeTab = 'meeting';

    public ?string $batchFilter = null;

    public ?string $mentorFilter = null;

    public ?string $monthFilter = null;

    public string $modeFilter = 'all';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'admin_internal', 'ketua_protokoler', 'protokoler', 'mentor'])
            || $user->can('View:AttendanceQualityPage')
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User|null $viewer */
        $viewer = Auth::user();

        [$dateStart, $dateEnd] = $this->resolveDateRange();

        $report = app(AttendanceQualityService::class)->buildReport(
            viewer: $viewer,
            batchId: filled($this->batchFilter) ? (int) $this->batchFilter : null,
            mentorId: filled($this->mentorFilter) ? (int) $this->mentorFilter : null,
            monthNumber: filled($this->monthFilter) ? (int) $this->monthFilter : null,
            attendanceMode: $this->modeFilter,
            dateStart: $dateStart,
            dateEnd: $dateEnd,
        );

        $exportParams = array_filter([
            'batch_id' => $this->batchFilter,
            'mentor_id' => $this->mentorFilter,
            'month_number' => $this->monthFilter,
            'attendance_mode' => $this->modeFilter !== 'all' ? $this->modeFilter : null,
        ]);

        return [
            'report' => $report,
            'activeDateLabel' => $this->activeDateFilterLabel(),
            'exportUrl' => route('admin.attendance-quality.csv', $exportParams),
            'batches' => Batch::whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
                ->orderByDesc('id')
                ->pluck('name', 'id')
                ->all(),
            'mentors' => User::role(['mentor', 'super_admin'])->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }
}
