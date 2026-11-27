@php
    $title = $widget->settings['title'] ?? 'Pertanyaan yang Sering Diajukan (FAQ)';
    $subtitle = $widget->settings['subtitle'] ?? '';
    $faqs = $widget->settings['faqs'] ?? [];
@endphp

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{ active: null }">
    @if(filled($title))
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
    @endif

    <div class="space-y-4">
        @foreach($faqs as $index => $faq)
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 overflow-hidden transition">
                <button type="button"
                        @click="active = (active === {{ $index }} ? null : {{ $index }})"
                        class="w-full px-6 py-5 text-left flex items-center justify-between font-bold text-base hover:text-[#D4AF37] transition">
                    <span>{{ $faq['question'] ?? '' }}</span>
                    <svg class="w-5 h-5 transform transition-transform duration-200"
                         :class="{ 'rotate-180 text-[#D4AF37]': active === {{ $index }} }"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="active === {{ $index }}" x-collapse class="px-6 pb-5 text-sm opacity-80 leading-relaxed border-t border-slate-100 dark:border-white/5 pt-4">
                    {{ $faq['answer'] ?? '' }}
                </div>
            </div>
        @endforeach
    </div>
</div>
