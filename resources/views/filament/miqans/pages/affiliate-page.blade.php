<x-filament-panels::page>
    <div class="space-y-6" x-data="{ copiedKey: null }">
        {{-- Executive Header Banner --}}
        <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-xl text-white flex flex-col lg:flex-row lg:items-center justify-between gap-5"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
            <div class="space-y-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#D4AF37] text-[#041428] shadow">
                    🤝 Program Affiliate MIQANS
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-white">
                    Bagikan Kebaikan & Dapatkan Komisi Setiap Pendaftaran
                </h2>
                <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                    Bagikan tautan referral Anda ke teman, keluarga, atau media sosial. Sistem otomatis melacak pengunjung selama <strong class="text-[#F4D57B]">30 hari</strong> dan mencatat komisi saat transaksi lunas.
                </p>
            </div>

            <div class="rounded-2xl bg-white/10 border border-[#D4AF37]/40 p-4 min-w-[260px] space-y-2">
                <span class="block text-[10px] uppercase tracking-wider text-slate-300">Kode Referral Anda</span>
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-lg font-extrabold text-[#F4D57B]">{{ $affiliateCode }}</span>
                    <button type="button"
                            @click="navigator.clipboard.writeText('{{ $mainReferralLink }}'); copiedKey = 'main'"
                            class="px-3 py-1.5 rounded-lg text-xs font-extrabold shadow transition hover:brightness-110"
                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        <span x-text="copiedKey === 'main' ? '✓ Disalin!' : 'Salin Link Utama'">Salin Link Utama</span>
                    </button>
                </div>
                <p class="text-[11px] font-mono text-slate-300 truncate">{{ $mainReferralLink }}</p>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Komisi Diperoleh</span>
                <p class="mt-2 text-2xl font-extrabold text-[#061E3A] dark:text-white">
                    Rp {{ number_format($totalEarned, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-400">Akumulasi seluruh komisi valid</span>
            </div>

            <div class="rounded-2xl border-2 p-5 shadow-sm text-white"
                 style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                <span class="text-xs font-bold uppercase tracking-wider text-[#F4D57B]">Saldo Bisa Dicairkan</span>
                <p class="mt-2 text-2xl font-extrabold text-white">
                    Rp {{ number_format($availableBalance, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-300">Minimal pencairan Rp {{ number_format($minPayout, 0, ',', '.') }}</span>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Pembeli Referral</span>
                <p class="mt-2 text-2xl font-extrabold text-[#061E3A] dark:text-white">
                    {{ number_format($totalBuyers, 0, ',', '.') }} Orang
                </p>
                <span class="text-[11px] text-slate-400">Pembeli lunas melalui tautan Anda</span>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Sudah Dicairkan</span>
                <p class="mt-2 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                    Rp {{ number_format($totalPaidOut, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-400">Telah ditransfer ke rekening Anda</span>
            </div>
        </div>

        {{-- Link Referral per Produk/Kelas --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">🔗 Link Referral per Produk & Kelas</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300">Pilih produk tertentu untuk dibagikan langsung ke calon peserta.</p>
                </div>
                @php
                    $mainWaText = urlencode("Assalamu'alaikum! Yuk belajar bareng di My MIQANS — Akademi Retorika & Dakwah. Daftar lewat link ini ya: {$mainReferralLink}");
                @endphp
                <a href="https://wa.me/?text={{ $mainWaText }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-sm">
                    <span>💬 Bagikan Link Utama ke WA</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                        <tr>
                            <th class="py-3 pr-4">Produk / Program</th>
                            <th class="py-3 pr-4">Harga</th>
                            <th class="py-3 pr-4">Komisi Affiliate</th>
                            <th class="py-3 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse ($products as $product)
                            @php
                                $productRefLink = route('storefront.show', $product->slug) . '?ref=' . $affiliateCode;
                                $waShare = 'https://wa.me/?text=' . urlencode("Assalamu'alaikum! Rekomendasi program {$product->name} di My MIQANS. Cek detail & daftar lewat link ini ya: {$productRefLink}");
                            @endphp
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-bold text-[#061E3A] dark:text-white">{{ $product->name }}</p>
                                    <span class="text-[11px] text-slate-400">{{ $product->parent_type_label }}</span>
                                </td>
                                <td class="py-3 pr-4 font-semibold text-slate-700 dark:text-slate-200">
                                    Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                </td>
                                <td class="py-3 pr-4">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-900">
                                        @if ($product->affiliate_commission_type === 'fixed')
                                            Rp {{ number_format((float) $product->affiliate_commission_value, 0, ',', '.') }} / transaksi
                                        @else
                                            {{ rtrim(rtrim(number_format((float) $product->affiliate_commission_value, 2, '.', ''), '0'), '.') }}%
                                        @endif
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                @click="navigator.clipboard.writeText('{{ $productRefLink }}'); copiedKey = 'prod-{{ $product->id }}'"
                                                class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]/50 hover:brightness-110 transition">
                                            <span x-text="copiedKey === 'prod-{{ $product->id }}' ? '✓ Disalin!' : 'Salin Link'">Salin Link</span>
                                        </button>
                                        <a href="{{ $waShare }}" target="_blank" rel="noopener noreferrer"
                                           class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                            Bagikan ke WA
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-xs text-slate-400">Belum ada produk affiliate aktif saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pengajuan Pencairan (Withdraw) & Riwayat Payout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">🏦 Rekening & Pencairan Saldo</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">
                        Atur rekening bank penerima dan ajukan pencairan saldo komisi Anda (minimal Rp {{ number_format($minPayout, 0, ',', '.') }}).
                    </p>
                </div>

                <form wire:submit="requestWithdraw" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Bank / E-Wallet</label>
                        <input type="text" wire:model="bank_name" placeholder="Contoh: Bank BSI / BCA / Mandiri"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                        @error('bank_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nomor Rekening</label>
                        <input type="text" wire:model="bank_account_number" placeholder="Contoh: 7123456789"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                        @error('bank_account_number') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Pemilik Rekening</label>
                        <input type="text" wire:model="bank_account_name" placeholder="Sesuai buku tabungan"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                        @error('bank_account_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button" wire:click="saveBankAccount"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-slate-200 dark:hover:bg-white/20 transition">
                            Simpan Rekening
                        </button>

                        <button type="submit"
                                class="flex-1 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold shadow transition hover:brightness-110"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            💸 Ajukan Pencairan Saldo
                        </button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">📄 Riwayat Pengajuan Pencairan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">Pantau status verifikasi dan transfer komisi Anda.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                            <tr>
                                <th class="py-2.5 pr-3">No. Pengajuan</th>
                                <th class="py-2.5 pr-3">Nominal</th>
                                <th class="py-2.5 pr-3">Rekening</th>
                                <th class="py-2.5 pr-3">Status</th>
                                <th class="py-2.5">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($payouts as $payout)
                                <tr>
                                    <td class="py-2.5 pr-3 font-mono font-bold text-[#061E3A] dark:text-white">{{ $payout->payout_number }}</td>
                                    <td class="py-2.5 pr-3 font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                        Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 pr-3 text-xs text-slate-600 dark:text-slate-300">
                                        {{ $payout->bank_name }} — {{ $payout->bank_account_number }}
                                        @if ($payout->notes)
                                            <span class="block text-[11px] text-slate-400 italic">{{ $payout->notes }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        @if ($payout->status === 'paid')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Sudah Ditransfer</span>
                                        @elseif ($payout->status === 'rejected')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Ditolak</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Menunggu Proses</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-xs text-slate-500 dark:text-slate-300">
                                        {{ $payout->created_at?->format('d M Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-xs text-slate-400">Belum ada riwayat pengajuan pencairan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Riwayat Komisi Masuk --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <div>
                <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">💰 Riwayat Komisi Masuk</h3>
                <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">Setiap transaksi lunas dari tautan referral Anda tercatat otomatis di sini.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                        <tr>
                            <th class="py-2.5 pr-3">Tanggal</th>
                            <th class="py-2.5 pr-3">Pembeli</th>
                            <th class="py-2.5 pr-3">Produk / Kelas</th>
                            <th class="py-2.5 pr-3">Nilai Transaksi</th>
                            <th class="py-2.5 pr-3">Komisi Anda</th>
                            <th class="py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse ($commissions as $commission)
                            @php
                                $productNames = $commission->order?->items?->map(fn ($item) => $item->product?->name)->filter()->implode(', ') ?: 'Program MIQANS';
                                $maskedBuyer = \App\Services\AffiliateCommissionService::maskName($commission->buyerUser?->name);
                            @endphp
                            <tr>
                                <td class="py-3 pr-3 text-xs text-slate-500 dark:text-slate-300">
                                    {{ $commission->created_at?->format('d M Y') }}
                                </td>
                                <td class="py-3 pr-3 font-semibold text-[#061E3A] dark:text-white">
                                    {{ $maskedBuyer }}
                                </td>
                                <td class="py-3 pr-3 text-slate-600 dark:text-slate-200">
                                    {{ $productNames }}
                                </td>
                                <td class="py-3 pr-3 text-slate-600 dark:text-slate-300">
                                    Rp {{ number_format((float) $commission->order_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 pr-3 font-extrabold text-emerald-600 dark:text-emerald-400">
                                    +Rp {{ number_format((float) $commission->commission_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3">
                                    @if ($commission->status === 'paid')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Dicairkan</span>
                                    @elseif ($commission->status === 'cancelled')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Dibatalkan</span>
                                    @elseif ($commission->payout_id)
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-sky-100 text-sky-800">Proses Withdraw</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Siap Dicairkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-xs text-slate-400">
                                    Belum ada komisi masuk. Bagikan link referral Anda untuk mulai mendapatkan komisi!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
