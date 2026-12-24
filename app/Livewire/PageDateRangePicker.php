<?php

namespace App\Livewire;

use App\Services\AdminPageActivityLogger;
use App\Support\AdminDateFilter;
use App\Support\AdminPageExportRegistry;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class PageDateRangePicker extends Component
{
    public string $pageKey = 'dashboard';

    public string $preset = AdminDateFilter::PRESET_ALL;

    public ?string $startDate = null;

    public ?string $endDate = null;

    public string $label = 'Semua Waktu';

    public string $activityPreset = 'all';

    public ?string $activityStartDate = null;

    public ?string $activityEndDate = null;

    public string $activityUserId = '';

    public int $activityPage = 1;

    public function mount(?string $pageKey = null): void
    {
        $this->pageKey = AdminDateFilter::resolvePageKey($pageKey);
        $state = AdminDateFilter::current($this->pageKey);

        $this->preset = $state['preset'];
        $this->startDate = $state['start_date'];
        $this->endDate = $state['end_date'];
        $this->label = $state['label'];
    }

    public function selectPreset(string $preset, ?string $currentUrl = null): mixed
    {
        $state = AdminDateFilter::setSession($preset, null, null, null, $this->pageKey);
        $this->preset = $state['preset'];
        $this->startDate = $state['start_date'];
        $this->endDate = $state['end_date'];
        $this->label = $state['label'];

        $this->dispatch('admin-date-filter-updated', pageKey: $this->pageKey, state: $state);

        if (filled($currentUrl)) {
            return $this->redirect($currentUrl);
        }

        return null;
    }

    public function applyRange(string $preset, ?string $startDate = null, ?string $endDate = null, ?string $currentUrl = null): mixed
    {
        $state = AdminDateFilter::setSession($preset, $startDate, $endDate, null, $this->pageKey);
        $this->preset = $state['preset'];
        $this->startDate = $state['start_date'];
        $this->endDate = $state['end_date'];
        $this->label = $state['label'];

        $this->dispatch('admin-date-filter-updated', pageKey: $this->pageKey, state: $state);

        if (filled($currentUrl)) {
            return $this->redirect($currentUrl);
        }

        return null;
    }

    public function resetFilter(?string $currentUrl = null): mixed
    {
        AdminDateFilter::resetSession($this->pageKey);
        $this->preset = AdminDateFilter::PRESET_ALL;
        $this->startDate = null;
        $this->endDate = null;
        $this->label = 'Semua Waktu';

        $this->dispatch('admin-date-filter-updated', pageKey: $this->pageKey, state: AdminDateFilter::current($this->pageKey));

        if (filled($currentUrl)) {
            return $this->redirect($currentUrl);
        }

        return null;
    }

    public function setActivityPreset(string $preset): void
    {
        $this->activityPreset = $preset;
        $this->activityPage = 1;

        match ($preset) {
            'today' => [
                $this->activityStartDate = now()->toDateString(),
                $this->activityEndDate = now()->toDateString(),
            ],
            '7_days' => [
                $this->activityStartDate = now()->subDays(6)->toDateString(),
                $this->activityEndDate = now()->toDateString(),
            ],
            'this_month' => [
                $this->activityStartDate = now()->startOfMonth()->toDateString(),
                $this->activityEndDate = now()->endOfMonth()->toDateString(),
            ],
            default => [
                $this->activityPreset = 'all',
                $this->activityStartDate = null,
                $this->activityEndDate = null,
            ],
        };
    }

    public function updatedActivityStartDate(): void
    {
        $this->activityPreset = (filled($this->activityStartDate) || filled($this->activityEndDate)) ? 'custom' : 'all';
        $this->activityPage = 1;
    }

    public function updatedActivityEndDate(): void
    {
        $this->activityPreset = (filled($this->activityStartDate) || filled($this->activityEndDate)) ? 'custom' : 'all';
        $this->activityPage = 1;
    }

    public function updatedActivityUserId(): void
    {
        $this->activityPage = 1;
    }

    public function resetActivityFilters(): void
    {
        $this->activityPreset = 'all';
        $this->activityStartDate = null;
        $this->activityEndDate = null;
        $this->activityUserId = '';
        $this->activityPage = 1;
    }

    public function prevActivityPage(): void
    {
        if ($this->activityPage > 1) {
            $this->activityPage--;
        }
    }

    public function nextActivityPage(): void
    {
        $this->activityPage++;
    }

    public function render()
    {
        $presetRanges = [];
        foreach (array_keys(AdminDateFilter::globalPresetOptions()) as $key) {
            [$s, $e] = AdminDateFilter::resolveRange($key);
            $presetRanges[$key] = [
                'start' => $s?->toDateString(),
                'end' => $e?->toDateString(),
            ];
        }

        $meta = AdminPageExportRegistry::resolve($this->pageKey);
        $logger = app(AdminPageActivityLogger::class);
        $perPage = 15;

        $activityTotalCount = 0;
        $activityFilteredCount = 0;
        $activityLastPage = 1;
        $activityLogs = collect();
        $activityActors = collect();

        if (Schema::hasTable('admin_page_activity_logs')) {
            $activityTotalCount = $logger->totalForPage($this->pageKey);
            $activityActors = $logger->actorsForPage($this->pageKey);

            $userId = is_numeric($this->activityUserId) && (int) $this->activityUserId > 0
                ? (int) $this->activityUserId
                : null;

            $filteredQuery = $logger->queryForPage(
                $this->pageKey,
                $this->activityStartDate,
                $this->activityEndDate,
                $userId,
            );

            $activityFilteredCount = (clone $filteredQuery)->count();
            $activityLastPage = max(1, (int) ceil($activityFilteredCount / $perPage));
            if ($this->activityPage > $activityLastPage) {
                $this->activityPage = $activityLastPage;
            }
            if ($this->activityPage < 1) {
                $this->activityPage = 1;
            }

            $activityLogs = $filteredQuery
                ->forPage($this->activityPage, $perPage)
                ->get();
        }

        return view('livewire.page-date-range-picker', [
            'presets' => AdminDateFilter::globalPresetOptions(),
            'presetRanges' => $presetRanges,
            'months' => AdminDateFilter::shortMonthOptions(),
            'years' => AdminDateFilter::yearOptions(),
            'pageTitle' => $meta['title'],
            'templateHeaders' => $meta['headers'],
            'activityLogs' => $activityLogs,
            'activityTotalCount' => $activityTotalCount,
            'activityFilteredCount' => $activityFilteredCount,
            'activityCurrentPage' => $this->activityPage,
            'activityLastPage' => $activityLastPage,
            'activityActors' => $activityActors,
        ]);
    }
}
