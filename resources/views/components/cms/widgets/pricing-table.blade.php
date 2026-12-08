@php
    $settings = $widget->settings ?? [];
    $title = $settings['title'] ?? 'Pilih Paket Belajar Terbaik';
    $subtitle = $settings['subtitle'] ?? '';
    $plans = is_array($settings['plans'] ?? null)
        ? array_values(array_filter($settings['plans'], 'is_array'))
        : [];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if(filled($title) || filled($subtitle))
        <div class="text-center max-w-3xl mx-auto mb-10">
            @if(filled($title))
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">{{ $title }}</h2>
            @endif
            @if(filled($subtitle))
                <p class="mt-3 text-base sm:text-lg opacity-80 leading-relaxed">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    @if($plans !== [])
        <div class="grid grid-cols-1 md:grid-cols-{{ min(3, max(1, count($plans))) }} gap-6 lg:gap-8 items-stretch">
            @foreach($plans as $plan)
                @php
                    $isPopular = (bool) ($plan['is_popular'] ?? false);
                    $badgeText = filled($plan['badge_text'] ?? null) ? $plan['badge_text'] : ($isPopular ? 'Terpopuler' : null);
                    $featuresRaw = (string) ($plan['features'] ?? '');
                    $features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $featuresRaw) ?: [])));
                    $ctaText = $plan['cta_text'] ?? 'Pilih Paket';
                    $ctaUrl = \App\Services\InternalLinkOptionsService::resolveFromSettings($plan, '', 'url', '/products');
                    $ctaExternal = \App\Services\InternalLinkOptionsService::isExternalUrl($ctaUrl);
                @endphp

                <div class="relative flex flex-col rounded-3xl p-6 sm:p-8 transition duration-300 {{ $isPopular ? 'bg-[#061E3A] text-white border-2 border-[#D4AF37] shadow-2xl md:-translate-y-2' : 'bg-white dark:bg-white/5 text-slate-900 dark:text-white border border-slate-200 dark:border-white/15 shadow-sm hover:shadow-xl' }}">
                    @if(filled($badgeText))
                        <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-4 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow">
                            {{ $badgeText }}
                        </span>
                    @endif

                    <div>
                        <h3 class="text-xl font-extrabold">{{ $plan['name'] ?? 'Paket' }}</h3>

                        <div class="mt-4 flex flex-wrap items-baseline gap-2">
                            @if(filled($plan['compare_at_price'] ?? null))
                                <span class="text-sm line-through opacity-55">{{ $plan['compare_at_price'] }}</span>
                            @endif
                            <span class="text-3xl font-black {{ $isPopular ? 'text-[#F4D57B]' : 'text-[#D4AF37]' }}">
                                {{ $plan['price'] ?? 'Rp 0' }}
                            </span>
                            @if(filled($plan['period'] ?? null))
                                <span class="text-xs opacity-75">{{ $plan['period'] }}</span>
                            @endif
                        </div>

                        @if($features !== [])
                            <ul class="mt-6 space-y-3 text-sm">
                                @foreach($features as $feat)
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-0.5 inline-flex items-center justify-center w-5 h-5 rounded-full text-[11px] font-bold shrink-0 {{ $isPopular ? 'bg-[#D4AF37]/20 text-[#F4D57B]' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' }}">✓</span>
                                        <span class="opacity-90">{{ $feat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="mt-8 pt-4 border-t {{ $isPopular ? 'border-white/15' : 'border-slate-100 dark:border-white/10' }} mt-auto">
                        <a href="{{ $ctaExternal ? $ctaUrl : url($ctaUrl) }}"
                           @if($ctaExternal) target="_blank" rel="noopener noreferrer" @endif
                           class="w-full inline-flex items-center justify-center px-5 py-3.5 rounded-xl font-bold text-sm transition {{ $isPopular ? 'bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow-lg hover:brightness-110' : 'bg-[#061E3A] text-white hover:bg-[#D4AF37] hover:text-[#041428]' }}">
                            {{ $ctaText }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
