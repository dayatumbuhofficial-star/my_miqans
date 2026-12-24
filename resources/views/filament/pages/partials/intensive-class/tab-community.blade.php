<div class="space-y-5">
    {{-- Panel Grup Komunitas Batch --}}
    <div class="miqa-ic-card shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="miqa-ic-btn-inline text-[11px] font-bold uppercase tracking-wider text-[#C89B2B]">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
                <span>Grup Chat Komunitas Terhubung</span>
            </span>
            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                {{ $batchGroup?->name ?? ('Grup ' . $selectedBatch->name) }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-300">
                Anggota grup tercatat: <strong>{{ $batchGroupMembersCount }} peserta</strong> • Status grup:
                <strong class="{{ $batchGroup?->is_locked ? 'text-rose-600' : 'text-emerald-600' }}">
                    {{ $batchGroup?->is_locked ? 'Terkunci (Hanya Admin/Mentor)' : 'Terbuka untuk Diskusi Peserta' }}
                </strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" wire:click="syncBatchCommunityGroup"
                    class="miqa-ic-btn-inline px-3.5 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 cursor-pointer">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/>
                </svg>
                <span>Sinkronkan Peserta</span>
            </button>

            <button type="button" wire:click="toggleBatchGroupLock"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-300 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer">
                {{ $batchGroup?->is_locked ? 'Buka Kunci Chat' : 'Kunci Chat Grup' }}
            </button>

            @if ($batchGroup)
                <a href="{{ \App\Filament\Pages\CommunityChatPage::getUrl(['tab' => 'groups', 'group' => $batchGroup->id]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-extrabold border border-[#D4AF37] text-[#061E3A] dark:text-[#F4D57B] hover:bg-amber-50">
                    Buka Ruang Chat Grup
                </a>
            @endif

            <a href="{{ \App\Filament\Resources\CommunityGroups\CommunityGroupResource::getUrl('index') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                Kelola Grup Komunitas
            </a>
        </div>
    </div>

    <div class="miqa-ic-split-sessions">
        {{-- Form Buat Pengumuman Cepat (Kiri) --}}
        <div class="space-y-4">
            <form wire:submit="saveQuickAnnouncement" class="miqa-ic-card shadow-sm space-y-3.5 h-fit">
                <div>
                    <h3 class="miqa-ic-btn-inline text-sm font-extrabold text-[#061E3A] dark:text-white">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                        </svg>
                        <span>Buat Pengumuman Batch</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">Langsung terbit ke Portal MIQANS peserta batch ini &amp; menu Pengumuman Akademi.</p>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Pengumuman</label>
                    <input type="text" wire:model="annTitle" placeholder="Contoh: Pengingat Persiapan Ujian Tengah Program"
                           class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                    @error('annTitle') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Kategori</label>
                    <select wire:model="annCategory" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                        @foreach (\App\Filament\Resources\Announcements\AnnouncementResource::categoryOptions() as $cKey => $cLabel)
                            <option value="{{ $cKey }}">{{ $cLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Isi Pengumuman</label>
                    <textarea rows="4" wire:model="annBody" placeholder="Tulis informasi penting untuk peserta batch ini..."
                              class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs"></textarea>
                    @error('annBody') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="annIsPinned" class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                    <span class="text-[11px] font-bold text-[#061E3A] dark:text-white">Sematkan di Atas (Pin Pengumuman)</span>
                </label>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold shadow hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    Terbitkan Pengumuman Batch
                </button>
            </form>

            <div class="miqa-ic-card shadow-sm space-y-2">
                <a href="{{ \App\Filament\Resources\Announcements\AnnouncementResource::getUrl('index') }}"
                   class="miqa-ic-btn-inline w-full justify-center py-2 px-3 rounded-xl text-xs font-bold border border-[#061E3A] text-[#061E3A] dark:border-[#D4AF37] dark:text-[#F4D57B] hover:bg-slate-50">
                    <span>Buka Pengumuman Akademi Lengkap</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/>
                    </svg>
                </a>
            </div>
        </div>

        {{-- Daftar Pengumuman Batch (Kanan) --}}
        <div class="miqa-ic-card shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">Riwayat Pengumuman Batch ({{ $batchAnnouncements->count() }})</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300">Seluruh pengumuman resmi yang ditujukan khusus untuk batch ini.</p>
                </div>
            </div>

            <div class="space-y-3">
                @forelse ($batchAnnouncements as $ann)
                    <div class="rounded-xl border border-slate-200 dark:border-white/10 bg-slate-50/60 dark:bg-[#041428] p-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($ann->is_pinned)
                                        <span class="miqa-ic-badge bg-amber-100 text-amber-800">Disematkan</span>
                                    @endif
                                    <span class="miqa-ic-badge bg-sky-100 text-sky-800">{{ strtoupper((string) $ann->category) }}</span>
                                    <span class="text-[11px] text-slate-400">
                                        {{ $ann->published_at?->format('d M Y, H:i') ?? $ann->created_at?->format('d M Y, H:i') }}
                                    </span>
                                </div>
                                <h4 class="text-sm font-extrabold text-[#061E3A] dark:text-white mt-1">{{ $ann->title }}</h4>
                            </div>
                            <button type="button" wire:click="deleteQuickAnnouncement({{ $ann->id }})"
                                    wire:confirm="Hapus pengumuman ini?"
                                    class="shrink-0 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Hapus
                            </button>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed prose prose-sm max-w-none">
                            {!! $ann->body !!}
                        </div>
                    </div>
                @empty
                    <p class="py-10 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                        Belum ada pengumuman khusus untuk batch ini.
                    </p>
                @endforelse
            </div>
        </div>
    </div>
</div>
