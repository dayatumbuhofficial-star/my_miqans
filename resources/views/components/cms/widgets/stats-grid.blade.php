@php
    $stats = $widget->settings['stats'] ?? [];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
        @foreach($stats as $stat)
            <div class="p-6 rounded-2xl text-center border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 shadow-sm hover:border-[#D4AF37]/50 transition">
                <div class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-[#D4AF37] tracking-tight">
                    {{ $stat['number'] ?? '0' }}
                </div>
                <div class="mt-2 text-xs sm:text-sm font-semibold opacity-80 uppercase tracking-wider">
                    {{ $stat['label'] ?? '' }}
                </div>
            </div>
        @endforeach
    </div>
</div>
