<x-filament-panels::page>
    <div class="space-y-8">
        {{-- Section 1: Profil & Identitas Kreator --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">👤 Profil & Identitas Kreator</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300">
                        Lengkapi biodata Anda agar tampil profesional di halaman detail produk digital Anda.
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $requireKtp ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700' }}">
                    Verifikasi KTP: {{ $requireKtp ? 'Wajib' : 'Opsional' }}
                </span>
            </div>

            <form wire:submit="saveProfile" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Nama Lengkap Kreator <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="name"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                        @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Spesialisasi / Bidang Keahlian</label>
                        <input type="text" wire:model="creator_specialty" placeholder="Contoh: Public Speaking, Desain Dakwah, Digital Marketing"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                        @error('creator_specialty') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Bio Singkat Kreator</label>
                        <textarea wire:model="creator_bio" rows="3" placeholder="Ceritakan pengalaman dan karya Anda..."
                                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white"></textarea>
                        @error('creator_bio') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Foto Profil (Opsional)</label>
                        <input type="file" wire:model="avatar" accept="image/*"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-slate-600 dark:text-slate-200">
                        @error('avatar') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">
                            Nomor KTP / NIK
                            @if ($requireKtp) <span class="text-rose-500">*</span> @else <span class="text-slate-400">(Opsional)</span> @endif
                        </label>
                        <input type="text" wire:model="ktp_number" placeholder="16 digit NIK KTP"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                        @error('ktp_number') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">
                            Upload Foto KTP
                            @if ($requireKtp) <span class="text-rose-500">*</span> @else <span class="text-slate-400">(Opsional)</span> @endif
                        </label>
                        <input type="file" wire:model="ktp_image" accept="image/*"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-slate-600 dark:text-slate-200">
                        @if ($user?->ktp_image_path)
                            <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-1">✓ Foto KTP sudah tersimpan.</p>
                        @endif
                        @error('ktp_image') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <button type="submit"
                            class="px-6 py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow transition hover:brightness-110"
                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        💾 Simpan Profil Kreator
                    </button>
                </div>
            </form>
        </div>

        {{-- Section 2: Rekening Bank & Pengajuan Pencairan (Withdraw) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <div class="rounded-xl p-4 text-white" style="background: linear-gradient(135deg, #041428 0%, #061E3A 100%); border: 1px solid rgba(212,175,55,0.5);">
                    <span class="block text-[11px] uppercase text-[#F4D57B] font-bold">Saldo Bisa Dicairkan</span>
                    <span class="text-2xl font-extrabold text-white">Rp {{ number_format($availableBalance, 0, ',', '.') }}</span>
                    <span class="block text-[11px] text-slate-300 mt-0.5">Minimal pencairan Rp {{ number_format($minPayout, 0, ',', '.') }}</span>
                </div>

                <form wire:submit="requestWithdraw" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Bank / E-Wallet</label>
                        <input type="text" wire:model="bank_name" placeholder="Contoh: Bank BSI / BCA / Mandiri"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                        @error('bank_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nomor Rekening</label>
                        <input type="text" wire:model="bank_account_number" placeholder="Contoh: 7123456789"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                        @error('bank_account_number') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Pemilik Rekening</label>
                        <input type="text" wire:model="bank_account_name" placeholder="Sesuai buku tabungan"
                               class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                        @error('bank_account_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="button" wire:click="saveBankAccount"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-slate-200 transition">
                            Simpan Rekening
                        </button>
                        <button type="submit"
                                class="flex-1 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold shadow transition hover:brightness-110"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            💸 Ajukan Pencairan
                        </button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">📄 Riwayat Pencairan Kreator</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                            <tr>
                                <th class="py-2 pr-3">No. Pencairan</th>
                                <th class="py-2 pr-3">Nominal</th>
                                <th class="py-2 pr-3">Rekening</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($payouts as $payout)
                                <tr>
                                    <td class="py-2.5 pr-3 font-mono font-bold text-[#061E3A] dark:text-white">{{ $payout->payout_number }}</td>
                                    <td class="py-2.5 pr-3 font-extrabold text-[#061E3A] dark:text-[#F4D57B]">Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}</td>
                                    <td class="py-2.5 pr-3 text-xs text-slate-500 dark:text-slate-300">{{ $payout->bank_name }} — {{ $payout->bank_account_number }}</td>
                                    <td class="py-2.5">
                                        @if ($payout->status === 'paid')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Ditransfer</span>
                                        @elseif ($payout->status === 'rejected')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Ditolak</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-xs text-slate-400">Belum ada riwayat pencairan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Section 3: Riwayat Penjualan & Bagi Hasil --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">📊 Riwayat Penjualan Produk Saya</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                        <tr>
                            <th class="py-2.5 pr-3">Tanggal</th>
                            <th class="py-2.5 pr-3">Produk</th>
                            <th class="py-2.5 pr-3">Omzet Bruto</th>
                            <th class="py-2.5 pr-3">Fee Platform</th>
                            <th class="py-2.5 pr-3">Bagian Kreator</th>
                            <th class="py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse ($earnings as $earning)
                            <tr>
                                <td class="py-2.5 pr-3 text-xs text-slate-500 dark:text-slate-300">{{ $earning->created_at?->format('d M Y') }}</td>
                                <td class="py-2.5 pr-3 font-bold text-[#061E3A] dark:text-white">{{ $earning->product?->name ?? 'Produk' }}</td>
                                <td class="py-2.5 pr-3 text-slate-600 dark:text-slate-300">Rp {{ number_format((float) $earning->gross_amount, 0, ',', '.') }}</td>
                                <td class="py-2.5 pr-3 text-xs text-rose-500">-{{ rtrim(rtrim(number_format((float) $earning->platform_fee_percent, 2, '.', ''), '0'), '.') }}%</td>
                                <td class="py-2.5 pr-3 font-extrabold text-emerald-600 dark:text-emerald-400">+Rp {{ number_format((float) $earning->net_creator_amount, 0, ',', '.') }}</td>
                                <td class="py-2.5">
                                    @if ($earning->status === 'paid')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Dicairkan</span>
                                    @elseif ($earning->payout_id)
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-sky-100 text-sky-800">Proses Withdraw</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Siap Dicairkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-xs text-slate-400">Belum ada penjualan produk digital.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
