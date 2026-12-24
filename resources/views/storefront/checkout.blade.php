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
                        <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Kupon {{ $appliedCoupon->code }} aktif (Hemat Rp {{ number_format($discountAmount, 0, ',', '.') }})</span>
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
                            <div class="space-y-4">
                                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-extrabold text-[#061E3A] truncate">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-slate-600 truncate">{{ auth()->user()->email }}</p>
                                        @if (filled(auth()->user()->phone))
                                            <p class="text-xs font-semibold text-emerald-700 mt-0.5">WhatsApp: {{ auth()->user()->phone }}</p>
                                        @endif
                                    </div>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 shrink-0">Terautentikasi</span>
                                </div>

                                @if (blank(auth()->user()->phone))
                                    <div class="rounded-xl border border-amber-300 bg-amber-50/70 p-4 space-y-2">
                                        <label for="checkout-auth-phone" class="block text-xs font-extrabold text-[#061E3A]">
                                            Nomor WhatsApp Aktif <span class="text-rose-600">*</span>
                                        </label>
                                        <input id="checkout-auth-phone"
                                               type="tel"
                                               name="phone"
                                               value="{{ old('phone') }}"
                                               required
                                               placeholder="Contoh: 081234567890"
                                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-[#061E3A] focus:border-[#D4AF37] focus:outline-none">
                                        <p class="text-[11px] text-slate-600">
                                            Wajib diisi satu kali untuk konfirmasi pembayaran, pengingat kelas, dan layanan bantuan resmi Admin MIQA.
                                        </p>
                                        @error('phone')
                                            <p class="text-xs font-bold text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif
                            </div>
                        @else
                            @php
                                $checkoutSocialSettings = app(\App\Services\SiteSettingService::class);
                                $checkoutSocialMaster = $checkoutSocialSettings->bool('social_login_enabled', true);
                                $checkoutGoogleOn = $checkoutSocialMaster && $checkoutSocialSettings->bool('social_login_google_enabled', true);
                                $checkoutAppleOn = $checkoutSocialMaster && $checkoutSocialSettings->bool('social_login_apple_enabled', true);
                                $checkoutFacebookOn = $checkoutSocialMaster && $checkoutSocialSettings->bool('social_login_facebook_enabled', true);
                                $checkoutSocialCount = ($checkoutGoogleOn ? 1 : 0) + ($checkoutAppleOn ? 1 : 0) + ($checkoutFacebookOn ? 1 : 0);
                            @endphp

                            @if ($checkoutGoogleOn || $checkoutAppleOn || $checkoutFacebookOn)
                                <div class="mb-5 rounded-xl border border-[#D4AF37]/35 bg-amber-50/50 p-4">
                                    <p class="text-xs font-extrabold text-[#061E3A] mb-1">Daftar / Masuk Cepat dengan Akun Sosial</p>
                                    <p class="text-[11px] text-slate-600 mb-3">Masuk 1 klik untuk mengisi nama &amp; email otomatis tanpa menghilangkan isi keranjang Anda.</p>
                                    <div style="display: grid; grid-template-columns: repeat({{ max(1, $checkoutSocialCount) }}, minmax(0, 1fr)); gap: 10px;">
                                        @if ($checkoutGoogleOn)
                                            <a href="{{ route('auth.social.redirect', ['provider' => 'google', 'panel' => 'miqans', 'redirect' => 'checkout']) }}"
                                               class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24">
                                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                                </svg>
                                                <span>Google</span>
                                            </a>
                                        @endif

                                        @if ($checkoutAppleOn)
                                            <a href="{{ route('auth.social.redirect', ['provider' => 'apple', 'panel' => 'miqans', 'redirect' => 'checkout']) }}"
                                               class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold shadow-sm transition">
                                                <svg class="h-4 w-4 fill-current" viewBox="0 0 170 170">
                                                    <path d="M150.37 130.25c-2.45 5.66-5.35 10.87-8.71 15.66-4.58 6.53-8.33 11.05-11.22 13.56-4.48 4.12-9.28 6.23-14.42 6.35-3.69 0-8.14-1.05-13.32-3.18-5.19-2.12-9.97-3.17-14.34-3.17-4.58 0-9.49 1.05-14.75 3.17-5.26 2.13-9.5 3.24-12.74 3.35-4.35.13-9.16-1.9-14.42-6.08-3.69-3.08-7.7-7.85-12.04-14.3-6.41-9.5-11.41-20.2-15-32.09-3.59-11.9-5.38-23.3-5.38-34.22 0-14.38 3.63-26.4 10.89-36.08 7.26-9.68 16.48-14.61 27.67-14.79 4.93 0 10.42 1.34 16.48 4.03 6.06 2.68 10.15 4.09 12.28 4.22 1.79 0 6.07-1.46 12.83-4.38 6.76-2.92 12.58-4.25 17.47-3.99 13.37.81 23.96 5.69 31.78 14.64-11.66 7.07-17.38 16.74-17.15 29.01.23 9.68 3.92 17.85 11.08 24.51 7.15 6.66 15.66 10.46 25.53 11.39-2.23 6.75-4.8 13.32-7.71 19.71zm-32.61-105.74c.11-6.19-2.07-12.11-6.53-17.76-4.46-5.65-9.98-9.4-16.57-11.25-.11 1.01-.16 1.83-.16 2.47 0 6.07 2.37 12.07 7.1 18 4.73 5.93 10.47 9.44 17.22 10.54-.36-.67-.84-1.29-1.06-2z"/>
                                                </svg>
                                                <span>Apple</span>
                                            </a>
                                        @endif

                                        @if ($checkoutFacebookOn)
                                            <a href="{{ route('auth.social.redirect', ['provider' => 'facebook', 'panel' => 'miqans', 'redirect' => 'checkout']) }}"
                                               class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#1877F2] text-xs font-bold shadow-sm transition">
                                                <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24">
                                                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                                </svg>
                                                <span>Facebook</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif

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
                                            Skema Cicilan/Biaya Pendidikan: Rp {{ number_format((float) $item['monthly_fee'], 0, ',', '.') }} × {{ $item['billing_months'] }} bln
                                        </p>
                                    @elseif (($item['product_type'] ?? '') === 'digital_product')
                                        <p class="inline-flex items-center gap-1 text-xs text-sky-700 font-semibold">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                            </svg>
                                            <span>Produk Digital (Akses Instan)</span>
                                        </p>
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
