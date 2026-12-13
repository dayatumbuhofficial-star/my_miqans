<?php

namespace App\Livewire;

use App\Support\AdminDateFilter;
use Livewire\Component;

class AdminGlobalDatePicker extends Component
{
    public string $preset = AdminDateFilter::PRESET_ALL;

    public ?string $startDate = null;

    public ?string $endDate = null;

    public string $label = 'Semua Waktu';

    public function mount(): void
    {
        $state = AdminDateFilter::current();
        $this->preset = $state['preset'];
        $this->startDate = $state['start_date'];
        $this->endDate = $state['end_date'];
        $this->label = $state['label'];
    }

    public function selectPreset(string $preset, ?string $currentUrl = null): mixed
    {
        $state = AdminDateFilter::setSession($preset);
        $this->preset = $state['preset'];
        $this->startDate = $state['start_date'];
        $this->endDate = $state['end_date'];
        $this->label = $state['label'];

        $this->dispatch('admin-date-filter-updated', state: $state);

        if (filled($currentUrl)) {
            return $this->redirect($currentUrl);
        }

        return null;
    }

    public function applyRange(string $preset, ?string $startDate = null, ?string $endDate = null, ?string $currentUrl = null): mixed
    {
        $state = AdminDateFilter::setSession($preset, $startDate, $endDate);
        $this->preset = $state['preset'];
        $this->startDate = $state['start_date'];
        $this->endDate = $state['end_date'];
        $this->label = $state['label'];

        $this->dispatch('admin-date-filter-updated', state: $state);

        if (filled($currentUrl)) {
            return $this->redirect($currentUrl);
        }

        return null;
    }

    public function resetFilter(?string $currentUrl = null): mixed
    {
        AdminDateFilter::resetSession();
        $this->preset = AdminDateFilter::PRESET_ALL;
        $this->startDate = null;
        $this->endDate = null;
        $this->label = 'Semua Waktu';

        $this->dispatch('admin-date-filter-updated', state: AdminDateFilter::current());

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

        return view('livewire.admin-global-date-picker', [
            'presets' => AdminDateFilter::globalPresetOptions(),
            'presetRanges' => $presetRanges,
            'months' => AdminDateFilter::shortMonthOptions(),
            'years' => AdminDateFilter::yearOptions(),
        ]);
    }
}
