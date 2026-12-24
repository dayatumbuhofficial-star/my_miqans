@php
    $openBatches = collect();
    if (
        \Illuminate\Support\Facades\Schema::hasTable('batches')
        && \Illuminate\Support\Facades\Schema::hasColumn('batches', 'is_open_registration')
    ) {
        $openBatches = \App\Models\Batch::with(['product'])
            ->withCount(['enrollments' => fn ($q) => $q->where('status', 'active'), 'learningSessions'])
            ->where('is_open_registration', true)
            ->whereIn('status', ['open', 'ongoing'])
            ->whereHas('product', fn ($q) => $q->where('type', 'batch_class')->where('is_active', true)->where('approval_status', 'approved'))
            ->orderBy('start_date')
            ->orderByDesc('id')
            ->get();
    }
@endphp

@if ($openBatches->isNotEmpty())
    <section id="intensive-class-showcase" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-6">
        <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-xl overflow-hidden"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.55);">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-7">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-[#D4AF37] text-[#041428] shadow">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" />
                        </svg>
                        <span>Program Unggulan • Pendaftaran Dibuka</span>
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Intensive Class <span class="text-[#F4D57B]">My MIQANS</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                        Pembinaan intensif terstruktur bersama mentor &amp; protokoler resmi MIQA dengan jadwal rutin, absensi QR, grup komunitas khusus batch, dan transparansi Biaya Pendidikan.
                    </p>
                </div>

                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 shrink-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ $openBatches->count() }} Batch Tersedia
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 {{ $openBatches->count() >= 3 ? 'lg:grid-cols-3' : '' }} gap-6">
                @foreach ($openBatches as $batch)
                    @php
                        $product = $batch->product;
                        $regFee = $batch->effectiveRegistrationFee();
                        $tuitionFee = $batch->effectiveMonthlyTuitionFee();
                        $duration = $batch->effectiveDurationMonths();
                    @endphp
                    <div class="rounded-2xl bg-white text-[#061E3A] overflow-hidden shadow-lg border border-white/20 flex flex-col justify-between group hover:-translate-y-1 transition-all duration-200">
                        <div>
                            <div class="relative h-48 bg-[#041428] flex items-center justify-center overflow-hidden">
                                @if ($product && $product->thumbnail)
                                    <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $batch->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                @else
                                    <img src="{{ asset('images/logo-miqa.png') }}" alt="{{ $batch->name }}" class="h-20 w-auto opacity-90 group-hover:scale-105 transition-transform duration-300">
                                @endif

                                <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                    <span class="px-3 py-1 rounded-full text-[11px] font-extrabold bg-[#D4AF37] text-[#041428] shadow">
                                        Intensive Class
                                    </span>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-600 text-white shadow">
                                        Pendaftaran Dibuka
                                    </span>
                                </div>

                                <div class="absolute bottom-3 left-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-[#041428]/85 text-[#F4D57B] border border-[#D4AF37]/40 backdrop-blur-sm">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Durasi {{ $duration }} Bulan</span>
                                    </span>
                                </div>
                            </div>

                            <div class="p-5 space-y-3">
                                <div>
                                    <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-400">
                                        {{ $batch->code }}
                                        @if ($batch->start_date)
                                            • Mulai {{ $batch->start_date->format('d M Y') }}
                                        @endif
                                    </span>
                                    <h3 class="text-lg font-extrabold text-[#061E3A] mt-0.5 leading-snug">
                                        <a href="{{ route('storefront.show', $product->slug) }}" class="hover:text-[#C89B2B] transition">
                                            {{ $batch->name }}
                                        </a>
                                    </h3>
                                </div>

                                @if (filled($product->description))
                                    <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                        {{ strip_tags((string) $product->description) }}
                                    </p>
                                @endif

                                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-2">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-500 font-semibold">Durasi Program</span>
                                        <span class="font-extrabold text-[#061E3A]">{{ $duration }} Bulan</span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-500 font-semibold">Biaya Pendaftaran Awal</span>
                                        <span class="font-extrabold text-[#061E3A]">Rp {{ number_format($regFee, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs pt-1.5 border-t border-slate-200">
                                        <span class="text-slate-600 font-bold">Biaya Pendidikan Bulanan</span>
                                        <span class="font-extrabold text-emerald-700">
                                            {{ $tuitionFee > 0 ? 'Rp ' . number_format($tuitionFee, 0, ',', '.') . ' / bln' : 'Sudah Termasuk' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 pb-5">
                            <a href="{{ route('storefront.show', $product->slug) }}"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow transition hover:brightness-110"
                               style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); color: #F4D57B;">
                                Daftar Intensive Class →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
