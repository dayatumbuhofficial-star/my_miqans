@extends('layouts.storefront')

@section('title', $product->name . ' — My MIQANS')

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="mb-6">
            <a href="{{ route('storefront.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#061E3A] hover:text-[#C89B2B]">
                <span>← Kembali ke Katalog</span>
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-md overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Visual Column -->
            <div class="lg:col-span-5 bg-miqa-navy p-8 flex flex-col items-center justify-center relative min-h-[320px]">
                @if ($product->thumbnail)
                    <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $product->name }}" class="max-h-72 w-auto rounded-xl shadow-lg object-cover">
                @else
                    <img src="{{ asset('images/logo-miqa.png') }}" alt="{{ $product->name }}" class="h-40 w-auto drop-shadow-xl">
                @endif

                <div class="mt-6 text-center flex flex-wrap items-center justify-center gap-2">
                    @if ($product->type === 'batch_class')
                        <span class="px-3.5 py-1 rounded-full text-xs font-extrabold bg-miqa-gold-gradient text-[#041428]">Kelas Full Stack</span>
                    @elseif ($product->type === 'short_class')
                        <span class="px-3.5 py-1 rounded-full text-xs font-extrabold bg-amber-500 text-white">Short Class</span>
                    @elseif ($product->type === 'digital_product')
                        <span class="px-3.5 py-1 rounded-full text-xs font-extrabold bg-sky-500 text-white">Produk Digital</span>
                    @else
                        <span class="px-3.5 py-1 rounded-full text-xs font-extrabold bg-emerald-600 text-white">Produk Fisik</span>
                    @endif

                    @if ($product->category)
                        <span class="px-3.5 py-1 rounded-full text-xs font-bold bg-white/15 text-white border border-white/25">
                            {{ $product->category->name }}
                        </span>
                    @endif

                    @if ($product->duration_months)
                        <span class="px-3.5 py-1 rounded-full text-xs font-bold bg-white/10 text-[#F4D57B] border border-[#D4AF37]/40">
                            ⏱ Durasi {{ $product->duration_months }} Bulan
                        </span>
                    @endif

                    @if ($product->is_alumni_only)
                        <span class="px-3.5 py-1 rounded-full text-xs font-extrabold bg-[#041428] text-[#F4D57B] border border-[#D4AF37]">
                            ★ Eksklusif Alumni
                        </span>
                    @endif
                </div>
            </div>

            <!-- Right Form & Details Column -->
            <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#061E3A]">{{ $product->name }}</h1>

                    @if ($product->creator_id && $product->creator)
                        @php
                            $creatorInitials = collect(explode(' ', $product->creator->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                            $totalModules = $product->learningSessions->count();
                            $totalMaterials = $product->learningSessions->sum(fn ($s) => $s->materials->count());
                        @endphp
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-50 border border-[#D4AF37]/60">
                                @if ($product->creator->avatarUrl())
                                    <img src="{{ $product->creator->avatarUrl() }}" alt="{{ $product->creator->name }}" class="w-6 h-6 rounded-full object-cover border border-[#D4AF37]">
                                @else
                                    <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B]">{{ $creatorInitials ?: 'K' }}</span>
                                @endif
                                <span class="text-xs font-extrabold text-[#061E3A]">Kelas Kreator • Oleh {{ $product->creator->name }}</span>
                            </div>

                            @if ($totalModules > 0)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                    📑 {{ $totalModules }} Modul • {{ $totalMaterials }} Materi
                                </span>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-baseline gap-4">
                        <span class="text-3xl font-extrabold text-[#061E3A]">
                            Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                        </span>

                        @if ($product->supportsInstallment())
                            <span class="px-3 py-1 rounded-xl text-xs font-bold bg-amber-50 text-amber-900 border border-amber-300">
                                Opsi Cicilan / SPP: Rp {{ number_format((float) $product->monthly_fee, 0, ',', '.') }} × {{ $product->effectiveBillingMonths() }} Bulan
                            </span>
                        @endif

                        @if ($product->type === 'digital_product')
                            <span class="px-3 py-1 rounded-xl text-xs font-bold bg-sky-50 text-sky-900 border border-sky-200">
                                ⚡ Akses Instan di Panel MIQANS Setelah Lunas
                            </span>
                        @endif
                    </div>

                    <div class="mt-6 prose prose-sm max-w-none text-slate-600 leading-relaxed">
                        {!! $product->description !!}
                    </div>
                </div>

                <!-- Dynamic Add to Cart Form -->
                @if ($product->is_alumni_only && (! auth()->check() || ! auth()->user()->isAlumni()))
                    <div class="mt-8 pt-6 border-t border-slate-200">
                        <div class="rounded-2xl border border-[#D4AF37]/50 bg-amber-50 p-5 space-y-2">
                            <p class="text-sm font-extrabold text-[#061E3A]">★ Produk Eksklusif Alumni MIQANS</p>
                            <p class="text-xs text-slate-700 leading-relaxed">
                                Produk ini hanya tersedia bagi pengguna yang telah berstatus <strong>Alumni MIQANS</strong> (lulus kelas batch / terdaftar di Database Alumni).
                            </p>
                            @guest
                                <div class="pt-2">
                                    <a href="{{ url('/miqans/login') }}"
                                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#061E3A] text-[#F4D57B] text-xs font-bold hover:bg-[#08264A] transition">
                                        Login Akun Alumni MIQANS →
                                    </a>
                                </div>
                            @endguest
                        </div>
                    </div>
                @endif

                <form action="{{ route('cart.add') }}" method="POST" class="mt-8 pt-6 border-t border-slate-200 space-y-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    @if ($product->type === 'batch_class')
                        <div>
                            <label for="batch_id" class="block text-sm font-bold text-[#061E3A] mb-2">
                                Pilih Angkatan / Batch Kelas yang Tersedia <span class="text-rose-600">*</span>
                            </label>
                            @if ($product->batches->isEmpty())
                                <p class="text-sm text-rose-600 font-semibold">Saat ini belum ada Batch yang membuka pendaftaran untuk kelas ini.</p>
                            @else
                                <select name="batch_id" id="batch_id" required
                                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-[#061E3A] focus:border-[#D4AF37] focus:outline-none">
                                    @foreach ($product->batches as $batch)
                                        <option value="{{ $batch->id }}">
                                            {{ $batch->name }} ({{ $batch->code }}) — Mulai {{ $batch->start_date?->format('d M Y') }} (Kuota: {{ $batch->quota }} peserta)
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    @elseif ($product->type === 'merchandise')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <label for="product_variant_id" class="block text-sm font-bold text-[#061E3A] mb-2">
                                    Pilih Varian Ukuran / Warna <span class="text-rose-600">*</span>
                                </label>
                                <select name="product_variant_id" id="product_variant_id" required
                                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-[#061E3A] focus:border-[#D4AF37] focus:outline-none">
                                    @foreach ($product->variants as $variant)
                                        <option value="{{ $variant->id }}" {{ $variant->stock <= 0 ? 'disabled' : '' }}>
                                            {{ $variant->name }}
                                            @if ((float) $variant->price_adjustment > 0)
                                                (+Rp {{ number_format((float) $variant->price_adjustment, 0, ',', '.') }})
                                            @endif
                                            — Sisa Stok: {{ $variant->stock }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="quantity" class="block text-sm font-bold text-[#061E3A] mb-2">
                                    Jumlah (Qty)
                                </label>
                                <input type="number" name="quantity" id="quantity" value="1" min="1" max="50" required
                                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-[#061E3A] focus:border-[#D4AF37] focus:outline-none">
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="quantity" value="1">
                    @endif

                    @if (in_array($product->type, ['batch_class', 'short_class'], true) && $product->allow_full_payment && $product->supportsInstallment())
                        <div class="space-y-2.5">
                            <label class="block text-sm font-bold text-[#061E3A]">
                                Pilih Skema Pembayaran <span class="text-rose-600">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 p-4 rounded-xl border border-slate-200 hover:border-[#D4AF37] cursor-pointer transition bg-slate-50/50">
                                    <input type="radio" name="payment_scheme" value="full" checked class="mt-1 text-[#061E3A] focus:ring-[#D4AF37]">
                                    <div>
                                        <span class="block text-sm font-extrabold text-[#061E3A]">Bayar Lunas Sekaligus</span>
                                        <span class="block text-xs text-slate-600 mt-0.5">
                                            Rp {{ number_format((float) $product->price, 0, ',', '.') }} — Tanpa tagihan bulanan.
                                        </span>
                                    </div>
                                </label>

                                <label class="flex items-start gap-3 p-4 rounded-xl border border-amber-200 hover:border-[#D4AF37] cursor-pointer transition bg-amber-50/40">
                                    <input type="radio" name="payment_scheme" value="installment" class="mt-1 text-[#061E3A] focus:ring-[#D4AF37]">
                                    <div>
                                        <span class="block text-sm font-extrabold text-[#061E3A]">Cicilan / SPP Bulanan</span>
                                        <span class="block text-xs text-amber-900 mt-0.5">
                                            Rp {{ number_format((float) $product->monthly_fee, 0, ',', '.') }} × {{ $product->effectiveBillingMonths() }} Bulan
                                        </span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    @elseif (in_array($product->type, ['batch_class', 'short_class'], true) && $product->supportsInstallment() && ! $product->allow_full_payment)
                        <input type="hidden" name="payment_scheme" value="installment">
                    @endif

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <button type="submit" name="redirect_to" value="cart"
                                class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#061E3A] hover:bg-[#08264A] text-white font-bold text-sm shadow transition">
                            <span>+ Tambah ke Keranjang</span>
                        </button>

                        <button type="submit" name="redirect_to" value="checkout"
                                class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow-md hover:brightness-105 transition">
                            <span>Daftar / Beli Sekarang →</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.miqaTrackEvent === 'function') {
                window.miqaTrackEvent('ViewContent', {
                    content_id: {{ $product->id }},
                    content_name: @json($product->name),
                    content_type: @json($product->type),
                    value: {{ (float) $product->price }},
                    currency: 'IDR'
                });
            }
        });
    </script>
@endsection
