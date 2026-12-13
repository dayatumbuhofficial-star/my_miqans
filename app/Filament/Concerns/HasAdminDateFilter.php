<?php

namespace App\Filament\Concerns;

use App\Support\AdminDateFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

trait HasAdminDateFilter
{
    public string $datePreset = AdminDateFilter::PRESET_ALL;

    public int $dateFromMonth = 1;

    public int $dateFromYear = 2026;

    public int $dateToMonth = 1;

    public int $dateToYear = 2026;

    public ?string $dateFrom = null;

    public ?string $dateUntil = null;

    public function initializeHasAdminDateFilter(): void
    {
        $now = now();
        $this->dateFromMonth = (int) $now->month;
        $this->dateFromYear = (int) $now->year;
        $this->dateToMonth = (int) $now->month;
        $this->dateToYear = (int) $now->year;
        $this->dateFrom = $now->copy()->startOfMonth()->toDateString();
        $this->dateUntil = $now->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    protected function dateFilterParams(): array
    {
        return [
            'from_month' => $this->dateFromMonth,
            'from_year' => $this->dateFromYear,
            'to_month' => $this->dateToMonth,
            'to_year' => $this->dateToYear,
            'date_from' => $this->dateFrom,
            'date_until' => $this->dateUntil,
        ];
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    protected function resolveDateRange(): array
    {
        return AdminDateFilter::resolveRange($this->datePreset, $this->dateFilterParams());
    }

    protected function activeDateFilterLabel(): ?string
    {
        return AdminDateFilter::describe($this->datePreset, $this->dateFilterParams());
    }

    protected function applyDateFilterToQuery(Builder $query, string $column, bool $isDateOnly = false): Builder
    {
        return AdminDateFilter::applyToQuery(
            $query,
            $column,
            $this->datePreset,
            $this->dateFilterParams(),
            $isDateOnly,
        );
    }
}
