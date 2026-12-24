<div class="miqa-ic-split-12">
    <form wire:submit="saveBatchProgram" class="miqa-ic-card shadow-sm space-y-4">
        <div>
            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">Pengaturan Program &amp; Biaya</h3>
            <p class="text-xs text-slate-500 dark:text-slate-300">Perubahan harga &amp; nama otomatis disinkronkan ke produk checkout beranda.</p>
        </div>

        <div class="miqa-ic-form-2">
            <div class="miqa-ic-span-2">
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Batch / Program</label>
                <input type="text" wire:model="batchName" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
                @error('batchName') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Kode Batch</label>
                <input type="text" wire:model="batchCode" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs font-mono text-slate-800 dark:text-white">
                @error('batchCode') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Status Operasional</label>
                <select wire:model="batchStatus" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
                    <option value="draft">Draft</option>
                    <option value="open">Open (Pendaftaran Dibuka)</option>
                    <option value="ongoing">Ongoing (Sedang Berjalan)</option>
                    <option value="completed">Completed (Selesai)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Tanggal Mulai</label>
                <input type="date" wire:model="batchStartDate" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Tanggal Selesai</label>
                <input type="date" wire:model="batchEndDate" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Durasi Program (Bulan)</label>
                <input type="number" min="1" max="36" wire:model="batchDurationMonths" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Kuota Peserta</label>
                <input type="number" min="1" wire:model="batchQuota" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Biaya Pendaftaran Awal (Rp)</label>
                <input type="number" min="0" wire:model="batchRegistrationFee" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Biaya Pendidikan / Bulan (Rp)</label>
                <input type="number" min="0" wire:model="batchMonthlyTuitionFee" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Tgl Jatuh Tempo Rutin (1-28)</label>
                <input type="number" min="1" max="28" wire:model="batchTuitionDueDay" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 cursor-pointer pb-2">
                    <input type="checkbox" wire:model="batchIsOpen" class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                    <span class="text-xs font-bold text-[#061E3A] dark:text-white">Buka Pendaftaran di Beranda</span>
                </label>
            </div>

            <div class="miqa-ic-span-2">
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Banner / Thumbnail Program (Opsional)</label>
                <input type="file" wire:model="batchThumbnailFile" accept="image/*" class="block w-full text-xs text-slate-500">
                @if ($selectedBatch->product?->thumbnail)
                    <img src="{{ asset('storage/' . $selectedBatch->product->thumbnail) }}" alt="Thumbnail" class="mt-2 h-24 rounded-xl object-cover border border-slate-200">
                @endif
            </div>

            <div class="miqa-ic-span-2">
                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Deskripsi Program</label>
                <textarea rows="3" wire:model="batchDescription" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white"></textarea>
            </div>
        </div>

        <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110 cursor-pointer flex items-center justify-center gap-2"
                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
            </svg>
            <span>Simpan Program &amp; Biaya</span>
        </button>
    </form>

    {{-- Panel Jadwal Paten Biaya Pendidikan --}}
    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="miqa-ic-btn-inline text-base font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <span>Jadwal Paten Biaya Pendidikan Bulanan</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Sesuaikan tanggal per bulan jika perlu, lalu patenkan ke Kalender Akademik.</p>
            </div>
            <button type="button" wire:click="regenerateTuitionDraft"
                    class="miqa-ic-btn-inline px-3 py-1.5 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-slate-200 cursor-pointer">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/>
                </svg>
                <span>Susun Ulang Draft</span>
            </button>
        </div>

        <div class="miqa-ic-table-wrap max-h-96 overflow-y-auto border border-slate-200 dark:border-white/10 rounded-xl">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-300">
                    <tr>
                        <th class="py-2.5 px-3">Bln</th>
                        <th class="py-2.5 px-3">Label Periode</th>
                        <th class="py-2.5 px-3">Jatuh Tempo</th>
                        <th class="py-2.5 px-3">Nominal (Rp)</th>
                        <th class="py-2.5 px-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse ($tuitionScheduleRows as $idx => $row)
                        <tr>
                            <td class="py-2 px-3 font-extrabold text-[#061E3A] dark:text-white">#{{ $row['month'] ?? ($idx + 1) }}</td>
                            <td class="py-2 px-3">
                                <input type="text" wire:model="tuitionScheduleRows.{{ $idx }}.label"
                                       class="w-full rounded-lg border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-2 py-1 text-xs">
                            </td>
                            <td class="py-2 px-3">
                                <input type="date" wire:model="tuitionScheduleRows.{{ $idx }}.due_date"
                                       class="rounded-lg border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-2 py-1 text-xs">
                            </td>
                            <td class="py-2 px-3">
                                <input type="number" min="0" wire:model="tuitionScheduleRows.{{ $idx }}.amount"
                                       class="w-28 rounded-lg border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-2 py-1 text-xs">
                            </td>
                            <td class="py-2 px-3 whitespace-nowrap">
                                @if (! empty($row['locked']))
                                    <span class="miqa-ic-badge bg-emerald-100 text-emerald-800">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                        </svg>
                                        <span>Paten</span>
                                    </span>
                                @else
                                    <span class="miqa-ic-badge bg-amber-100 text-amber-800">Draft</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400">Klik "Susun Ulang Draft" untuk membuat jadwal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <button type="button" wire:click="generateAndLockTuitionSchedule"
                class="w-full py-3 px-4 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 transition shadow cursor-pointer flex items-center justify-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            <span>Generate &amp; Patenkan Jadwal Biaya Pendidikan (Sinkron Kalender Akademik)</span>
        </button>
    </div>
</div>
