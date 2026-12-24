<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Top Filter & Legend Bar --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <select wire:model.live="batchFilter"
                        class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                    <option value="all">Semua Batch Intensive</option>
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->product?->name ?? 'Intensive' }})</option>
                    @endforeach
                </select>

                <select wire:model.live="typeFilter"
                        class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                    <option value="all">Semua Sumber &amp; Jenis Jadwal</option>
                    <option value="learning_session">📘 Sesi Pertemuan Belajar</option>
                    <option value="exam">📝 Jadwal Ujian / Tugas</option>
                    <option value="spp_reminder">🔔 Pengingat Biaya Pendidikan (In-App)</option>
                    <option value="exam_uas">🎓 Jadwal Ujian / UAS</option>
                    <option value="graduation">🏆 Wisuda &amp; Kelulusan</option>
                    <option value="academic_holiday">🌴 Hari Libur Akademik</option>
                    <option value="other">📌 Agenda Lainnya</option>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                <span class="px-2.5 py-1 rounded-full bg-sky-100 text-sky-900">📘 Sesi Belajar</span>
                <span class="px-2.5 py-1 rounded-full bg-purple-100 text-purple-900">📝 Ujian / Tugas</span>
                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-900">🔔 Biaya Pendidikan</span>
                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900">🎓 UAS / Agenda</span>
            </div>
        </div>

        {{-- Interactive Monthly Academic Calendar --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">📅 {{ $calendarTitle }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-300">Klik tanggal mana pun untuk menambah jadwal UAS, Pengingat Biaya Pendidikan, atau Agenda Akademik.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="previousMonth"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200">
                        ← Bulan Lalu
                    </button>
                    <button type="button" wire:click="goToToday"
                            class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-[#D4AF37] text-[#041428]">
                        Bulan Ini
                    </button>
                    <button type="button" wire:click="nextMonth"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200">
                        Bulan Depan →
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-7 border-b border-slate-100 dark:border-white/10 bg-slate-50 dark:bg-[#041428] text-center text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dName)
                    <div class="py-2.5">{{ $dName }}</div>
                @endforeach
            </div>

            <div class="grid grid-cols-7 divide-x divide-y divide-slate-100 dark:divide-white/10">
                @foreach($calendarDays as $cell)
                    <div class="min-h-[124px] p-2 flex flex-col {{ $cell['isCurrentMonth'] ? 'bg-white dark:bg-[#061E3A]' : 'bg-slate-50/70 dark:bg-[#041428]/50 opacity-65' }}">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-xs font-extrabold {{ $cell['isToday'] ? 'bg-[#D4AF37] text-[#041428]' : 'text-slate-600 dark:text-slate-300' }}">
                                {{ $cell['day'] }}
                            </span>
                            <button type="button"
                                    wire:click="openCreateModal('{{ $cell['date'] }}')"
                                    title="Tambah jadwal pada {{ $cell['date'] }}"
                                    class="text-[10px] font-extrabold text-slate-400 hover:text-[#D4AF37] px-1">
                                +
                            </button>
                        </div>

                        <div class="space-y-1 flex-1">
                            @foreach($cell['items'] as $item)
                                @if($item['editable'])
                                    <button type="button"
                                            wire:click="openEditModal({{ $item['id'] }})"
                                            class="w-full text-left rounded-lg px-2 py-1 text-[10px] font-bold truncate transition hover:brightness-95 {{ $item['badge_class'] }}"
                                            title="{{ $item['title'] }} ({{ $item['batch'] }})">
                                        {{ $item['prefix'] }} {{ $item['title'] }}
                                    </button>
                                @else
                                    <div class="rounded-lg px-2 py-1 text-[10px] font-bold truncate {{ $item['badge_class'] }}"
                                         title="{{ $item['title'] }} ({{ $item['batch'] }})">
                                        {{ $item['prefix'] }} {{ $item['title'] }}
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Automated In-App SPP Reminder Schedule Table --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-white/10">
                <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🔔 Daftar Jadwal Otomasi Pengingat Biaya Pendidikan In-App</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-300">Notifikasi dikirim otomatis setiap hari ke aplikasi /miqans (murni In-App, bukan email blasting). Anda juga dapat menjalankannya langsung untuk uji coba.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-[#041428] text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-100 dark:border-white/10">
                        <tr>
                            <th class="px-5 py-3 font-extrabold">Judul Jadwal Biaya Pendidikan</th>
                            <th class="px-4 py-3 font-extrabold">Batch</th>
                            <th class="px-4 py-3 font-extrabold">Tanggal Agenda &amp; Trigger</th>
                            <th class="px-4 py-3 font-extrabold">Status Otomasi</th>
                            <th class="px-5 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse($sppSchedules as $spp)
                            <tr>
                                <td class="px-5 py-3 font-bold text-[#061E3A] dark:text-white">
                                    {{ $spp->title }}
                                    @if($spp->spp_month_number)
                                        <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#D4AF37]/20 text-[#9A7412] dark:text-[#F4D57B]">
                                            Bulan ke-{{ $spp->spp_month_number }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-600 dark:text-slate-300">
                                    {{ $spp->batch?->name ?? 'Semua Batch Aktif' }}
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                    <div>{{ $spp->event_date?->format('d M Y') }}</div>
                                    <div class="text-[10px] text-slate-400">
                                        Trigger: {{ $spp->notify_days_before > 0 ? 'H-' . $spp->notify_days_before : 'Tepat Hari H' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($spp->notified_at)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                            ✓ Terkirim ({{ $spp->notified_at->format('d M H:i') }})
                                        </span>
                                    @elseif($spp->auto_notify_in_app)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">
                                            ⏳ Menunggu Jadwal Otomatis
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">
                                            Otomasi Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right space-x-1.5 whitespace-nowrap">
                                    <button type="button"
                                            wire:click="runSppReminderNow({{ $spp->id }})"
                                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] transition">
                                        🔔 Jalankan Notif In-App Sekarang
                                    </button>
                                    <button type="button"
                                            wire:click="openEditModal({{ $spp->id }})"
                                            class="px-2.5 py-1.5 rounded-xl text-[11px] font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                    Belum ada jadwal pengingat Biaya Pendidikan otomatis di kalender akademik.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL CREATE / EDIT AGENDA KALENDER AKADEMIK --}}
    @if($showEventModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-xl rounded-3xl border border-[#D4AF37]/40 bg-white dark:bg-[#061E3A] shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-4 flex items-center justify-between border-b border-slate-100 dark:border-white/10"
                     style="background: linear-gradient(135deg, #041428 0%, #061E3A 100%); color: #FFFFFF;">
                    <h3 class="text-base font-extrabold text-[#F4D57B]">
                        {{ $editingEventId ? '✏️ Edit Jadwal Kalender Akademik' : '📅 Tambah Jadwal Kalender Akademik' }}
                    </h3>
                    <button type="button" wire:click="closeEventModal" class="text-slate-300 hover:text-white text-lg font-bold px-2">✕</button>
                </div>

                <form wire:submit="saveEvent" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">Batch Intensive</label>
                            <select wire:model="eventForm.batch_id"
                                    class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                                <option value="">Semua Batch Aktif</option>
                                @foreach($batches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }} — {{ $b->product?->name ?? 'Intensive' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Jenis Jadwal *</label>
                            <select wire:model.live="eventForm.event_type"
                                    class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                                @foreach(\App\Models\AcademicCalendarEvent::EVENT_TYPES as $ek => $el)
                                    <option value="{{ $ek }}">{{ $el }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Judul Agenda *</label>
                        <input type="text" wire:model="eventForm.title" required
                               placeholder="Misal: Pengingat Biaya Pendidikan Bulan ke-3 / UAS Semester 1 Batch 9"
                               class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">Tanggal *</label>
                            <input type="date" wire:model="eventForm.event_date" required
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Jam Mulai (Opsional)</label>
                            <input type="time" wire:model="eventForm.start_time"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Jam Selesai (Opsional)</label>
                            <input type="time" wire:model="eventForm.end_time"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                        </div>
                    </div>

                    @if(($eventForm['event_type'] ?? '') === 'spp_reminder')
                        <div class="rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-rose-50/70 dark:bg-rose-950/30 p-4 space-y-3">
                            <div class="text-xs font-extrabold text-rose-800 dark:text-rose-200">🔔 Pengaturan Otomasi Pengingat Biaya Pendidikan In-App</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold mb-1">Bulan ke- (Opsional)</label>
                                    <input type="number" wire:model="eventForm.spp_month_number" min="1" max="36" placeholder="Misal: 3"
                                           class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">Kirim Otomatis Pada</label>
                                    <select wire:model="eventForm.notify_days_before"
                                            class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                                        <option value="0">Tepat Hari H (H-0)</option>
                                        <option value="1">H-1 Sebelum Tanggal</option>
                                        <option value="3">H-3 Sebelum Tanggal</option>
                                        <option value="7">H-7 Sebelum Tanggal</option>
                                    </select>
                                </div>
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
                                <input type="checkbox" wire:model="eventForm.auto_notify_in_app" class="rounded text-[#D4AF37]">
                                <span>Aktifkan Notifikasi In-App Otomatis (Murni In-App, tanpa email blasting)</span>
                            </label>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold mb-1">Catatan untuk Peserta (Opsional)</label>
                        <textarea wire:model="eventForm.description" rows="2"
                                  placeholder="Instruksi tambahan atau keterangan agenda..."
                                  class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-white/10 flex items-center justify-between gap-2">
                        <div>
                            @if($editingEventId)
                                <button type="button" wire:click="deleteEvent({{ $editingEventId }})"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-100 text-rose-700 hover:bg-rose-200">
                                    Hapus Agenda
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="closeEventModal"
                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                Simpan Jadwal
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
