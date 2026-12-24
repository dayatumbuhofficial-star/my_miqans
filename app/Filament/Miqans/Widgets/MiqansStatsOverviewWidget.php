<?php

namespace App\Filament\Miqans\Widgets;

use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\StudentGrade;
use App\Services\Notifications\MiqansUnreadBadgeService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class MiqansStatsOverviewWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $userId = Auth::id();
        if (! $userId) {
            return [];
        }

        $enrollments = Enrollment::where('user_id', $userId)
            ->whereIn('status', ['active', 'graduated'])
            ->get();

        $activeClassesCount = $enrollments->where('status', 'active')->count();

        // Aggregate attendance percentage across active enrollments
        $totalHadir = 0;
        $totalRecorded = 0;
        foreach ($enrollments as $enrollment) {
            $summary = $enrollment->attendanceSummary();
            $totalHadir += $summary['hadir'];
            $totalRecorded += $summary['total'];
        }
        $attendancePct = $totalRecorded > 0 ? round(($totalHadir / $totalRecorded) * 100, 1) : 100.0;

        // Pending exams/assignments/quizzes for the student's batches/products
        $batchIds = $enrollments->pluck('batch_id')->filter()->unique()->values()->all();
        $productIds = $enrollments->pluck('product_id')->filter()->unique()->values()->all();

        $pendingExamsCount = 0;
        if (! empty($batchIds) || ! empty($productIds)) {
            $exams = Exam::where('is_published', true)
                ->where(function ($q) use ($batchIds, $productIds) {
                    if (! empty($batchIds)) {
                        $q->orWhereIn('batch_id', $batchIds);
                    }
                    if (! empty($productIds)) {
                        $q->orWhere(function ($sq) use ($productIds) {
                            $sq->whereNull('batch_id')->whereIn('product_id', $productIds);
                        });
                    }
                })
                ->get();

            $submittedExamIds = ExamSubmission::where('user_id', $userId)->pluck('exam_id')->all();
            $gradedExamIds = StudentGrade::where('user_id', $userId)->pluck('exam_id')->all();
            $completedIds = array_unique(array_merge($submittedExamIds, $gradedExamIds));

            $pendingExamsCount = $exams->whereNotIn('id', $completedIds)->count();
        }

        // Unpaid / Overdue SPP billing invoices
        $unpaidInvoices = BillingInvoice::where('user_id', $userId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->get();
        $unpaidCount = $unpaidInvoices->count();
        $unpaidTotal = (float) $unpaidInvoices->sum('amount');

        $firstEnrollment = $enrollments->first();
        $enrollmentUrl = $firstEnrollment
            ? url("/miqans/enrollments/{$firstEnrollment->id}")
            : url('/miqans/enrollments');

        return [
            Stat::make('Kelas Aktif', $activeClassesCount . ' Program')
                ->description('Klik untuk masuk ruang belajar')
                ->color('primary')
                ->url(url('/miqans/enrollments')),

            Stat::make('Persentase Kehadiran', $attendancePct . '%')
                ->description("{$totalHadir} hadir dari {$totalRecorded} sesi tercatat")
                ->color($attendancePct >= 75 ? 'success' : 'warning')
                ->url($enrollmentUrl),

            Stat::make('Tugas / Kuis Belum Dikerjakan', $pendingExamsCount . ' Evaluasi')
                ->description($pendingExamsCount > 0 ? 'Segera kerjakan sebelum tenggat' : 'Semua tugas & kuis telah selesai')
                ->color($pendingExamsCount > 0 ? 'warning' : 'success')
                ->url($enrollmentUrl),

            Stat::make('Tagihan Biaya Pendidikan Belum Lunas', $unpaidCount . ' Tagihan')
                ->description('Total: Rp ' . number_format($unpaidTotal, 0, ',', '.'))
                ->color($unpaidCount > 0 ? 'danger' : 'success')
                ->url(url('/miqans/billing-invoices')),

            ...$this->communityAndSocialStats(),
        ];
    }

    /**
     * @return array<int, Stat>
     */
    protected function communityAndSocialStats(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        $counts = app(MiqansUnreadBadgeService::class)->countsFor($user);

        return [
            Stat::make('Komunitas & Grup Chat', $counts['community'] > 0 ? $counts['community'] . ' Pesan Baru' : 'Semua Terbaca')
                ->description($counts['community'] > 0 ? 'Ada pesan baru yang belum dibaca' : 'Tidak ada pesan baru')
                ->color($counts['community'] > 0 ? 'danger' : 'success')
                ->url(url('/miqans/community')),

            Stat::make('Sosial Hub MIQANS', $counts['social_hub'] > 0 ? $counts['social_hub'] . ' Pembaruan Baru' : 'Up to Date')
                ->description($counts['social_hub'] > 0 ? 'Postingan atau interaksi baru menanti' : 'Belum ada pembaruan baru')
                ->color($counts['social_hub'] > 0 ? 'danger' : 'info')
                ->url(url('/miqans/social-hub')),
        ];
    }
}
