@php
    $title = $widget->settings['title'] ?? 'Siap Menjadi Bagian dari MIQANS?';
    $description = $widget->settings['description'] ?? 'Bergabung bersama ratusan pembelajar Al-Qur\'an dan kembangkan potensi dakwah serta kepemimpinan Anda.';
    $buttonText = $widget->settings['button_text'] ?? 'Daftar Sekarang';
    $buttonUrl = $widget->settings['button_url'] ?? '/miqans/register';
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="p-8 sm:p-12 rounded-3xl bg-gradient-to-r from-[#041428] via-[#061E3A] to-[#0a2f5c] text-white text-center border-2 border-[#D4AF37]/40 shadow-2xl space-y-6">
        <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
            {{ $title }}
        </h2>
        @if(filled($description))
            <p class="text-base sm:text-lg text-slate-300 max-w-2xl mx-auto leading-relaxed">
                {{ $description }}
            </p>
        @endif
        <div class="pt-2">
            <a href="{{ url($buttonUrl) }}"
               class="inline-flex items-center justify-center px-8 py-4 rounded-xl font-bold text-base bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow-xl hover:brightness-110 transition duration-200 hover:scale-105">
                {{ $buttonText }}
            </a>
        </div>
    </div>
</div>
