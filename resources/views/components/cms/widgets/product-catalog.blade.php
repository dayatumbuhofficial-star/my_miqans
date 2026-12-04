@php
    $title = $widget->settings['title'] ?? 'Katalog Program & Merchandise';
    $subtitle = $widget->settings['subtitle'] ?? 'Pilih kelas batch terstruktur, short class intensif, atau official merchandise MIQA';
    $filterType = $widget->settings['filter_type'] ?? 'all';
    $limit = (int) ($widget->settings['limit'] ?? 8);

    $query = \App\Models\Product::where('is_active', true)
        ->where('approval_status', 'approved')
        ->with(['creator', 'batches' => fn ($q) => $q->whereIn('status', ['open', 'ongoing']), 'variants'])
        ->withCount('learningSessions');
    if ($filterType !== 'all') {
        $query->where('type', $filterType);
    }
    $products = $query->latest()->take($limit)->get();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="text-center max-w-3xl mx-auto mb-10">
        <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
            {{ $title }}
        </h2>
        @if(filled($subtitle))
            <p class="mt-3 text-base sm:text-lg opacity-80 leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    @if($products->isEmpty())
        <div class="p-8 text-center rounded-2xl border border-dashed border-gray-300 dark:border-gray-700">
            <p class="text-sm opacity-70">Belum ada produk aktif untuk kategori ini.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($products as $product)
                <div class="group flex flex-col rounded-2xl overflow-hidden border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    <div class="relative aspect-video w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
                        @if($product->thumbnail)
                            <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <div class="flex items-center justify-center w-full h-full text-slate-400">
                                <svg class="w-10 h-10 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        @endif
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#061E3A]/90 text-[#F4D57B] backdrop-blur-sm border border-[#D4AF37]/30">
                            {{ str_replace('_', ' ', $product->type) }}
                        </span>
                    </div>

                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="font-bold text-base line-clamp-2 group-hover:text-[#D4AF37] transition">
                                <a href="{{ route('storefront.show', $product->slug) }}">{{ $product->name }}</a>
                            </h3>
                            @if($product->creator_id && $product->creator)
                                @php
                                    $creatorInitials = collect(explode(' ', $product->creator->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                @endphp
                                <div class="mt-2 flex items-center gap-2">
                                    @if($product->creator->avatarUrl())
                                        <img src="{{ $product->creator->avatarUrl() }}" alt="{{ $product->creator->name }}" class="w-5 h-5 rounded-full object-cover border border-[#D4AF37]">
                                    @else
                                        <span class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[9px] font-extrabold bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]">{{ $creatorInitials ?: 'K' }}</span>
                                    @endif
                                    <span class="text-[11px] font-bold text-[#061E3A] dark:text-[#F4D57B] truncate">
                                        Kelas Kreator • Oleh {{ $product->creator->name }}
                                    </span>
                                </div>
                                @if($product->learning_sessions_count > 0)
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">📑 {{ $product->learning_sessions_count }} Modul Pembelajaran</p>
                                @endif
                            @endif
                            <div class="mt-2 text-lg font-extrabold text-[#D4AF37]">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </div>
                        </div>

                        <div class="mt-5 pt-3 border-t border-slate-100 dark:border-white/10">
                            <a href="{{ route('storefront.show', $product->slug) }}"
                               class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl font-bold text-xs bg-slate-900 text-white dark:bg-white/10 dark:hover:bg-white/20 hover:bg-[#D4AF37] hover:text-[#061E3A] transition">
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
