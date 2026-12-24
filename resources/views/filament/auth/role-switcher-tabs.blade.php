@php
    $activePanel = $activePanel ?? 'miqans';
    $mode = $mode ?? 'login';

    $redirectParam = request()->query('redirect');
    $redirectQuery = filled($redirectParam) ? ('?redirect=' . urlencode((string) $redirectParam)) : '';

    $miqansUrl = ($mode === 'register' ? url('/miqans/register') : url('/miqans/login')) . $redirectQuery;
    $creatorUrl = ($mode === 'register' ? url('/creator/register') : url('/creator/login')) . $redirectQuery;

    $isMiqansActive = $activePanel === 'miqans';
    $isCreatorActive = $activePanel === 'creator';
@endphp

<div class="mb-5 space-y-3" data-auth-role-switcher="{{ $activePanel }}">
    <div class="miqa-role-switcher-track grid grid-cols-2 gap-1.5 rounded-2xl p-1.5"
         style="background-color: #f1f5f9; border: 1px solid #e2e8f0;">
        <a href="{{ $miqansUrl }}"
           aria-current="{{ $isMiqansActive ? 'page' : 'false' }}"
           class="miqa-role-tab {{ $isMiqansActive ? 'is-active' : '' }} group flex flex-col items-center justify-center text-center rounded-xl px-3 py-2.5 transition-all"
           style="{{ $isMiqansActive ? 'background-color: #061E3A; color: #ffffff; border: 1px solid rgba(212, 175, 55, 0.75);' : 'background-color: transparent; color: #334155; border: 1px solid transparent;' }}">
            <span class="miqa-role-title text-xs sm:text-sm font-extrabold tracking-tight"
                  style="color: {{ $isMiqansActive ? '#F4D57B' : '#0f172a' }};">
                MIQANS
            </span>
            <span class="miqa-role-sub mt-0.5 text-[10px] sm:text-[11px] font-medium leading-tight"
                  style="color: {{ $isMiqansActive ? '#e2e8f0' : '#64748b' }};">
                Peserta &amp; Alumni
            </span>
        </a>

        <a href="{{ $creatorUrl }}"
           aria-current="{{ $isCreatorActive ? 'page' : 'false' }}"
           class="miqa-role-tab {{ $isCreatorActive ? 'is-active' : '' }} group flex flex-col items-center justify-center text-center rounded-xl px-3 py-2.5 transition-all"
           style="{{ $isCreatorActive ? 'background-color: #061E3A; color: #ffffff; border: 1px solid rgba(212, 175, 55, 0.75);' : 'background-color: transparent; color: #334155; border: 1px solid transparent;' }}">
            <span class="miqa-role-title text-xs sm:text-sm font-extrabold tracking-tight"
                  style="color: {{ $isCreatorActive ? '#F4D57B' : '#0f172a' }};">
                Kreator / Tutor
            </span>
            <span class="miqa-role-sub mt-0.5 text-[10px] sm:text-[11px] font-medium leading-tight"
                  style="color: {{ $isCreatorActive ? '#e2e8f0' : '#64748b' }};">
                Jual Kelas &amp; E-Book
            </span>
        </a>
    </div>

    @if (session('error'))
        <div role="alert"
             class="rounded-xl border border-amber-300/80 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-900 leading-relaxed">
            {{ session('error') }}
        </div>
    @endif
</div>
