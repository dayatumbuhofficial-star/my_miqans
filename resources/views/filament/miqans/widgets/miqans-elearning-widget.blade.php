<x-filament-widgets::widget>
    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]/50">
                        <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        <span>E-Learning &amp; Short Class Saya</span>
                    </span>
                </div>
                <h3 class="mt-1 text-lg sm:text-xl font-extrabold text-[#061E3A] dark:text-white">
                    Lanjutkan Belajar Mandiri Anda
                </h3>
            </div>

            <a href="{{ url('/miqans/enrollments') }}"
               class="text-xs font-extrabold text-[#C89B2B] dark:text-[#F4D57B] hover:underline">
                Lihat Semua Kelas →
            </a>
        </div>

        @if ($courses->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-white/15 p-8 text-center space-y-2">
                <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Belum ada kelas E-Learning atau Short Class yang aktif.</p>
                <a href="{{ route('storefront.index') }}"
                   class="inline-flex items-center gap-1.5 mt-2 px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    <span>Jelajahi Katalog E-Learning MIQANS →</span>
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($courses as $item)
                    @php
                        $product = $item['product'];
                        $enrollment = $item['enrollment'];
                        $progress = $item['progress'];
                    @endphp
                    <div class="group rounded-2xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428]/70 overflow-hidden shadow-sm hover:shadow-lg transition flex flex-col justify-between">
                        <div>
                            <div class="relative aspect-video bg-[#061E3A] overflow-hidden">
                                @if ($product?->thumbnail)
                                    <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                @else
                                    <div class="w-full h-full flex items-center justify-center" style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%);">
                                        <span class="text-2xl font-extrabold text-[#F4D57B] tracking-widest">MIQANS</span>
                                    </div>
                                @endif

                                <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-[#041428]/90 text-[#F4D57B] border border-[#D4AF37]/50">
                                        {{ $product?->category?->name ?? ($product?->type === 'digital_product' ? 'E-Learning' : 'Short Class') }}
                                    </span>

                                    @if ($item['has_certificate'])
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-500 text-white shadow">
                                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                                            <span>E-Sertifikat Tersedia</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="p-5 space-y-3">
                                <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white line-clamp-2 group-hover:text-[#C89B2B] transition">
                                    {{ $product?->name }}
                                </h4>

                                {{-- Progress Bar --}}
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs font-bold">
                                        <span class="{{ $progress >= 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#061E3A] dark:text-[#F4D57B]' }}">
                                            {{ $progress }}% Selesai
                                        </span>
                                        <span class="text-slate-500 dark:text-slate-300">
                                            {{ $item['completed'] }} dari {{ $item['total'] }} Materi
                                        </span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-white/10 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300"
                                             style="width: {{ $progress }}%; background: {{ $progress >= 100 ? '#10B981' : 'linear-gradient(90deg, #D4AF37 0%, #F4D57B 100%)' }};">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-1">
                            <a href="{{ $item['overview_url'] }}"
                               class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>{{ $progress > 0 ? 'Lanjut Belajar →' : 'Mulai Belajar →' }}</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
