<div class="miqa-ic-split-sessions">
    {{-- Form Penugasan Mentor (Kiri) --}}
    <div class="space-y-4">
        <form wire:submit="assignMentorToBatch" class="miqa-ic-card shadow-sm space-y-3.5 h-fit">
            <div>
                <h3 class="miqa-ic-btn-inline text-sm font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/>
                    </svg>
                    <span>Tugaskan Mentor / Coach ke Batch</span>
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">
                    Mentor yang ditugaskan bisa langsung dipilih di jadwal sesi maupun turunan sub-materi.
                </p>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Pilih Mentor / Coach</label>
                <select wire:model="assignMentorUserId" class="miqa-ic-input rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                    <option value="">-- Pilih Mentor / Coach --</option>
                    @foreach ($availableMentorCandidates as $cand)
                        <option value="{{ $cand->id }}">
                            {{ $cand->name }} {{ $cand->mentorProfile?->specialty ? '— ' . $cand->mentorProfile->specialty : '' }}
                        </option>
                    @endforeach
                </select>
                @error('assignMentorUserId') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl text-xs font-extrabold shadow hover:brightness-110 cursor-pointer"
                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                Tugaskan ke Batch Ini
            </button>
        </form>

        <div class="miqa-ic-card shadow-sm space-y-2">
            <h4 class="text-xs font-extrabold text-[#061E3A] dark:text-white">Direktori Mentor Akademi</h4>
            <p class="text-[11px] text-slate-500 dark:text-slate-300">Tambah akun mentor baru, ubah keahlian, atau kelola profil pengajar di modul Mentor / Coach.</p>
            <a href="{{ \App\Filament\Resources\Mentors\MentorResource::getUrl('index') }}"
               class="miqa-ic-btn-inline w-full justify-center py-2 px-3 rounded-xl text-xs font-bold border border-[#061E3A] text-[#061E3A] dark:border-[#D4AF37] dark:text-[#F4D57B] hover:bg-slate-50">
                <span>Buka Halaman Mentor / Coach</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Daftar Mentor Pengampu Batch (Kanan) --}}
    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">Daftar Mentor / Coach Batch ({{ $batchMentors->count() }})</h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Rekap seluruh mentor yang ditugaskan maupun yang mengajar pada sesi &amp; turunan sub-materi batch ini.</p>
            </div>
        </div>

        <div class="miqa-ic-table-wrap">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-300 bg-slate-50/70 dark:bg-white/5">
                    <tr>
                        <th class="py-2.5 px-3">Mentor / Coach</th>
                        <th class="py-2.5 px-3">Spesialisasi</th>
                        <th class="py-2.5 px-3">Kontak WA</th>
                        <th class="py-2.5 px-3">Total Diampu</th>
                        <th class="py-2.5 px-3">Status Batch</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse ($batchMentors as $m)
                        <tr>
                            <td class="py-3 px-3">
                                <p class="font-extrabold text-[#061E3A] dark:text-white">{{ $m->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $m->email }}</p>
                            </td>
                            <td class="py-3 px-3 text-slate-600 dark:text-slate-300">
                                {{ $m->mentorProfile?->specialty ?: 'Mentor Intensive Class' }}
                            </td>
                            <td class="py-3 px-3 font-mono">
                                @if (filled($m->phone))
                                    @php
                                        $waDigits = preg_replace('/\D+/', '', (string) $m->phone);
                                        if (str_starts_with($waDigits, '0')) {
                                            $waDigits = '62' . substr($waDigits, 1);
                                        }
                                    @endphp
                                    <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="text-emerald-700 font-bold hover:underline">
                                        {{ $m->phone }}
                                    </a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-extrabold text-[#061E3A] dark:text-[#F4D57B]">{{ (int) $m->sessions_handled_count }} Sesi</span>
                                <span class="block text-[11px] text-slate-500">{{ (int) $m->items_handled_count }} Sub-Materi</span>
                            </td>
                            <td class="py-3 px-3">
                                @if ($m->is_assigned_to_batch)
                                    <span class="miqa-ic-badge bg-emerald-100 text-emerald-800">Terdaftar di Batch</span>
                                @else
                                    <span class="miqa-ic-badge bg-sky-100 text-sky-800">Pengajar Sesi</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                @if ($m->is_assigned_to_batch)
                                    <button type="button" wire:click="removeMentorFromBatch({{ $m->id }})"
                                            wire:confirm="Lepas penugasan mentor ini dari batch?"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                        Lepas
                                    </button>
                                @else
                                    <span class="text-[11px] text-slate-400">Otomatis dari Sesi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">Belum ada mentor ditugaskan di batch ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
