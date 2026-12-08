@php
    $settings = $widget->settings ?? [];
    $badge = $settings['badge'] ?? 'Penawaran Terbatas';
    $title = $settings['title'] ?? 'Promo Early Bird Segera Berakhir!';
    $description = $settings['description'] ?? '';
    $theme = $settings['theme'] ?? 'navy_gold';
    $expiredText = $settings['expired_text'] ?? 'Promo telah berakhir.';
    $ctaText = $settings['cta_text'] ?? null;
    $ctaUrl = \App\Services\InternalLinkOptionsService::resolveFromSettings(
        $settings,
        'cta_',
        'cta_url',
        '/products'
    );
    $ctaExternal = \App\Services\InternalLinkOptionsService::isExternalUrl($ctaUrl);

    $rawTarget = $settings['target_datetime'] ?? now()->addDays(3)->toIso8601String();
    try {
        $targetIso = \Illuminate\Support\Carbon::parse($rawTarget)->toIso8601String();
    } catch (\Throwable) {
        $targetIso = now()->addDays(3)->toIso8601String();
    }

    $themeClass = match ($theme) {
        'crimson_urgent' => 'from-rose-950 via-red-900 to-rose-950 border-rose-400/40',
        'emerald_fresh' => 'from-emerald-950 via-emerald-900 to-teal-950 border-emerald-400/40',
        default => 'from-[#041428] via-[#061E3A] to-[#0a2f5c] border-[#D4AF37]/40',
    };
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div x-data="{
            target: new Date('{{ $targetIso }}').getTime(),
            days: '00',
            hours: '00',
            minutes: '00',
            seconds: '00',
            expired: false,
            timer: null,
            tick() {
                const diff = this.target - Date.now();
                if (isNaN(diff) || diff <= 0) {
                    this.expired = true;
                    this.days = this.hours = this.minutes = this.seconds = '00';
                    if (this.timer) clearInterval(this.timer);
                    return;
                }
                const d = Math.floor(diff / 86400000);
                const h = Math.floor((diff % 86400000) / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                this.days = String(d).padStart(2, '0');
                this.hours = String(h).padStart(2, '0');
                this.minutes = String(m).padStart(2, '0');
                this.seconds = String(s).padStart(2, '0');
            },
            init() {
                this.tick();
                this.timer = setInterval(() => this.tick(), 1000);
            }
         }"
         class="rounded-3xl bg-gradient-to-br {{ $themeClass }} border-2 text-white p-6 sm:p-10 text-center shadow-2xl space-y-6">
        @if(filled($badge))
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/40">
                ⏳ {{ $badge }}
            </span>
        @endif

        <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">{{ $title }}</h2>

        @if(filled($description))
            <p class="text-sm sm:text-base text-slate-200/90 max-w-2xl mx-auto leading-relaxed">{{ $description }}</p>
        @endif

        <div x-show="!expired" class="grid grid-cols-4 gap-2 sm:gap-4 max-w-lg mx-auto pt-2">
            @foreach([['days', 'Hari'], ['hours', 'Jam'], ['minutes', 'Menit'], ['seconds', 'Detik']] as [$unit, $label])
                <div class="rounded-2xl bg-white/10 backdrop-blur-sm border border-white/15 py-3 sm:py-4 px-2">
                    <div x-text="{{ $unit }}" class="text-2xl sm:text-4xl font-black text-[#F4D57B] tabular-nums">00</div>
                    <div class="mt-1 text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-300">{{ $label }}</div>
                </div>
            @endforeach
        </div>

        <div x-show="expired" x-cloak class="inline-block px-5 py-2.5 rounded-xl bg-white/10 border border-white/20 text-sm font-bold text-[#F4D57B]">
            {{ $expiredText }}
        </div>

        @if(filled($ctaText) && filled($ctaUrl))
            <div class="pt-2">
                <a href="{{ $ctaExternal ? $ctaUrl : url($ctaUrl) }}"
                   @if($ctaExternal) target="_blank" rel="noopener noreferrer" @endif
                   class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl font-bold text-sm bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow-xl hover:brightness-110 transition hover:scale-[1.02]">
                    {{ $ctaText }}
                </a>
            </div>
        @endif
    </div>
</div>
