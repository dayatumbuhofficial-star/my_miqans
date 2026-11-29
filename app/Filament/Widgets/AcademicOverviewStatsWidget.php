<?php

namespace App\Filament\Widgets;

use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\ExamSubmission;
use App\Models\LearningSession;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class AcademicOverviewStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            'super_admin',
            'admin_internal',
            'mentor',
            'ketua_protokoler',
            'protokoler',
        ]);
    }

    protected function getStats(): array
    {
        $activeStudentsCount = Enrollment::where('status', 'active')
            ->distinct('user_id')
            ->count('user_id');

        $pendingSubmissionsCount = ExamSubmission::where('status', 'submitted')->count();

        $openSessionsCount = LearningSession::where('is_attendance_open', true)->count();

        $activeBatchesCount = Batch::whereIn('status', ['open', 'ongoing'])->count();

        return [
            Stat::make('Total Murid MIQANS Aktif', $activeStudentsCount . ' Peserta')
                ->description('Terdaftar pada program & batch aktif')
                ->color('primary')
                ->url(url('/admin/enrollments')),

            Stat::make('Tugas Online Menunggu Dinilai', $pendingSubmissionsCount . ' Kiriman')
                ->description($pendingSubmissionsCount > 0 ? 'Perlu penilaian & feedback Mentor' : 'Semua kiriman tugas telah dinilai')
                ->color($pendingSubmissionsCount > 0 ? 'warning' : 'success')
                ->url(url('/admin/exams')),

            Stat::make('Sesi Absensi Sedang Terbuka', $openSessionsCount . ' Sesi')
                ->description('Siap scan QR Kartu MIQANS / Token')
                ->color($openSessionsCount > 0 ? 'success' : 'gray')
                ->url(url('/admin/learning-sessions')),

            Stat::make('Total Batch Aktif', $activeBatchesCount . ' Angkatan')
                ->description('Berstatus Open atau Ongoing')
                ->color('info')
                ->url(url('/admin/batches')),
        ];
    }
}
