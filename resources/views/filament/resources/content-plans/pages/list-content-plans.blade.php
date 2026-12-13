<x-filament-panels::page>
    <div class="space-y-6">
        @include('filament.components.admin-date-filter-bar', [
            'preset' => $datePreset,
            'fromMonth' => $dateFromMonth,
            'fromYear' => $dateFromYear,
            'toMonth' => $dateToMonth,
            'toYear' => $dateToYear,
            'dateFrom' => $dateFrom,
            'dateUntil' => $dateUntil,
            'activeLabel' => $activeDateLabel,
        ])

        {{-- KPI Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Rencana Konten</div>
                <div class="mt-2 text-3xl font-black text-[#061E3A] dark:text-white">{{ $kpi['total'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Seluruh ide &amp; jadwal kampanye</div>
            </div>
            <div class="rounded-2xl border border-indigo-200/80 dark:border-indigo-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Draft &amp; Produksi</div>
                <div class="mt-2 text-3xl font-black text-indigo-700 dark:text-indigo-200">{{ $kpi['draft_or_production'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Sedang disiapkan tim kreatif</div>
            </div>
            <div class="rounded-2xl border border-amber-200/80 dark:border-amber-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-300">Menunggu Review</div>
                <div class="mt-2 text-3xl font-black text-amber-600 dark:text-amber-200">{{ $kpi['review'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Perlu persetujuan sebelum tayang</div>
            </div>
            <div class="rounded-2xl border border-emerald-200/80 dark:border-emerald-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-300">Approved &amp; Tayang</div>
                <div class="mt-2 text-3xl font-black text-emerald-600 dark:text-emerald-200">{{ $kpi['approved_or_published'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Siap publikasi &amp; sudah live</div>
            </div>
        </div>

        {{-- Toolbar: View Switcher + Filters --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center rounded-xl bg-slate-100 dark:bg-[#041428] p-1 gap-1">
                @foreach(['kanban' => '🗂️ Kanban Board', 'calendar' => '📅 Kalender Jadwal', 'table' => '📋 Tabel'] as $modeKey => $modeLabel)
                    <button type="button"
                            wire:click="setViewMode('{{ $modeKey }}')"
                            class="px-3.5 py-2 rounded-lg text-xs font-extrabold transition {{ $viewMode === $modeKey ? 'bg-[#061E3A] text-[#F4D57B] shadow dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-600 dark:text-slate-300 hover:text-[#061E3A] dark:hover:text-white' }}">
                        {{ $modeLabel }}
                    </button>
                @endforeach
            </div>

            @if($viewMode !== 'table')
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="platformFilter"
                            class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                        <option value="all">Semua Platform</option>
                        <option value="instagram">Instagram</option>
                        <option value="tiktok">TikTok</option>
                        <option value="youtube">YouTube</option>
                        <option value="threads">Threads</option>
                        <option value="website">Website / Blog</option>
                    </select>

                    <input type="search"
                           wire:model.live.debounce.300ms="searchQuery"
                           placeholder="Cari judul, brief, atau PIC..."
                           class="w-56 rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
                </div>
            @endif
        </div>

        @php
            $platformBadge = static fn (string $platform): array => match ($platform) {
                'instagram' => ['label' => 'Instagram', 'class' => 'bg-pink-100 text-pink-800 dark:bg-pink-500/20 dark:text-pink-200'],
                'tiktok' => ['label' => 'TikTok', 'class' => 'bg-slate-900 text-white dark:bg-white/20 dark:text-white'],
                'youtube' => ['label' => 'YouTube', 'class' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-200'],
                'threads' => ['label' => 'Threads', 'class' => 'bg-zinc-200 text-zinc-800 dark:bg-zinc-600/40 dark:text-zinc-100'],
                default => ['label' => 'Website / Blog', 'class' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200'],
            };
        @endphp

        {{-- MODE 1: KANBAN BOARD --}}
        @if($viewMode === 'kanban')
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4 items-start">
                @foreach($kanbanColumns as $statusKey => $colMeta)
                    @php
                        $colItems = $filteredPlans->where('status', $statusKey)->values();
                    @endphp
                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-slate-50/90 dark:bg-[#041428]/80 p-3 space-y-3 border-t-4 {{ $colMeta['accent'] }}">
                        <div class="flex items-center justify-between px-1">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#061E3A] dark:text-white">
                                {{ $colMeta['label'] }}
                            </h3>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-black {{ $colMeta['badge'] }}">
                                {{ $colItems->count() }}
                            </span>
                        </div>

                        <div class="space-y-3 min-h-[160px]">
                            @forelse($colItems as $plan)
                                @php $pb = $platformBadge((string) $plan->platform); @endphp
                                <div class="rounded-xl border border-slate-200/90 dark:border-white/10 bg-white dark:bg-[#061E3A] p-3.5 shadow-sm hover:shadow-md transition space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $pb['class'] }}">
                                            {{ $pb['label'] }}
                                        </span>
                                        <span class="text-[10px] font-bold text-slate-400">
                                            📅 {{ $plan->scheduled_date?->format('d M') ?? 'Belum dijadwalkan' }}
                                        </span>
                                    </div>

                                    <a href="{{ \App\Filament\Resources\ContentPlans\ContentPlanResource::getUrl('edit', ['record' => $plan]) }}"
                                       class="block font-extrabold text-sm text-[#061E3A] dark:text-white hover:text-[#D4AF37] transition leading-snug">
                                        {{ $plan->title }}
                                    </a>

                                    @if(filled($plan->brief))
                                        <p class="text-[11px] text-slate-500 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                            {{ $plan->brief }}
                                        </p>
                                    @endif

                                    <div class="pt-2 border-t border-slate-100 dark:border-white/10 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-semibold text-slate-600 dark:text-slate-300 truncate">
                                            👤 {{ $plan->pic?->name ?? 'Tanpa PIC' }}
                                        </span>
                                        <a href="{{ \App\Filament\Resources\ContentPlans\ContentPlanResource::getUrl('edit', ['record' => $plan]) }}"
                                           class="font-extrabold text-[#9A7412] dark:text-[#F4D57B] hover:underline shrink-0">
                                            Edit
                                        </a>
                                    </div>

                                    {{-- Quick Status Move --}}
                                    <div>
                                        <select wire:change="moveStatus({{ $plan->id }}, $event.target.value)"
                                                class="w-full rounded-lg border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-2 py-1 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                            @foreach($kanbanColumns as $optKey => $optMeta)
                                                <option value="{{ $optKey }}" @selected($plan->status === $optKey)>
                                                    Pindah: {{ $optMeta['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-200 dark:border-white/10 p-6 text-center text-[11px] text-slate-400">
                                    Kosong
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

        {{-- MODE 2: INTERACTIVE MONTHLY CALENDAR --}}
        @elseif($viewMode === 'calendar')
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                        📅 Jadwal Tayang — {{ $calendarTitle }}
                    </h3>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="previousMonth"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20">
                            ← Bulan Lalu
                        </button>
                        <button type="button" wire:click="goToToday"
                                class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-[#D4AF37] text-[#041428]">
                            Hari Ini
                        </button>
                        <button type="button" wire:click="nextMonth"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20">
                            Bulan Depan →
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-7 border-b border-slate-100 dark:border-white/10 bg-slate-50 dark:bg-[#041428] text-center text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                        <div class="py-2.5">{{ $dayName }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-slate-100 dark:divide-white/10">
                    @foreach($calendarDays as $cell)
                        <div class="min-h-[112px] p-2 {{ $cell['isCurrentMonth'] ? 'bg-white dark:bg-[#061E3A]' : 'bg-slate-50/70 dark:bg-[#041428]/50 opacity-60' }}">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-xs font-extrabold {{ $cell['isToday'] ? 'bg-[#D4AF37] text-[#041428]' : 'text-slate-600 dark:text-slate-300' }}">
                                    {{ $cell['day'] }}
                                </span>
                                @if($cell['plans']->isNotEmpty())
                                    <span class="text-[10px] font-bold text-slate-400">{{ $cell['plans']->count() }} konten</span>
                                @endif
                            </div>

                            <div class="space-y-1">
                                @foreach($cell['plans'] as $plan)
                                    @php $pb = $platformBadge((string) $plan->platform); @endphp
                                    <a href="{{ \App\Filament\Resources\ContentPlans\ContentPlanResource::getUrl('edit', ['record' => $plan]) }}"
                                       class="block rounded-lg px-2 py-1 text-[10px] font-bold truncate transition hover:brightness-95 {{ $pb['class'] }}"
                                       title="{{ $plan->title }} ({{ strtoupper($plan->status) }})">
                                        {{ $pb['label'] }}: {{ $plan->title }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        {{-- MODE 3: TABLE VIEW --}}
        @else
            <div>
                {{ $this->table }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
