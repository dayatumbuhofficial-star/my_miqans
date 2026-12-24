<div class="miqa-ic-split-sessions">
    {{-- Form Buat Ujian / Tugas Cepat (Kiri) --}}
    <div class="space-y-4">
        <form wire:submit="saveQuickExam" class="miqa-ic-card shadow-sm space-y-3.5 h-fit">
            <div>
                <h3 class="miqa-ic-btn-inline text-sm font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="M9 15h6"/>
                    </svg>
                    <span>Buat Ujian / Tugas Baru</span>
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">Langsung terhubung ke menu Ujian &amp; Penilaian serta Portal MIQANS.</p>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Ujian / Tugas / Kuis</label>
                <input type="text" wire:model="examTitle" placeholder="Contoh: Tugas Praktik Video Retorika 3 Menit"
                       class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                @error('examTitle') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Tipe Evaluasi</label>
                <select wire:model="examType" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                    <option value="assignment">Tugas Online / Assignment</option>
                    <option value="quiz">Kuis Pilihan Ganda</option>
                    <option value="offline">Ujian Tatap Muka / Manual</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Hubungkan ke Pertemuan (Opsional)</label>
                <select wire:model="examSessionId" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                    <option value="">-- Umum Batch --</option>
                    @foreach ($batchSessions as $s)
                        <option value="{{ $s->id }}">Pertemuan #{{ $s->meeting_number ?: '-' }} — {{ $s->title }}</option>
                    @endforeach
                </select>
            </div>

            <div class="miqa-ic-form-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Nilai Maksimal</label>
                    <input type="number" min="1" max="1000" wire:model="examMaxScore" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Nilai KKM</label>
                    <input type="number" min="0" max="1000" wire:model="examPassingScore" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
            </div>

            <div class="miqa-ic-form-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Dibuka Pada</label>
                    <input type="datetime-local" wire:model="examAvailableFrom" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Batas Waktu</label>
                    <input type="datetime-local" wire:model="examDueAt" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Instruksi / Keterangan (Opsional)</label>
                <textarea rows="2" wire:model="examDescription" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs"></textarea>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold shadow hover:brightness-110 cursor-pointer"
                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                Terbitkan Ujian / Tugas
            </button>
        </form>

        <div class="miqa-ic-card shadow-sm space-y-2">
            <a href="{{ \App\Filament\Resources\Exams\ExamResource::getUrl('index') }}"
               class="miqa-ic-btn-inline w-full justify-center py-2 px-3 rounded-xl text-xs font-bold border border-[#061E3A] text-[#061E3A] dark:border-[#D4AF37] dark:text-[#F4D57B] hover:bg-slate-50">
                <span>Buka Modul Ujian &amp; Penilaian Lengkap</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Daftar Ujian & Penilaian Batch (Kanan) --}}
    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">Daftar Ujian, Kuis &amp; Tugas Batch ({{ $batchExams->count() }})</h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Pantau jumlah pengumpulan tugas, rata-rata nilai peserta, dan kelola soal/penilaian detail.</p>
            </div>
        </div>

        <div class="miqa-ic-table-wrap">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-300 bg-slate-50/70 dark:bg-white/5">
                    <tr>
                        <th class="py-2.5 px-3">Judul Evaluasi</th>
                        <th class="py-2.5 px-3">Tipe</th>
                        <th class="py-2.5 px-3">Jadwal / Batas</th>
                        <th class="py-2.5 px-3">Pengumpulan</th>
                        <th class="py-2.5 px-3">Rata-Rata Nilai</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse ($batchExams as $exam)
                        @php
                            $avgRaw = $avgScoresByExam->get($exam->id);
                            $avgLabel = $avgRaw !== null ? number_format((float) $avgRaw, 1, ',', '.') : '-';
                        @endphp
                        <tr>
                            <td class="py-3 px-3">
                                <p class="font-extrabold text-[#061E3A] dark:text-white">{{ $exam->title }}</p>
                                @if ($exam->learningSession)
                                    <p class="text-[11px] text-slate-400">Pertemuan #{{ $exam->learningSession->meeting_number ?: '-' }} — {{ $exam->learningSession->title }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <span class="miqa-ic-badge bg-slate-100 text-slate-700">{{ strtoupper((string) $exam->type) }}</span>
                            </td>
                            <td class="py-3 px-3 text-[11px]">
                                {{ $exam->due_at ? $exam->due_at->format('d M Y, H:i') : ($exam->available_from ? $exam->available_from->format('d M Y, H:i') : '-') }}
                            </td>
                            <td class="py-3 px-3 font-bold">
                                {{ (int) ($exam->submissions_count ?? 0) }} Pengumpulan
                                <span class="block text-[11px] text-slate-400">{{ (int) ($exam->student_grades_count ?? 0) }} Dinilai</span>
                            </td>
                            <td class="py-3 px-3 font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                {{ $avgLabel }} <span class="text-[10px] text-slate-400 font-normal">/ {{ number_format((float) $exam->max_score, 0) }}</span>
                            </td>
                            <td class="py-3 px-3">
                                <button type="button" wire:click="toggleExamPublished({{ $exam->id }})"
                                        class="miqa-ic-badge cursor-pointer {{ $exam->is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $exam->is_published ? 'Terbit' : 'Draft' }}
                                </button>
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
                                <a href="{{ \App\Filament\Resources\Exams\ExamResource::getUrl('edit', ['record' => $exam->id]) }}"
                                   class="inline-block px-2.5 py-1 rounded-lg text-[11px] font-bold bg-sky-50 text-sky-700 hover:bg-sky-100">
                                    Kelola / Nilai
                                </a>
                                <button type="button" wire:click="deleteQuickExam({{ $exam->id }})"
                                        wire:confirm="Hapus ujian / tugas ini?"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Belum ada ujian atau tugas untuk batch ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
