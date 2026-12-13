<?php

namespace App\Livewire;

use App\Support\AdminDateFilter;
use App\Support\AdminPageExportRegistry;
use Livewire\Component;

class PageDateRangePicker extends Component
{
    public string $pageKey = 'dashboard';

    public string $preset = AdminDateFilter::PRESET_ALL;

    public ?string $startDate = null;

    public ?string $endDate = null;

    public string $label = 'Semua Waktu';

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

        return view('livewire.page-date-range-picker', [
            'presets' => AdminDateFilter::globalPresetOptions(),
            'presetRanges' => $presetRanges,
            'months' => AdminDateFilter::shortMonthOptions(),
            'years' => AdminDateFilter::yearOptions(),
            'pageTitle' => $meta['title'],
            'templateHeaders' => $meta['headers'],
        ]);
    }
}
