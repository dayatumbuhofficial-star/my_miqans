<x-filament-panels::page>
    <div class="space-y-6"
         x-data="{
            activeCategory: 'all',
            searchQuery: '',
            matches(filterKey, searchText) {
                const catMatch = this.activeCategory === 'all' || this.activeCategory === filterKey;
                const q = this.searchQuery.trim().toLowerCase();
                const textMatch = q === '' || searchText.includes(q);
                return catMatch && textMatch;
            }
         }">

        <!-- Filter Tabs & Search Bar -->
        <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-[#D4AF37]/25 p-4 sm:p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $tabs = [
                        'all' => 'Semua (' . $counts['all'] . ')',
                        'intensive' => 'Intensive / Full Stack (' . $counts['intensive'] . ')',
                        'elearning' => 'E-Learning (' . $counts['elearning'] . ')',
                        'ebook' => 'E-Book (' . $counts['ebook'] . ')',
                        'short_class' => 'Short Class (' . $counts['short_class'] . ')',
                    ];
                @endphp

                @foreach ($tabs as $key => $label)
                    <button type="button"
                            @click="activeCategory = '{{ $key }}'"
                            :class="activeCategory === '{{ $key }}'
                                ? 'bg-[#061E3A] text-[#F4D57B] border-[#D4AF37] shadow-sm'
                                : 'bg-slate-50 dark:bg-white/5 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/10 hover:border-[#D4AF37]/60'"
                            class="px-3.5 py-2 rounded-xl border text-xs font-extrabold transition">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-2.5 w-full lg:w-72">
                <input type="search"
                       x-model="searchQuery"
                       placeholder="Cari judul kelas, batch, atau e-book..."
                       class="w-full rounded-xl border border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 px-3.5 py-2 text-xs font-medium text-[#061E3A] dark:text-white placeholder:text-slate-400 focus:border-[#D4AF37] focus:outline-none">
            </div>
        </div>

        <!-- Visual Card Grid -->
        @if ($cards->isEmpty())
            <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-dashed border-slate-300 dark:border-white/20 p-12 text-center space-y-3">
                <p class="text-base font-extrabold text-[#061E3A] dark:text-white">Belum Ada Kelas atau E-Book Aktif</p>
                <p class="text-xs text-slate-500 dark:text-slate-300 max-w-md mx-auto">
                    Jelajahi katalog program Intensive, E-Learning, Short Class, dan E-Book MIQA untuk mulai belajar.
                </p>
                <div class="pt-2">
                    <a href="{{ url('/') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-105"
                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        <span>🌐 Jelajahi Beranda / Katalog →</span>
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($cards as $card)
                    <div x-show="matches('{{ $card['filter_key'] }}', @js($card['search_text']))"
                         x-transition
                         class="group rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-[#D4AF37]/25 shadow-sm hover:shadow-lg hover:border-[#D4AF37] overflow-hidden flex flex-col transition">

                        <!-- Cover Image -->
                        <div class="relative h-48 flex items-center justify-center p-4 overflow-hidden"
                             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #08264A 100%);">
                            @if ($card['thumbnail_url'])
                                <img src="{{ $card['thumbnail_url'] }}"
                                     alt="{{ $card['title'] }}"
                                     class="h-full w-full object-contain rounded-lg group-hover:scale-105 transition-transform duration-300">
                            @else
                                <img src="{{ asset('images/logo-miqa.png') }}"
                                     alt="{{ $card['title'] }}"
                                     class="h-24 w-auto drop-shadow-lg">
                            @endif

                            <span class="absolute top-3 left-3 px-3 py-1 rounded-full text-[11px] font-extrabold shadow {{ $card['badge_class'] }}">
                                {{ $card['type_label'] }}
                            </span>

                            @if ($card['has_certificate'])
                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-500 text-white shadow">
                                    🏆 Bersertifikat
                                </span>
                            @endif
                        </div>

                        <!-- Card Content -->
                        <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                            <div class="space-y-2">
                                <p class="text-[11px] font-bold text-[#C89B2B] dark:text-[#F4D57B]">
                                    {{ $card['subtitle'] }}
                                </p>
                                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white leading-snug line-clamp-2">
                                    {{ $card['title'] }}
                                </h3>

                                <!-- Type-Specific Status Indicator -->
                                @if ($card['is_ebook'])
                                    <div class="pt-2">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/40">
                                            📖 E-Book • Siap Dibaca &amp; Diunduh
                                        </span>
                                    </div>
                                @elseif ($card['is_intensive'])
                                    <div class="pt-2 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-3 flex items-center justify-between text-xs">
                                        <span class="text-slate-500 dark:text-slate-300 font-semibold">Kehadiran Kelas</span>
                                        <span class="font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                            {{ number_format((float) ($card['attendance']['percentage'] ?? 0), 0) }}%
                                            <span class="font-normal text-slate-500">({{ $card['attendance']['hadir'] ?? 0 }} Hadir)</span>
                                        </span>
                                    </div>
                                @elseif ($card['is_elearning'] && $card['total_materials'] > 0)
                                    <div class="pt-2 space-y-1.5">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-semibold text-slate-500 dark:text-slate-300">Progres Belajar</span>
                                            <span class="font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                                {{ $card['progress_percent'] }}% ({{ $card['completed_materials'] }}/{{ $card['total_materials'] }} Materi)
                                            </span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-white/10 overflow-hidden">
                                            <div class="h-full rounded-full transition-all"
                                                 style="width: {{ $card['progress_percent'] }}%; background: linear-gradient(90deg, #D4AF37 0%, #F4D57B 100%);"></div>
                                        </div>
                                    </div>
                                @else
                                    <div class="pt-2">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-300 border border-sky-200 dark:border-sky-700/40">
                                            ✓ Status: {{ strtoupper($card['status']) }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-2 border-t border-slate-100 dark:border-white/10">
                                <a href="{{ $card['cta_url'] }}"
                                   class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-105"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    {{ $card['cta_label'] }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
