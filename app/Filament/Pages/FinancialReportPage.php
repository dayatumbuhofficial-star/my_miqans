<?php

namespace App\Filament\Pages;

use App\Services\FinanceLedgerService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class FinancialReportPage extends Page
{
    protected static ?string $slug = 'financial-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Laporan Laba Rugi';

    protected static ?string $title = 'Laporan Laba Rugi (Profit & Loss) & Arus Kas';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.financial-report-page';

    public string $period = 'this_month';

    public ?string $customStart = null;

    public ?string $customEnd = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'admin_internal', 'finance'])
            || $user->can('View:FinancialReportPage')
        );
    }

    public function mount(): void
    {
        $this->customStart = now()->startOfMonth()->toDateString();
        $this->customEnd = now()->endOfMonth()->toDateString();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveDateRange(): array
    {
        return match ($this->period) {
            'last_month' => [
                now()->subMonthNoOverflow()->startOfMonth(),
                now()->subMonthNoOverflow()->endOfMonth(),
            ],
            'this_quarter' => [
                now()->startOfQuarter(),
                now()->endOfQuarter(),
            ],
            'this_year' => [
                now()->startOfYear(),
                now()->endOfYear(),
            ],
            'custom' => [
                $this->customStart ? Carbon::parse($this->customStart)->startOfDay() : now()->startOfMonth(),
                $this->customEnd ? Carbon::parse($this->customEnd)->endOfDay() : now()->endOfMonth(),
            ],
            default => [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$startDate, $endDate] = $this->resolveDateRange();
        $report = app(FinanceLedgerService::class)->buildProfitAndLossReport($startDate, $endDate);

        return [
            'report' => $report,
            'startStr' => $startDate->toDateString(),
            'endStr' => $endDate->toDateString(),
            'periodOptions' => [
                'this_month' => 'Bulan Ini',
                'last_month' => 'Bulan Lalu',
                'this_quarter' => 'Kuartal Ini',
                'this_year' => 'Tahun Ini',
                'custom' => 'Rentang Tanggal Kustom',
            ],
        ];
    }
}
