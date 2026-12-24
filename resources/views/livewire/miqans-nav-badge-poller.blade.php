<div wire:poll.15s class="hidden sm:flex items-center gap-1 mr-1 shrink-0">
    @if($sppBadge)
        <a href="{{ url('/miqans/billing-invoices') }}"
           title="Tagihan Biaya Pendidikan Belum Lunas"
           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-extrabold bg-rose-600 text-white shadow hover:bg-rose-500 transition whitespace-nowrap">
            <span>Biaya Pendidikan</span>
            <span class="px-1.5 py-0.2 rounded-full bg-white text-rose-700 text-[10px] font-black">{{ $sppBadge }}</span>
        </a>
    @endif

    @if($communityBadge)
        <a href="{{ url('/miqans/community') }}"
           title="Pesan Chat Komunitas Belum Dibaca"
           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-extrabold bg-rose-600 text-white shadow hover:bg-rose-500 transition whitespace-nowrap">
            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
            <span class="px-1.5 py-0.2 rounded-full bg-white text-rose-700 text-[10px] font-black">{{ $communityBadge }}</span>
        </a>
    @endif

    @if($socialHubBadge)
        <a href="{{ url('/miqans/social-hub') }}"
           title="Aktivitas Baru di Sosial Hub"
           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-extrabold bg-rose-600 text-white shadow hover:bg-rose-500 transition whitespace-nowrap">
            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
            </svg>
            <span class="px-1.5 py-0.2 rounded-full bg-white text-rose-700 text-[10px] font-black">{{ $socialHubBadge }}</span>
        </a>
    @endif
</div>
