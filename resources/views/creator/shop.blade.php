@php
    $brandName = app(\App\Services\SiteSettingService::class)->get('brand_name', 'My MIQANS');
    $accent = $page->shop_accent_color ?: '#D4AF37';
    $shopName = $page->shop_name ?: ('Toko ' . $page->display_name);
    $shopDesc = $page->shop_description ?: $page->about_me;
    $shopBanner = $page->shopBannerUrl();
    $socials = is_array($page->social_links) ? array_filter($page->social_links, fn ($v) => filled($v)) : [];

    $catalogItems = $products->map(function ($p) use ($salesByProduct, $featuredIds): array {
        $catName = strtolower((string) ($p->category?->name ?? ''));
        $isEbook = str_contains($catName, 'e-book') || str_contains($catName, 'ebook') || (filled($p->digital_file_path) && (int) ($p->learning_sessions_count ?? 0) === 0);
        $firstVar = $p->activeVariants->sortBy(fn (\App\Models\ProductVariant $v): float => $v->effectivePrice($p))->first();
        $price = $firstVar ? $firstVar->effectivePrice($p) : (float) $p->price;
        $compare = $firstVar && $firstVar->compare_at_price && (float) $firstVar->compare_at_price > $price
            ? (float) $firstVar->compare_at_price
            : ($p->compare_at_price && (float) $p->compare_at_price > $price ? (float) $p->compare_at_price : null);
        $discountPct = ($compare && $compare > $price) ? (int) round((($compare - $price) / $compare) * 100) : 0;

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'url' => route('storefront.show', $p->slug),
            'thumbnail' => $p->thumbnail ? asset('storage/' . $p->thumbnail) : null,
            'type_tag' => $isEbook ? 'ebook' : 'elearning',
            'type_label' => $isEbook ? 'E-Book' : 'E-Learning',
            'category' => $p->category?->name ?? ($isEbook ? 'E-Book' : 'E-Learning'),
            'price' => $price,
            'compare_at_price' => $compare,
            'discount_percent' => $discountPct,
            'modules_count' => (int) ($p->learning_sessions_count ?? 0),
            'sold' => (int) ($salesByProduct[$p->id] ?? 0),
            'featured' => in_array($p->id, $featuredIds, true),
            'created_ts' => $p->created_at?->timestamp ?? 0,
        ];
    })->values()->all();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $shopName }} — {{ $brandName }}</title>
    <meta name="description" content="{{ $shopDesc ?: 'Toko Resmi Kreator di ' . $brandName }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @foreach($creatorPixels as $pixel)
        @if($pixel->platform === 'meta_pixel' && filled($pixel->pixel_id))
            <script>
                !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
                n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
                t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
                document,'script','https://connect.facebook.net/en_US/fbevents.js');
                fbq('init', '{{ e($pixel->pixel_id) }}');
                fbq('track', 'PageView');
            </script>
        @elseif($pixel->platform === 'tiktok_pixel' && filled($pixel->pixel_id))
            <script>
                !function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];
                ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];
                ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};
                for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
                ttq.load('{{ e($pixel->pixel_id) }}');ttq.page();}(window,document,'ttq');
            </script>
        @elseif($pixel->platform === 'google_tag_manager' && filled($pixel->pixel_id))
            <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ e($pixel->pixel_id) }}');</script>
        @endif
        @if(filled($pixel->header_script))
            {!! $pixel->header_script !!}
        @endif
    @endforeach
</head>
<body class="min-h-screen bg-[#F6F8FB] text-[#061E3A] antialiased">
    {{-- Top Navigation Strip --}}
    <header class="bg-[#061E3A] text-white border-b-2 border-[#D4AF37]/40 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-extrabold text-[#F4D57B] hover:underline">
                <span>← Kembali ke Katalog {{ $brandName }}</span>
            </a>
            <a href="{{ url('/@' . $page->slug) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                <span>📱 Lihat Link Bio</span>
            </a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-8"
          x-data="{
            items: @js($catalogItems),
            search: '',
            filter: 'all',
            sortBy: 'latest',
            get filteredItems() {
                const q = this.search.trim().toLowerCase();
                let list = this.items.filter(item => {
                    if (this.filter !== 'all' && item.type_tag !== this.filter) return false;
                    if (q && !item.name.toLowerCase().includes(q) && !item.category.toLowerCase().includes(q)) return false;
                    return true;
                });
                if (this.sortBy === 'bestseller') {
                    list.sort((a, b) => b.sold - a.sold || b.created_ts - a.created_ts);
                } else if (this.sortBy === 'cheapest') {
                    list.sort((a, b) => a.price - b.price);
                } else {
                    list.sort((a, b) => (b.featured ? 1 : 0) - (a.featured ? 1 : 0) || b.created_ts - a.created_ts);
                }
                return list;
            },
            formatRp(v) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v));
            }
          }">

        {{-- Wide Marketplace Storefront Header & Banner --}}
        <section class="rounded-3xl bg-white border border-slate-200/90 shadow-lg overflow-hidden">
            <div class="relative z-0 h-44 sm:h-60 w-full overflow-hidden"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, {{ e($accent) }} 160%);">
                @if($shopBanner)
                    <img src="{{ $shopBanner }}" alt="{{ $shopName }}" class="w-full h-full object-cover">
                @endif
            </div>

            <div class="relative z-20 px-6 sm:px-8 pb-6 -mt-12 flex flex-col md:flex-row md:items-end justify-between gap-5">
                <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                    @if($page->avatarUrl())
                        <img src="{{ $page->avatarUrl() }}" alt="{{ $shopName }}"
                             class="relative z-20 w-24 h-24 sm:w-28 sm:h-28 rounded-2xl object-cover ring-4 ring-white shadow-xl bg-[#041428] shrink-0">
                    @else
                        <div class="relative z-20 w-24 h-24 sm:w-28 sm:h-28 rounded-2xl flex items-center justify-center text-3xl font-black bg-[#061E3A] text-[#F4D57B] ring-4 ring-white shadow-xl shrink-0">
                            {{ $page->user?->initials() ?? 'K' }}
                        </div>
                    @endif

                    <div class="space-y-1.5 pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl sm:text-2xl md:text-3xl font-black text-[#061E3A]">{{ $shopName }}</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">
                                ✓ Kreator Terverifikasi
                            </span>
                        </div>
                        @if(filled($page->tagline))
                            <p class="text-xs sm:text-sm font-bold text-slate-600">{{ $page->tagline }}</p>
                        @endif
                        @if(filled($shopDesc))
                            <p class="text-xs sm:text-sm text-slate-500 max-w-2xl leading-relaxed">{{ $shopDesc }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="flex items-center gap-3 rounded-2xl bg-slate-50 border border-slate-200 px-4 py-2.5">
                        <div class="text-center">
                            <div class="text-base font-black text-[#061E3A]">{{ count($catalogItems) }}</div>
                            <div class="text-[10px] font-bold uppercase text-slate-400">Produk</div>
                        </div>
                        <div class="h-7 w-px bg-slate-200"></div>
                        <div class="text-center">
                            <div class="text-base font-black text-[#061E3A]">{{ number_format($totalStudents) }}</div>
                            <div class="text-[10px] font-bold uppercase text-slate-400">Siswa</div>
                        </div>
                    </div>

                    @if($socials !== [])
                        <div class="flex items-center gap-1.5">
                            @foreach($socials as $sk => $sUrl)
                                <a href="{{ $sUrl }}" target="_blank" rel="noopener noreferrer" title="{{ ucfirst($sk) }}"
                                   class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-slate-100 hover:bg-[#061E3A] hover:text-[#F4D57B] text-[#061E3A] transition">
                                    <x-creator-social-icon :platform="$sk" class="w-4 h-4" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Store Filter, Search & Sort Bar --}}
        <section class="rounded-2xl bg-white border border-slate-200/90 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach(['all' => 'Semua Produk', 'elearning' => 'E-Learning', 'ebook' => 'E-Book'] as $fk => $fl)
                    <button type="button"
                            @click="filter = '{{ $fk }}'"
                            :class="filter === '{{ $fk }}' ? 'bg-[#061E3A] text-[#F4D57B] shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-4 py-2 rounded-xl text-xs font-extrabold transition">
                        {{ $fl }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2 flex-1 sm:flex-initial">
                <input type="search" x-model="search" placeholder="Cari produk di toko ini..."
                       class="flex-1 sm:w-56 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs text-slate-800 focus:border-[#D4AF37]">
                <select x-model="sortBy"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700">
                    <option value="latest">Urutkan: Terbaru</option>
                    <option value="bestseller">Urutkan: Terlaris</option>
                    <option value="cheapest">Urutkan: Termurah</option>
                </select>
            </div>
        </section>

        {{-- Marketplace Product Grid (4 Cols Desktop / 2 Cols Mobile) --}}
        <section>
            <div x-show="filteredItems.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">
                Belum ada produk yang cocok dengan pencarian Anda.
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <template x-for="item in filteredItems" :key="item.id">
                    <article class="group flex flex-col rounded-2xl overflow-hidden bg-white border border-slate-200/90 shadow-sm hover:shadow-xl hover:-translate-y-1 transition duration-200">
                        <a :href="item.url" class="relative aspect-video w-full overflow-hidden bg-slate-900/10 block">
                            <template x-if="item.thumbnail">
                                <img :src="item.thumbnail" :alt="item.name" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            </template>
                            <template x-if="!item.thumbnail">
                                <div class="w-full h-full flex items-center justify-center text-3xl bg-gradient-to-br from-[#041428] to-[#0a2f5c] text-[#F4D57B]">
                                    <span x-text="item.type_tag === 'ebook' ? '📘' : '🎓'"></span>
                                </div>
                            </template>
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#061E3A]/90 text-[#F4D57B]" x-text="item.type_label"></span>
                            <template x-if="item.discount_percent > 0">
                                <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white" x-text="'HEMAT ' + item.discount_percent + '%'"></span>
                            </template>
                        </a>

                        <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                            <div>
                                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-400">
                                    <span x-text="item.category"></span>
                                    <template x-if="item.featured">
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-extrabold">★ Unggulan</span>
                                    </template>
                                </div>
                                <h2 class="mt-1 font-extrabold text-xs sm:text-sm text-[#061E3A] line-clamp-2 group-hover:text-[#9A7412] transition">
                                    <a :href="item.url" x-text="item.name"></a>
                                </h2>
                                <div class="mt-2 flex flex-wrap items-baseline gap-1.5">
                                    <span class="text-sm sm:text-base font-black text-[#C89B2B]" x-text="formatRp(item.price)"></span>
                                    <template x-if="item.compare_at_price">
                                        <span class="text-[11px] line-through text-slate-400" x-text="formatRp(item.compare_at_price)"></span>
                                    </template>
                                </div>
                            </div>

                            <a :href="item.url"
                               class="w-full inline-flex items-center justify-center px-3 py-2 rounded-xl text-xs font-extrabold transition hover:brightness-110"
                               style="background-color: {{ e($accent) }}; color: #041428;">
                                Lihat &amp; Beli →
                            </a>
                        </div>
                    </article>
                </template>
            </div>
        </section>
    </main>

    @foreach($creatorPixels as $pixel)
        @if(filled($pixel->footer_script))
            {!! $pixel->footer_script !!}
        @endif
    @endforeach
</body>
</html>
