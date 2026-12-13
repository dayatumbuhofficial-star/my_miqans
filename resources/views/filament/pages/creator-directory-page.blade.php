<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Quick Global Toggle: Wajibkan KTP Kreator -->
        <div class="rounded-2xl border border-[#D4AF37]/45 bg-amber-50/70 dark:bg-[#061E3A] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div>
                <p class="text-sm font-extrabold text-[#061E3A] dark:text-[#F4D57B]">🪪 Pengaturan Global: Wajibkan KTP Kreator</p>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    Saat aktif (ON), kreator wajib melengkapi NIK &amp; unggah foto KTP di halaman Profil Kreator sebelum mengajukan pencairan.
                </p>
            </div>
            <button type="button" wire:click="toggleRequireKtp"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold shadow transition shrink-0 {{ $requireKtp ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-slate-200 text-slate-700 hover:bg-slate-300' }}">
                Wajib KTP Kreator: {{ $requireKtp ? 'ON (Wajib)' : 'OFF (Opsional)' }}
            </button>
        </div>

        <!-- Banner Pengingat Pencairan Pending untuk Tim Keuangan -->
        <div class="rounded-2xl border {{ $pendingPayoutCount > 0 ? 'border-amber-300 bg-amber-50/80 dark:bg-amber-950/30 dark:border-amber-500/40' : 'border-slate-200 bg-white dark:bg-[#061E3A] dark:border-white/10' }} p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-sm">
            <div class="space-y-1">
                <div class="text-sm font-extrabold text-[#061E3A] dark:text-[#F4D57B] flex items-center gap-2">
                    <span>💳 Koordinasi Pencairan Bagi Hasil Kreator</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $pendingPayoutCount > 0 ? 'bg-amber-200 text-amber-900' : 'bg-slate-100 text-slate-600' }}">
                        {{ $pendingPayoutCount }} Pending
                    </span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    @if($pendingPayoutCount > 0)
                        Terdapat <strong>{{ $pendingPayoutCount }} pengajuan pencairan</strong> menunggu proses transfer oleh Tim Keuangan senilai <strong>Rp {{ number_format($pendingPayoutAmount, 0, ',', '.') }}</strong>.
                    @else
                        Saat ini tidak ada pengajuan pencairan Kreator yang menunggu diproses.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" wire:click="notifyFinanceTeam"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 shadow transition cursor-pointer">
                    🔔 Ingatkan Tim Keuangan
                </button>
                @if($canOpenFinance && $financePayoutUrl)
                    <a href="{{ $financePayoutUrl }}"
                       class="px-4 py-2 rounded-xl text-xs font-extrabold border border-[#D4AF37] bg-white dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-amber-50 transition">
                        Buka di Modul Keuangan →
                    </a>
                @endif
            </div>
        </div>

        <!-- KPI Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Kreator / Tutor</p>
                <p class="text-2xl font-extrabold text-[#061E3A] dark:text-white mt-1">{{ $kpi['total'] }}</p>
                <p class="text-[11px] text-slate-400">Terverifikasi: {{ $kpi['verified'] }} • Pending/Tangguh: {{ $kpi['pending_or_suspended'] }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-950/30 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Kreator Terverifikasi</p>
                <p class="text-2xl font-extrabold text-emerald-800 dark:text-emerald-200 mt-1">{{ $kpi['verified'] }}</p>
                <p class="text-[11px] text-emerald-600 dark:text-emerald-300">Aktif berjualan di Marketplace</p>
            </div>
            <div class="rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50/60 dark:bg-sky-950/30 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">Produk Digital Tayang</p>
                <p class="text-2xl font-extrabold text-sky-800 dark:text-sky-200 mt-1">{{ $kpi['published_products'] }}</p>
                <p class="text-[11px] text-sky-600 dark:text-sky-300">E-Learning &amp; E-Book aktif</p>
            </div>
            <div class="rounded-2xl border border-amber-200 dark:border-[#D4AF37]/40 bg-amber-50/60 dark:bg-[#061E3A] p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-800 dark:text-[#F4D57B]">Total Omzet Kreator</p>
                <p class="text-2xl font-extrabold text-[#061E3A] dark:text-[#F4D57B] mt-1">Rp {{ number_format($kpi['gross_revenue'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-amber-700 dark:text-slate-300">Akumulasi omzet bruto produk kreator</p>
            </div>
        </div>

        <!-- Filters & Table -->
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach (['all' => 'Semua', 'verified' => 'Terverifikasi', 'pending' => 'Pending', 'suspended' => 'Ditangguhkan'] as $val => $lbl)
                        <button type="button" wire:click="$set('statusFilter', '{{ $val }}')"
                                class="px-3 py-1.5 rounded-xl text-xs font-extrabold border transition {{ $statusFilter === $val ? 'bg-[#061E3A] text-[#F4D57B] border-[#D4AF37]' : 'bg-slate-50 dark:bg-white/5 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/10' }}">
                            {{ $lbl }}
                        </button>
                    @endforeach
                </div>

                <input type="search" wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama, email, WA, atau keahlian..."
                       class="w-full sm:w-72 rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3.5 py-2 text-xs text-slate-800 dark:text-white">
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                            <th class="py-2.5 px-3">Kreator / Tutor</th>
                            <th class="py-2.5 px-3">Profil &amp; KTP</th>
                            <th class="py-2.5 px-3">Info Bank</th>
                            <th class="py-2.5 px-3 text-right">Produk</th>
                            <th class="py-2.5 px-3 text-right">Pembeli</th>
                            <th class="py-2.5 px-3 text-right">Total Omzet</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse ($rows as $row)
                            @php $u = $row['user']; @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                                <td class="py-3 px-3">
                                    <p class="font-bold text-[#061E3A] dark:text-white">{{ $u->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $u->email }} • {{ $u->phone ?? '-' }}</p>
                                </td>
                                <td class="py-3 px-3 text-xs">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $row['has_ktp'] ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $row['has_ktp'] ? '✓ KTP Lengkap' : 'Belum KTP' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-xs">
                                    @if ($row['has_bank'])
                                        <span class="font-bold text-[#061E3A] dark:text-white">{{ $u->bank_name }}</span>
                                        <span class="block text-[11px] font-mono text-slate-500">{{ $u->bank_account_number }}</span>
                                    @else
                                        <span class="text-slate-400">Belum diisi</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-bold">{{ $row['published_count'] }}</td>
                                <td class="py-3 px-3 text-right font-bold">{{ $row['buyers_count'] }}</td>
                                <td class="py-3 px-3 text-right font-extrabold text-emerald-700 dark:text-emerald-400">
                                    Rp {{ number_format($row['gross_revenue'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3">
                                    @if ($row['status'] === 'verified')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Terverifikasi</span>
                                    @elseif ($row['status'] === 'pending')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Pending</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Ditangguhkan</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($row['status'] !== 'verified')
                                            <button type="button" wire:click="setCreatorStatus({{ $u->id }}, 'verified')"
                                                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-600 text-white hover:bg-emerald-700">
                                                Verifikasi
                                            </button>
                                        @else
                                            <button type="button" wire:click="setCreatorStatus({{ $u->id }}, 'suspended')"
                                                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-700 hover:bg-rose-200">
                                                Tangguhkan
                                            </button>
                                        @endif

                                        @if ($row['wa_url'])
                                            <a href="{{ $row['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                                               class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#061E3A] text-[#F4D57B] hover:brightness-110">
                                                💬 WA
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center text-slate-400">Belum ada kreator/tutor yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
