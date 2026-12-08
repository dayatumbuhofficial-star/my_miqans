<div wire:poll.15s class="hidden sm:flex items-center gap-1.5 mr-2">
    @if($sppBadge)
        <a href="{{ url('/miqans/billing-invoices') }}"
           title="Tagihan SPP Belum Lunas"
           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-rose-600 text-white shadow hover:bg-rose-500 transition">
            <span>SPP</span>
            <span class="px-1.5 py-0.2 rounded-full bg-white text-rose-700 text-[10px] font-black">{{ $sppBadge }}</span>
        </a>
    @endif

    @if($communityBadge)
        <a href="{{ url('/miqans/community') }}"
           title="Pesan Chat Komunitas Belum Dibaca"
           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-rose-600 text-white shadow hover:bg-rose-500 transition">
            <span>💬</span>
            <span class="px-1.5 py-0.2 rounded-full bg-white text-rose-700 text-[10px] font-black">{{ $communityBadge }}</span>
        </a>
    @endif

    @if($socialHubBadge)
        <a href="{{ url('/miqans/social-hub') }}"
           title="Aktivitas Baru di Sosial Hub"
           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-rose-600 text-white shadow hover:bg-rose-500 transition">
            <span>✨</span>
            <span class="px-1.5 py-0.2 rounded-full bg-white text-rose-700 text-[10px] font-black">{{ $socialHubBadge }}</span>
        </a>
    @endif
</div>
