<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AdminDateFilter
{
    public const SESSION_KEY = 'admin_page_date_filter';

    public const PRESET_ALL = 'all';
    public const PRESET_TODAY = 'today';
    public const PRESET_7D = '7d';
    public const PRESET_LAST_WEEK = 'last_week';
    public const PRESET_30D = '30d';
    public const PRESET_MTD = 'month_to_date';
    public const PRESET_LAST_MONTH = 'last_month';
    public const PRESET_3M = '3m';
    public const PRESET_6M = '6m';
    public const PRESET_THIS_YEAR = 'this_year';
    public const PRESET_MTM = 'month_to_month';
    public const PRESET_D2D = 'date_to_date';

    /**
     * Global 2-panel picker left-hand quick presets (in display order).
     *
     * @return array<string, string>
     */
    public static function globalPresetOptions(): array
    {
        return [
            self::PRESET_ALL => 'Semua Waktu',
            self::PRESET_TODAY => 'Hari Ini',
            self::PRESET_7D => '7 Hari Terakhir',
            self::PRESET_LAST_WEEK => 'Minggu Lalu',
            self::PRESET_MTD => 'Bulan Ini',
            self::PRESET_LAST_MONTH => 'Bulan Lalu',
            self::PRESET_3M => '3 Bulan Terakhir',
            self::PRESET_6M => '6 Bulan Terakhir',
            self::PRESET_THIS_YEAR => 'Tahun Ini',
        ];
    }

    /**
     * Full preset options (used by table filters & legacy references).
     *
     * @return array<string, string>
     */
    public static function presetOptions(): array
    {
        return [
            self::PRESET_ALL => 'Semua Waktu',
            self::PRESET_TODAY => 'Hari Ini',
            self::PRESET_7D => '7 Hari Terakhir',
            self::PRESET_LAST_WEEK => 'Minggu Lalu',
            self::PRESET_30D => '30 Hari Terakhir',
            self::PRESET_MTD => 'Bulan Ini (Month-to-Date)',
            self::PRESET_LAST_MONTH => 'Bulan Lalu',
            self::PRESET_3M => '3 Bulan Terakhir',
            self::PRESET_6M => '6 Bulan Terakhir',
            self::PRESET_THIS_YEAR => 'Tahun Ini',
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
    public static function shortMonthOptions(): array
    {
        return [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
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
     * Resolve effective admin request path, safely handling Livewire AJAX updates via Referer header.
     */
    protected static function resolveRequestPath(): string
    {
        if (! app()->bound('request')) {
            return '';
        }

        $adminPrefix = trim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/');
        $path = trim(request()->path(), '/');

        if ($path !== '' && ($path === $adminPrefix || str_starts_with($path, $adminPrefix . '/'))) {
            return $path;
        }

        $referer = (string) request()->header('Referer', '');
        if ($referer !== '') {
            $refPath = trim((string) parse_url($referer, PHP_URL_PATH), '/');
            if ($refPath !== '' && ($refPath === $adminPrefix || str_starts_with($refPath, $adminPrefix . '/'))) {
                return $refPath;
            }
        }

        return $path;
    }

    /**
     * Resolve deterministic page_key from current admin URL or explicit override.
     */
    public static function resolvePageKey(?string $explicitKey = null): string
    {
        if (filled($explicitKey)) {
            return trim($explicitKey, '/');
        }

        if (! app()->bound('request')) {
            return 'dashboard';
        }

        $adminPrefix = trim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/');
        $path = self::resolveRequestPath();

        if ($path === $adminPrefix || $path === '') {
            return 'dashboard';
        }

        if (str_starts_with($path, $adminPrefix . '/')) {
            $sub = substr($path, strlen($adminPrefix) + 1);
            $firstSegment = explode('/', trim($sub, '/'))[0] ?? 'dashboard';

            return $firstSegment !== '' ? $firstSegment : 'dashboard';
        }

        return 'dashboard';
    }

    public static function sessionKey(?string $pageKey = null): string
    {
        return self::SESSION_KEY . '.' . self::resolvePageKey($pageKey);
    }

    /**
     * Whether the PageDateRangePicker should be rendered in the Filament page header hook.
     * Excluded on Dashboard (rendered inside Dashboard view itself), Academic Calendar (uses its own monthly calendar), and Create/Edit/View form pages.
     */
    public static function shouldRenderHeaderPicker(): bool
    {
        if (! app()->bound('request')) {
            return false;
        }

        if (self::isSingleRecordRequest()) {
            return false;
        }

        $pageKey = self::resolvePageKey();

        return ! in_array($pageKey, ['dashboard', 'academic-calendar'], true);
    }

    /**
     * Get the current per-page session state for the admin date filter.
     *
     * @return array{preset: string, start_date: ?string, end_date: ?string, label: string}
     */
    public static function current(?string $pageKey = null): array
    {
        $default = [
            'preset' => self::PRESET_ALL,
            'start_date' => null,
            'end_date' => null,
            'label' => 'Semua Waktu',
        ];

        if (! app()->bound('session')) {
            return $default;
        }

        $stored = session()->get(self::sessionKey($pageKey));
        if (! is_array($stored)) {
            return $default;
        }

        return [
            'preset' => (string) ($stored['preset'] ?? self::PRESET_ALL),
            'start_date' => isset($stored['start_date']) && filled($stored['start_date']) ? (string) $stored['start_date'] : null,
            'end_date' => isset($stored['end_date']) && filled($stored['end_date']) ? (string) $stored['end_date'] : null,
            'label' => (string) ($stored['label'] ?? 'Semua Waktu'),
        ];
    }

    /**
     * Store per-page admin date filter state into session.
     *
     * @return array{preset: string, start_date: ?string, end_date: ?string, label: string}
     */
    public static function setSession(string $preset, ?string $startDate = null, ?string $endDate = null, ?Carbon $now = null, ?string $pageKey = null): array
    {
        if ($preset === 'this_month') {
            $preset = self::PRESET_MTD;
        }

        if ($preset === 'custom') {
            $preset = self::PRESET_D2D;
        }

        [$start, $end] = self::resolveRange($preset, [
            'date_from' => $startDate,
            'date_until' => $endDate,
        ], $now);

        $presets = self::globalPresetOptions();
        if ($preset === self::PRESET_ALL || (! $start && ! $end)) {
            $state = [
                'preset' => self::PRESET_ALL,
                'start_date' => null,
                'end_date' => null,
                'label' => 'Semua Waktu',
            ];
        } else {
            $label = $presets[$preset] ?? self::formatCompactRange($start, $end);
            $state = [
                'preset' => $preset,
                'start_date' => $start?->toDateString(),
                'end_date' => $end?->toDateString(),
                'label' => $label,
            ];
        }

        if (app()->bound('session')) {
            session()->put(self::sessionKey($pageKey), $state);
        }

        return $state;
    }

    public static function resetSession(?string $pageKey = null): void
    {
        if (app()->bound('session')) {
            session()->forget(self::sessionKey($pageKey));
        }
    }

    public static function isGlobalActive(?string $pageKey = null): bool
    {
        $state = self::current($pageKey);

        return $state['preset'] !== self::PRESET_ALL
            && (filled($state['start_date']) || filled($state['end_date']));
    }

    /**
     * Resolve current session per-page date filter into [?Carbon $start, ?Carbon $end].
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public static function currentRange(?Carbon $now = null, ?string $pageKey = null): array
    {
        $state = self::current($pageKey);

        if ($state['preset'] === self::PRESET_ALL) {
            return [null, null];
        }

        if (filled($state['start_date']) || filled($state['end_date'])) {
            return self::resolveDateToDate([
                'date_from' => $state['start_date'],
                'date_until' => $state['end_date'],
            ]);
        }

        return self::resolveRange($state['preset'], [], $now);
    }

    /**
     * Whether current request is a single-record detail/edit/create route that should NOT be blocked by global date filter.
     */
    public static function isSingleRecordRequest(): bool
    {
        if (! app()->bound('request')) {
            return false;
        }

        $request = request();
        if ($request->routeIs('*.edit', '*.view', '*.create')) {
            return true;
        }

        $path = self::resolveRequestPath();

        if (preg_match('#/(edit|view|create)$#', $path)) {
            return true;
        }

        $adminPrefix = trim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/');
        if (str_starts_with($path, $adminPrefix . '/')) {
            $segments = array_values(array_filter(explode('/', substr($path, strlen($adminPrefix) + 1))));
            // e.g. miqans-crms/12 (ViewRecord route without /view suffix)
            if (count($segments) >= 2 && is_numeric($segments[1])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apply the per-page session date filter to an Eloquent Builder (safely skipped on edit/view routes).
     */
    public static function applyCurrentToQuery(Builder $query, string $column, bool $isDateOnly = false, ?string $pageKey = null): Builder
    {
        if (self::isSingleRecordRequest()) {
            return $query;
        }

        [$start, $end] = self::currentRange(null, $pageKey);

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

        if ($preset === 'custom') {
            $preset = self::PRESET_D2D;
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
            self::PRESET_LAST_WEEK => [
                $reference->copy()->subWeek()->startOfWeek(Carbon::MONDAY)->startOfDay(),
                $reference->copy()->subWeek()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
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
            self::PRESET_3M => [
                $reference->copy()->subMonthsNoOverflow(2)->startOfMonth()->startOfDay(),
                $reference->copy()->endOfDay(),
            ],
            self::PRESET_6M => [
                $reference->copy()->subMonthsNoOverflow(5)->startOfMonth()->startOfDay(),
                $reference->copy()->endOfDay(),
            ],
            self::PRESET_THIS_YEAR => [
                $reference->copy()->startOfYear()->startOfDay(),
                $reference->copy()->endOfDay(),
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

    public static function formatCompactRange(?Carbon $start, ?Carbon $end): string
    {
        if (! $start && ! $end) {
            return 'Semua Waktu';
        }

        $months = self::shortMonthOptions();
        $fmt = static fn (Carbon $d, bool $withYear = true): string => sprintf(
            '%02d %s%s',
            $d->day,
            $months[$d->month] ?? $d->format('M'),
            $withYear ? ' ' . $d->year : ''
        );

        if ($start && $end) {
            if ($start->isSameDay($end)) {
                return $fmt($start, true);
            }

            if ($start->year === $end->year) {
                return $fmt($start, false) . ' - ' . $fmt($end, true);
            }

            return $fmt($start, true) . ' - ' . $fmt($end, true);
        }

        if ($start) {
            return 'Mulai ' . $fmt($start, true);
        }

        return 's/d ' . $fmt($end, true);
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
