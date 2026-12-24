@php
    $settings = $widget->settings ?? [];
    $title = $settings['title'] ?? 'Katalog Program & Merchandise';
    $subtitle = $settings['subtitle'] ?? 'Pilih kelas batch terstruktur, short class intensif, e-learning, e-book, atau official merchandise MIQA';
    $limit = max(1, (int) ($settings['limit'] ?? 8));
    $columns = (string) ($settings['columns'] ?? '4');
    $showCategoryTabs = (bool) ($settings['show_category_tabs'] ?? false);

    // Backward-compatible source resolution
    $sourceMode = $settings['source_mode'] ?? null;
    $legacyFilterType = $settings['filter_type'] ?? 'all';
    if (blank($sourceMode)) {
        $sourceMode = ($legacyFilterType !== 'all') ? 'parent_types' : 'all';
    }

    $query = \App\Models\Product::where('is_active', true)
        ->where('approval_status', 'approved')
        ->where(function ($q): void {
            $q->where('type', '!=', 'batch_class')
                ->orWhereHas('batches', fn ($bq) => $bq->whereIn('status', ['open', 'ongoing'])->where('is_open_registration', true));
        })
        ->with(['creator', 'category', 'batches' => fn ($q) => $q->whereIn('status', ['open', 'ongoing'])->where('is_open_registration', true), 'variants'])
        ->withCount('learningSessions');

    if ($sourceMode === 'parent_types') {
        $parentTypes = $settings['parent_types'] ?? [];
        if (empty($parentTypes) && $legacyFilterType !== 'all') {
            $parentTypes = [$legacyFilterType];
        }
        $parentTypes = array_values(array_filter((array) $parentTypes));
        if ($parentTypes !== []) {
            $query->whereIn('type', $parentTypes);
        }
    } elseif ($sourceMode === 'category') {
        $categoryIds = array_values(array_filter(array_map('intval', (array) ($settings['category_ids'] ?? []))));
        if ($categoryIds !== []) {
            $query->whereIn('product_category_id', $categoryIds);
        }
    } elseif ($sourceMode === 'specific') {
        $productIds = array_values(array_filter(array_map('intval', (array) ($settings['product_ids'] ?? []))));
        if ($productIds !== []) {
            $query->whereIn('id', $productIds);
        }
    }

    $products = $query->latest()->take($limit)->get();

    $gridClass = match ($columns) {
        '2' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-2',
        '3' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
    };

    // Build category tabs from loaded products when toggle is enabled
    $tabLabels = [
        'batch_class' => 'Intensive / Batch',
        'short_class' => 'Short Class',
        'digital_product' => 'Produk Digital',
        'merchandise' => 'Merchandise',
    ];
    $availableTabs = [];
    if ($showCategoryTabs && $products->isNotEmpty()) {
        foreach ($products as $p) {
            $key = $p->category ? 'cat_' . $p->category->id : 'type_' . $p->type;
            $label = $p->category?->name ?? ($tabLabels[$p->type] ?? str_replace('_', ' ', $p->type));
            $availableTabs[$key] = $label;
        }
    }
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{ activeTab: 'all' }">
    <div class="text-center max-w-3xl mx-auto mb-8">
        <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
            {{ $title }}
        </h2>
        @if(filled($subtitle))
            <p class="mt-3 text-base sm:text-lg opacity-80 leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    @if($showCategoryTabs && count($availableTabs) > 1)
        <div class="flex flex-wrap items-center justify-center gap-2 mb-8">
            <button type="button"
                    @click="activeTab = 'all'"
                    :class="activeTab === 'all' ? 'bg-[#061E3A] text-[#F4D57B] border-[#D4AF37]' : 'bg-white/80 dark:bg-white/10 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-white/15 hover:border-[#D4AF37]'"
                    class="px-4 py-2 rounded-full text-xs font-bold border transition">
                Semua ({{ $products->count() }})
            </button>
            @foreach($availableTabs as $tabKey => $tabLabel)
                <button type="button"
                        @click="activeTab = '{{ $tabKey }}'"
                        :class="activeTab === '{{ $tabKey }}' ? 'bg-[#061E3A] text-[#F4D57B] border-[#D4AF37]' : 'bg-white/80 dark:bg-white/10 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-white/15 hover:border-[#D4AF37]'"
                        class="px-4 py-2 rounded-full text-xs font-bold border transition">
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>
    @endif

    @if($products->isEmpty())
        <div class="p-8 text-center rounded-2xl border border-dashed border-gray-300 dark:border-gray-700">
            <p class="text-sm opacity-70">Belum ada produk aktif untuk kategori ini.</p>
        </div>
    @else
        <div class="grid {{ $gridClass }} gap-6">
            @foreach($products as $product)
                @php
                    $cardTabKey = $product->category ? 'cat_' . $product->category->id : 'type_' . $product->type;
                    $activeVariants = $product->variants->where('is_active', true);
                    $hasVariants = $activeVariants->isNotEmpty();
                    $displayPrice = $hasVariants
                        ? (float) $activeVariants->map(fn (\App\Models\ProductVariant $v): float => $v->effectivePrice($product))->min()
                        : (float) $product->price;
                @endphp
                <div x-show="activeTab === 'all' || activeTab === '{{ $cardTabKey }}'"
                     x-transition.opacity.duration.200ms
                     class="group flex flex-col rounded-2xl overflow-hidden border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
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
                            {{ $product->category?->name ?? ($tabLabels[$product->type] ?? str_replace('_', ' ', $product->type)) }}
                        </span>
                    </div>

                    <div class="p-5 flex-1 flex flex-col justify-between text-slate-900 dark:text-white">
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
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-300">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-[#C89B2B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                        <span>{{ $product->learning_sessions_count }} Modul Pembelajaran</span>
                                    </p>
                                @endif
                            @endif
                            <div class="mt-2 text-lg font-extrabold text-[#D4AF37]">
                                @if($hasVariants)
                                    <span class="text-[11px] font-semibold opacity-75 mr-1">Mulai</span>
                                @endif
                                Rp {{ number_format($displayPrice, 0, ',', '.') }}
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
