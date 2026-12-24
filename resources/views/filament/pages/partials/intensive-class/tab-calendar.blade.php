<div class="miqa-ic-split-sessions">
    {{-- Tambah Agenda Akademik Batch (Kiri) --}}
    <div class="space-y-4">
        <form wire:submit="saveQuickCalendarEvent" class="miqa-ic-card shadow-sm space-y-3.5 h-fit">
            <div>
                <h3 class="miqa-ic-btn-inline text-sm font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M12 14v4"/><path d="M10 16h4"/>
                    </svg>
                    <span>Tambah Agenda Kalender Batch</span>
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">Langsung tersimpan ke Kalender Akademik &amp; tampil bagi peserta batch.</p>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Agenda</label>
                <input type="text" wire:model="calTitle" placeholder="Contoh: UAS Evaluasi Akhir Semester 1"
                       class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                @error('calTitle') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Kategori Agenda</label>
                <select wire:model="calEventType" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                    @foreach (\App\Models\AcademicCalendarEvent::EVENT_TYPES as $tKey => $tLabel)
                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Agenda</label>
                <input type="date" wire:model="calEventDate" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                @error('calEventDate') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="miqa-ic-form-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Mulai (Opsional)</label>
                    <input type="time" wire:model="calStartTime" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Selesai (Opsional)</label>
                    <input type="time" wire:model="calEndTime" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Catatan Agenda (Opsional)</label>
                <textarea rows="2" wire:model="calDescription" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs"></textarea>
            </div>

            <div class="miqa-ic-form-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="calAutoNotify" class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                    <span class="text-[11px] font-bold text-[#061E3A] dark:text-white">Otomasi Notifikasi In-App</span>
                </label>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Ingatkan H- (Hari)</label>
                    <input type="number" min="0" max="30" wire:model="calNotifyDaysBefore" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-1.5 text-xs">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold shadow hover:brightness-110 cursor-pointer"
                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                Simpan ke Kalender Akademik
            </button>
        </form>

        <div class="miqa-ic-card shadow-sm space-y-2">
            <a href="{{ \App\Filament\Pages\AcademicCalendarPage::getUrl() }}"
               class="miqa-ic-btn-inline w-full justify-center py-2 px-3 rounded-xl text-xs font-bold border border-[#061E3A] text-[#061E3A] dark:border-[#D4AF37] dark:text-[#F4D57B] hover:bg-slate-50">
                <span>Buka Kalender Akademik Lengkap</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Timeline Gabungan Kalender Batch (Kanan) --}}
    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">Linimasa Kalender Akademik Batch</h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">
                    Gabungan otomatis jadwal sesi belajar, agenda akademik batch, jadwal ujian/tugas, dan jatuh tempo Biaya Pendidikan.
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#061E3A] text-[#F4D57B]">
                {{ count($batchCalendarTimeline) }} Agenda
            </span>
        </div>

        <div class="space-y-2.5">
            @forelse ($batchCalendarTimeline as $item)
                @php
                    $badgeStyle = match ($item['source']) {
                        'session' => 'bg-sky-100 text-sky-800',
                        'exam' => 'bg-amber-100 text-amber-800',
                        'tuition' => 'bg-emerald-100 text-emerald-800',
                        default => 'bg-indigo-100 text-indigo-800',
                    };
                @endphp
                <div class="rounded-xl border border-slate-200 dark:border-white/10 bg-slate-50/70 dark:bg-[#041428] p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="shrink-0 w-16 rounded-xl bg-[#061E3A] text-white text-center py-2 px-1">
                            <span class="block text-[10px] uppercase text-[#F4D57B] font-bold">
                                {{ $item['date'] ? \Illuminate\Support\Carbon::parse($item['date'])->translatedFormat('M Y') : '-' }}
                            </span>
                            <span class="block text-base font-extrabold leading-tight">
                                {{ $item['date'] ? \Illuminate\Support\Carbon::parse($item['date'])->format('d') : '--' }}
                            </span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="miqa-ic-badge {{ $badgeStyle }}">{{ $item['type_label'] }}</span>
                                @if (filled($item['time']))
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-300">{{ $item['time'] }}</span>
                                @endif
                            </div>
                            <p class="text-xs sm:text-sm font-extrabold text-[#061E3A] dark:text-white mt-1">{{ $item['title'] }}</p>
                            @if (filled($item['description']))
                                <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">{{ $item['description'] }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($item['deletable'] && $item['id'])
                        <button type="button" wire:click="deleteCalendarEvent({{ $item['id'] }})"
                                wire:confirm="Hapus agenda kalender ini?"
                                class="shrink-0 px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                            Hapus
                        </button>
                    @endif
                </div>
            @empty
                <p class="py-10 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                    Belum ada agenda terjadwal untuk batch ini.
                </p>
            @endforelse
        </div>
    </div>
</div>
