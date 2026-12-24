@php
    $pctSess = $totalSess > 0 ? round(($doneSess / $totalSess) * 100) : 0;
@endphp

<div class="miqa-ic-split-sessions">
    {{-- Form Sesi Pertemuan (Kiri) --}}
    <div class="space-y-4">
        <form wire:submit="saveSession" class="miqa-ic-card shadow-sm space-y-3.5 h-fit">
            <h3 class="miqa-ic-btn-inline text-sm font-extrabold text-[#061E3A] dark:text-white">
                @if ($editingSessionId)
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span>Edit Sesi Pertemuan</span>
                @else
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/>
                    </svg>
                    <span>Tambah Sesi Pertemuan Baru</span>
                @endif
            </h3>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Sesi / Materi Pertemuan</label>
                <input type="text" wire:model="sessionTitle" placeholder="Contoh: Pertemuan 1 — Teknik Retorika Dasar"
                       class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-slate-800 dark:text-white">
                @error('sessionTitle') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="miqa-ic-form-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Pertemuan Ke-</label>
                    <input type="number" min="1" wire:model="sessionMeetingNumber" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Bulan Ke-</label>
                    <input type="number" min="1" max="36" wire:model="sessionMonthNumber" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Mentor / Coach Utama</label>
                <select wire:model="sessionMentorId" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                    <option value="">-- Pilih Mentor --</option>
                    @foreach ($mentorOptions as $mId => $mName)
                        <option value="{{ $mId }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal &amp; Jam Sesi</label>
                <input type="datetime-local" wire:model="sessionScheduledAt" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                @error('sessionScheduledAt') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Link Zoom / Materi Utama (Opsional)</label>
                <input type="url" wire:model="sessionZoomUrl" placeholder="https://zoom.us/j/..." class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Catatan Singkat</label>
                <textarea rows="2" wire:model="sessionDescription" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs"></textarea>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="submit"
                        class="flex-1 py-2.5 px-4 rounded-xl text-xs font-extrabold shadow hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    {{ $editingSessionId ? 'Simpan Perubahan Sesi' : 'Simpan Sesi Pertemuan' }}
                </button>
                @if ($editingSessionId)
                    <button type="button" wire:click="cancelEditSession" class="px-3 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 cursor-pointer">
                        Batal
                    </button>
                @endif
            </div>
        </form>

        <div class="miqa-ic-card shadow-sm space-y-2">
            <h4 class="text-xs font-extrabold text-[#061E3A] dark:text-white">Akses Modul Sesi &amp; Materi Belajar</h4>
            <p class="text-[11px] text-slate-500 dark:text-slate-300">
                Setiap pertemuan dan turunan sub-materi di sini otomatis tersinkron 2 arah ke menu <strong>Sesi &amp; Materi Belajar</strong>.
            </p>
            <a href="{{ \App\Filament\Resources\LearningSessions\LearningSessionResource::getUrl('index') }}"
               class="miqa-ic-btn-inline w-full justify-center py-2 px-3 rounded-xl text-xs font-bold border border-[#061E3A] text-[#061E3A] dark:border-[#D4AF37] dark:text-[#F4D57B] hover:bg-slate-50">
                <span>Buka Daftar Sesi &amp; Materi Belajar</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Daftar Pertemuan + Turunan Kelas / Sub-Materi (Kanan) --}}
    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="miqa-ic-btn-inline text-base font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>Pertemuan &amp; Turunan Kelas / Sub-Materi</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">
                    Kelola jadwal pertemuan, susun daftar bernomor sub-materi, dan pantau progres per kelas maupun per pertemuan.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#061E3A] text-[#F4D57B]">
                    Pertemuan: {{ $doneSess }} / {{ $totalSess }} ({{ $pctSess }}%)
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800">
                    Sub-Materi: {{ $doneSubItems }} / {{ $totalSubItems }}
                </span>
            </div>
        </div>

        <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
            <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ $pctSess }}%"></div>
        </div>

        <div class="space-y-3">
            @forelse ($batchSessions as $sess)
                @php
                    $sessItems = $sess->items;
                    $sessItemDone = $sessItems->where('is_completed', true)->count();
                    $isAddingHere = (int) $itemFormSessionId === (int) $sess->id;
                @endphp
                <div class="rounded-2xl border {{ $sess->is_completed ? 'border-emerald-300 bg-emerald-50/40 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-white/10 bg-slate-50/60 dark:bg-[#041428]' }} p-4 space-y-3">
                    {{-- Header Pertemuan --}}
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <button type="button"
                                    wire:click="toggleSessionCompleted({{ $sess->id }})"
                                    title="Centang / Batal Selesai Pertemuan"
                                    class="mt-0.5 w-7 h-7 rounded-lg flex items-center justify-center border transition cursor-pointer shrink-0 {{ $sess->is_completed ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-400 border-slate-300 hover:border-emerald-500' }}">
                                @if ($sess->is_completed)
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                @endif
                            </button>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B]">
                                        Pertemuan #{{ $sess->meeting_number ?: '-' }}
                                    </span>
                                    <p class="text-xs sm:text-sm font-extrabold {{ $sess->is_completed ? 'text-emerald-900 dark:text-emerald-200 line-through' : 'text-[#061E3A] dark:text-white' }}">
                                        {{ $sess->title }}
                                    </p>
                                    @if ($sessItems->isNotEmpty())
                                        <span class="miqa-ic-badge bg-sky-100 text-sky-800">
                                            {{ $sessItemDone }}/{{ $sessItems->count() }} Sub-Materi
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-1 flex flex-wrap items-center gap-3">
                                    <span class="miqa-ic-btn-inline">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>
                                        </svg>
                                        <span>{{ $sess->scheduled_at?->format('d M Y, H:i') ?? '-' }} WIB</span>
                                    </span>
                                    @if ($sess->mentor)
                                        <span class="miqa-ic-btn-inline">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 1 0-16 0"/>
                                            </svg>
                                            <span>{{ $sess->mentor->name }}</span>
                                        </span>
                                    @endif
                                    <span>Token QR: <strong class="font-mono">{{ $sess->attendance_token ?: '-' }}</strong></span>
                                    @if (filled($sess->zoom_url))
                                        <a href="{{ $sess->zoom_url }}" target="_blank" rel="noopener noreferrer" class="miqa-ic-btn-inline text-sky-600 font-bold hover:underline">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                                            </svg>
                                            <span>Link Zoom</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                            <button type="button" wire:click="openAddSessionItem({{ $sess->id }})"
                                    class="miqa-ic-btn-inline px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 cursor-pointer">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 5v14"/><path d="M5 12h14"/>
                                </svg>
                                <span>Sub-Materi</span>
                            </button>
                            <a href="{{ \App\Filament\Resources\LearningSessions\LearningSessionResource::getUrl('edit', ['record' => $sess->id]) }}"
                               class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 hover:bg-amber-100">
                                Detail LMS
                            </a>
                            <button type="button" wire:click="editSession({{ $sess->id }})"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-sky-50 text-sky-700 hover:bg-sky-100 cursor-pointer">
                                Edit
                            </button>
                            <button type="button" wire:click="deleteSession({{ $sess->id }})"
                                    wire:confirm="Hapus sesi belajar ini?"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </div>

                    {{-- Daftar Bernomor Turunan Kelas / Sub-Materi --}}
                    @if ($sessItems->isNotEmpty())
                        <div class="miqa-ic-subitem-list">
                            @foreach ($sessItems as $itemIdx => $item)
                                <div class="miqa-ic-subitem {{ $item->is_completed ? 'is-done' : '' }}">
                                    <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                        <button type="button"
                                                wire:click="toggleSessionItemCompleted({{ $item->id }})"
                                                title="Checklist selesai sub-materi"
                                                class="mt-0.5 w-6 h-6 rounded-md flex items-center justify-center border transition cursor-pointer shrink-0 {{ $item->is_completed ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-400 border-slate-300 hover:border-emerald-500' }}">
                                            @if ($item->is_completed)
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                            @endif
                                        </button>

                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-extrabold {{ $item->is_completed ? 'text-emerald-900 dark:text-emerald-200 line-through' : 'text-[#061E3A] dark:text-white' }}">
                                                {{ $itemIdx + 1 }}. {{ $item->title }}
                                            </p>
                                            <div class="mt-0.5 flex flex-wrap items-center gap-2.5 text-[11px] text-slate-500 dark:text-slate-300">
                                                @if ($item->mentor)
                                                    <span class="font-semibold text-[#061E3A] dark:text-[#F4D57B]">Mentor: {{ $item->mentor->name }}</span>
                                                @endif
                                                @if (filled($item->start_time))
                                                    <span>Mulai {{ $item->start_time }} WIB</span>
                                                @endif
                                                @if ($item->duration_minutes)
                                                    <span>{{ $item->duration_minutes }} menit</span>
                                                @endif
                                                @if (filled($item->meeting_url))
                                                    <a href="{{ $item->meeting_url }}" target="_blank" rel="noopener noreferrer" class="text-sky-600 font-bold hover:underline">Link Zoom</a>
                                                @endif
                                                @if (filled($item->material_url))
                                                    <a href="{{ $item->material_url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 font-bold hover:underline">Link Materi</a>
                                                @endif
                                                @if (filled($item->attachment_path))
                                                    <a href="{{ asset('storage/' . $item->attachment_path) }}" target="_blank" rel="noopener noreferrer" class="text-emerald-700 font-bold hover:underline">File Lampiran</a>
                                                @endif
                                            </div>
                                            @if (filled($item->summary))
                                                <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-1">{{ $item->summary }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        @if ($itemIdx > 0)
                                            <button type="button" wire:click="moveSessionItem({{ $item->id }}, 'up')" title="Naikkan urutan"
                                                    class="p-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m18 15-6-6-6 6"/>
                                                </svg>
                                            </button>
                                        @endif
                                        @if ($itemIdx < $sessItems->count() - 1)
                                            <button type="button" wire:click="moveSessionItem({{ $item->id }}, 'down')" title="Turunkan urutan"
                                                    class="p-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m6 9 6 6 6-6"/>
                                                </svg>
                                            </button>
                                        @endif
                                        <button type="button" wire:click="editSessionItem({{ $item->id }})"
                                                class="px-2 py-1 rounded-lg text-[10px] font-bold bg-sky-50 text-sky-700 hover:bg-sky-100 cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="deleteSessionItem({{ $item->id }})"
                                                wire:confirm="Hapus turunan sub-materi ini?"
                                                class="px-2 py-1 rounded-lg text-[10px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Inline Form Tambah / Edit Sub-Materi --}}
                    @if ($isAddingHere)
                        <form wire:submit="saveSessionItem" class="mt-3 p-4 rounded-xl border-2 border-[#D4AF37]/60 bg-white dark:bg-[#061E3A] space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                    {{ $editingItemId ? 'Edit Turunan Kelas / Sub-Materi' : 'Tambah Turunan Kelas / Sub-Materi pada Pertemuan Ini' }}
                                </h4>
                                <button type="button" wire:click="cancelSessionItemForm" class="text-[11px] font-bold text-slate-500 hover:text-slate-700 cursor-pointer">
                                    Tutup
                                </button>
                            </div>

                            <div class="miqa-ic-form-2">
                                <div class="miqa-ic-span-2">
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Sub-Materi / Kelas</label>
                                    <input type="text" wire:model="itemTitle" placeholder="Contoh: Fondasi Retorika"
                                           class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                    @error('itemTitle') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Mentor / Coach Pengampu</label>
                                    <select wire:model="itemMentorId" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                        <option value="">-- Sama dengan Sesi / Pilih --</option>
                                        @foreach ($mentorOptions as $mId => $mName)
                                            <option value="{{ $mId }}">{{ $mName }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Urutan Ke-</label>
                                    <input type="number" min="1" wire:model="itemSortOrder" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Mulai (WIB, Opsional)</label>
                                    <input type="text" wire:model="itemStartTime" placeholder="19:30" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Durasi (Menit, Opsional)</label>
                                    <input type="number" min="5" max="600" wire:model="itemDurationMinutes" placeholder="45" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Link Zoom / Meeting (Opsional)</label>
                                    <input type="url" wire:model="itemMeetingUrl" placeholder="https://zoom.us/j/..." class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                    @error('itemMeetingUrl') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Link Materi / Slide (Opsional)</label>
                                    <input type="url" wire:model="itemMaterialUrl" placeholder="https://drive.google.com/..." class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                    @error('itemMaterialUrl') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div class="miqa-ic-span-2">
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Ringkasan Materi (Opsional)</label>
                                    <textarea rows="2" wire:model="itemSummary" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs"></textarea>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl text-xs font-extrabold shadow hover:brightness-110 cursor-pointer"
                                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    {{ $editingItemId ? 'Simpan Perubahan Sub-Materi' : 'Simpan Sub-Materi' }}
                                </button>
                                <button type="button" wire:click="cancelSessionItemForm" class="px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 cursor-pointer">
                                    Batal
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @empty
                <p class="py-10 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                    Belum ada sesi pertemuan untuk batch ini. Tambahkan sesi melalui formulir di sebelah kiri.
                </p>
            @endforelse
        </div>
    </div>
</div>
