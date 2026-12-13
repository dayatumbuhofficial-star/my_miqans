@php
    $initialMonth = $endDate ? (int) \Illuminate\Support\Carbon::parse($endDate)->month : (int) now()->month;
    $initialYear = $endDate ? (int) \Illuminate\Support\Carbon::parse($endDate)->year : (int) now()->year;
@endphp

<div
    class="relative inline-flex items-center"
    x-data="{
        open: false,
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
            // Monday-first offset: Mon=0 .. Sun=6
            const startOffset = (first.getDay() + 6) % 7;
            const days = [];

            // Previous month trailing days
            const prevLast = new Date(this.viewYear, this.viewMonth - 1, 0).getDate();
            for (let i = startOffset - 1; i >= 0; i--) {
                const d = new Date(this.viewYear, this.viewMonth - 2, prevLast - i);
                days.push({ iso: this.toIso(d), day: d.getDate(), inMonth: false });
            }

            // Current month days
            for (let day = 1; day <= last.getDate(); day++) {
                const d = new Date(this.viewYear, this.viewMonth - 1, day);
                days.push({ iso: this.toIso(d), day: day, inMonth: true });
            }

            // Next month leading days to fill 42 cells (6 rows)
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
            return this.startDate && iso === this.startDate;
        },

        isEnd(iso) {
            return this.endDate && iso === this.endDate;
        },

        isBetween(iso) {
            return this.startDate && this.endDate && iso > this.startDate && iso < this.endDate;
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
                return `${fmt(this.startDate)} – ${fmt(this.endDate)}`;
            }
            return fmt(this.startDate || this.endDate);
        },

        applySelection() {
            const finalEnd = this.endDate || this.startDate;
            this.open = false;
            $wire.applyRange(this.selectedPreset, this.startDate, finalEnd, window.location.href);
        }
    }"
    @keydown.escape.window="open = false"
>
    {{-- Compact Trigger Button --}}
    <button
        type="button"
        @click="open = !open"
        data-testid="admin-global-date-picker-trigger"
        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-1.5 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-xs hover:bg-slate-50 dark:hover:bg-white/10 transition cursor-pointer"
        title="Filter Periode Tanggal Global"
    >
        <svg class="w-4 h-4 text-slate-500 dark:text-[#F4D57B] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
        <span class="whitespace-nowrap max-w-[170px] truncate">{{ $label }}</span>
        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    {{-- 2-Panel Popover --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
        @click.outside="open = false"
        class="fixed sm:absolute right-2 sm:right-0 top-14 sm:top-full sm:mt-2 z-50 rounded-2xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] shadow-2xl overflow-hidden flex flex-col sm:flex-row w-[calc(100vw-1rem)] sm:w-auto max-w-[490px]"
    >
        {{-- LEFT PANEL: Quick Presets --}}
        <div class="w-full sm:w-44 border-b sm:border-b-0 sm:border-r border-slate-100 dark:border-white/10 p-2.5 bg-slate-50/60 dark:bg-[#041428]/60 flex sm:flex-col gap-1 overflow-x-auto sm:overflow-visible">
            @foreach($presets as $key => $presetLabel)
                <button
                    type="button"
                    @click="pickPreset('{{ $key }}')"
                    :class="selectedPreset === '{{ $key }}'
                        ? 'bg-[#0F172A] dark:bg-[#D4AF37] text-white dark:text-[#041428] font-bold shadow-xs'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-white/10 font-medium'"
                    class="px-3 py-1.5 rounded-lg text-left text-xs whitespace-nowrap transition cursor-pointer"
                >
                    {{ $presetLabel }}
                </button>
            @endforeach
        </div>

        {{-- RIGHT PANEL: Interactive Range Block Calendar --}}
        <div class="w-full sm:w-72 p-3.5 flex flex-col justify-between gap-3">
            {{-- Month & Year Navigation Header --}}
            <div class="flex items-center justify-between gap-1.5">
                <button
                    type="button"
                    @click="prevMonth()"
                    class="w-7 h-7 rounded-lg border border-slate-200 dark:border-white/15 flex items-center justify-center text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/10 transition cursor-pointer"
                    title="Bulan Sebelumnya"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <div class="flex items-center gap-1.5">
                    <select
                        x-model.number="viewMonth"
                        class="rounded-lg border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-2 py-1 text-xs font-bold text-slate-800 dark:text-white focus:border-[#0F172A] focus:ring-0"
                    >
                        @foreach($months as $mNum => $mLabel)
                            <option value="{{ $mNum }}">{{ $mLabel }}</option>
                        @endforeach
                    </select>

                    <select
                        x-model.number="viewYear"
                        class="rounded-lg border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-2 py-1 text-xs font-bold text-slate-800 dark:text-white focus:border-[#0F172A] focus:ring-0"
                    >
                        @foreach($years as $yNum => $yLabel)
                            <option value="{{ $yNum }}">{{ $yLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="button"
                    @click="nextMonth()"
                    class="w-7 h-7 rounded-lg border border-slate-200 dark:border-white/15 flex items-center justify-center text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/10 transition cursor-pointer"
                    title="Bulan Berikutnya"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>

            {{-- Weekday Labels (Sen - Min) --}}
            <div class="grid grid-cols-7 text-center text-[11px] font-bold text-slate-400 dark:text-slate-400">
                <span>Sen</span>
                <span>Sel</span>
                <span>Rab</span>
                <span>Kam</span>
                <span>Jum</span>
                <span>Sab</span>
                <span>Min</span>
            </div>

            {{-- Calendar Days Grid with Range Block Highlight --}}
            <div class="grid grid-cols-7 gap-y-1 text-center">
                <template x-for="cell in calendarDays" :key="cell.iso">
                    <div
                        class="relative flex items-center justify-center h-8"
                        :class="{
                            'bg-slate-100 dark:bg-white/10': isBetween(cell.iso),
                            'bg-slate-100 dark:bg-white/10 rounded-l-lg': isStart(cell.iso) && endDate && startDate !== endDate,
                            'bg-slate-100 dark:bg-white/10 rounded-r-lg': isEnd(cell.iso) && startDate && startDate !== endDate
                        }"
                    >
                        <button
                            type="button"
                            @click="pickDay(cell.iso)"
                            x-text="cell.day"
                            class="w-8 h-8 flex items-center justify-center text-xs transition cursor-pointer"
                            :class="{
                                'bg-[#0F172A] dark:bg-[#D4AF37] text-white dark:text-[#041428] font-bold rounded-lg shadow-xs': isStart(cell.iso) || isEnd(cell.iso),
                                'text-slate-900 dark:text-white font-semibold hover:bg-slate-200/80 dark:hover:bg-white/15 rounded-lg': !isStart(cell.iso) && !isEnd(cell.iso) && isBetween(cell.iso),
                                'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/10 rounded-lg': !isStart(cell.iso) && !isEnd(cell.iso) && !isBetween(cell.iso) && cell.inMonth,
                                'text-slate-300 dark:text-slate-600 hover:bg-slate-50 dark:hover:bg-white/5 rounded-lg': !isStart(cell.iso) && !isEnd(cell.iso) && !isBetween(cell.iso) && !cell.inMonth
                            }"
                        ></button>
                    </div>
                </template>
            </div>

            {{-- Preview & Apply Action --}}
            <div class="pt-2 border-t border-slate-100 dark:border-white/10 space-y-2">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Rentang:</span>
                    <span class="font-bold text-slate-800 dark:text-[#F4D57B]" x-text="formatPreview()"></span>
                </div>

                <button
                    type="button"
                    @click="applySelection()"
                    class="w-full py-2 rounded-xl bg-[#0F172A] hover:bg-[#061E3A] dark:bg-[#D4AF37] dark:hover:bg-[#F4D57B] text-white dark:text-[#041428] text-xs font-extrabold shadow-sm transition cursor-pointer"
                >
                    Terapkan
                </button>
            </div>
        </div>
    </div>
</div>
