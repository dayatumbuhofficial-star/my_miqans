@php
    $activePanel = $activePanel ?? 'miqans';
    $mode = $mode ?? 'login';

    $miqansUrl = $mode === 'register' ? url('/miqans/register') : url('/miqans/login');
    $creatorUrl = $mode === 'register' ? url('/creator/register') : url('/creator/login');

    $isMiqansActive = $activePanel === 'miqans';
    $isCreatorActive = $activePanel === 'creator';
@endphp

<div class="mb-5 space-y-3" data-auth-role-switcher="{{ $activePanel }}">
    <div class="grid grid-cols-2 gap-1.5 rounded-2xl bg-slate-100 dark:bg-white/5 p-1.5 border border-slate-200/80 dark:border-white/10">
        <a href="{{ $miqansUrl }}"
           aria-current="{{ $isMiqansActive ? 'page' : 'false' }}"
           class="group flex flex-col items-center justify-center text-center rounded-xl px-3 py-2.5 transition-all {{ $isMiqansActive ? 'bg-[#061E3A] text-white border border-[#D4AF37]/70 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-white/10 hover:text-[#061E3A] dark:hover:text-white border border-transparent' }}">
            <span class="text-xs sm:text-sm font-extrabold tracking-tight {{ $isMiqansActive ? 'text-[#F4D57B]' : 'text-[#061E3A] dark:text-slate-100' }}">
                MIQANS
            </span>
            <span class="mt-0.5 text-[10px] sm:text-[11px] font-medium leading-tight {{ $isMiqansActive ? 'text-slate-200' : 'text-slate-500 dark:text-slate-400' }}">
                Peserta &amp; Alumni
            </span>
        </a>

        <a href="{{ $creatorUrl }}"
           aria-current="{{ $isCreatorActive ? 'page' : 'false' }}"
           class="group flex flex-col items-center justify-center text-center rounded-xl px-3 py-2.5 transition-all {{ $isCreatorActive ? 'bg-[#061E3A] text-white border border-[#D4AF37]/70 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-white/10 hover:text-[#061E3A] dark:hover:text-white border border-transparent' }}">
            <span class="text-xs sm:text-sm font-extrabold tracking-tight {{ $isCreatorActive ? 'text-[#F4D57B]' : 'text-[#061E3A] dark:text-slate-100' }}">
                Kreator / Tutor
            </span>
            <span class="mt-0.5 text-[10px] sm:text-[11px] font-medium leading-tight {{ $isCreatorActive ? 'text-slate-200' : 'text-slate-500 dark:text-slate-400' }}">
                Jual Kelas &amp; E-Book
            </span>
        </a>
    </div>

    @if (session('error'))
        <div role="alert"
             class="rounded-xl border border-amber-300/80 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-500/40 px-3.5 py-2.5 text-xs font-medium text-amber-900 dark:text-amber-200 leading-relaxed">
            {{ session('error') }}
        </div>
    @endif
</div>
