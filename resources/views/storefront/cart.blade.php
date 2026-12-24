@extends('layouts.storefront')

@section('title', 'Keranjang Belanja Hybrid — My MIQANS')

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#061E3A]">Keranjang Belanja Hybrid</h1>
                <p class="text-sm text-slate-600">Anda dapat menggabungkan Kelas Batch, Short Class, dan Merchandise dalam 1 transaksi.</p>
            </div>
            <a href="{{ route('storefront.index') }}" class="text-sm font-bold text-[#061E3A] hover:text-[#C89B2B]">
                + Tambah Produk Lain
            </a>
        </div>

        @if (empty($items))
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
                <p class="text-lg font-bold text-[#061E3A]">Keranjang belanja Anda masih kosong.</p>
                <p class="text-sm text-slate-500 mt-1">Jelajahi katalog Kelas Batch, Short Class, dan Merchandise resmi MIQANS.</p>
                <a href="{{ route('storefront.index') }}"
                   class="mt-6 inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow">
                    <span>Jelajahi Katalog Sekarang →</span>
                </a>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="divide-y divide-slate-200">
                    @foreach ($items as $item)
                        <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-4">
                                <div class="h-16 w-16 rounded-xl bg-miqa-navy flex items-center justify-center shrink-0 overflow-hidden">
                                    @if ($item['thumbnail'])
                                        <img src="{{ asset('storage/' . $item['thumbnail']) }}" alt="{{ $item['product_name'] }}" class="h-full w-full object-cover">
                                    @else
                                        <img src="{{ asset('images/logo-miqa.png') }}" alt="{{ $item['product_name'] }}" class="h-10 w-auto">
                                    @endif
                                </div>
                                <div>
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-slate-100 text-[#061E3A] mb-1">
                                        {{ $item['product_type'] === 'batch_class' ? 'Kelas Batch' : ($item['product_type'] === 'short_class' ? 'Short Class' : 'Merchandise') }}
                                    </span>
                                    <h3 class="text-base font-extrabold text-[#061E3A]">{{ $item['product_name'] }}</h3>

                                    @if ($item['batch_name'])
                                        <p class="text-xs font-semibold text-amber-800 mt-0.5">Angkatan: {{ $item['batch_name'] }}</p>
                                    @endif

                                    @if ($item['variant_name'])
                                        <p class="text-xs font-semibold text-emerald-800 mt-0.5">Varian: {{ $item['variant_name'] }}</p>
                                    @endif

                                    @if ($item['has_monthly_billing'])
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Termasuk jadwal Biaya Pendidikan Bulanan: Rp {{ number_format((float) $item['monthly_fee'], 0, ',', '.') }} × {{ $item['billing_months'] }} bulan
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-6">
                                @if ($item['product_type'] === 'merchandise')
                                    <form action="{{ route('cart.update', $item['row_id']) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="50"
                                               class="w-16 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm font-bold text-center">
                                        <button type="submit" class="text-xs font-bold text-[#061E3A] hover:text-[#C89B2B] underline">Update</button>
                                    </form>
                                @else
                                    <span class="text-xs font-semibold text-slate-500">1 Peserta</span>
                                @endif

                                <div class="text-right min-w-[120px]">
                                    <span class="block text-base font-extrabold text-[#061E3A]">
                                        Rp {{ number_format((float) $item['subtotal'], 0, ',', '.') }}
                                    </span>
                                    @if ($item['quantity'] > 1)
                                        <span class="block text-[11px] text-slate-500">
                                            @ Rp {{ number_format((float) $item['unit_price'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>

                                <form action="{{ route('cart.remove', $item['row_id']) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-bold">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Cart Summary Footer -->
                <div class="bg-slate-50 p-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        <span class="text-sm text-slate-600 font-medium">Subtotal Keranjang:</span>
                        <span class="text-2xl font-extrabold text-[#061E3A] ml-2">
                            Rp {{ number_format($subtotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <a href="{{ route('checkout.index') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow-md hover:brightness-105 transition">
                        <span>Lanjut ke Checkout →</span>
                    </a>
                </div>
            </div>
        @endif
    </div>
@endsection
