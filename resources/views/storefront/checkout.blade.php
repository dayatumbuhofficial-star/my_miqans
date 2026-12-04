@extends('layouts.storefront')

@section('title', 'Checkout Hybrid — My MIQANS')

@section('content')
    @php
        $firstCourierKey = array_key_first($courierOptions) ?? 'JNE REG';
        $initialShippingCost = $hasMerchandise && isset($courierOptions[$firstCourierKey])
            ? (float) $courierOptions[$firstCourierKey]['cost']
            : 0;
    @endphp
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12"
         x-data="{
            subtotal: {{ (float) $subtotal }},
            discount: {{ (float) $discountAmount }},
            hasMerchandise: {{ $hasMerchandise ? 'true' : 'false' }},
            ratesMatrix: @js($ratesMatrix),
            selectedDestination: @js($selectedDestination),
            selectedCourier: @js($firstCourierKey),
            shippingCost: {{ $initialShippingCost }},
            get currentCouriers() {
                return this.ratesMatrix[this.selectedDestination] ?? {};
            },
            updateDestination(dest) {
                this.selectedDestination = dest;
                const list = this.currentCouriers;
                if (list[this.selectedCourier]) {
                    this.shippingCost = Number(list[this.selectedCourier].cost ?? 0);
                } else {
                    const keys = Object.keys(list);
                    if (keys.length > 0) {
                        this.selectedCourier = keys[0];
                        this.shippingCost = Number(list[keys[0]].cost ?? 0);
                    }
                }
            },
            updateCourier(name) {
                this.selectedCourier = name;
                const list = this.currentCouriers;
                this.shippingCost = Number(list[name]?.cost ?? 0);
            },
            get grandTotal() {
                return Math.max(0, (this.subtotal - this.discount) + (this.hasMerchandise ? this.shippingCost : 0));
            },
            formatRupiah(val) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
            }
         }">

        <div class="mb-8">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#061E3A]">Checkout & Pembayaran</h1>
            <p class="text-sm text-slate-600">Lengkapi informasi peserta, pengiriman (jika ada merchandise), dan pilih metode pembayaran otomatis atau manual.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left Column: Forms -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Coupon Promo Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h2 class="text-base font-extrabold text-[#061E3A] mb-3">Kode Kupon Promo</h2>
                    <form action="{{ route('checkout.coupon') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="text" name="coupon_code" value="{{ $appliedCoupon?->code }}"
                               placeholder="Masukkan kode kupon (misal: MIQANS10)"
                               class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold uppercase text-[#061E3A] focus:border-[#D4AF37] focus:outline-none">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-[#061E3A] text-[#F4D57B] text-sm font-bold hover:bg-[#08264A] transition">
                            Terapkan Kupon
                        </button>
                    </form>
                    @if ($appliedCoupon)
                        <p class="mt-2 text-xs font-bold text-emerald-700">
                            ✓ Kupon {{ $appliedCoupon->code }} aktif (Hemat Rp {{ number_format($discountAmount, 0, ',', '.') }})
                        </p>
                    @endif
                </div>

                <!-- Main Checkout Form -->
                <form action="{{ route('checkout.process') }}" method="POST" class="space-y-6">
                    @csrf
                    @if ($appliedCoupon)
                        <input type="hidden" name="coupon_code" value="{{ $appliedCoupon->code }}">
                    @endif

                    <!-- 1. Data Diri Peserta / Pembeli -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-extrabold text-[#061E3A]">1. Data Peserta / Akun MIQANS</h2>
                            @guest
                                <a href="{{ url('/miqans/login') }}" class="text-xs font-bold text-[#C89B2B] hover:underline">
                                    Sudah punya akun? Masuk di sini →
                                </a>
                            @endguest
                        </div>

                        @auth
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-extrabold text-[#061E3A]">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-slate-600">{{ auth()->user()->email }}</p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Terautentikasi</span>
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Peserta <span class="text-rose-600">*</span></label>
                                    <input type="text" name="name" value="{{ old('name') }}" required
                                           placeholder="Nama lengkap sesuai sertifikat"
                                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium focus:border-[#D4AF37] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp / Telepon <span class="text-rose-600">*</span></label>
                                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                                           placeholder="081234567890"
                                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium focus:border-[#D4AF37] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Email <span class="text-rose-600">*</span></label>
                                    <input type="email" name="email" value="{{ old('email') }}" required
                                           placeholder="nama@email.com"
                                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium focus:border-[#D4AF37] focus:outline-none">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Akun Portal MIQANS <span class="text-rose-600">*</span></label>
                                    <input type="password" name="password" required minlength="8"
                                           placeholder="Minimal 8 karakter"
                                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium focus:border-[#D4AF37] focus:outline-none">
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">
                                * Akun baru akan otomatis terdaftar sebagai peserta (`miqans`) untuk mengakses kelas & tagihan di `/miqans`.
                            </p>
                        @endauth
                    </div>

                    <!-- 2. Pengiriman Produk Fisik (Kondisional) -->
                    @if ($hasMerchandise)
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-lg font-extrabold text-[#061E3A]">2. Pengiriman Produk Fisik & Ekspedisi</h2>
                                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    Total Berat: {{ number_format($totalWeightGrams, 0, ',', '.') }} gram ({{ (int) max(1, ceil($totalWeightGrams / 1000)) }} kg)
                                </span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Provinsi Tujuan Pengiriman <span class="text-rose-600">*</span></label>
                                <select name="shipping_destination"
                                        x-model="selectedDestination"
                                        @change="updateDestination($event.target.value)"
                                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-[#061E3A] focus:border-[#D4AF37] focus:outline-none">
                                    @foreach ($destinationOptions as $destKey => $destMeta)
                                        <option value="{{ $destKey }}" {{ $selectedDestination === $destKey ? 'selected' : '' }}>
                                            {{ $destMeta['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Penerima & No. HP <span class="text-rose-600">*</span></label>
                                <textarea name="shipping_address" rows="3" required
                                          placeholder="Nama Jalan, No. Rumah, Kecamatan, Kota/Kabupaten, Kode Pos, dan Nomor WhatsApp Aktif"
                                          class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium focus:border-[#D4AF37] focus:outline-none">{{ old('shipping_address') }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Layanan Kurir Pengiriman <span class="text-rose-600">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($courierOptions as $code => $courier)
                                        <label class="flex items-center justify-between p-3.5 rounded-xl border cursor-pointer transition"
                                               :class="selectedCourier === '{{ $code }}' ? 'border-[#D4AF37] bg-amber-50/40 ring-1 ring-[#D4AF37]' : 'border-slate-200 hover:border-slate-300'">
                                            <div class="flex items-center gap-3">
                                                <input type="radio" name="courier" value="{{ $code }}"
                                                       {{ $loop->first ? 'checked' : '' }}
                                                       @change="updateCourier('{{ $code }}')"
                                                       class="text-[#061E3A] focus:ring-[#D4AF37]">
                                                <span class="text-xs sm:text-sm font-bold text-[#061E3A]">{{ $courier['label'] }}</span>
                                            </div>
                                            <span class="text-xs font-extrabold text-[#061E3A]"
                                                  x-text="formatRupiah(currentCouriers['{{ $code }}']?.cost ?? {{ (float) $courier['cost'] }})">
                                                Rp {{ number_format($courier['cost'], 0, ',', '.') }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- 3. Pilihan Metode Pembayaran (Otomatis & Manual) -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6">
                        <h2 class="text-lg font-extrabold text-[#061E3A]">
                            {{ $hasMerchandise ? '3.' : '2.' }} Pilih Metode Pembayaran
                        </h2>

                        <!-- Grup A: Pembayaran Otomatis (Payment Gateway) -->
                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-extrabold bg-[#061E3A] text-[#F4D57B]">Otomatis / Instan</span>
                                <h3 class="text-sm font-bold text-slate-700">Payment Gateway (Verifikasi Otomatis)</h3>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($automaticChannels as $channel)
                                    <label class="flex items-center justify-between p-4 rounded-xl border border-slate-200 hover:border-[#D4AF37] cursor-pointer transition">
                                        <div class="flex items-center gap-3">
                                            <input type="radio" name="payment_channel_id" value="{{ $channel->id }}" required
                                                   {{ $loop->first ? 'checked' : '' }}
                                                   class="text-[#061E3A] focus:ring-[#D4AF37]">
                                            <div>
                                                <span class="block text-sm font-extrabold text-[#061E3A]">{{ $channel->name }}</span>
                                                <span class="block text-[11px] text-slate-500">{{ $channel->paymentGateway->name }}</span>
                                            </div>
                                        </div>
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 uppercase">
                                            {{ $channel->paymentGateway->code }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Grup B: Pembayaran Manual (Transfer Bank & QRIS Statis) -->
                        @if ($manualChannels->isNotEmpty())
                            <div class="pt-4 border-t border-slate-200">
                                <div class="flex items-center gap-2 mb-3">
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">Transfer Manual & QRIS Statis</span>
                                    <h3 class="text-sm font-bold text-slate-700">Upload Bukti Transfer (Verifikasi Admin/Finance)</h3>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($manualChannels as $channel)
                                        <label class="flex items-center justify-between p-4 rounded-xl border border-slate-200 hover:border-[#D4AF37] cursor-pointer transition">
                                            <div class="flex items-center gap-3">
                                                <input type="radio" name="payment_channel_id" value="{{ $channel->id }}" required
                                                       class="text-[#061E3A] focus:ring-[#D4AF37]">
                                                <div>
                                                    <span class="block text-sm font-extrabold text-[#061E3A]">{{ $channel->name }}</span>
                                                    @if ($channel->account_number)
                                                        <span class="block text-[11px] font-semibold text-slate-600">{{ $channel->account_number }}</span>
                                                    @endif
                                                    @if ($channel->account_name)
                                                        <span class="block text-[11px] text-slate-500">a.n. {{ $channel->account_name }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-amber-50 text-amber-900 border border-amber-200">
                                                Manual
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <button type="submit"
                            class="w-full py-4 px-6 rounded-2xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-base shadow-lg hover:brightness-105 transition">
                        Buat Pesanan & Lanjutkan Pembayaran →
                    </button>
                </form>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm sticky top-28 space-y-4">
                    <h2 class="text-lg font-extrabold text-[#061E3A] border-b border-slate-100 pb-3">Ringkasan Pesanan</h2>

                    <div class="divide-y divide-slate-100 space-y-3">
                        @foreach ($items as $item)
                            <div class="pt-3 first:pt-0 flex justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-[#061E3A]">{{ $item['product_name'] }}</p>
                                    @if ($item['batch_name'])
                                        <p class="text-xs text-amber-800 font-semibold">Batch: {{ $item['batch_name'] }}</p>
                                    @endif
                                    @if ($item['variant_name'])
                                        <p class="text-xs text-emerald-800 font-semibold">Varian: {{ $item['variant_name'] }} (×{{ $item['quantity'] }})</p>
                                    @endif
                                    @if (($item['payment_scheme'] ?? 'full') === 'installment' && ! empty($item['monthly_fee']))
                                        <p class="text-xs text-amber-800 font-semibold">
                                            Skema Cicilan/SPP: Rp {{ number_format((float) $item['monthly_fee'], 0, ',', '.') }} × {{ $item['billing_months'] }} bln
                                        </p>
                                    @elseif (($item['product_type'] ?? '') === 'digital_product')
                                        <p class="text-xs text-sky-700 font-semibold">⚡ Produk Digital (Akses Instan)</p>
                                    @endif
                                </div>
                                <span class="text-sm font-extrabold text-[#061E3A] shrink-0">
                                    Rp {{ number_format((float) $item['subtotal'], 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-200 pt-4 space-y-2 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span class="font-bold text-[#061E3A]">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>

                        @if ($discountAmount > 0)
                            <div class="flex justify-between text-emerald-700">
                                <span>Diskon Kupon ({{ $appliedCoupon?->code }})</span>
                                <span class="font-bold">- Rp {{ number_format($discountAmount, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if ($hasMerchandise)
                            <div class="flex justify-between text-slate-600">
                                <span>Ongkos Kirim (<span x-text="selectedCourier"></span>)</span>
                                <span class="font-bold text-[#061E3A]" x-text="formatRupiah(shippingCost)"></span>
                            </div>
                        @endif

                        <div class="flex justify-between text-lg font-extrabold text-[#061E3A] border-t border-slate-200 pt-3">
                            <span>Total Tagihan</span>
                            <span x-text="formatRupiah(grandTotal)">Rp {{ number_format(max(0, $subtotal - $discountAmount + $initialShippingCost), 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.miqaTrackEvent === 'function') {
                window.miqaTrackEvent('InitiateCheckout', {
                    value: {{ (float) max(0, $subtotal - $discountAmount) }},
                    currency: 'IDR',
                    num_items: {{ count($items) }}
                });
            }
        });
    </script>
@endsection
