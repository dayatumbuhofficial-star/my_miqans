<x-filament-panels::page>
    <div class="space-y-6">
        {{-- SECTION 1: PROMO HARGA CORET / DISKON % --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <div>
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">🏷️ Promo Harga Coret &amp; Diskon Produk Digital Saya</h3>
                <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">
                    Isi <strong>Harga Coret (Normal)</strong> lebih tinggi dari <strong>Harga Jual Aktif</strong> agar badge <code>HEMAT %</code> otomatis tampil di halaman produk, Toko Kreator, dan Link Bio Anda.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-[#041428] text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-100 dark:border-white/10">
                        <tr>
                            <th class="px-4 py-3 font-extrabold">Produk Digital</th>
                            <th class="px-4 py-3 font-extrabold">Harga Jual Aktif (Rp)</th>
                            <th class="px-4 py-3 font-extrabold">Harga Coret / Normal (Rp)</th>
                            <th class="px-4 py-3 font-extrabold">Status Diskon</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse($products as $prod)
                            <tr>
                                <td class="px-4 py-3 font-bold text-[#061E3A] dark:text-white">
                                    {{ $prod->name }}
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" wire:model="productPromos.{{ $prod->id }}.price" min="0"
                                           class="w-36 rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-1.5 text-xs font-bold">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" wire:model="productPromos.{{ $prod->id }}.compare_at_price" min="0" placeholder="Opsional"
                                           class="w-36 rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-1.5 text-xs">
                                </td>
                                <td class="px-4 py-3">
                                    @if($prod->discountPercent() > 0)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700">
                                            HEMAT {{ $prod->discountPercent() }}%
                                        </span>
                                    @else
                                        <span class="text-slate-400">Harga Normal</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                    <button type="button" wire:click="saveProductPromo({{ $prod->id }})"
                                            class="px-3.5 py-1.5 rounded-xl text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] transition">
                                        Simpan
                                    </button>
                                    @if($prod->compare_at_price)
                                        <button type="button" wire:click="clearProductPromo({{ $prod->id }})"
                                                class="px-2.5 py-1.5 rounded-xl text-[11px] font-bold bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                                            Reset
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada produk digital. Tambahkan produk di menu Produk Digital Saya.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SECTION 2: KODE KUPON PROMO KREATOR --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">🎟️ Buat Kode Kupon Toko</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">Kupon ini hanya berlaku untuk produk digital milik toko Anda saat checkout.</p>
                </div>

                <form wire:submit="createCoupon" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold mb-1">Kode Kupon *</label>
                        <input type="text" wire:model="couponForm.code" required placeholder="Misal: HEMAT20"
                               class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs font-extrabold uppercase">
                        @error('couponForm.code') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">Tipe Diskon</label>
                            <select wire:model="couponForm.discount_type"
                                    class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                                <option value="percent">Persentase (%)</option>
                                <option value="fixed">Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Nilai Diskon *</label>
                            <input type="number" wire:model="couponForm.discount_value" required min="1"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">Kuota Pakai</label>
                            <input type="number" wire:model="couponForm.max_uses" min="1" placeholder="100"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Berlaku Sampai</label>
                            <input type="date" wire:model="couponForm.valid_until"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Berlaku untuk Produk (Kosong = Semua Produk Saya)</label>
                        <div class="space-y-1.5 max-h-36 overflow-y-auto rounded-xl border border-slate-200 dark:border-white/15 p-2.5 bg-slate-50 dark:bg-[#041428]">
                            @foreach($products as $prod)
                                <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" wire:model="couponForm.applicable_product_ids" value="{{ $prod->id }}" class="rounded text-[#D4AF37]">
                                    <span class="truncate">{{ $prod->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full px-5 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        + Simpan Kode Kupon
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">📋 Daftar Kupon Promo Saya</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-[#041428] text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-100 dark:border-white/10">
                            <tr>
                                <th class="px-4 py-2.5 font-extrabold">Kode</th>
                                <th class="px-4 py-2.5 font-extrabold">Diskon</th>
                                <th class="px-4 py-2.5 font-extrabold">Terpakai</th>
                                <th class="px-4 py-2.5 font-extrabold">Status</th>
                                <th class="px-4 py-2.5 text-right font-extrabold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse($coupons as $c)
                                <tr>
                                    <td class="px-4 py-3 font-mono font-black text-[#061E3A] dark:text-[#F4D57B]">{{ $c->code }}</td>
                                    <td class="px-4 py-3 font-bold">
                                        {{ $c->discount_type === 'percent' ? ((float) $c->discount_value) . '%' : 'Rp ' . number_format((float) $c->discount_value, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">{{ $c->used_count }} / {{ $c->max_uses ?? '∞' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $c->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $c->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                        <button type="button" wire:click="toggleCoupon({{ $c->id }})" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-white/10">
                                            {{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        <button type="button" wire:click="deleteCoupon({{ $c->id }})" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-700">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada kupon promo yang dibuat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
