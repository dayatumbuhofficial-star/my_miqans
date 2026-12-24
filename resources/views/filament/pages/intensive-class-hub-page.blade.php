<x-filament-panels::page>
    <style>
        .miqa-ic-root {
            width: 100%;
            max-width: 100%;
            display: block;
            box-sizing: border-box;
        }
        .miqa-ic-root *, .miqa-ic-root *::before, .miqa-ic-root *::after {
            box-sizing: border-box;
        }
        .miqa-ic-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            width: 100%;
            min-width: 0;
        }
        .dark .miqa-ic-card {
            background: #061E3A;
            border-color: rgba(255, 255, 255, 0.12);
        }
        .miqa-ic-grid-4 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
            width: 100%;
        }
        .miqa-ic-grid-3 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.25rem;
            width: 100%;
        }
        .miqa-ic-grid-2 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            width: 100%;
        }
        .miqa-ic-split-12 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            width: 100%;
        }
        .miqa-ic-split-sessions {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            width: 100%;
        }
        .miqa-ic-form-2 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
            width: 100%;
        }
        .miqa-ic-form-2 > *,
        .miqa-ic-split-12 > *,
        .miqa-ic-split-sessions > *,
        .miqa-ic-grid-2 > *,
        .miqa-ic-grid-3 > *,
        .miqa-ic-grid-4 > * {
            min-width: 0;
            width: 100%;
        }
        .miqa-ic-grid-3-mini {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.5rem;
            width: 100%;
        }
        .miqa-ic-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .miqa-ic-input {
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        .miqa-ic-tabs {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            padding-top: 0.75rem;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            width: 100%;
            min-width: 0;
        }
        .miqa-ic-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.55rem 0.9rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
            white-space: nowrap;
        }
        .miqa-ic-tab-btn:hover {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }
        .miqa-ic-tab-btn.is-active {
            background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 60%, #C89B2B 100%);
            color: #041428;
            border-color: #F4D57B;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.25);
        }
        .miqa-ic-tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.1rem 0.45rem;
            border-radius: 9999px;
            font-size: 0.65rem;
            font-weight: 800;
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }
        .miqa-ic-tab-btn.is-active .miqa-ic-tab-count {
            background: rgba(4, 20, 40, 0.16);
            color: #041428;
        }
        .miqa-ic-subitem-list {
            margin-top: 0.75rem;
            padding-top: 0.75rem;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            width: 100%;
            min-width: 0;
        }
        .dark .miqa-ic-subitem-list {
            border-top-color: rgba(255, 255, 255, 0.14);
        }
        .miqa-ic-subitem {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding: 0.6rem 0.8rem;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            width: 100%;
            min-width: 0;
        }
        .dark .miqa-ic-subitem {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .miqa-ic-subitem.is-done {
            background: rgba(16, 185, 129, 0.08);
            border-color: rgba(16, 185, 129, 0.35);
        }
        .miqa-ic-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.18rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.68rem;
            font-weight: 700;
            line-height: 1.2;
        }
        .miqa-ic-btn-inline {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        @media (min-width: 640px) {
            .miqa-ic-grid-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .miqa-ic-form-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .miqa-ic-form-2 .miqa-ic-span-2 {
                grid-column: span 2 / span 2;
            }
        }
        @media (min-width: 768px) {
            .miqa-ic-grid-3 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .miqa-ic-grid-4 {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
            .miqa-ic-grid-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                align-items: start;
            }
            .miqa-ic-split-12 {
                grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
                align-items: start;
            }
            .miqa-ic-split-sessions {
                grid-template-columns: minmax(0, 4fr) minmax(0, 8fr);
                align-items: start;
            }
        }
        @media (min-width: 1280px) {
            .miqa-ic-grid-3 {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
    </style>

    <div class="miqa-ic-root space-y-6">
        @if (! $selectedBatch)
            {{-- ============================================================= --}}
            {{-- OVERVIEW DAFTAR BATCH INTENSIVE CLASS --}}
            {{-- ============================================================= --}}
            <div class="miqa-ic-grid-4">
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Batch Intensive</span>
                    <p class="text-2xl font-extrabold text-[#061E3A] dark:text-white mt-2">{{ number_format($kpi['total_batches'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-slate-400 mt-1">Seluruh angkatan Intensive Class</p>
                </div>

                <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-950/30 p-5 shadow-sm">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Dibuka di Beranda</span>
                    <p class="text-2xl font-extrabold text-emerald-800 dark:text-emerald-200 mt-2">{{ number_format($kpi['open_batches'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-1">Otomatis tampil paling atas di /</p>
                </div>

                <div class="rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50/60 dark:bg-sky-950/30 p-5 shadow-sm">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">Peserta MIQANS Aktif</span>
                    <p class="text-2xl font-extrabold text-sky-900 dark:text-sky-200 mt-2">{{ number_format($kpi['active_students'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-sky-700 dark:text-sky-300 mt-1">Tersinkron ke CRM &amp; Grup Batch</p>
                </div>

                <div class="rounded-2xl border border-amber-200 dark:border-[#D4AF37]/40 bg-amber-50/70 dark:bg-[#061E3A] p-5 shadow-sm">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-[#F4D57B]">Progres Sesi Terlaksana</span>
                    <p class="text-2xl font-extrabold text-[#061E3A] dark:text-[#F4D57B] mt-2">
                        {{ $kpi['completed_sessions'] }} / {{ $kpi['total_sessions'] }} Sesi
                    </p>
                    <p class="text-[11px] text-amber-700 dark:text-slate-300 mt-1">{{ $kpi['session_pct'] }}% sesi telah selesai</p>
                </div>
            </div>

            <div class="miqa-ic-card shadow-sm space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#061E3A] text-[#F4D57B]">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">Daftar Batch Intensive Class</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-300">
                                Atur visibilitas pendaftaran di beranda, kelola sesi &amp; turunan materi, kalender akademik, mentor, absensi, ujian, komunitas, E-sertifikat, hingga tagihan Biaya Pendidikan.
                            </p>
                        </div>
                    </div>
                    <input type="search" wire:model.live.debounce.300ms="search"
                           placeholder="Cari nama atau kode batch..."
                           class="w-full sm:w-72 rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3.5 py-2 text-xs text-slate-800 dark:text-white focus:border-[#D4AF37] focus:outline-none">
                </div>

                <div class="miqa-ic-grid-3">
                    @forelse ($batches as $batch)
                        @php
                            $totalSess = (int) ($batch->total_sessions_count ?? 0);
                            $doneSess = (int) ($batch->completed_sessions_count ?? 0);
                            $pctSess = $totalSess > 0 ? round(($doneSess / $totalSess) * 100) : 0;
                            $isOpen = (bool) $batch->is_open_registration;
                        @endphp
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-slate-50/50 dark:bg-[#041428] overflow-hidden flex flex-col justify-between shadow-sm hover:shadow-md transition">
                            <div class="p-5 space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-[#061E3A] text-[#F4D57B]">
                                            {{ $batch->code }}
                                        </span>
                                        <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white mt-1.5 leading-snug">
                                            {{ $batch->name }}
                                        </h4>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">
                                            {{ $batch->start_date?->format('d M Y') ?? '-' }} s.d. {{ $batch->end_date?->format('d M Y') ?? '-' }}
                                        </p>
                                    </div>

                                    <button type="button"
                                            wire:click="toggleOpenRegistration({{ $batch->id }})"
                                            title="Klik untuk Buka / Tutup pendaftaran batch di halaman utama website"
                                            class="shrink-0 flex flex-col items-end gap-1 cursor-pointer">
                                        <span class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $isOpen ? 'bg-emerald-600' : 'bg-slate-400' }}">
                                            <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $isOpen ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                        </span>
                                        <span class="text-[10px] font-extrabold {{ $isOpen ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500' }}">
                                            {{ $isOpen ? 'Dibuka di Beranda' : 'Tutup di Beranda' }}
                                        </span>
                                    </button>
                                </div>

                                <div class="miqa-ic-grid-3-mini rounded-xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-white/10 p-3 text-center">
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold">Durasi</span>
                                        <span class="text-xs font-extrabold text-[#061E3A] dark:text-white">{{ $batch->effectiveDurationMonths() }} Bln</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold">Daftar Awal</span>
                                        <span class="text-xs font-extrabold text-[#061E3A] dark:text-white">Rp {{ number_format($batch->effectiveRegistrationFee(), 0, ',', '.') }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold">Biaya Pendidikan</span>
                                        <span class="text-xs font-extrabold text-emerald-700 dark:text-emerald-400">Rp {{ number_format($batch->effectiveMonthlyTuitionFee(), 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="miqa-ic-btn-inline font-bold text-slate-600 dark:text-slate-300">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                            </svg>
                                            <span>{{ (int) ($batch->active_students_count ?? 0) }} Peserta Aktif</span>
                                        </span>
                                        <span class="font-extrabold text-[#061E3A] dark:text-[#F4D57B]">{{ $doneSess }}/{{ $totalSess }} Sesi ({{ $pctSess }}%)</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-white/10 overflow-hidden">
                                        <div class="h-full rounded-full bg-[#061E3A] dark:bg-[#D4AF37]" style="width: {{ $pctSess }}%"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="px-5 pb-5">
                                <button type="button"
                                        wire:click="openBatchHub({{ $batch->id }})"
                                        class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110 cursor-pointer flex items-center justify-center gap-2"
                                        style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); color: #F4D57B;">
                                    <span>Kelola Master Batch</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-sm text-slate-400 border border-dashed border-slate-300 rounded-2xl">
                            Belum ada batch Intensive Class. Klik <strong>+ Tambah Batch Intensive Class</strong> di kanan atas untuk memulai.
                        </div>
                    @endforelse
                </div>
            </div>
        @else
            {{-- ============================================================= --}}
            {{-- MASTER HUB PER BATCH (9 TAB TERKONEKSI PENUH) --}}
            {{-- ============================================================= --}}
            @php
                $totalSess = $batchSessions->count();
                $doneSess = $batchSessions->where('is_completed', true)->count();
                $pctSess = $totalSess > 0 ? round(($doneSess / $totalSess) * 100) : 0;
                $totalSubItems = $batchSessions->sum(fn ($s) => $s->items->count());
                $doneSubItems = $batchSessions->sum(fn ($s) => $s->items->where('is_completed', true)->count());
            @endphp

            {{-- Executive Sticky Header Batch --}}
            <div class="rounded-3xl border-2 p-6 text-white shadow-xl space-y-5"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.55);">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" wire:click="backToBatchList"
                                    class="miqa-ic-btn-inline px-3 py-1 rounded-lg text-xs font-bold bg-white/10 hover:bg-white/20 text-white cursor-pointer">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                                </svg>
                                <span>Semua Batch</span>
                            </button>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-extrabold bg-[#D4AF37] text-[#041428]">
                                {{ $selectedBatch->code }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $selectedBatch->is_open_registration ? 'bg-emerald-500 text-white' : 'bg-slate-600 text-slate-200' }}">
                                {{ $selectedBatch->is_open_registration ? 'Tampil & Dibuka di Beranda' : 'Disembunyikan dari Beranda' }}
                            </span>
                        </div>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-white">{{ $selectedBatch->name }}</h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <button type="button" wire:click="toggleOpenRegistration({{ $selectedBatch->id }})"
                                class="miqa-ic-btn-inline px-4 py-2 rounded-xl text-xs font-extrabold cursor-pointer transition shadow {{ $selectedBatch->is_open_registration ? 'bg-rose-500/20 text-rose-200 border border-rose-400/40 hover:bg-rose-500/30' : 'bg-emerald-500 text-white hover:bg-emerald-600' }}">
                            @if ($selectedBatch->is_open_registration)
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>
                                </svg>
                                <span>Tutup Pendaftaran Beranda</span>
                            @else
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="5 3 19 12 5 21 5 3"/>
                                </svg>
                                <span>Buka Pendaftaran di Beranda</span>
                            @endif
                        </button>
                    </div>
                </div>

                {{-- 9 Tabs Navigation (SVG Professional Icons) --}}
                <div class="miqa-ic-tabs">
                    <button type="button" wire:click="setActiveTab('program')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'program' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6"/><path d="M9 16h6"/>
                        </svg>
                        <span>1. Program &amp; Biaya</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('sessions')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'sessions' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                        </svg>
                        <span>2. Sesi &amp; Turunan Materi</span>
                        <span class="miqa-ic-tab-count">{{ $doneSess }}/{{ $totalSess }}</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('calendar')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'calendar' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>
                        </svg>
                        <span>3. Kalender Akademik</span>
                        <span class="miqa-ic-tab-count">{{ count($batchCalendarTimeline) }}</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('mentors')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'mentors' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 1 0-16 0"/>
                        </svg>
                        <span>4. Mentor / Coach</span>
                        <span class="miqa-ic-tab-count">{{ $batchMentors->count() }}</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('students')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'students' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span>5. Peserta &amp; Absensi</span>
                        <span class="miqa-ic-tab-count">{{ $batchEnrollments->count() }}</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('exams')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'exams' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/>
                        </svg>
                        <span>6. Ujian &amp; Penilaian</span>
                        <span class="miqa-ic-tab-count">{{ $batchExams->count() }}</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('community')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'community' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                        <span>7. Pengumuman &amp; Komunitas</span>
                        <span class="miqa-ic-tab-count">{{ $batchAnnouncements->count() }}</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('certificates')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'certificates' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                        </svg>
                        <span>8. E-Sertifikat &amp; Alumni</span>
                        <span class="miqa-ic-tab-count">{{ $certificateStats['certificates_count'] }}/{{ $certificateStats['total_students'] }}</span>
                    </button>

                    <button type="button" wire:click="setActiveTab('tuition')"
                            class="miqa-ic-tab-btn {{ $activeTab === 'tuition' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>
                        </svg>
                        <span>9. Tagihan &amp; Pengingat</span>
                    </button>
                </div>
            </div>

            @if ($activeTab === 'program')
                @include('filament.pages.partials.intensive-class.tab-program')
            @elseif ($activeTab === 'sessions')
                @include('filament.pages.partials.intensive-class.tab-sessions')
            @elseif ($activeTab === 'calendar')
                @include('filament.pages.partials.intensive-class.tab-calendar')
            @elseif ($activeTab === 'mentors')
                @include('filament.pages.partials.intensive-class.tab-mentors')
            @elseif ($activeTab === 'students')
                @include('filament.pages.partials.intensive-class.tab-students')
            @elseif ($activeTab === 'exams')
                @include('filament.pages.partials.intensive-class.tab-exams')
            @elseif ($activeTab === 'community')
                @include('filament.pages.partials.intensive-class.tab-community')
            @elseif ($activeTab === 'certificates')
                @include('filament.pages.partials.intensive-class.tab-certificates')
            @elseif ($activeTab === 'tuition')
                @include('filament.pages.partials.intensive-class.tab-tuition')
            @endif
        @endif
    </div>
</x-filament-panels::page>
