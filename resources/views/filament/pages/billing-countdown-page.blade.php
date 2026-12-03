<x-filament-panels::page>
    <div class="space-y-6">
        {{-- 4 Summary Countdown Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <button type="button" wire:click="$set('countdownRange', 'overdue')"
                    class="text-left rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-rose-50/80 dark:bg-rose-950/40 p-5 shadow-sm hover:brightness-95 transition">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">Overdue (Terlambat)</div>
                <div class="text-3xl font-extrabold text-rose-800 dark:text-rose-200 mt-1">{{ $summary['overdue'] }}</div>
                <div class="text-[11px] text-rose-600 dark:text-rose-300 mt-1">Tagihan melewati jatuh tempo</div>
            </button>

            <button type="button" wire:click="$set('countdownRange', 'h0_h3')"
                    class="text-left rounded-2xl border border-red-200 dark:border-red-500/30 bg-red-50/80 dark:bg-red-950/40 p-5 shadow-sm hover:brightness-95 transition">
                <div class="text-xs font-bold uppercase tracking-wider text-red-700 dark:text-red-300">Hari H (0 Hari)</div>
                <div class="text-3xl font-extrabold text-red-800 dark:text-red-200 mt-1">{{ $summary['h0'] }}</div>
                <div class="text-[11px] text-red-600 dark:text-red-300 mt-1">Jatuh tempo tepat hari ini</div>
            </button>

            <button type="button" wire:click="$set('countdownRange', 'h0_h3')"
                    class="text-left rounded-2xl border border-orange-200 dark:border-orange-500/30 bg-orange-50/80 dark:bg-orange-950/40 p-5 shadow-sm hover:brightness-95 transition">
                <div class="text-xs font-bold uppercase tracking-wider text-orange-700 dark:text-orange-300">H-1 s/d H-3</div>
                <div class="text-3xl font-extrabold text-orange-800 dark:text-orange-200 mt-1">{{ $summary['h1_h3'] }}</div>
                <div class="text-[11px] text-orange-600 dark:text-orange-300 mt-1">Prioritas tinggi menjelang jatuh tempo</div>
            </button>

            <button type="button" wire:click="$set('countdownRange', 'h4_h7')"
                    class="text-left rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50/80 dark:bg-sky-950/40 p-5 shadow-sm hover:brightness-95 transition">
                <div class="text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">H-4 s/d H-7</div>
                <div class="text-3xl font-extrabold text-sky-800 dark:text-sky-200 mt-1">{{ $summary['h4_h7'] }}</div>
                <div class="text-[11px] text-sky-600 dark:text-sky-300 mt-1">Pengingat awal 4-7 hari sebelum jatuh tempo</div>
            </button>
        </div>

        {{-- Filters & Countdown Table --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-white/10 pb-4">
                <div>
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                        ⏳ Daftar Tagihan SPP Urut Paling Mendesak
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300">
                        Menampilkan tagihan belum lunas untuk Kelas Full Stack &amp; Short Class Cicilan dengan tombol pengingat Email &amp; WhatsApp 1 klik.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <select wire:model.live="countdownRange"
                            class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                        @foreach ($rangeOptions as $val => $label)
                            <option value="{{ $val }}" class="text-slate-900">{{ $label }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="productFilter"
                            class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                        <option value="" class="text-slate-900">Semua Program</option>
                        @foreach ($products as $pid => $pname)
                            <option value="{{ $pid }}" class="text-slate-900">{{ $pname }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="batchFilter"
                            class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                        <option value="" class="text-slate-900">Semua Batch</option>
                        @foreach ($batches as $bid => $bname)
                            <option value="{{ $bid }}" class="text-slate-900">{{ $bname }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($invoices->isEmpty())
                <div class="py-12 text-center text-sm text-slate-500 dark:text-slate-300">
                    Alhamdulillah, tidak ada tagihan SPP yang sesuai dengan filter rentang hitung mundur ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                                <th class="py-2.5 px-3">Countdown</th>
                                <th class="py-2.5 px-3">Murid &amp; NIM</th>
                                <th class="py-2.5 px-3">Program / Batch</th>
                                <th class="py-2.5 px-3">Bulan</th>
                                <th class="py-2.5 px-3 text-right">Nominal</th>
                                <th class="py-2.5 px-3">Jatuh Tempo</th>
                                <th class="py-2.5 px-3">Pengingat Terakhir</th>
                                <th class="py-2.5 px-3 text-right">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach ($invoices as $invoice)
                                @php
                                    $meta = $invoice->countdownMeta($today);
                                    $waUrl = $invoice->whatsappReminderUrl();
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5 transition">
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold {{ $meta['badge_classes'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </td>

                                    <td class="py-3 px-3">
                                        <div class="font-bold text-[#061E3A] dark:text-white">{{ $invoice->user?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-300 font-mono">
                                            {{ $invoice->user?->nim ?? 'No NIM' }} • {{ $invoice->user?->email }}
                                        </div>
                                    </td>

                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-xs text-[#061E3A] dark:text-white">
                                            {{ $invoice->enrollment?->product?->name ?? '-' }}
                                        </div>
                                        @if ($invoice->enrollment?->batch)
                                            <div class="text-[11px] text-amber-700 dark:text-amber-300">
                                                {{ $invoice->enrollment->batch->name }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap text-xs font-semibold">
                                        Bulan ke-{{ $invoice->month_number }}
                                        <div class="text-[10px] font-mono text-slate-400">{{ $invoice->invoice_number }}</div>
                                    </td>

                                    <td class="py-3 px-3 text-right whitespace-nowrap font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                        Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap text-xs">
                                        {{ $invoice->due_date?->format('d M Y') }}
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap text-xs text-slate-500 dark:text-slate-300">
                                        {{ $invoice->latestReminderLabel() }}
                                    </td>

                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    wire:click="sendSingleReminder({{ $invoice->id }})"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 transition">
                                                ✉ Email
                                            </button>

                                            @if ($waUrl)
                                                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                                   class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition">
                                                    💬 Chat WA
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
