@php
    $title = $widget->settings['title'] ?? 'Apa Kata Para Alumni & Peserta';
    $subtitle = $widget->settings['subtitle'] ?? '';
    $items = $widget->settings['testimonials'] ?? [];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        @foreach($items as $item)
            <div class="p-8 rounded-3xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 shadow-sm flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex text-[#D4AF37] space-x-1">
                        @for($i = 0; $i < 5; $i++)
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        @endfor
                    </div>
                    <p class="text-sm italic opacity-90 leading-relaxed">
                        "{{ $item['quote'] ?? '' }}"
                    </p>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-white/10">
                    <div class="font-bold text-base text-[#D4AF37]">{{ $item['name'] ?? '' }}</div>
                    <div class="text-xs opacity-70">{{ $item['role'] ?? '' }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
