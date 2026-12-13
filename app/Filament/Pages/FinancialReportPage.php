<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Services\FinanceLedgerService;
use App\Support\AdminDateFilter;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class FinancialReportPage extends Page
{
    use HasAdminDateFilter;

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
        $this->initializeHasAdminDateFilter();
        if (! AdminDateFilter::isGlobalActive('financial-report')) {
            $this->datePreset = AdminDateFilter::PRESET_MTD;
        }
        $this->customStart = $this->dateFrom ?? now()->startOfMonth()->toDateString();
        $this->customEnd = $this->dateUntil ?? now()->endOfMonth()->toDateString();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveReportDateRange(): array
    {
        if ($this->datePreset !== AdminDateFilter::PRESET_ALL) {
            [$start, $end] = $this->resolveDateRange();
            if ($start || $end) {
                return [
                    $start ?? now()->startOfYear(),
                    $end ?? now()->endOfDay(),
                ];
            }
        }

        return [
            now()->subYears(5)->startOfYear(),
            now()->endOfDay(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$startDate, $endDate] = $this->resolveReportDateRange();
        $report = app(FinanceLedgerService::class)->buildProfitAndLossReport($startDate, $endDate);

        return [
            'report' => $report,
            'startStr' => $startDate->toDateString(),
            'endStr' => $endDate->toDateString(),
            'activeDateLabel' => $this->activeDateFilterLabel(),
            'periodOptions' => AdminDateFilter::presetOptions(),
        ];
    }
}
