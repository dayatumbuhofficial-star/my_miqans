@php
    /** @var \App\Models\User|null $user */
    $user = auth()->user();
    if ($user) {
        app(\App\Services\NimGeneratorService::class)->ensureAssigned($user);
    }
    $activeEnrollment = $user?->enrollments()->with(['batch', 'product'])->latest('enrolled_at')->first();
    $batchLabel = $activeEnrollment?->batch?->name ?? ($activeEnrollment?->product?->name ?? 'Member MIQANS');
    $memberStatus = ($activeEnrollment && $activeEnrollment->status === 'graduated') ? 'Alumni MIQANS' : 'MIQANS Aktif';
@endphp

<x-filament-widgets::widget>
    @if ($user)
        <div class="rounded-2xl border-2 p-5 shadow-lg text-white flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.55);">
            <div class="flex items-center gap-4">
                <div class="h-14 w-14 rounded-2xl flex items-center justify-center font-extrabold text-lg shadow-md shrink-0"
                     style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 100%); color: #041428;">
                    MQ
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-extrabold text-white">{{ $user->name }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                              style="background-color: rgba(212, 175, 55, 0.2); color: #F4D57B;">
                            {{ $memberStatus }}
                        </span>
                    </div>
                    <div class="mt-1 text-xs text-slate-300 flex flex-wrap items-center gap-3">
                        <span>NIM: <strong class="font-mono" style="color: #F4D57B;">{{ $user->nim }}</strong></span>
                        <span>•</span>
                        <span>Program: <strong class="text-white">{{ $batchLabel }}</strong></span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ url('/miqans/student-id-card') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs shadow-md transition hover:brightness-110"
                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    <span>Lihat Kartu Digital & QR Code</span>
                </a>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
