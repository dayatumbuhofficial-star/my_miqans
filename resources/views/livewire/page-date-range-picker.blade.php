@php
    $initialMonth = $endDate ? (int) \Illuminate\Support\Carbon::parse($endDate)->month : (int) now()->month;
    $initialYear = $endDate ? (int) \Illuminate\Support\Carbon::parse($endDate)->year : (int) now()->year;
    $exportCsvUrl = route('admin.data-tools.export', ['pageKey' => $pageKey, 'format' => 'csv']);
    $exportXlsxUrl = route('admin.data-tools.export', ['pageKey' => $pageKey, 'format' => 'xlsx']);
    $templateCsvUrl = route('admin.data-tools.template', ['pageKey' => $pageKey, 'format' => 'csv']);
    $templateXlsxUrl = route('admin.data-tools.template', ['pageKey' => $pageKey, 'format' => 'xlsx']);
    $importPostUrl = route('admin.data-tools.import', ['pageKey' => $pageKey]);
    $activityQuery = array_filter([
        'start_date' => ($activityStartDate ?? null) ?: null,
        'end_date' => ($activityEndDate ?? null) ?: null,
        'user_id' => ($activityUserId ?? null) ?: null,
    ]);
    $activityExportCsvUrl = route('admin.data-tools.activity-logs.export', array_merge(['pageKey' => $pageKey, 'format' => 'csv'], $activityQuery));
    $activityExportXlsxUrl = route('admin.data-tools.activity-logs.export', array_merge(['pageKey' => $pageKey, 'format' => 'xlsx'], $activityQuery));
    $hideDataTransfer = in_array(trim((string) $pageKey, '/'), ['content-plans', 'affiliates'], true);
@endphp

<div
    class="miqa-dt-toolbar"
    x-data="{
        open: false,
        alignRight: false,
        exportOpen: false,
        exportAlignRight: true,
        importOpen: false,
        activityOpen: false,
        importing: false,
        importFileName: '',
        importResult: null,
        importError: '',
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
            this.exportOpen = false;
            this.open = !this.open;
            if (this.open && this.$refs.trigger) {
                const rect = this.$refs.trigger.getBoundingClientRect();
                this.alignRight = (window.innerWidth - rect.left) < 560;
            }
        },

        toggleExport() {
            this.open = false;
            this.exportOpen = !this.exportOpen;
            if (this.exportOpen && this.$refs.exportTrigger) {
                const rect = this.$refs.exportTrigger.getBoundingClientRect();
                this.exportAlignRight = (window.innerWidth - rect.left) < 220;
            }
        },

        openImportModal() {
            this.open = false;
            this.exportOpen = false;
            this.importOpen = true;
            this.importResult = null;
            this.importError = '';
            this.importFileName = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        onFileChosen(e) {
            const f = e.target.files && e.target.files[0];
            this.importFileName = f ? f.name : '';
            this.importError = '';
            this.importResult = null;
        },

        async submitImport() {
            const input = this.$refs.fileInput;
            if (!input || !input.files || !input.files[0]) {
                this.importError = 'Silakan pilih file .csv atau .xlsx terlebih dahulu.';
                return;
            }

            this.importing = true;
            this.importError = '';
            this.importResult = null;

            const fd = new FormData();
            fd.append('import_file', input.files[0]);

            const csrfMeta = document.querySelector('meta[name=csrf-token]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

            try {
                const res = await fetch(@js($importPostUrl), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || data.ok === false) {
                    this.importError = data.message || (data.errors && data.errors.import_file ? data.errors.import_file[0] : 'Gagal memproses file import.');
                } else {
                    this.importResult = data;
                    if (data.imported > 0) {
                        setTimeout(() => { window.location.reload(); }, 1100);
                    }
                }
            } catch (err) {
                this.importError = 'Terjadi gangguan jaringan saat mengunggah file.';
            } finally {
                this.importing = false;
            }
        },

        applySelection() {
            const finalEnd = this.endDate || this.startDate;
            this.open = false;
            $wire.applyRange(this.selectedPreset, this.startDate, finalEnd, window.location.href);
        }
    }"
    @keydown.escape.window="open = false; exportOpen = false; importOpen = false; activityOpen = false"
>
    @once
        <style>
            .miqa-dt-toolbar {
                display: inline-flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }
            .miqa-drp-wrapper,
            .miqa-dt-dropdown-wrap {
                position: relative;
                display: inline-block;
            }
            .miqa-drp-trigger,
            .miqa-dt-btn {
                background: #ffffff;
                color: #0f172a;
                border: 1px solid #d1d5db;
                border-radius: 10px;
                padding: 8px 13px;
                font-size: 13px;
                font-weight: 600;
                line-height: 1.25;
                display: inline-flex;
                align-items: center;
                gap: 7px;
                cursor: pointer;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
                transition: background-color 0.15s ease, border-color 0.15s ease;
                text-decoration: none;
            }
            .miqa-drp-trigger:hover,
            .miqa-dt-btn:hover {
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
            .miqa-dt-export-menu {
                position: absolute;
                top: calc(100% + 8px);
                z-index: 9999;
                width: 210px;
                background: #ffffff;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                box-shadow: 0 16px 36px rgba(15, 23, 42, 0.16);
                padding: 6px;
                display: flex;
                flex-direction: column;
                gap: 2px;
                color: #0f172a;
            }
            .miqa-dt-export-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 8px 10px;
                border-radius: 8px;
                font-size: 12.5px;
                font-weight: 600;
                color: #1e293b;
                text-decoration: none;
                transition: background-color 0.12s ease;
            }
            .miqa-dt-export-item:hover {
                background: #f1f5f9;
                color: #0f172a;
            }
            .miqa-dt-export-badge {
                font-size: 10px;
                font-weight: 700;
                padding: 2px 6px;
                border-radius: 6px;
                background: #e2e8f0;
                color: #334155;
            }
            .miqa-dt-modal-backdrop {
                position: fixed;
                inset: 0;
                z-index: 100000;
                background: rgba(15, 23, 42, 0.55);
                backdrop-filter: blur(2px);
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
            }
            .miqa-dt-modal {
                width: 100%;
                max-width: 500px;
                background: #ffffff;
                color: #0f172a;
                border-radius: 18px;
                border: 1px solid #e2e8f0;
                box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.32);
                overflow: hidden;
            }
            .miqa-dt-modal-header {
                padding: 18px 22px;
                border-bottom: 1px solid #f1f5f9;
                display: flex;
                align-items: center;
                justify-content: space-between;
                background: #061E3A;
                color: #ffffff;
            }
            .miqa-dt-modal-body {
                padding: 20px 22px;
                display: flex;
                flex-direction: column;
                gap: 16px;
            }
            .miqa-dt-template-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            .miqa-dt-tpl-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                padding: 10px 12px;
                border-radius: 10px;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                color: #0f172a;
                font-size: 12.5px;
                font-weight: 700;
                text-decoration: none;
                transition: background-color 0.15s ease, border-color 0.15s ease;
            }
            .miqa-dt-tpl-btn:hover {
                background: #f1f5f9;
                border-color: #061E3A;
            }
            .miqa-dt-dropzone {
                border: 1.5px dashed #cbd5e1;
                border-radius: 12px;
                padding: 16px;
                text-align: center;
                background: #f8fafc;
            }
            .miqa-dt-submit {
                width: 100%;
                padding: 11px 16px;
                border-radius: 10px;
                border: none;
                background: #061E3A;
                color: #F4D57B;
                font-size: 13px;
                font-weight: 700;
                cursor: pointer;
                transition: filter 0.15s ease;
            }
            .miqa-dt-submit:hover {
                filter: brightness(1.12);
            }
            .miqa-dt-submit:disabled {
                opacity: 0.6;
                cursor: not-allowed;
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
                .miqa-dt-template-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
    @endonce

    {{-- 1. DATE RANGE PICKER --}}
    <div class="miqa-drp-wrapper">
        <button
            type="button"
            x-ref="trigger"
            @click="toggleOpen()"
            data-testid="page-date-range-picker-trigger"
            data-page-key="{{ $pageKey }}"
            class="miqa-drp-trigger"
            title="Filter Periode Tanggal Halaman"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="flex-shrink: 0; color: #475569;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span style="white-space: nowrap;">{{ $label }}</span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; color: #94a3b8; transition: transform 0.15s;" :style="open ? 'transform: rotate(180deg)' : ''">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        {{-- 2-Panel Date Popover --}}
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

            <div class="miqa-drp-right">
                <div class="miqa-drp-nav">
                    <button type="button" @click="prevMonth()" class="miqa-drp-nav-btn" title="Bulan Sebelumnya">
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

                    <button type="button" @click="nextMonth()" class="miqa-drp-nav-btn" title="Bulan Berikutnya">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <div class="miqa-drp-weekdays">
                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                </div>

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

                <div class="miqa-drp-preview">
                    <span>Rentang:</span>
                    <strong x-text="formatPreview()"></strong>
                </div>

                <button type="button" @click="applySelection()" class="miqa-drp-apply">
                    Terapkan
                </button>
            </div>
        </div>
    </div>

    @if (! $hideDataTransfer)
    {{-- 2. EXPORT BUTTON + DROPDOWN (.CSV & .XLSX) --}}
    <div class="miqa-dt-dropdown-wrap">
        <button
            type="button"
            x-ref="exportTrigger"
            @click="toggleExport()"
            data-testid="page-data-export-trigger"
            class="miqa-dt-btn"
            title="Export Data Halaman Ini"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" style="flex-shrink: 0; color: #0f766e;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 17v2a1 1 0 001 1h14a1 1 0 001-1v-2" />
            </svg>
            <span>Export</span>
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #94a3b8;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div
            x-show="exportOpen"
            x-cloak
            @click.outside="exportOpen = false"
            :style="exportAlignRight ? 'right: 0; left: auto;' : 'left: 0; right: auto;'"
            class="miqa-dt-export-menu"
        >
            <a href="{{ $exportCsvUrl }}" @click="exportOpen = false" class="miqa-dt-export-item">
                <span>Export CSV (.csv)</span>
                <span class="miqa-dt-export-badge">CSV</span>
            </a>
            <a href="{{ $exportXlsxUrl }}" @click="exportOpen = false" class="miqa-dt-export-item">
                <span>Export Excel (.xlsx)</span>
                <span class="miqa-dt-export-badge" style="background: #dcfce7; color: #166534;">XLSX</span>
            </a>
        </div>
    </div>

    {{-- 3. IMPORT BUTTON + MODAL (TELEPORTED TO BODY SO NEVER CLIPPED) --}}
    <button
        type="button"
        @click="openImportModal()"
        data-testid="page-data-import-trigger"
        class="miqa-dt-btn"
        title="Import Data & Unduh Template"
    >
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" style="flex-shrink: 0; color: #1d4ed8;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 17v2a1 1 0 001 1h14a1 1 0 001-1v-2" />
        </svg>
        <span>Import</span>
    </button>
    @endif

    {{-- 4. ACTIVITY LOG BUTTON + MODAL (REUSABLE PER-PAGE LOG) --}}
    <button
        type="button"
        @click="open = false; exportOpen = false; importOpen = false; activityOpen = true"
        data-testid="page-activity-log-trigger"
        class="miqa-dt-btn"
        title="Riwayat Log Aktivitas Halaman Ini"
    >
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" style="flex-shrink: 0; color: #b45309;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>Log Aktivitas</span>
        @if(($activityTotalCount ?? 0) > 0)
            <span style="background: #fef3c7; color: #92400e; font-size: 10px; font-weight: 800; padding: 1px 6px; border-radius: 9999px;">
                {{ number_format($activityTotalCount, 0, ',', '.') }}
            </span>
        @endif
    </button>

    <template x-teleport="body">
        <div
            x-show="importOpen"
            x-cloak
            class="miqa-dt-modal-backdrop"
            @click.self="importOpen = false"
        >
            <div class="miqa-dt-modal">
                <div class="miqa-dt-modal-header">
                    <div>
                        <div style="font-size: 14px; font-weight: 800;">Import Data — {{ $pageTitle }}</div>
                        <div style="font-size: 11px; color: #cbd5e1; margin-top: 2px;">Unduh template resmi lalu unggah file .csv atau .xlsx</div>
                    </div>
                    <button
                        type="button"
                        @click="importOpen = false"
                        style="background: rgba(255,255,255,0.12); border: none; color: #ffffff; width: 28px; height: 28px; border-radius: 8px; cursor: pointer; font-weight: 700;"
                    >✕</button>
                </div>

                <div class="miqa-dt-modal-body">
                    {{-- Step 1: Download Official Templates --}}
                    <div>
                        <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 8px;">
                            1. Unduh Template Kolom Resmi
                        </div>
                        <div class="miqa-dt-template-grid">
                            <a href="{{ $templateCsvUrl }}" class="miqa-dt-tpl-btn">
                                <span>📄 Unduh Template CSV</span>
                            </a>
                            <a href="{{ $templateXlsxUrl }}" class="miqa-dt-tpl-btn">
                                <span>📊 Unduh Template XLSX</span>
                            </a>
                        </div>
                        <div style="margin-top: 8px; font-size: 11px; color: #64748b; line-height: 1.45;">
                            Kolom: <strong style="color: #334155;">{{ implode(', ', $templateHeaders) }}</strong>
                        </div>
                    </div>

                    {{-- Step 2: Upload & Import Now --}}
                    <div>
                        <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 8px;">
                            2. Unggah File &amp; Import Sekarang
                        </div>
                        <div class="miqa-dt-dropzone">
                            <input
                                type="file"
                                x-ref="fileInput"
                                accept=".csv,.xlsx"
                                @change="onFileChosen($event)"
                                style="font-size: 12px; width: 100%;"
                            />
                            <div style="margin-top: 6px; font-size: 11px; color: #64748b;">
                                Mendukung format <strong>.csv</strong> dan <strong>.xlsx</strong> (maks. 10 MB)
                            </div>
                        </div>
                    </div>

                    <template x-if="importError">
                        <div style="padding: 10px 12px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 12px; font-weight: 600;" x-text="importError"></div>
                    </template>

                    <template x-if="importResult">
                        <div style="padding: 10px 12px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 12px;">
                            <div style="font-weight: 800;" x-text="importResult.message"></div>
                            <template x-if="importResult.errors && importResult.errors.length">
                                <ul style="margin: 6px 0 0 16px; padding: 0; color: #b45309; font-size: 11px;">
                                    <template x-for="(err, idx) in importResult.errors" :key="idx">
                                        <li x-text="err"></li>
                                    </template>
                                </ul>
                            </template>
                        </div>
                    </template>

                    <button
                        type="button"
                        class="miqa-dt-submit"
                        :disabled="importing"
                        @click="submitImport()"
                    >
                        <span x-show="!importing">🚀 Import Sekarang</span>
                        <span x-show="importing">⏳ Memproses Import Data...</span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    {{-- ACTIVITY LOG MODAL (PERMANENT AUDIT TRAIL, TELEPORTED TO BODY) --}}
    <template x-teleport="body">
        <div
            x-show="activityOpen"
            x-cloak
            class="miqa-dt-modal-backdrop"
            @click.self="activityOpen = false"
        >
            <div class="miqa-dt-modal" style="max-width: 720px; width: 100%;">
                <div class="miqa-dt-modal-header">
                    <div>
                        <div style="font-size: 14px; font-weight: 800;">🕒 Audit Trail Aktivitas — {{ $pageTitle }}</div>
                        <div style="font-size: 11px; color: #cbd5e1; margin-top: 2px;">
                            Riwayat permanen seluruh aktivitas staf pada halaman ini • Total tercatat:
                            <strong style="color: #f4d57b;">{{ number_format($activityTotalCount ?? 0, 0, ',', '.') }}</strong> log
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="activityOpen = false"
                        style="background: rgba(255,255,255,0.12); border: none; color: #ffffff; width: 28px; height: 28px; border-radius: 8px; cursor: pointer; font-weight: 700;"
                    >✕</button>
                </div>

                {{-- FILTER & DOWNLOAD BAR --}}
                <div style="padding: 12px 18px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            @php
                                $actPresets = [
                                    'all' => 'Semua Waktu',
                                    'today' => 'Hari Ini',
                                    '7_days' => '7 Hari',
                                    'this_month' => 'Bulan Ini',
                                ];
                            @endphp
                            @foreach($actPresets as $pKey => $pLabel)
                                @php $isActPreset = ($activityPreset ?? 'all') === $pKey; @endphp
                                <button
                                    type="button"
                                    @click="$wire.setActivityPreset('{{ $pKey }}')"
                                    style="padding: 4px 10px; border-radius: 9999px; font-size: 11px; font-weight: 700; cursor: pointer; border: 1px solid {{ $isActPreset ? '#061e3a' : '#cbd5e1' }}; background: {{ $isActPreset ? '#061e3a' : '#ffffff' }}; color: {{ $isActPreset ? '#ffffff' : '#334155' }};"
                                >
                                    {{ $pLabel }}
                                </button>
                            @endforeach
                        </div>

                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <a
                                href="{{ $activityExportCsvUrl }}"
                                data-testid="activity-log-download-csv"
                                style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 8px; background: #ffffff; border: 1px solid #cbd5e1; color: #065f46; font-size: 11px; font-weight: 700; text-decoration: none;"
                                title="Download Audit Trail CSV sesuai filter aktif"
                            >
                                📄 Download CSV
                            </a>
                            <a
                                href="{{ $activityExportXlsxUrl }}"
                                data-testid="activity-log-download-xlsx"
                                style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 8px; background: #061e3a; border: 1px solid #061e3a; color: #f4d57b; font-size: 11px; font-weight: 700; text-decoration: none;"
                                title="Download Audit Trail Excel (.xlsx) sesuai filter aktif"
                            >
                                📊 Download Excel (.xlsx)
                            </a>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 8px; align-items: end;">
                        <div>
                            <label style="display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 3px;">Dari Tanggal</label>
                            <input
                                type="date"
                                value="{{ $activityStartDate ?? '' }}"
                                @change="$wire.set('activityStartDate', $event.target.value || null)"
                                style="width: 100%; padding: 5px 8px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; font-size: 12px; color: #0f172a;"
                            />
                        </div>
                        <div>
                            <label style="display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 3px;">Sampai Tanggal</label>
                            <input
                                type="date"
                                value="{{ $activityEndDate ?? '' }}"
                                @change="$wire.set('activityEndDate', $event.target.value || null)"
                                style="width: 100%; padding: 5px 8px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; font-size: 12px; color: #0f172a;"
                            />
                        </div>
                        <div>
                            <label style="display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 3px;">Akun Staf</label>
                            <select
                                @change="$wire.set('activityUserId', $event.target.value)"
                                style="width: 100%; padding: 5px 8px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; font-size: 12px; color: #0f172a;"
                            >
                                <option value="" @selected(empty($activityUserId))>Semua Akun</option>
                                @foreach(($activityActors ?? collect()) as $actor)
                                    <option value="{{ $actor->id }}" @selected((string) ($activityUserId ?? '') === (string) $actor->id)>
                                        {{ $actor->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if(filled($activityStartDate ?? null) || filled($activityEndDate ?? null) || filled($activityUserId ?? null))
                            <div>
                                <button
                                    type="button"
                                    @click="$wire.resetActivityFilters()"
                                    style="width: 100%; padding: 6px 10px; border-radius: 8px; border: 1px solid #fecaca; background: #fef2f2; color: #b91c1c; font-size: 11.5px; font-weight: 700; cursor: pointer;"
                                >
                                    Reset Filter
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- LOG LIST --}}
                <div class="miqa-dt-modal-body" style="max-height: 52vh; overflow-y: auto; gap: 10px;">
                    @forelse(($activityLogs ?? collect()) as $log)
                        @php
                            $actorRoles = $log->user?->roles
                                ? $log->user->roles->pluck('name')->map(fn (string $r): string => ucwords(str_replace('_', ' ', $r)))->implode(', ')
                                : '';
                            $badgeStyle = match ($log->action) {
                                'export' => 'background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0;',
                                'import' => 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;',
                                'update' => 'background: #fffbeb; color: #b45309; border: 1px solid #fde68a;',
                                'view_detail' => 'background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;',
                                default => 'background: #061e3a; color: #f4d57b; border: 1px solid #061e3a;',
                            };
                        @endphp
                        <div wire:key="activity-log-{{ $log->id }}" style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 12px; background: #ffffff;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <span style="{{ $badgeStyle }} font-size: 10px; font-weight: 800; padding: 2px 8px; border-radius: 9999px; text-transform: uppercase;">
                                        {{ $log->actionLabel() }}
                                    </span>
                                    <span style="font-size: 12px; font-weight: 700; color: #0f172a;">
                                        {{ $log->user?->name ?? 'Sistem' }}
                                    </span>
                                    @if($actorRoles !== '')
                                        <span style="font-size: 10.5px; font-weight: 600; color: #475569; background: #f1f5f9; padding: 1px 7px; border-radius: 9999px;">
                                            {{ $actorRoles }}
                                        </span>
                                    @endif
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #64748b;">
                                    @if(filled($log->ip_address))
                                        <span style="font-family: ui-monospace, monospace; font-size: 10.5px; color: #94a3b8;">IP: {{ $log->ip_address }}</span>
                                    @endif
                                    <span>{{ $log->created_at?->format('d M Y, H:i:s') }}</span>
                                </div>
                            </div>
                            <div style="font-size: 12px; color: #334155; margin-top: 6px; line-height: 1.45;">
                                {{ $log->description }}
                            </div>
                        </div>
                    @empty
                        <div style="text-align: center; padding: 28px 16px; color: #64748b; font-size: 12.5px;">
                            Tidak ada catatan aktivitas yang cocok dengan filter saat ini. Aktivitas seperti membuka detail, export, atau import akan tercatat otomatis dan permanen di sini.
                        </div>
                    @endforelse
                </div>

                {{-- PAGINATION FOOTER --}}
                <div style="padding: 10px 18px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <div style="font-size: 11.5px; color: #475569;">
                        Menampilkan <strong>{{ ($activityLogs ?? collect())->count() }}</strong> dari
                        <strong>{{ number_format($activityFilteredCount ?? 0, 0, ',', '.') }}</strong> log
                        (Halaman <strong>{{ $activityCurrentPage ?? 1 }}</strong> / <strong>{{ $activityLastPage ?? 1 }}</strong>)
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <button
                            type="button"
                            @click="$wire.prevActivityPage()"
                            @disabled(($activityCurrentPage ?? 1) <= 1)
                            style="padding: 5px 10px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; font-size: 11.5px; font-weight: 700; color: #0f172a; cursor: pointer; opacity: {{ ($activityCurrentPage ?? 1) <= 1 ? '0.45' : '1' }};"
                        >
                            ← Sebelumnya
                        </button>
                        <button
                            type="button"
                            @click="$wire.nextActivityPage()"
                            @disabled(($activityCurrentPage ?? 1) >= ($activityLastPage ?? 1))
                            style="padding: 5px 10px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; font-size: 11.5px; font-weight: 700; color: #0f172a; cursor: pointer; opacity: {{ ($activityCurrentPage ?? 1) >= ($activityLastPage ?? 1) ? '0.45' : '1' }};"
                        >
                            Berikutnya →
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
