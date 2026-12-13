<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AdminDateFilter
{
    public const PRESET_ALL = 'all';
    public const PRESET_TODAY = 'today';
    public const PRESET_7D = '7d';
    public const PRESET_30D = '30d';
    public const PRESET_MTD = 'month_to_date';
    public const PRESET_LAST_MONTH = 'last_month';
    public const PRESET_MTM = 'month_to_month';
    public const PRESET_D2D = 'date_to_date';

    /**
     * @return array<string, string>
     */
    public static function presetOptions(): array
    {
        return [
            self::PRESET_ALL => 'Semua Waktu',
            self::PRESET_TODAY => 'Hari Ini',
            self::PRESET_7D => '7 Hari Terakhir',
            self::PRESET_30D => '30 Hari Terakhir',
            self::PRESET_MTD => 'Month-to-Date (Bulan Berjalan)',
            self::PRESET_LAST_MONTH => 'Bulan Lalu',
            self::PRESET_MTM => 'Month-to-Month (Pilih Bulan & Tahun)',
            self::PRESET_D2D => 'Date-to-Date (Rentang Tanggal Kustom)',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function monthOptions(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function yearOptions(): array
    {
        $currentYear = (int) now()->year;
        $years = [];

        for ($year = $currentYear - 4; $year <= $currentYear + 1; $year++) {
            $years[$year] = (string) $year;
        }

        return $years;
    }

    /**
     * Resolve start and end Carbon instances for the given preset & parameters.
     *
     * @param  array<string, mixed>  $params
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public static function resolveRange(?string $preset, array $params = [], ?Carbon $now = null): array
    {
        $reference = ($now ? $now->copy() : now());
        $preset = $preset ?: self::PRESET_ALL;

        if ($preset === 'this_month') {
            $preset = self::PRESET_MTD;
        }

        return match ($preset) {
            self::PRESET_TODAY => [
                $reference->copy()->startOfDay(),
                $reference->copy()->endOfDay(),
            ],
            self::PRESET_7D => [
                $reference->copy()->subDays(6)->startOfDay(),
                $reference->copy()->endOfDay(),
            ],
            self::PRESET_30D => [
                $reference->copy()->subDays(29)->startOfDay(),
                $reference->copy()->endOfDay(),
            ],
            self::PRESET_MTD => [
                $reference->copy()->startOfMonth()->startOfDay(),
                $reference->copy()->endOfDay(),
            ],
            self::PRESET_LAST_MONTH => [
                $reference->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay(),
                $reference->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay(),
            ],
            self::PRESET_MTM => self::resolveMonthToMonth($params, $reference),
            self::PRESET_D2D => self::resolveDateToDate($params),
            default => [null, null],
        };
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    protected static function resolveMonthToMonth(array $params, Carbon $reference): array
    {
        $fromMonth = max(1, min(12, (int) ($params['from_month'] ?? $params['month'] ?? $reference->month)));
        $fromYear = max(2000, min(2100, (int) ($params['from_year'] ?? $params['year'] ?? $reference->year)));

        $toMonth = max(1, min(12, (int) ($params['to_month'] ?? $fromMonth)));
        $toYear = max(2000, min(2100, (int) ($params['to_year'] ?? $fromYear)));

        $start = Carbon::create($fromYear, $fromMonth, 1)->startOfMonth()->startOfDay();
        $end = Carbon::create($toYear, $toMonth, 1)->endOfMonth()->endOfDay();

        if ($start->gt($end)) {
            $temp = $start->copy();
            $start = Carbon::create($toYear, $toMonth, 1)->startOfMonth()->startOfDay();
            $end = $temp->endOfMonth()->endOfDay();
        }

        return [$start, $end];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    protected static function resolveDateToDate(array $params): array
    {
        $rawFrom = $params['date_from'] ?? $params['from'] ?? null;
        $rawUntil = $params['date_until'] ?? $params['until'] ?? null;

        $start = null;
        $end = null;

        if (filled($rawFrom)) {
            try {
                $start = Carbon::parse((string) $rawFrom)->startOfDay();
            } catch (\Throwable) {
                $start = null;
            }
        }

        if (filled($rawUntil)) {
            try {
                $end = Carbon::parse((string) $rawUntil)->endOfDay();
            } catch (\Throwable) {
                $end = null;
            }
        }

        if ($start && $end && $start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    /**
     * Format active filter indicator label, e.g. "Periode: 01 Dec 2026 - 13 Dec 2026".
     *
     * @param  array<string, mixed>  $params
     */
    public static function describe(?string $preset, array $params = [], ?Carbon $now = null): ?string
    {
        [$start, $end] = self::resolveRange($preset, $params, $now);

        if (! $start && ! $end) {
            return null;
        }

        if ($start && $end) {
            if ($start->isSameDay($end)) {
                return 'Periode: ' . $start->format('d M Y');
            }

            return 'Periode: ' . $start->format('d M Y') . ' - ' . $end->format('d M Y');
        }

        if ($start) {
            return 'Periode: mulai ' . $start->format('d M Y');
        }

        return 'Periode: s/d ' . $end->format('d M Y');
    }

    /**
     * Apply resolved date range to an Eloquent Builder safely.
     *
     * @param  array<string, mixed>  $params
     */
    public static function applyToQuery(
        Builder $query,
        string $column,
        ?string $preset,
        array $params = [],
        bool $isDateOnly = false,
        ?Carbon $now = null,
    ): Builder {
        [$start, $end] = self::resolveRange($preset, $params, $now);

        if (! $start && ! $end) {
            return $query;
        }

        if ($isDateOnly) {
            return $query
                ->when($start, fn (Builder $q) => $q->whereDate($column, '>=', $start->toDateString()))
                ->when($end, fn (Builder $q) => $q->whereDate($column, '<=', $end->toDateString()));
        }

        return $query
            ->when($start, fn (Builder $q) => $q->where($column, '>=', $start))
            ->when($end, fn (Builder $q) => $q->where($column, '<=', $end));
    }
}
