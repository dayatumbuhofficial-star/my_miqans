@props([
    'preset' => 'all',
    'fromMonth' => null,
    'fromYear' => null,
    'toMonth' => null,
    'toYear' => null,
    'dateFrom' => null,
    'dateUntil' => null,
    'activeLabel' => null,
    'presetModel' => 'datePreset',
    'fromMonthModel' => 'dateFromMonth',
    'fromYearModel' => 'dateFromYear',
    'toMonthModel' => 'dateToMonth',
    'toYearModel' => 'dateToYear',
    'dateFromModel' => 'dateFrom',
    'dateUntilModel' => 'dateUntil',
    'dark' => false,
    'title' => null,
])

@php
    $presets = [
        'all' => 'Semua Waktu',
        'today' => 'Hari Ini',
        '7d' => '7 Hari',
        '30d' => '30 Hari',
        'month_to_date' => 'Month-to-Date',
        'last_month' => 'Bulan Lalu',
        'month_to_month' => 'Month-to-Month',
        'date_to_date' => 'Date-to-Date',
    ];
    $months = \App\Support\AdminDateFilter::monthOptions();
    $years = \App\Support\AdminDateFilter::yearOptions();
@endphp

<div class="rounded-2xl {{ $dark ? 'bg-white/5 border border-white/10 p-3.5' : 'bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-white/10 p-4 shadow-sm' }} space-y-3">
    @if($title)
        <div class="text-[11px] font-bold uppercase tracking-wider {{ $dark ? 'text-slate-300' : 'text-slate-400' }}">{{ $title }}</div>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach($presets as $key => $label)
                <button
                    type="button"
                    wire:click="$set('{{ $presetModel }}', '{{ $key }}')"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $preset === $key
                        ? 'bg-[#D4AF37] text-[#041428] shadow-sm'
                        : ($dark
                            ? 'bg-white/10 text-slate-200 hover:bg-white/20'
                            : 'bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-white/20') }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if($activeLabel)
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold {{ $dark ? 'bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/30' : 'bg-amber-50 text-[#061E3A] border border-amber-200' }}">
                <span>📅</span>
                <span>{{ $activeLabel }}</span>
            </span>
        @else
            <span class="text-[11px] font-semibold {{ $dark ? 'text-slate-300' : 'text-slate-400' }}">
                📅 Periode: Semua Waktu
            </span>
        @endif
    </div>

    @if($preset === 'month_to_month')
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2 border-t {{ $dark ? 'border-white/10' : 'border-slate-100 dark:border-white/10' }}">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider {{ $dark ? 'text-slate-300' : 'text-slate-500' }} mb-1">Dari Bulan</label>
                <select wire:model.live="{{ $fromMonthModel }}"
                        class="w-full rounded-xl text-xs font-semibold px-2.5 py-2 {{ $dark ? 'bg-[#041428] border-white/20 text-white' : 'bg-slate-50 dark:bg-[#041428] border-slate-200 dark:border-white/15 text-slate-800 dark:text-white' }} border focus:border-[#D4AF37] focus:ring-0">
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider {{ $dark ? 'text-slate-300' : 'text-slate-500' }} mb-1">Dari Tahun</label>
                <select wire:model.live="{{ $fromYearModel }}"
                        class="w-full rounded-xl text-xs font-semibold px-2.5 py-2 {{ $dark ? 'bg-[#041428] border-white/20 text-white' : 'bg-slate-50 dark:bg-[#041428] border-slate-200 dark:border-white/15 text-slate-800 dark:text-white' }} border focus:border-[#D4AF37] focus:ring-0">
                    @foreach($years as $yNum => $yLabel)
                        <option value="{{ $yNum }}">{{ $yLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider {{ $dark ? 'text-slate-300' : 'text-slate-500' }} mb-1">Sampai Bulan</label>
                <select wire:model.live="{{ $toMonthModel }}"
                        class="w-full rounded-xl text-xs font-semibold px-2.5 py-2 {{ $dark ? 'bg-[#041428] border-white/20 text-white' : 'bg-slate-50 dark:bg-[#041428] border-slate-200 dark:border-white/15 text-slate-800 dark:text-white' }} border focus:border-[#D4AF37] focus:ring-0">
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider {{ $dark ? 'text-slate-300' : 'text-slate-500' }} mb-1">Sampai Tahun</label>
                <select wire:model.live="{{ $toYearModel }}"
                        class="w-full rounded-xl text-xs font-semibold px-2.5 py-2 {{ $dark ? 'bg-[#041428] border-white/20 text-white' : 'bg-slate-50 dark:bg-[#041428] border-slate-200 dark:border-white/15 text-slate-800 dark:text-white' }} border focus:border-[#D4AF37] focus:ring-0">
                    @foreach($years as $yNum => $yLabel)
                        <option value="{{ $yNum }}">{{ $yLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @elseif($preset === 'date_to_date')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t {{ $dark ? 'border-white/10' : 'border-slate-100 dark:border-white/10' }}">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider {{ $dark ? 'text-slate-300' : 'text-slate-500' }} mb-1">Dari Tanggal</label>
                <input type="date" wire:model.live="{{ $dateFromModel }}"
                       class="w-full rounded-xl text-xs font-semibold px-3 py-2 {{ $dark ? 'bg-[#041428] border-white/20 text-white' : 'bg-slate-50 dark:bg-[#041428] border-slate-200 dark:border-white/15 text-slate-800 dark:text-white' }} border focus:border-[#D4AF37] focus:ring-0" />
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider {{ $dark ? 'text-slate-300' : 'text-slate-500' }} mb-1">Sampai Tanggal</label>
                <input type="date" wire:model.live="{{ $dateUntilModel }}"
                       class="w-full rounded-xl text-xs font-semibold px-3 py-2 {{ $dark ? 'bg-[#041428] border-white/20 text-white' : 'bg-slate-50 dark:bg-[#041428] border-slate-200 dark:border-white/15 text-slate-800 dark:text-white' }} border focus:border-[#D4AF37] focus:ring-0" />
            </div>
        </div>
    @endif
</div>
