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

    protected function resolveFilterPageKey(): string
    {
        if (method_exists($this, 'getResource')) {
            $resource = static::getResource();
            if (method_exists($resource, 'getSlug')) {
                return trim((string) $resource::getSlug(), '/');
            }
        }

        if (method_exists(static::class, 'getSlug')) {
            return trim((string) static::getSlug(), '/');
        }

        return AdminDateFilter::resolvePageKey();
    }

    public function initializeHasAdminDateFilter(): void
    {
        $now = now();
        $pageKey = $this->resolveFilterPageKey();
        $global = AdminDateFilter::current($pageKey);

        $this->datePreset = $global['preset'];
        $this->dateFromMonth = (int) $now->month;
        $this->dateFromYear = (int) $now->year;
        $this->dateToMonth = (int) $now->month;
        $this->dateToYear = (int) $now->year;
        $this->dateFrom = $global['start_date'] ?? $now->copy()->startOfMonth()->toDateString();
        $this->dateUntil = $global['end_date'] ?? $now->toDateString();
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
        if ($this->datePreset !== AdminDateFilter::PRESET_ALL) {
            return AdminDateFilter::resolveRange($this->datePreset, $this->dateFilterParams());
        }

        return AdminDateFilter::currentRange(null, $this->resolveFilterPageKey());
    }

    protected function activeDateFilterLabel(): ?string
    {
        $pageKey = $this->resolveFilterPageKey();

        if ($this->datePreset !== AdminDateFilter::PRESET_ALL) {
            return AdminDateFilter::describe($this->datePreset, $this->dateFilterParams());
        }

        return AdminDateFilter::isGlobalActive($pageKey)
            ? 'Periode: ' . AdminDateFilter::current($pageKey)['label']
            : null;
    }

    protected function applyDateFilterToQuery(Builder $query, string $column, bool $isDateOnly = false): Builder
    {
        if ($this->datePreset !== AdminDateFilter::PRESET_ALL) {
            return AdminDateFilter::applyToQuery(
                $query,
                $column,
                $this->datePreset,
                $this->dateFilterParams(),
                $isDateOnly,
            );
        }

        return AdminDateFilter::applyCurrentToQuery($query, $column, $isDateOnly, $this->resolveFilterPageKey());
    }
}
