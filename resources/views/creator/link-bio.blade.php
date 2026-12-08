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

    $brandName = app(\App\Services\SiteSettingService::class)->get('brand_name', 'My MIQANS');
    $socials = is_array($page->social_links) ? array_filter($page->social_links, fn ($v) => filled($v)) : [];
    $socialLabels = [
        'instagram' => ['Instagram', '📸'],
        'tiktok' => ['TikTok', '🎵'],
        'youtube' => ['YouTube', '▶️'],
        'whatsapp' => ['WhatsApp', '💬'],
        'linkedin' => ['LinkedIn', '💼'],
        'website' => ['Website', '🌐'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->display_name }} — {{ $brandName }}</title>
    <meta name="description" content="{{ $page->tagline ?: $page->about_me ?: 'Halaman Resmi Kreator ' . $brandName }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Inject Creator Tracking Pixels (Header Scripts & Standard Platform Snippets) --}}
    @foreach($creatorPixels as $pixel)
        @if($pixel->platform === 'meta_pixel' && filled($pixel->pixel_id))
            <!-- Creator Meta Pixel: {{ $pixel->name }} -->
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
            <!-- Creator TikTok Pixel: {{ $pixel->name }} -->
            <script>
                !function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];
                ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];
                ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};
                for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
                ttq.load('{{ e($pixel->pixel_id) }}');ttq.page();}(window,document,'ttq');
            </script>
        @elseif($pixel->platform === 'google_tag_manager' && filled($pixel->pixel_id))
            <!-- Creator GTM: {{ $pixel->name }} -->
            <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ e($pixel->pixel_id) }}');</script>
        @endif

        @if(filled($pixel->header_script))
            {!! $pixel->header_script !!}
        @endif
    @endforeach
</head>
<body class="min-h-screen {{ $palette['page_bg'] }} antialiased py-6 sm:py-10 px-4">
    <main class="max-w-lg mx-auto rounded-[2rem] border shadow-2xl overflow-hidden {{ $palette['shell'] }}">
        {{-- Header Banner --}}
        <div class="h-36 sm:h-44 w-full relative overflow-hidden"
             style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 55%, #D4AF37 160%);">
            @if($page->bannerUrl())
                <img src="{{ $page->bannerUrl() }}" alt="{{ $page->display_name }}" class="w-full h-full object-cover">
            @endif
        </div>

        {{-- Profile Identity --}}
        <div class="px-6 pb-8 -mt-14 text-center space-y-3">
            @if($page->avatarUrl())
                <img src="{{ $page->avatarUrl() }}" alt="{{ $page->display_name }}"
                     class="w-24 h-24 rounded-full object-cover mx-auto ring-4 ring-[#D4AF37] shadow-xl">
            @else
                <div class="w-24 h-24 rounded-full mx-auto flex items-center justify-center text-2xl font-black bg-[#041428] text-[#F4D57B] ring-4 ring-[#D4AF37] shadow-xl">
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
                    <p class="mt-1 text-xs sm:text-sm font-semibold {{ $palette['muted'] }}">{{ $page->tagline }}</p>
                @endif
            </div>

            @if(filled($page->about_me))
                <p class="text-xs sm:text-sm leading-relaxed max-w-md mx-auto {{ $palette['muted'] }}">
                    {{ $page->about_me }}
                </p>
            @endif

            {{-- Social Media Icons Bar --}}
            @if($socials !== [])
                <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
                    @foreach($socials as $sk => $sUrl)
                        @php $meta = $socialLabels[$sk] ?? [ucfirst($sk), '🔗']; @endphp
                        <a href="{{ $sUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition hover:scale-105 {{ $palette['card'] }}">
                            <span>{{ $meta[1] }}</span>
                            <span>{{ $meta[0] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Modular Content Blocks --}}
            <div class="pt-4 space-y-3.5 text-left">
                @foreach($page->activeBlocks as $block)
                    @if($block->block_type === 'product' && $block->product)
                        @php
                            $prod = $block->product;
                            $activeVariants = $prod->variants->where('is_active', true);
                            $displayPrice = $activeVariants->isNotEmpty() ? (float) $activeVariants->min('price') : (float) $prod->price;
                            $hasVariants = $activeVariants->isNotEmpty();
                            $prodUrl = route('storefront.show', $prod->slug);
                        @endphp
                        <a href="{{ $prodUrl }}"
                           class="block rounded-2xl border p-4 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $palette['card'] }}">
                            <div class="flex items-start gap-3.5">
                                <div class="w-20 h-20 rounded-xl overflow-hidden bg-slate-800/30 shrink-0 flex items-center justify-center">
                                    @if($prod->thumbnail)
                                        <img src="{{ asset('storage/' . $prod->thumbnail) }}" alt="{{ $prod->name }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-2xl">🎓</span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#D4AF37]/20 text-[#D4AF37]">
                                            {{ $prod->category?->name ?? 'Produk Digital' }}
                                        </span>
                                        @if(filled($block->badge_text))
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $palette['cta'] }}">
                                                {{ $block->badge_text }}
                                            </span>
                                        @endif
                                    </div>
                                    <h2 class="font-extrabold text-sm leading-snug">{{ $block->title ?: $prod->name }}</h2>
                                    @if(filled($block->subtitle))
                                        <p class="text-[11px] {{ $palette['muted'] }} line-clamp-2">{{ $block->subtitle }}</p>
                                    @endif
                                    <div class="pt-1 flex items-center justify-between gap-2">
                                        <div class="text-sm font-black text-[#D4AF37]">
                                            @if($hasVariants)
                                                <span class="text-[10px] font-semibold opacity-80">Mulai </span>
                                            @endif
                                            Rp {{ number_format($displayPrice, 0, ',', '.') }}
                                        </div>
                                        <span class="px-3 py-1 rounded-lg text-[11px] font-extrabold {{ $palette['cta'] }}">
                                            Beli Sekarang →
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>

                    @elseif($block->block_type === 'portfolio')
                        <a href="{{ $block->url ?: '#' }}" target="_blank" rel="noopener noreferrer"
                           class="block rounded-2xl border overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $palette['card'] }}">
                            @if($block->thumbnailUrl())
                                <div class="aspect-video w-full overflow-hidden bg-slate-900/20">
                                    <img src="{{ $block->thumbnailUrl() }}" alt="{{ $block->title }}" class="w-full h-full object-cover">
                                </div>
                            @endif
                            <div class="p-4 flex items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-400">
                                            {{ $block->isGoogleDriveUrl() ? '📁 Google Drive' : '🎨 Portofolio & Karya' }}
                                        </span>
                                        @if(filled($block->badge_text))
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#D4AF37]/20 text-[#D4AF37]">{{ $block->badge_text }}</span>
                                        @endif
                                    </div>
                                    <h2 class="font-extrabold text-sm">{{ $block->title }}</h2>
                                    @if(filled($block->subtitle))
                                        <p class="text-[11px] {{ $palette['muted'] }}">{{ $block->subtitle }}</p>
                                    @endif
                                </div>
                                <span class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold shrink-0 {{ $palette['cta'] }}">
                                    Buka ↗
                                </span>
                            </div>
                        </a>

                    @elseif($block->block_type === 'video_embed' && $block->youtubeEmbedUrl())
                        <div class="rounded-2xl border overflow-hidden {{ $palette['card'] }}">
                            <div class="p-3.5 border-b border-white/10">
                                <h2 class="font-extrabold text-sm">🎬 {{ $block->title }}</h2>
                                @if(filled($block->subtitle))
                                    <p class="text-[11px] {{ $palette['muted'] }} mt-0.5">{{ $block->subtitle }}</p>
                                @endif
                            </div>
                            <div class="aspect-video w-full bg-black">
                                <iframe src="{{ $block->youtubeEmbedUrl() }}" class="w-full h-full border-0" allowfullscreen loading="lazy"></iframe>
                            </div>
                        </div>

                    @elseif($block->block_type === 'about_card')
                        <div class="rounded-2xl border p-4 space-y-1.5 {{ $palette['card'] }}">
                            @if(filled($block->badge_text))
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#D4AF37]/20 text-[#D4AF37]">{{ $block->badge_text }}</span>
                            @endif
                            <h2 class="font-extrabold text-sm">{{ $block->title }}</h2>
                            @if(filled($block->subtitle))
                                <p class="text-xs leading-relaxed {{ $palette['muted'] }} whitespace-pre-line">{{ $block->subtitle }}</p>
                            @endif
                        </div>

                    @else
                        {{-- Custom Link Button --}}
                        <a href="{{ $block->url ?: '#' }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between gap-3 rounded-2xl border px-5 py-3.5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $palette['card'] }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-sm truncate">{{ $block->title }}</span>
                                    @if(filled($block->badge_text))
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $palette['cta'] }}">{{ $block->badge_text }}</span>
                                    @endif
                                </div>
                                @if(filled($block->subtitle))
                                    <p class="text-[11px] {{ $palette['muted'] }} truncate">{{ $block->subtitle }}</p>
                                @endif
                            </div>
                            <span class="text-sm font-black opacity-75 shrink-0">→</span>
                        </a>
                    @endif
                @endforeach
            </div>

            {{-- Footer --}}
            <div class="pt-6 text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-[11px] font-bold opacity-65 hover:opacity-100 transition">
                    <span>Powered by</span>
                    <span class="text-[#D4AF37] font-extrabold">{{ $brandName }}</span>
                </a>
            </div>
        </div>
    </main>

    {{-- Inject Creator Tracking Pixels (Footer Scripts) --}}
    @foreach($creatorPixels as $pixel)
        @if(filled($pixel->footer_script))
            {!! $pixel->footer_script !!}
        @endif
    @endforeach
</body>
</html>
