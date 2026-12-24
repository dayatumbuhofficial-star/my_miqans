@props([
    'label',
    'filterKey',
    'sortColumn' => null,
    'sortType' => 'text',
    'options' => [],
    'activeFilter' => null,
    'activeSortColumn' => null,
    'activeSortDirection' => 'desc',
])

@php
    $activeSelected = is_array($activeFilter)
        ? array_values(array_map('strval', $activeFilter['selected'] ?? []))
        : (filled($activeFilter) ? [(string) $activeFilter] : []);
    $activeSearch = is_array($activeFilter) ? (string) ($activeFilter['search'] ?? '') : '';

    $isFilterActive = count($activeSelected) > 0 || filled($activeSearch);
    $isSortActive = filled($sortColumn) && $activeSortColumn === $sortColumn;
    $isAnyActive = $isFilterActive || $isSortActive;

    $sortOptions = match ($sortType) {
        'number' => [
            ['dir' => 'asc', 'label' => '↑ Terkecil → Terbesar'],
            ['dir' => 'desc', 'label' => '↓ Terbesar → Terkecil'],
        ],
        'date' => [
            ['dir' => 'desc', 'label' => '↓ Terbaru → Terlama'],
            ['dir' => 'asc', 'label' => '↑ Terlama → Terbaru'],
        ],
        default => [
            ['dir' => 'asc', 'label' => '↑ Urutkan A → Z'],
            ['dir' => 'desc', 'label' => '↓ Urutkan Z → A'],
        ],
    };

    $normalizedOptions = [];
    foreach ($options as $optVal => $optLbl) {
        $normalizedOptions[] = [
            'value' => (string) $optVal,
            'label' => (string) $optLbl,
        ];
    }
@endphp

<span
    class="inline-flex items-center gap-1.5 select-none"
    x-data="{
        open: false,
        top: 0,
        left: 0,
        search: @js($activeSearch),
        selectedValues: @js($activeSelected),
        options: @js($normalizedOptions),
        get filteredOptions() {
            const q = (this.search || '').trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter(o =>
                o.label.toLowerCase().includes(q) || o.value.toLowerCase().includes(q)
            );
        },
        isChecked(val) {
            return this.selectedValues.includes(String(val));
        },
        toggleOption(val) {
            const strVal = String(val);
            if (this.selectedValues.includes(strVal)) {
                this.selectedValues = this.selectedValues.filter(v => v !== strVal);
            } else {
                this.selectedValues = [...this.selectedValues, strVal];
            }
        },
        toggleAll() {
            this.selectedValues = [];
        },
        toggle() {
            if (this.open) {
                this.open = false;
                return;
            }
            const rect = this.$refs.trigger.getBoundingClientRect();
            this.top = rect.bottom + window.scrollY + 6;
            this.left = Math.max(12, Math.min(rect.left + window.scrollX, document.documentElement.scrollWidth - 272));
            this.open = true;
            this.$nextTick(() => {
                if (this.$refs.searchInput) this.$refs.searchInput.focus();
            });
        },
        applySort(dir) {
            this.open = false;
            $wire.setExcelSort(@js($sortColumn), dir);
        },
        applyFilters() {
            const cleanSearch = (this.search || '').trim();
            this.open = false;
            $wire.setExcelFilter(@js($filterKey), {
                selected: this.selectedValues,
                search: cleanSearch
            });
        },
        resetThis() {
            this.search = '';
            this.selectedValues = [];
            this.open = false;
            $wire.setExcelFilter(@js($filterKey), null);
        }
    }"
    @keydown.escape.window="open = false"
    @resize.window="open = false"
>
    <span style="white-space: nowrap;">{{ $label }}</span>

    <button
        type="button"
        x-ref="trigger"
        @click.stop.prevent="toggle()"
        @mousedown.stop
        title="{{ $isFilterActive ? 'Filter aktif (' . (count($activeSelected) > 0 ? count($activeSelected) . ' dipilih' : $activeSearch) . ')' : 'Urutkan & Filter ' . $label }}"
        data-testid="excel-filter-{{ $filterKey }}"
        style="position: relative; display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; border-radius: 6px; border: 1px solid {{ $isAnyActive ? '#D4AF37' : '#CBD5E1' }}; background: {{ $isAnyActive ? '#061E3A' : '#FFFFFF' }}; color: {{ $isAnyActive ? '#F4D57B' : '#64748B' }}; cursor: pointer; transition: all 0.15s ease; flex-shrink: 0;"
    >
        <svg width="11" height="11" viewBox="0 0 24 24" fill="{{ $isAnyActive ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
        </svg>
        @if ($isFilterActive)
            <span style="position: absolute; top: -3px; right: -3px; width: 7px; height: 7px; border-radius: 9999px; background: #D4AF37; border: 1.5px solid #FFFFFF;"></span>
        @endif
    </button>

    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            @click.outside="open = false"
            @click.stop
            @mousedown.stop
            :style="{
                position: 'absolute',
                top: top + 'px',
                left: left + 'px',
                width: '260px',
                zIndex: 999999,
                backgroundColor: '#ffffff',
                border: '1px solid #cbd5e1',
                borderRadius: '12px',
                boxShadow: '0 20px 45px -12px rgba(6, 30, 58, 0.25), 0 4px 12px rgba(0, 0, 0, 0.08)',
                color: '#0f172a',
                overflow: 'hidden'
            }"
        >
            {{-- Header + Sort Buttons --}}
            <div style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 8px 10px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                    <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">
                        {{ $label }}
                    </span>
                    <span x-show="selectedValues.length > 0"
                          style="font-size: 10px; font-weight: 800; background-color: #061E3A; color: #F4D57B; padding: 1px 6px; border-radius: 9999px;"
                          x-text="selectedValues.length + ' dipilih'"></span>
                </div>
                @if ($sortColumn)
                    <div style="display: flex; flex-direction: column; gap: 3px;">
                        @foreach ($sortOptions as $sOpt)
                            @php
                                $sortActive = $isSortActive && $activeSortDirection === $sOpt['dir'];
                            @endphp
                            <button
                                type="button"
                                @click.stop.prevent="applySort(@js($sOpt['dir']))"
                                style="width: 100%; text-align: left; padding: 6px 9px; border-radius: 7px; border: 1px solid {{ $sortActive ? '#061E3A' : '#e2e8f0' }}; background-color: {{ $sortActive ? '#061E3A' : '#ffffff' }}; color: {{ $sortActive ? '#ffffff' : '#0f172a' }}; font-size: 11.5px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: space-between;"
                            >
                                <span>{{ $sOpt['label'] }}</span>
                                @if ($sortActive)
                                    <span style="color: #F4D57B;">✓</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Custom Search Input --}}
            <div style="padding: 8px 10px 0; background-color: #ffffff;">
                <input
                    type="text"
                    x-ref="searchInput"
                    x-model="search"
                    @keydown.enter.stop.prevent="applyFilters()"
                    placeholder="Cari atau ketik nilai..."
                    style="width: 100%; box-sizing: border-box; background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 10px; font-size: 12px; color: #0f172a; outline: none;"
                />
            </div>

            {{-- Multi-Select Unique Values Checkbox List --}}
            <div style="margin-top: 8px; padding: 4px 8px; background-color: #ffffff; max-height: 190px; overflow-y: auto; overflow-x: hidden; display: flex; flex-direction: column; gap: 2px;">
                <button
                    type="button"
                    @click.stop.prevent="toggleAll()"
                    :style="selectedValues.length === 0
                        ? 'display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;text-align:left;font-size:12.5px;line-height:1.35;font-weight:700;padding:7px 10px;border-radius:6px;border:none;cursor:pointer;background-color:#eff6ff;color:#061E3A;'
                        : 'display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;text-align:left;font-size:12.5px;line-height:1.35;font-weight:500;padding:7px 10px;border-radius:6px;border:none;cursor:pointer;background-color:#ffffff;color:#1e293b;'"
                    @mouseenter="if(selectedValues.length !== 0) $el.style.backgroundColor = '#f1f5f9'"
                    @mouseleave="if(selectedValues.length !== 0) $el.style.backgroundColor = '#ffffff'"
                >
                    <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; min-width: 0; text-align: left;">(Semua Data)</span>
                    <span style="width: 16px; height: 16px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 10px; font-weight: 800;"
                          :style="selectedValues.length === 0 ? 'background-color:#061E3A;color:#F4D57B;border:1px solid #061E3A;' : 'border:1px solid #cbd5e1;background-color:#ffffff;color:transparent;'">✓</span>
                </button>

                <template x-for="opt in filteredOptions" :key="opt.value">
                    <button
                        type="button"
                        @click.stop.prevent="toggleOption(opt.value)"
                        :style="isChecked(opt.value)
                            ? 'display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;text-align:left;font-size:12.5px;line-height:1.35;font-weight:700;padding:7px 10px;border-radius:6px;border:none;cursor:pointer;background-color:#eff6ff;color:#061E3A;'
                            : 'display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;text-align:left;font-size:12.5px;line-height:1.35;font-weight:500;padding:7px 10px;border-radius:6px;border:none;cursor:pointer;background-color:#ffffff;color:#1e293b;'"
                        @mouseenter="if(!isChecked(opt.value)) $el.style.backgroundColor = '#f1f5f9'"
                        @mouseleave="if(!isChecked(opt.value)) $el.style.backgroundColor = '#ffffff'"
                    >
                        <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; min-width: 0; text-align: left;" x-text="opt.label"></span>
                        <span style="width: 16px; height: 16px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 10px; font-weight: 800;"
                              :style="isChecked(opt.value) ? 'background-color:#061E3A;color:#F4D57B;border:1px solid #061E3A;' : 'border:1px solid #cbd5e1;background-color:#ffffff;color:transparent;'">✓</span>
                    </button>
                </template>

                <div
                    x-show="filteredOptions.length === 0"
                    style="padding: 8px; text-align: center; font-size: 11px; color: #64748b; background-color: #ffffff;"
                >
                    Tekan <strong>Enter</strong> atau <strong>Terapkan</strong> untuk mencari teks ini.
                </div>
            </div>

            {{-- Solid Footer --}}
            <div style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 8px 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <button
                    type="button"
                    @click.stop.prevent="resetThis()"
                    style="padding: 6px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background-color: #ffffff; color: #334155; font-size: 11.5px; font-weight: 700; cursor: pointer;"
                >
                    Reset
                </button>
                <button
                    type="button"
                    @click.stop.prevent="applyFilters()"
                    style="padding: 6px 14px; border-radius: 8px; border: 1px solid #061E3A; background-color: #061E3A; color: #ffffff; font-size: 11.5px; font-weight: 700; cursor: pointer;"
                >
                    Terapkan
                </button>
            </div>
        </div>
    </template>
</span>
