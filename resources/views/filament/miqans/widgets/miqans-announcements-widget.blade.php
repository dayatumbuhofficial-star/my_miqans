<x-filament-widgets::widget>
    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/10 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white flex items-center gap-2">
                    <span>📢 Papan Pengumuman Resmi Akademi</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Informasi terbaru seputar jadwal kelas, agenda komunitas, dan pengumuman akademik MIQA.</p>
            </div>
        </div>

        @if ($announcements->isEmpty())
            <div class="py-8 text-center text-xs text-slate-500">
                Belum ada pengumuman terbaru saat ini.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($announcements as $item)
                    @php
                        $catBadge = match ($item->category) {
                            'urgent' => ['label' => 'Penting / Urgent', 'class' => 'bg-rose-100 text-rose-800 border-rose-200'],
                            'academic' => ['label' => 'Akademik', 'class' => 'bg-indigo-100 text-indigo-900 border-indigo-200'],
                            'event' => ['label' => 'Event & Agenda', 'class' => 'bg-emerald-100 text-emerald-900 border-emerald-200'],
                            default => ['label' => 'Informasi', 'class' => 'bg-sky-100 text-sky-900 border-sky-200'],
                        };
                    @endphp
                    <div class="rounded-2xl border p-5 flex flex-col justify-between gap-3 transition {{ $item->is_pinned ? 'border-[#D4AF37] bg-amber-50/30 dark:bg-white/5' : 'border-slate-200 dark:border-white/10 bg-slate-50/50 dark:bg-white/5' }}">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($item->is_pinned)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#D4AF37] text-[#041428]">
                                            📌 Disematkan
                                        </span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $catBadge['class'] }}">
                                        {{ $catBadge['label'] }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-200/70 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                                        {{ $item->batch ? $item->batch->name : 'Global MIQANS' }}
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-400">
                                    {{ ($item->published_at ?? $item->created_at)?->format('d M Y H:i') }}
                                </span>
                            </div>

                            <h4 class="text-sm sm:text-base font-extrabold text-[#061E3A] dark:text-white">
                                {{ $item->title }}
                            </h4>

                            <div class="text-xs text-slate-600 dark:text-slate-300 prose prose-xs max-w-none">
                                {!! $item->body !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
