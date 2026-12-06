<x-filament-widgets::widget>
    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">📊 Analitik Performa Produk Digital Saya</h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Perbandingan jumlah pembeli, omzet bruto, bagian kreator, dan status approval tiap produk Anda.</p>
            </div>
            <a href="{{ url('/creator/products/create') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                <span>+ Buat Produk Digital</span>
            </a>
        </div>

        @if ($rows->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 dark:border-white/15 p-8 text-center text-xs text-slate-500 dark:text-slate-300">
                Belum ada produk digital. Klik <strong>+ Buat Produk Digital</strong> untuk mulai menjual E-Learning atau E-Book Anda di My MIQANS.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                        <tr>
                            <th class="py-3 pr-4">Produk Digital</th>
                            <th class="py-3 pr-4">Pembeli</th>
                            <th class="py-3 pr-4">Omzet Bruto</th>
                            <th class="py-3 pr-4">Bagian Kreator</th>
                            <th class="py-3 pr-4">Status Approval</th>
                            <th class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @foreach ($rows as $row)
                            @php $p = $row['product']; @endphp
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-bold text-[#061E3A] dark:text-white">{{ $p->name }}</p>
                                    <span class="text-[11px] text-slate-400">
                                        {{ $p->category?->name ?? 'E-Learning / E-Book' }} • {{ $p->learning_sessions_count }} Modul • Rp {{ number_format((float) $p->price, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4 font-bold text-[#061E3A] dark:text-white">{{ $row['buyers_count'] }}</td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-200">Rp {{ number_format($row['gross_revenue'], 0, ',', '.') }}</td>
                                <td class="py-3 pr-4 font-extrabold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($row['net_creator'], 0, ',', '.') }}</td>
                                <td class="py-3 pr-4">
                                    @if ($p->approval_status === 'approved')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Tayang</span>
                                    @elseif ($p->approval_status === 'pending_review')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Menunggu Review</span>
                                    @elseif ($p->approval_status === 'rejected')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Perlu Revisi</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-slate-100 text-slate-700">Draft</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ $row['edit_url'] }}" class="text-xs font-extrabold text-[#C89B2B] dark:text-[#F4D57B] hover:underline">
                                        Kelola →
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
