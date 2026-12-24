@php
    /** @var \App\Models\User|null $user */
    $user = auth()->user();
    if ($user) {
        app(\App\Services\NimGeneratorService::class)->ensureAssigned($user);
    }

    $activeEnrollment = $user?->enrollments()->with(['batch', 'product'])->latest('enrolled_at')->first();
    $batchLabel = $activeEnrollment?->batch?->name ?? ($activeEnrollment?->product?->name ?? 'Member MIQANS');
    $memberStatus = ($activeEnrollment && $activeEnrollment->status === 'graduated') ? 'Alumni MIQANS' : 'MIQANS Aktif';

    $initials = $user
        ? collect(explode(' ', trim($user->name)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('')
        : 'MQ';
@endphp

<x-filament-widgets::widget>
    @if ($user)
        <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-xl text-white flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.6);">
            <div class="flex items-center gap-4 sm:gap-5">
                @if ($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}"
                         alt="{{ $user->name }}"
                         class="h-16 w-16 sm:h-20 sm:w-20 rounded-2xl object-cover border-2 shadow-lg shrink-0"
                         style="border-color: #D4AF37;">
                @else
                    <div class="h-16 w-16 sm:h-20 sm:w-20 rounded-2xl flex items-center justify-center font-extrabold text-xl sm:text-2xl shadow-lg shrink-0"
                         style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 100%); color: #041428;">
                        {{ $initials ?: 'MQ' }}
                    </div>
                @endif

                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-widest text-slate-300">Ahlan wa Sahlan,</span>
                        <span class="px-3 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider border"
                              style="background-color: rgba(212, 175, 55, 0.2); color: #F4D57B; border-color: rgba(212, 175, 55, 0.5);">
                            {{ $memberStatus }}
                        </span>
                    </div>

                    <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">
                        {{ $user->name }}
                    </h2>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-300">
                        <span>NIM: <strong class="font-mono tracking-wider" style="color: #F4D57B;">{{ $user->nim }}</strong></span>
                        <span>•</span>
                        <span>Program Aktif: <strong class="text-white">{{ $batchLabel }}</strong></span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
                <a href="{{ url('/miqans/student-id-card') }}"
                   class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl font-extrabold text-xs shadow-lg transition hover:brightness-110"
                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="6" y1="10" x2="10" y2="10"/><line x1="6" y1="14" x2="14" y2="14"/></svg>
                    <span>Kartu &amp; QR Saya</span>
                </a>

                <a href="{{ url('/') }}"
                   class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl font-bold text-xs bg-white/10 hover:bg-white/20 text-white border border-white/20 transition">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <span>Beranda / Katalog</span>
                </a>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
