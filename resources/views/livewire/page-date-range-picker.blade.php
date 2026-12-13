@php
    $initialMonth = $endDate ? (int) \Illuminate\Support\Carbon::parse($endDate)->month : (int) now()->month;
    $initialYear = $endDate ? (int) \Illuminate\Support\Carbon::parse($endDate)->year : (int) now()->year;
@endphp

<div
    class="miqa-drp-wrapper"
    x-data="{
        open: false,
        alignRight: false,
        selectedPreset: @js($preset),
        startDate: @js($startDate),
        endDate: @js($endDate),
        viewMonth: {{ $initialMonth }},
        viewYear: {{ $initialYear }},
        presetRanges: @js($presetRanges),
        monthNames: @js($months),

        get calendarDays() {
            const first = new Date(this.viewYear, this.viewMonth - 1, 1);
            const last = new Date(this.viewYear, this.viewMonth, 0);
            const startOffset = (first.getDay() + 6) % 7;
            const days = [];

            const prevLast = new Date(this.viewYear, this.viewMonth - 1, 0).getDate();
            for (let i = startOffset - 1; i >= 0; i--) {
                const d = new Date(this.viewYear, this.viewMonth - 2, prevLast - i);
                days.push({ iso: this.toIso(d), day: d.getDate(), inMonth: false });
            }

            for (let day = 1; day <= last.getDate(); day++) {
                const d = new Date(this.viewYear, this.viewMonth - 1, day);
                days.push({ iso: this.toIso(d), day: day, inMonth: true });
            }

            let nextDay = 1;
            while (days.length < 42) {
                const d = new Date(this.viewYear, this.viewMonth, nextDay++);
                days.push({ iso: this.toIso(d), day: d.getDate(), inMonth: false });
            }

            return days;
        },

        toIso(d) {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        },

        prevMonth() {
            if (this.viewMonth === 1) {
                this.viewMonth = 12;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },

        nextMonth() {
            if (this.viewMonth === 12) {
                this.viewMonth = 1;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },

        pickPreset(key) {
            this.selectedPreset = key;
            const range = this.presetRanges[key] || { start: null, end: null };
            this.startDate = range.start;
            this.endDate = range.end;

            if (this.endDate) {
                const parts = this.endDate.split('-');
                this.viewYear = parseInt(parts[0], 10);
                this.viewMonth = parseInt(parts[1], 10);
            }
        },

        pickDay(iso) {
            this.selectedPreset = 'date_to_date';
            if (!this.startDate || (this.startDate && this.endDate)) {
                this.startDate = iso;
                this.endDate = null;
                return;
            }
            if (iso < this.startDate) {
                this.endDate = this.startDate;
                this.startDate = iso;
            } else {
                this.endDate = iso;
            }
        },

        isStart(iso) {
            return Boolean(this.startDate && iso === this.startDate);
        },

        isEnd(iso) {
            return Boolean(this.endDate && iso === this.endDate);
        },

        isBetween(iso) {
            return Boolean(this.startDate && this.endDate && iso > this.startDate && iso < this.endDate);
        },

        formatPreview() {
            if (this.selectedPreset === 'all' || (!this.startDate && !this.endDate)) {
                return 'Semua Waktu';
            }
            const fmt = (iso) => {
                if (!iso) return '';
                const [y, m, d] = iso.split('-');
                return `${d} ${this.monthNames[parseInt(m, 10)] || m} ${y}`;
            };
            if (this.startDate && this.endDate && this.startDate !== this.endDate) {
                return `${fmt(this.startDate)} - ${fmt(this.endDate)}`;
            }
            return fmt(this.startDate || this.endDate);
        },

        toggleOpen() {
            this.open = !this.open;
            if (this.open && this.$refs.trigger) {
                const rect = this.$refs.trigger.getBoundingClientRect();
                this.alignRight = (window.innerWidth - rect.left) < 560;
            }
        },

        applySelection() {
            const finalEnd = this.endDate || this.startDate;
            this.open = false;
            $wire.applyRange(this.selectedPreset, this.startDate, finalEnd, window.location.href);
        }
    }"
    @keydown.escape.window="open = false"
>
    @once
        <style>
            .miqa-drp-wrapper {
                position: relative;
                display: inline-block;
            }
            .miqa-drp-trigger {
                background: #ffffff;
                color: #0f172a;
                border: 1px solid #d1d5db;
                border-radius: 10px;
                padding: 8px 14px;
                font-size: 13px;
                font-weight: 500;
                line-height: 1.25;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                cursor: pointer;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
                transition: background-color 0.15s ease, border-color 0.15s ease;
            }
            .miqa-drp-trigger:hover {
                background: #f8fafc;
                border-color: #94a3b8;
            }
            .miqa-drp-popover {
                position: absolute;
                top: calc(100% + 8px);
                z-index: 9999;
                width: 540px;
                max-width: calc(100vw - 32px);
                background: #ffffff;
                border: 1px solid #e5e7eb;
                border-radius: 16px;
                box-shadow: 0 20px 45px rgba(15, 23, 42, 0.16);
                display: flex;
                flex-direction: row;
                overflow: hidden;
                color: #0f172a;
            }
            .miqa-drp-left {
                width: 190px;
                flex-shrink: 0;
                padding: 14px;
                border-right: 1px solid #e5e7eb;
                display: flex;
                flex-direction: column;
                gap: 4px;
                background: #fafafa;
            }
            .miqa-drp-preset {
                width: 100%;
                text-align: left;
                padding: 8px 12px;
                border-radius: 10px;
                font-size: 13px;
                font-weight: 500;
                color: #334155;
                background: transparent;
                border: none;
                cursor: pointer;
                transition: background-color 0.12s ease, color 0.12s ease;
            }
            .miqa-drp-preset:hover {
                background: #e2e8f0;
                color: #0f172a;
            }
            .miqa-drp-preset.is-active {
                background: #0f172a;
                color: #ffffff;
                font-weight: 600;
            }
            .miqa-drp-right {
                flex: 1;
                padding: 16px;
                display: flex;
                flex-direction: column;
                background: #ffffff;
            }
            .miqa-drp-nav {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 12px;
            }
            .miqa-drp-nav-btn {
                width: 30px;
                height: 30px;
                border-radius: 8px;
                border: 1px solid #e5e7eb;
                background: #ffffff;
                color: #334155;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
            }
            .miqa-drp-nav-btn:hover {
                background: #f1f5f9;
            }
            .miqa-drp-selects {
                display: flex;
                align-items: center;
                gap: 6px;
            }
            .miqa-drp-select {
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                padding: 4px 8px;
                font-size: 13px;
                font-weight: 600;
                color: #0f172a;
                background: #ffffff;
                cursor: pointer;
            }
            .miqa-drp-weekdays,
            .miqa-drp-grid {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                text-align: center;
                row-gap: 4px;
            }
            .miqa-drp-weekdays {
                margin-bottom: 6px;
                font-size: 11px;
                font-weight: 600;
                color: #94a3b8;
            }
            .miqa-drp-cell {
                display: flex;
                align-items: center;
                justify-content: center;
                height: 34px;
            }
            .miqa-drp-cell.is-between {
                background: #f1f5f9;
                color: #0f172a;
            }
            .miqa-drp-cell.is-range-start {
                background: #f1f5f9;
                border-top-left-radius: 8px;
                border-bottom-left-radius: 8px;
            }
            .miqa-drp-cell.is-range-end {
                background: #f1f5f9;
                border-top-right-radius: 8px;
                border-bottom-right-radius: 8px;
            }
            .miqa-drp-day {
                width: 100%;
                height: 34px;
                border: none;
                background: transparent;
                font-size: 12px;
                font-weight: 500;
                color: #334155;
                cursor: pointer;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .miqa-drp-day:hover {
                background: #e2e8f0;
            }
            .miqa-drp-day.is-outside {
                color: #cbd5e1;
            }
            .miqa-drp-day.is-selected {
                background: #0f172a;
                color: #ffffff;
                font-weight: 600;
                border-radius: 8px;
            }
            .miqa-drp-day.is-selected:hover {
                background: #0f172a;
                color: #ffffff;
            }
            .miqa-drp-preview {
                margin-top: 12px;
                padding-top: 10px;
                border-top: 1px solid #f1f5f9;
                display: flex;
                align-items: center;
                justify-content: space-between;
                font-size: 12px;
                color: #64748b;
            }
            .miqa-drp-preview strong {
                color: #0f172a;
                font-weight: 600;
            }
            .miqa-drp-apply {
                margin-top: 14px;
                width: 100%;
                padding: 10px;
                border-radius: 10px;
                background: #0f172a;
                color: #ffffff;
                font-size: 13px;
                font-weight: 600;
                text-align: center;
                border: none;
                cursor: pointer;
                transition: background-color 0.15s ease;
            }
            .miqa-drp-apply:hover {
                background: #1e293b;
            }
            @media (max-width: 640px) {
                .miqa-drp-popover {
                    flex-direction: column;
                    width: calc(100vw - 24px);
                    right: 0;
                }
                .miqa-drp-left {
                    width: 100%;
                    flex-direction: row;
                    overflow-x: auto;
                    border-right: none;
                    border-bottom: 1px solid #e5e7eb;
                }
                .miqa-drp-preset {
                    width: auto;
                    white-space: nowrap;
                }
            }
        </style>
    @endonce

    {{-- Compact Trigger Button --}}
    <button
        type="button"
        x-ref="trigger"
        @click="toggleOpen()"
        data-testid="page-date-range-picker-trigger"
        data-page-key="{{ $pageKey }}"
        class="miqa-drp-trigger"
        title="Filter Periode Tanggal Halaman"
    >
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="flex-shrink: 0; color: #475569;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
        <span style="white-space: nowrap;">{{ $label }}</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; color: #94a3b8; transition: transform 0.15s;" :style="open ? 'transform: rotate(180deg)' : ''">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    {{-- 2-Panel Popover --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @click.outside="open = false"
        :style="alignRight ? 'right: 0; left: auto;' : 'left: 0; right: auto;'"
        class="miqa-drp-popover"
    >
        {{-- LEFT PANEL: Vertical Presets --}}
        <div class="miqa-drp-left">
            @foreach($presets as $key => $presetLabel)
                <button
                    type="button"
                    @click="pickPreset('{{ $key }}')"
                    :class="selectedPreset === '{{ $key }}' ? 'miqa-drp-preset is-active' : 'miqa-drp-preset'"
                >
                    {{ $presetLabel }}
                </button>
            @endforeach
        </div>

        {{-- RIGHT PANEL: Interactive Range Block Calendar --}}
        <div class="miqa-drp-right">
            {{-- Month & Year Navigation Header --}}
            <div class="miqa-drp-nav">
                <button
                    type="button"
                    @click="prevMonth()"
                    class="miqa-drp-nav-btn"
                    title="Bulan Sebelumnya"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <div class="miqa-drp-selects">
                    <select x-model.number="viewMonth" class="miqa-drp-select">
                        @foreach($months as $mNum => $mLabel)
                            <option value="{{ $mNum }}">{{ $mLabel }}</option>
                        @endforeach
                    </select>

                    <select x-model.number="viewYear" class="miqa-drp-select">
                        @foreach($years as $yNum => $yLabel)
                            <option value="{{ $yNum }}">{{ $yLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="button"
                    @click="nextMonth()"
                    class="miqa-drp-nav-btn"
                    title="Bulan Berikutnya"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>

            {{-- Weekday Labels (Sen - Min) --}}
            <div class="miqa-drp-weekdays">
                <span>Sen</span>
                <span>Sel</span>
                <span>Rab</span>
                <span>Kam</span>
                <span>Jum</span>
                <span>Sab</span>
                <span>Min</span>
            </div>

            {{-- Calendar Days Grid with Range Block Highlight --}}
            <div class="miqa-drp-grid">
                <template x-for="cell in calendarDays" :key="cell.iso">
                    <div
                        class="miqa-drp-cell"
                        :class="{
                            'is-between': isBetween(cell.iso),
                            'is-range-start': isStart(cell.iso) && endDate && startDate !== endDate,
                            'is-range-end': isEnd(cell.iso) && startDate && startDate !== endDate
                        }"
                    >
                        <button
                            type="button"
                            @click="pickDay(cell.iso)"
                            x-text="cell.day"
                            class="miqa-drp-day"
                            :class="{
                                'is-selected': isStart(cell.iso) || isEnd(cell.iso),
                                'is-outside': !isStart(cell.iso) && !isEnd(cell.iso) && !isBetween(cell.iso) && !cell.inMonth
                            }"
                        ></button>
                    </div>
                </template>
            </div>

            {{-- Preview & Apply Button --}}
            <div class="miqa-drp-preview">
                <span>Rentang:</span>
                <strong x-text="formatPreview()"></strong>
            </div>

            <button
                type="button"
                @click="applySelection()"
                class="miqa-drp-apply"
            >
                Terapkan
            </button>
        </div>
    </div>
</div>
