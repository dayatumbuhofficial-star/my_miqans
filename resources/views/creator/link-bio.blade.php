@php
    $theme = $page->theme ?: 'navy_gold';
    $palette = match ($theme) {
        'clean_light' => [
            'page_bg' => 'bg-slate-100 text-slate-900',
            'shell' => 'bg-white border-slate-200 text-slate-900',
            'card' => 'bg-slate-50/90 hover:bg-white border-slate-200 text-slate-900',
            'cta' => 'bg-[#061E3A] text-white hover:bg-[#0b2f59]',
            'muted' => 'text-slate-500',
        ],
        'emerald_islamic' => [
            'page_bg' => 'bg-emerald-950 text-white',
            'shell' => 'bg-emerald-950/90 border-emerald-500/30 text-white',
            'card' => 'bg-emerald-900/70 hover:bg-emerald-900 border-emerald-500/30 text-white',
            'cta' => 'bg-emerald-400 text-emerald-950 hover:bg-emerald-300',
            'muted' => 'text-emerald-200/80',
        ],
        'dark_minimal' => [
            'page_bg' => 'bg-zinc-950 text-zinc-100',
            'shell' => 'bg-zinc-900/95 border-zinc-800 text-zinc-100',
            'card' => 'bg-zinc-800/80 hover:bg-zinc-800 border-zinc-700 text-zinc-100',
            'cta' => 'bg-white text-zinc-950 hover:bg-zinc-200',
            'muted' => 'text-zinc-400',
        ],
        'warm_sand' => [
            'page_bg' => 'bg-[#F3EADF] text-[#2C241B]',
            'shell' => 'bg-[#FDFBF7] border-[#E4D7C5] text-[#2C241B]',
            'card' => 'bg-white hover:bg-[#FAF5EE] border-[#E4D7C5] text-[#2C241B]',
            'cta' => 'bg-[#8B5E34] text-white hover:bg-[#734C28]',
            'muted' => 'text-[#7A6A58]',
        ],
        default => [
            'page_bg' => 'bg-[#041428] text-white',
            'shell' => 'bg-[#061E3A] border-[#D4AF37]/35 text-white',
            'card' => 'bg-white/10 hover:bg-white/15 border-[#D4AF37]/30 text-white',
            'cta' => 'bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428]',
            'muted' => 'text-slate-300',
        ],
    };

    $custom = $page->resolvedCustomStyles();
    $useCustom = (bool) ($custom['use_custom'] ?? false);
    $bgImageUrl = filled($custom['bg_image_path'] ?? null)
        ? (str_starts_with($custom['bg_image_path'], 'http') ? $custom['bg_image_path'] : asset('storage/' . ltrim($custom['bg_image_path'], '/')))
        : null;

    $bodyInlineStyle = '';
    $shellInlineStyle = '';
    $cardInlineStyle = '';
    $btnRadius = in_array($custom['button_radius'] ?? '', ['rounded-none', 'rounded-xl', 'rounded-full'], true)
        ? $custom['button_radius']
        : 'rounded-xl';
    $btnInlineStyle = '';

    if ($useCustom) {
        if (($custom['bg_type'] ?? 'solid') === 'gradient') {
            $bodyInlineStyle = 'background: linear-gradient(180deg, ' . e($custom['bg_gradient_from']) . ' 0%, ' . e($custom['bg_gradient_to']) . ' 100%); color: ' . e($custom['text_color']) . ';';
        } elseif (($custom['bg_type'] ?? 'solid') === 'image' && $bgImageUrl) {
            $bodyInlineStyle = 'background-image: url(' . e($bgImageUrl) . '); background-size: cover; background-position: center; background-attachment: fixed; color: ' . e($custom['text_color']) . ';';
        } else {
            $bodyInlineStyle = 'background-color: ' . e($custom['bg_color']) . '; color: ' . e($custom['text_color']) . ';';
        }
        $shellInlineStyle = 'background-color: rgba(4, 20, 40, 0.35); backdrop-filter: blur(12px); border-color: rgba(255,255,255,0.18); color: ' . e($custom['text_color']) . ';';
        $cardInlineStyle = 'background-color: ' . e($custom['card_bg_color']) . '; color: ' . e($custom['text_color']) . '; border-color: rgba(255,255,255,0.16);';
    }

    if ($useCustom || filled($custom['button_bg_color'] ?? null)) {
        $btnBg = e($custom['button_bg_color'] ?? '#D4AF37');
        $btnTxt = e($custom['button_text_color'] ?? '#041428');
        $btnInlineStyle = ($custom['button_style'] ?? 'solid') === 'outline'
            ? "background: transparent; border: 2px solid {$btnBg}; color: {$btnBg};"
            : "background-color: {$btnBg}; color: {$btnTxt};";
    }

    $brandName = app(\App\Services\SiteSettingService::class)->get('brand_name', 'My MIQANS');
    $socials = is_array($page->social_links) ? array_filter($page->social_links, fn ($v) => filled($v)) : [];
    $bannerSlides = $page->bannerSlideUrls();
    $useLegacyHeaderSlider = ($page->banner_mode === 'slider' && count($bannerSlides) >= 2);
    $singleBannerUrl = $page->banner_mode === 'slider' ? ($bannerSlides[0] ?? $page->bannerUrl()) : $page->bannerUrl();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->display_name }} — {{ $brandName }}</title>
    <meta name="description" content="{{ $page->tagline ?: $page->about_me ?: 'Halaman Resmi Kreator ' . $brandName }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Inject Creator Tracking Pixels --}}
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
<body class="min-h-screen {{ $useCustom ? '' : $palette['page_bg'] }} antialiased py-6 sm:py-10 px-4" style="{{ $bodyInlineStyle }}">
    <div class="max-w-lg mx-auto mb-3 flex items-center justify-between gap-2">
        <a href="{{ url('/') }}"
           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-[11px] font-extrabold border transition hover:opacity-90 {{ $useCustom ? '' : $palette['card'] }}"
           style="{{ $cardInlineStyle }}">
            ← Katalog {{ $brandName }}
        </a>
        <a href="{{ url('/toko/' . $page->slug) }}"
           class="inline-flex items-center gap-1 px-3 py-1.5 {{ $btnRadius }} text-[11px] font-extrabold shadow transition hover:brightness-110"
           style="{{ $btnInlineStyle }}">
            🛍️ Buka Toko Lengkap
        </a>
    </div>

    <main class="max-w-lg mx-auto rounded-[2rem] border shadow-2xl overflow-hidden {{ $useCustom ? '' : $palette['shell'] }}" style="{{ $shellInlineStyle }}">
        {{-- Static Header Banner (keeps legacy header carousel compatible if already saved) --}}
        @if($useLegacyHeaderSlider)
            <div class="relative z-0 h-40 sm:h-48 w-full overflow-hidden bg-[#041428]"
                 data-banner-carousel="true"
                 x-data="{ idx: 0, total: {{ count($bannerSlides) }}, init() { setInterval(() => { this.idx = (this.idx + 1) % this.total }, 4500); } }">
                @foreach($bannerSlides as $sIdx => $slideUrl)
                    <img src="{{ $slideUrl }}" alt="{{ $page->display_name }} Slide {{ $sIdx + 1 }}"
                         x-show="idx === {{ $sIdx }}"
                         x-transition.opacity.duration.500ms
                         class="absolute inset-0 w-full h-full object-cover">
                @endforeach
                <button type="button" @click="idx = (idx - 1 + total) % total" class="absolute left-3 top-1/2 -translate-y-1/2 z-10 w-8 h-8 rounded-full bg-black/45 text-white font-bold">‹</button>
                <button type="button" @click="idx = (idx + 1) % total" class="absolute right-3 top-1/2 -translate-y-1/2 z-10 w-8 h-8 rounded-full bg-black/45 text-white font-bold">›</button>
            </div>
        @else
            <div class="relative z-0 h-36 sm:h-44 w-full overflow-hidden"
                 style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 55%, #D4AF37 160%);">
                @if($singleBannerUrl)
                    <img src="{{ $singleBannerUrl }}" alt="{{ $page->display_name }}" class="w-full h-full object-cover">
                @endif
            </div>
        @endif

        {{-- Profile Identity (relative z-20 OUTSIDE banner overflow-hidden) --}}
        <div class="relative z-20 px-5 sm:px-6 pb-8 -mt-14 text-center space-y-3">
            @if($page->avatarUrl())
                <img src="{{ $page->avatarUrl() }}" alt="{{ $page->display_name }}"
                     class="relative z-20 w-24 h-24 rounded-full object-cover mx-auto ring-4 ring-[#D4AF37] bg-[#041428] shadow-xl">
            @else
                <div class="relative z-20 w-24 h-24 rounded-full mx-auto flex items-center justify-center text-2xl font-black bg-[#041428] text-[#F4D57B] ring-4 ring-[#D4AF37] shadow-xl">
                    {{ $page->user?->initials() ?? mb_strtoupper(mb_substr($page->display_name, 0, 1)) }}
                </div>
            @endif

            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight inline-flex items-center gap-1.5">
                    <span>{{ $page->display_name }}</span>
                    <span title="Kreator Terverifikasi MIQA"
                          class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#D4AF37] text-[#041428] text-[11px] font-black">✓</span>
                </h1>
                @if(filled($page->tagline))
                    <p class="mt-1 text-xs sm:text-sm font-semibold opacity-80">{{ $page->tagline }}</p>
                @endif
            </div>

            @if(filled($page->about_me))
                <p class="text-xs sm:text-sm leading-relaxed max-w-md mx-auto opacity-80">{{ $page->about_me }}</p>
            @endif

            {{-- Official Brand SVG Social Icons --}}
            @if($socials !== [])
                <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
                    @foreach($socials as $sk => $sUrl)
                        <a href="{{ $sUrl }}" target="_blank" rel="noopener noreferrer"
                           title="{{ ucfirst($sk) }}" aria-label="{{ ucfirst($sk) }}"
                           class="w-10 h-10 rounded-full inline-flex items-center justify-center border shadow-sm transition hover:scale-110 {{ $useCustom ? '' : $palette['card'] }}"
                           style="{{ $cardInlineStyle }}">
                            <x-creator-social-icon :platform="$sk" class="w-5 h-5" />
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Modular Content Blocks --}}
            <div class="pt-4 space-y-3.5 text-left">
                @foreach($page->activeBlocks as $block)
                    @if($block->block_type === 'banner_slide')
                        @php
                            $rawSlides = is_array($block->meta['slides'] ?? null) ? $block->meta['slides'] : [];
                            $slides = collect($rawSlides)
                                ->filter(fn ($s) => is_array($s) && filled($s['image'] ?? null))
                                ->map(function (array $s): array {
                                    $img = (string) $s['image'];
                                    $s['image_url'] = (str_starts_with($img, 'http://') || str_starts_with($img, 'https://'))
                                        ? $img
                                        : asset('storage/' . ltrim($img, '/'));
                                    return $s;
                                })->values()->all();
                        @endphp
                        @if(count($slides) > 0)
                            <div class="rounded-2xl overflow-hidden border shadow-md relative {{ $useCustom ? '' : $palette['card'] }}"
                                 style="{{ $cardInlineStyle }}"
                                 data-banner-slide-block="true"
                                 x-data="{ idx: 0, total: {{ count($slides) }}, init() { if (this.total > 1) setInterval(() => { this.idx = (this.idx + 1) % this.total }, 4500); } }">
                                <div class="relative aspect-[16/9] w-full overflow-hidden bg-slate-900/40">
                                    @foreach($slides as $sIdx => $slide)
                                        <div x-show="idx === {{ $sIdx }}" x-transition.opacity.duration.400ms class="absolute inset-0">
                                            @if(filled($slide['url'] ?? null))
                                                <a href="{{ $slide['url'] }}" target="_blank" rel="noopener noreferrer" class="block w-full h-full">
                                                    <img src="{{ $slide['image_url'] }}" alt="{{ $slide['caption'] ?? $block->title }}" class="w-full h-full object-cover">
                                                </a>
                                            @else
                                                <img src="{{ $slide['image_url'] }}" alt="{{ $slide['caption'] ?? $block->title }}" class="w-full h-full object-cover">
                                            @endif
                                            @if(filled($slide['caption'] ?? null))
                                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent px-4 py-3 text-xs font-bold text-white">
                                                    {{ $slide['caption'] }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if(count($slides) > 1)
                                        <button type="button" @click="idx = (idx - 1 + total) % total" class="absolute left-2 top-1/2 -translate-y-1/2 z-10 w-7 h-7 rounded-full bg-black/50 text-white font-bold">‹</button>
                                        <button type="button" @click="idx = (idx + 1) % total" class="absolute right-2 top-1/2 -translate-y-1/2 z-10 w-7 h-7 rounded-full bg-black/50 text-white font-bold">›</button>
                                    @endif
                                </div>
                                @if(count($slides) > 1)
                                    <div class="py-2 flex justify-center gap-1.5">
                                        @foreach($slides as $sIdx => $slide)
                                            <button type="button" @click="idx = {{ $sIdx }}" :class="idx === {{ $sIdx }} ? 'bg-[#D4AF37] w-4' : 'bg-white/40 w-1.5'" class="h-1.5 rounded-full transition-all"></button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                    @elseif($block->block_type === 'product' && $block->product)
                        @php
                            $prod = $block->product;
                            $activeVariants = $prod->variants->where('is_active', true);
                            $firstVar = $activeVariants->sortBy(fn (\App\Models\ProductVariant $v): float => $v->effectivePrice($prod))->first();
                            $displayPrice = $firstVar ? $firstVar->effectivePrice($prod) : (float) $prod->price;
                            $comparePrice = ($firstVar && $firstVar->compare_at_price && (float) $firstVar->compare_at_price > $displayPrice)
                                ? (float) $firstVar->compare_at_price
                                : ($prod->compare_at_price && (float) $prod->compare_at_price > $displayPrice ? (float) $prod->compare_at_price : null);
                            $discountPct = ($comparePrice && $comparePrice > $displayPrice)
                                ? (int) round((($comparePrice - $displayPrice) / $comparePrice) * 100)
                                : 0;
                            $catName = strtolower((string) ($prod->category?->name ?? ''));
                            $isEbook = str_contains($catName, 'e-book') || str_contains($catName, 'ebook') || filled($prod->digital_file_path);
                            $prodUrl = route('storefront.show', $prod->slug);
                        @endphp
                        {{-- Mobile E-Commerce Product Card --}}
                        <article class="rounded-2xl border overflow-hidden shadow-md transition hover:-translate-y-0.5 hover:shadow-xl {{ $useCustom ? '' : $palette['card'] }}"
                                 style="{{ $cardInlineStyle }}">
                            <a href="{{ $prodUrl }}" class="relative aspect-video w-full overflow-hidden bg-slate-900/30 block">
                                @if($prod->thumbnail)
                                    <img src="{{ asset('storage/' . $prod->thumbnail) }}" alt="{{ $prod->name }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-4xl bg-gradient-to-br from-[#041428] to-[#0a2f5c]">
                                        {{ $isEbook ? '📘' : '🎓' }}
                                    </div>
                                @endif
                                <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#061E3A]/90 text-[#F4D57B] border border-[#D4AF37]/40">
                                        {{ $isEbook ? 'E-Book' : 'E-Learning' }}
                                    </span>
                                    @if(filled($block->badge_text))
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#D4AF37] text-[#041428]">
                                            {{ $block->badge_text }}
                                        </span>
                                    @endif
                                </div>
                                @if($discountPct > 0)
                                    <span class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white shadow">
                                        HEMAT {{ $discountPct }}%
                                    </span>
                                @endif
                            </a>
                            <div class="p-4 space-y-2.5">
                                <div>
                                    <h2 class="font-extrabold text-sm sm:text-base leading-snug">{{ $block->title ?: $prod->name }}</h2>
                                    @if(filled($block->subtitle))
                                        <p class="mt-1 text-xs opacity-75 line-clamp-2">{{ $block->subtitle }}</p>
                                    @endif
                                </div>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-base sm:text-lg font-black text-[#D4AF37]">
                                        Rp {{ number_format($displayPrice, 0, ',', '.') }}
                                    </span>
                                    @if($comparePrice)
                                        <span class="text-xs line-through opacity-55">
                                            Rp {{ number_format($comparePrice, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ $prodUrl }}"
                                   class="w-full inline-flex items-center justify-center px-4 py-2.5 text-xs font-extrabold shadow transition hover:brightness-110 {{ $btnRadius }}"
                                   style="{{ $btnInlineStyle }}">
                                    Lihat &amp; Beli →
                                </a>
                            </div>
                        </article>

                    @elseif($block->block_type === 'portfolio')
                        <a href="{{ $block->url ?: '#' }}" target="_blank" rel="noopener noreferrer"
                           class="block rounded-2xl border overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg {{ $useCustom ? '' : $palette['card'] }}"
                           style="{{ $cardInlineStyle }}">
                            @if($block->thumbnailUrl())
                                <div class="aspect-video w-full overflow-hidden bg-slate-900/20">
                                    <img src="{{ $block->thumbnailUrl() }}" alt="{{ $block->title }}" class="w-full h-full object-cover">
                                </div>
                            @endif
                            <div class="p-4 flex items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-400">
                                        {{ $block->isGoogleDriveUrl() ? '📁 Google Drive' : '🎨 Portofolio & Karya' }}
                                    </span>
                                    <h2 class="font-extrabold text-sm">{{ $block->title }}</h2>
                                    @if(filled($block->subtitle))
                                        <p class="text-[11px] opacity-75">{{ $block->subtitle }}</p>
                                    @endif
                                </div>
                                <span class="px-3.5 py-1.5 text-[11px] font-extrabold shrink-0 {{ $btnRadius }}" style="{{ $btnInlineStyle }}">Buka ↗</span>
                            </div>
                        </a>

                    @elseif($block->block_type === 'video_embed' && $block->youtubeEmbedUrl())
                        <div class="rounded-2xl border overflow-hidden {{ $useCustom ? '' : $palette['card'] }}" style="{{ $cardInlineStyle }}">
                            <div class="p-3.5 border-b border-white/10">
                                <h2 class="font-extrabold text-sm">🎬 {{ $block->title }}</h2>
                            </div>
                            <div class="aspect-video w-full bg-black">
                                <iframe src="{{ $block->youtubeEmbedUrl() }}" class="w-full h-full border-0" allowfullscreen loading="lazy"></iframe>
                            </div>
                        </div>

                    @elseif($block->block_type === 'about_card')
                        <div class="rounded-2xl border p-4 space-y-1.5 {{ $useCustom ? '' : $palette['card'] }}" style="{{ $cardInlineStyle }}">
                            <h2 class="font-extrabold text-sm">{{ $block->title }}</h2>
                            @if(filled($block->subtitle))
                                <p class="text-xs leading-relaxed opacity-80 whitespace-pre-line">{{ $block->subtitle }}</p>
                            @endif
                        </div>

                    @else
                        <a href="{{ $block->url ?: '#' }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between gap-3 px-5 py-3.5 shadow transition hover:scale-[1.01] {{ $btnRadius }}"
                           style="{{ $btnInlineStyle }}">
                            <div class="min-w-0">
                                <div class="font-extrabold text-sm truncate">{{ $block->title }}</div>
                                @if(filled($block->subtitle))
                                    <p class="text-[11px] opacity-80 truncate">{{ $block->subtitle }}</p>
                                @endif
                            </div>
                            <span class="text-sm font-black shrink-0">→</span>
                        </a>
                    @endif
                @endforeach
            </div>

            {{-- Footer --}}
            <div class="pt-6 text-center space-y-2">
                <a href="{{ url('/toko/' . $page->slug) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 {{ $btnRadius }} text-xs font-extrabold shadow transition hover:brightness-110"
                   style="{{ $btnInlineStyle }}">
                    🛍️ Kunjungi Semua Produk Toko
                </a>
                <div>
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-[11px] font-bold opacity-65 hover:opacity-100">
                        <span>Powered by</span>
                        <span class="text-[#D4AF37] font-extrabold">{{ $brandName }}</span>
                    </a>
                </div>
            </div>
        </div>
    </main>

    @foreach($creatorPixels as $pixel)
        @if(filled($pixel->footer_script))
            {!! $pixel->footer_script !!}
        @endif
    @endforeach
</body>
</html>
