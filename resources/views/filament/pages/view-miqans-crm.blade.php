<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Profile & LTV Header --}}
        <div class="rounded-2xl border border-[#D4AF37]/40 p-6 shadow-md text-white"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #08264A 100%);">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="px-3 py-0.5 rounded-full text-xs font-extrabold"
                              style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            {{ $member->nim ? "NIM: {$member->nim}" : 'MIQANS / Pembeli' }}
                        </span>
                        @if ($member->isAlumni())
                            <span class="px-3 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                ★ Alumni MIQANS
                            </span>
                        @endif
                    </div>
                    <h2 class="text-2xl font-extrabold">{{ $member->name }}</h2>
                    <p class="text-xs text-slate-300 mt-1">
                        Email: <strong>{{ $member->email }}</strong>
                        @if ($member->phone)
                            • WA/HP: <strong>{{ $member->phone }}</strong>
                        @endif
                        • Bergabung: {{ $member->created_at?->format('d M Y') }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 text-right">
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-300">Total LTV (Lunas)</span>
                        <span class="text-lg font-extrabold text-[#F4D57B]">Rp {{ number_format($ltvTotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-300">Tunggakan SPP</span>
                        <span class="text-lg font-extrabold {{ $unpaidSppTotal > 0 ? 'text-rose-300' : 'text-emerald-300' }}">
                            Rp {{ number_format($unpaidSppTotal, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Daftar Kelas & Produk Digital --}}
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">📚 Daftar Kelas &amp; Produk Digital</h3>
                @if ($member->enrollments->isEmpty())
                    <p class="text-xs text-slate-500">Belum terdaftar pada kelas atau produk digital.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($member->enrollments as $enr)
                            <div class="rounded-xl border border-slate-100 dark:border-white/10 p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm font-bold text-[#061E3A] dark:text-white">
                                        {{ $enr->product?->name ?? '-' }}
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-300">
                                        {{ $enr->product?->parent_type_label }}
                                        @if ($enr->batch)
                                            • {{ $enr->batch->name }}
                                        @endif
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                    {{ $enr->status }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Riwayat Pesanan --}}
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">🛒 Riwayat Pesanan</h3>
                @if ($member->orders->isEmpty())
                    <p class="text-xs text-slate-500">Belum ada riwayat pesanan.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($member->orders->sortByDesc('created_at') as $ord)
                            <div class="rounded-xl border border-slate-100 dark:border-white/10 p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <div class="font-mono text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                        {{ $ord->order_number }}
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-300">
                                        {{ $ord->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') }}
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-extrabold text-[#061E3A] dark:text-white">
                                        Rp {{ number_format((float) $ord->grand_total, 0, ',', '.') }}
                                    </div>
                                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ $ord->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $ord->payment_status }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Daftar Tagihan SPP --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">💳 Daftar Tagihan SPP Bulanan</h3>
            @if ($member->billingInvoices->isEmpty())
                <p class="text-xs text-slate-500">Tidak ada jadwal tagihan SPP untuk peserta ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-xs uppercase text-slate-500">
                                <th class="py-2 px-3">Invoice</th>
                                <th class="py-2 px-3">Program / Batch</th>
                                <th class="py-2 px-3">Bulan</th>
                                <th class="py-2 px-3 text-right">Nominal</th>
                                <th class="py-2 px-3">Jatuh Tempo</th>
                                <th class="py-2 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach ($member->billingInvoices->sortBy('due_date') as $inv)
                                <tr>
                                    <td class="py-2.5 px-3 font-mono text-xs font-bold">{{ $inv->invoice_number }}</td>
                                    <td class="py-2.5 px-3 text-xs">
                                        {{ $inv->enrollment?->product?->name ?? '-' }}
                                        @if ($inv->enrollment?->batch)
                                            ({{ $inv->enrollment->batch->name }})
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-xs font-semibold">Bulan ke-{{ $inv->month_number }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-xs">{{ $inv->due_date?->format('d M Y') }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $inv->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($inv->status === 'overdue' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900') }}">
                                            {{ $inv->status }}
                                        </span>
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
