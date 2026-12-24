@php
    /** @var \App\Services\SiteSettingService $siteSettings */
    $siteSettings = app(\App\Services\SiteSettingService::class);
    $brandName = (string) $siteSettings->get('brand_name', 'My MIQANS');
    $brandTagline = (string) $siteSettings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna");
    $metaDescription = (string) $siteSettings->get('meta_description', "Platform Akademi, Kelas Batch, Short Class & Official Merchandise MIQA.");
    $logoUrl = $siteSettings->logoUrl();
    $faviconUrl = $siteSettings->faviconUrl();
    $primaryColor = (string) $siteSettings->get('primary_color', '#D4AF37');
    $navyColor = (string) $siteSettings->get('navy_color', '#061E3A');

    // Dynamic Navbar & Footer configuration from Web Setup -> Navbar & Footer
    $navbarItems = $siteSettings->navbarItems();
    $navbarCtaVisible = $siteSettings->bool('navbar_cta_visible', true);
    $navbarCtaLabel = (string) $siteSettings->get('navbar_cta_label', 'Bergabung');
    $navbarCtaUrl = $siteSettings->navbarCtaUrl();

    $footerDescription = (string) $siteSettings->get('footer_description', 'Platform Akademi, Kelas Batch, Short Class & Official Merchandise MIQANS');
    $footerLinks = $siteSettings->footerLinks();
    $footerCopyright = (string) $siteSettings->get('footer_copyright', '© ' . date('Y') . " Muslim Qur'anic Academy Aqsyanna (MIQA). All rights reserved.");
    $footerShowSocials = $siteSettings->bool('footer_show_socials', true);

    // Resolve per-creator pixel IDs for product detail, checkout, and payment status pages
    $activeCreatorIds = [];
    if (isset($product) && $product instanceof \App\Models\Product && $product->creator_id) {
        $activeCreatorIds[] = (int) $product->creator_id;
    } elseif (request()->routeIs('checkout.*')) {
        $cartProdIds = collect(app(\App\Services\Cart\HybridCartService::class)->items())->pluck('product_id')->filter()->unique()->all();
        if (! empty($cartProdIds)) {
            $activeCreatorIds = \App\Models\Product::whereIn('id', $cartProdIds)
                ->whereNotNull('creator_id')
                ->pluck('creator_id')
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }
    } elseif (isset($transaction) && $transaction instanceof \App\Models\PaymentTransaction && $transaction->payable instanceof \App\Models\Order) {
        $transaction->payable->loadMissing('items.product');
        $activeCreatorIds = $transaction->payable->items
            ->map(fn ($i) => $i->product?->creator_id)
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    } elseif (isset($order) && $order instanceof \App\Models\Order) {
        $order->loadMissing('items.product');
        $activeCreatorIds = $order->items
            ->map(fn ($i) => $i->product?->creator_id)
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $metaDescription }}">
    <title>@yield('title', $brandName . ' — ' . $brandTagline)</title>
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --miqa-primary: {{ $primaryColor }};
            --miqa-navy: {{ $navyColor }};
        }
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            background-color: #F6F8FB;
            color: #061E3A;
        }
        .bg-miqa-navy {
            background: linear-gradient(135deg, #041428 0%, var(--miqa-navy, #061E3A) 55%, #08264A 100%);
        }
        .bg-miqa-gold-gradient {
            background: linear-gradient(135deg, #F4D57B 0%, var(--miqa-primary, #D4AF37) 55%, #C89B2B 100%);
        }
        .text-miqa-gold {
            color: var(--miqa-primary, #D4AF37);
        }
        .text-miqa-gold-light {
            color: #F4D57B;
        }
        .border-miqa-gold {
            border-color: rgba(212, 175, 55, 0.45);
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
    <x-tracking-head :creator-ids="$activeCreatorIds" />
</head>
@php
    $webIntroEnabled = filter_var(app(\App\Services\SiteSettingService::class)->get('web_intro_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
@endphp
<body class="min-h-screen flex flex-col antialiased selection:bg-[#D4AF37] selection:text-[#041428]">
    @if ($webIntroEnabled)
        @include('components.website-entrance-intro')
    @endif
    <x-tracking-body />

    <!-- Executive Top Navbar -->
    @php
        $currentRelativeUrl = request()->getRequestUri();
    @endphp
    <header x-data="{ mobileMenuOpen: false }"
            @keydown.escape.window="mobileMenuOpen = false"
            class="sticky top-0 z-50 bg-miqa-navy border-b-2 border-[#D4AF37]/40 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-18 sm:h-20 gap-2.5 sm:gap-4 py-3 sm:py-0">
                <!-- Brand Logo & Dynamic Brand Name -->
                <a href="{{ route('storefront.index') }}" class="flex items-center gap-2.5 sm:gap-3 group min-w-0">
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }} Logo" class="h-10 sm:h-12 w-auto shrink-0 drop-shadow-md transition-transform group-hover:scale-105">
                    <div class="min-w-0">
                        <span class="block text-base sm:text-lg font-extrabold tracking-tight text-white truncate">{{ $brandName }}</span>
                        <span class="hidden sm:block text-[11px] font-medium tracking-wider uppercase text-slate-300 truncate">{{ $brandTagline }}</span>
                    </div>
                </a>

                <!-- Dynamic Navigation Menu Items from NavigationSettingsPage (Desktop) -->
                <nav class="hidden md:flex items-center gap-1.5">
                    @foreach ($navbarItems as $nav)
                        @php
                            $navUrl = (string) ($nav['url'] ?? '/');
                            $isActive = $currentRelativeUrl === $navUrl;
                            $openNewTab = ! empty($nav['open_in_new_tab']);
                        @endphp
                        <a href="{{ $navUrl }}"
                           @if ($openNewTab) target="_blank" rel="noopener noreferrer" @endif
                           class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ $isActive ? 'bg-[#D4AF37]/25 text-[#F4D57B] border border-[#D4AF37]/60 shadow-sm' : 'text-slate-200 hover:text-white hover:bg-white/10' }}">
                            {{ $nav['label'] ?? 'Menu' }}
                        </a>
                    @endforeach
                </nav>

                <!-- Right Actions: Cart (Auth Only), Role-Aware CTA, & Mobile Hamburger -->
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    @auth
                        @php
                            $headerCartCount = $cartCount ?? app(\App\Services\Cart\HybridCartService::class)->count();
                            $authUser = auth()->user();
                            if ($authUser->hasAnyRole(\App\Models\User::INTERNAL_ROLES)) {
                                $panelLabel = 'Panel Admin';
                                $panelUrl = \Filament\Facades\Filament::getPanel('admin')->getUrl();
                            } elseif ($authUser->hasRole('creator')) {
                                $panelLabel = 'Panel Kreator';
                                $panelUrl = \Filament\Facades\Filament::getPanel('creator')->getUrl();
                            } else {
                                $panelLabel = 'Portal MIQANS';
                                $panelUrl = \Filament\Facades\Filament::getPanel('miqans')->getUrl();
                            }
                        @endphp
                        <a href="{{ route('cart.index') }}"
                           class="relative inline-flex items-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-white border border-white/15 text-xs sm:text-sm font-semibold transition">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5 text-[#F4D57B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span class="hidden sm:inline">Keranjang</span>
                            <span class="inline-flex items-center justify-center px-1.5 sm:px-2 py-0.5 text-[11px] sm:text-xs font-extrabold rounded-full bg-miqa-gold-gradient text-[#041428]">
                                {{ $headerCartCount }}
                            </span>
                        </a>

                        @if ($navbarCtaVisible)
                            <a href="{{ $panelUrl }}"
                               class="hidden sm:inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-miqa-gold-gradient text-[#041428] font-bold text-sm shadow-md hover:brightness-105 transition">
                                <span>{{ $panelLabel }}</span>
                            </a>
                        @endif
                    @else
                        @if ($navbarCtaVisible)
                            @php
                                $isExternalCta = \App\Services\InternalLinkOptionsService::isExternalUrl($navbarCtaUrl);
                                $resolvedCtaHref = $isExternalCta ? $navbarCtaUrl : url($navbarCtaUrl);
                            @endphp
                            <a href="{{ $resolvedCtaHref }}"
                               @if ($isExternalCta) target="_blank" rel="noopener noreferrer" @endif
                               class="inline-flex items-center justify-center px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-xs sm:text-sm shadow-md hover:brightness-105 transition">
                                <span>{{ $navbarCtaLabel }}</span>
                            </a>
                        @endif
                    @endauth

                    <!-- Mobile Hamburger Toggle (< md) -->
                    <button type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            :aria-expanded="mobileMenuOpen.toString()"
                            aria-controls="miqa-mobile-nav-drawer"
                            aria-label="Buka Menu Navigasi"
                            data-testid="mobile-menu-toggle"
                            class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white/10 hover:bg-white/15 text-[#F4D57B] border border-[#D4AF37]/40 transition cursor-pointer">
                        <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Navigation Drawer (< md) -->
        <div id="miqa-mobile-nav-drawer"
             data-testid="mobile-menu-drawer"
             x-show="mobileMenuOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             @click.outside="mobileMenuOpen = false"
             class="md:hidden border-t border-[#D4AF37]/30 bg-[#041428]/98 backdrop-blur-md shadow-2xl">
            <div class="max-w-7xl mx-auto px-4 py-4 space-y-1.5">
                <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-[#F4D57B]/80">
                    {{ $brandTagline }}
                </p>

                @foreach ($navbarItems as $nav)
                    @php
                        $navUrl = (string) ($nav['url'] ?? '/');
                        $isActive = $currentRelativeUrl === $navUrl;
                        $openNewTab = ! empty($nav['open_in_new_tab']);
                    @endphp
                    <a href="{{ $navUrl }}"
                       @click="mobileMenuOpen = false"
                       @if ($openNewTab) target="_blank" rel="noopener noreferrer" @endif
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-bold transition {{ $isActive ? 'bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/50' : 'text-slate-200 hover:text-white hover:bg-white/10' }}">
                        <span>{{ $nav['label'] ?? 'Menu' }}</span>
                        <svg class="w-4 h-4 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                @endforeach

                @auth
                    @if ($navbarCtaVisible)
                        <div class="pt-2 mt-2 border-t border-white/10">
                            <a href="{{ $panelUrl }}"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow-md">
                                <span>{{ $panelLabel }}</span>
                            </a>
                        </div>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <!-- Flash Alerts -->
    @if (session('success') || session('error') || $errors->any())
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-6">
            @if (session('success'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-emerald-900 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-white font-bold">✓</span>
                        <p class="text-sm font-semibold">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-rose-900 flex items-center justify-between shadow-sm mt-2">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-rose-600 text-white font-bold">!</span>
                        <p class="text-sm font-semibold">{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-rose-900 shadow-sm mt-2">
                    <p class="text-sm font-bold mb-1">Mohon periksa kembali input Anda:</p>
                    <ul class="list-disc list-inside text-xs space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Dynamic Footer from Web Setup -> Brand & Navbar/Footer -->
    <footer class="bg-miqa-navy text-slate-300 border-t-2 border-[#D4AF37]/30 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="flex items-center gap-3">
                    <img src="{{ $siteSettings->logoWhiteUrl() }}" alt="{{ $brandName }}" class="h-11 w-auto">
                    <div>
                        <p class="text-sm font-bold text-white">{{ $brandName }} — {{ $brandTagline }}</p>
                        @if (filled($footerDescription))
                            <p class="text-xs text-slate-300 mt-0.5">{{ $footerDescription }}</p>
                        @endif
                        <p class="text-xs text-slate-400">{{ $siteSettings->get('contact_address') }}</p>
                    </div>
                </div>

                <!-- Dynamic Contact & Social Links -->
                @if ($footerShowSocials)
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        @if ($siteSettings->get('website_url'))
                            <a href="{{ $siteSettings->get('website_url') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/10 hover:text-[#F4D57B] transition">Website</a>
                        @endif
                        @if ($siteSettings->get('social_instagram'))
                            <a href="{{ $siteSettings->get('social_instagram') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/10 hover:text-[#F4D57B] transition">Instagram</a>
                        @endif
                        @if ($siteSettings->get('social_tiktok'))
                            <a href="{{ $siteSettings->get('social_tiktok') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/10 hover:text-[#F4D57B] transition">TikTok</a>
                        @endif
                        @if ($siteSettings->get('social_youtube'))
                            <a href="{{ $siteSettings->get('social_youtube') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/10 hover:text-[#F4D57B] transition">YouTube</a>
                        @endif
                        @if ($siteSettings->get('social_facebook'))
                            <a href="{{ $siteSettings->get('social_facebook') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/10 hover:text-[#F4D57B] transition">Facebook</a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                <div class="flex flex-wrap items-center gap-2">
                    @if (filled($footerCopyright))
                        <span>{{ $footerCopyright }}</span>
                    @endif
                    @if ($siteSettings->get('contact_whatsapp'))
                        <span>• WhatsApp: {{ $siteSettings->get('contact_whatsapp') }}</span>
                    @endif
                    @if ($siteSettings->get('contact_email'))
                        <span>• Email: {{ $siteSettings->get('contact_email') }}</span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @php
                        $adminPanelPath = '/' . ltrim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/');
                        $safeFooterLinks = array_values(array_filter($footerLinks, static function (array $link) use ($adminPanelPath): bool {
                            $u = '/' . ltrim((string) ($link['url'] ?? '/'), '/');

                            return $u !== '/admin'
                                && ! str_starts_with($u, '/admin/')
                                && $u !== $adminPanelPath
                                && ! str_starts_with($u, $adminPanelPath . '/');
                        }));
                    @endphp
                    @foreach ($safeFooterLinks as $idx => $link)
                        @php
                            $footerUrl = (string) ($link['url'] ?? '/');
                            $isExternalFooter = \App\Services\InternalLinkOptionsService::isExternalUrl($footerUrl);
                        @endphp
                        @if ($idx > 0)
                            <span>•</span>
                        @endif
                        <a href="{{ $isExternalFooter ? $footerUrl : url($footerUrl) }}"
                           @if ($isExternalFooter) target="_blank" rel="noopener noreferrer" @endif
                           class="hover:text-[#F4D57B]">{{ $link['label'] ?? 'Link' }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </footer>

    @if (session('tracked_add_to_cart'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof window.miqaTrackEvent === 'function') {
                    window.miqaTrackEvent('AddToCart', @json(session('tracked_add_to_cart')));
                }
            });
        </script>
    @endif

    @stack('scripts')
    <x-tracking-footer :creator-ids="$activeCreatorIds" />
</body>
</html>
