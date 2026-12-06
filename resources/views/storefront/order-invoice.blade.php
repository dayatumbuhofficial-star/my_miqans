@extends('layouts.storefront')

@section('title', 'Invoice Digital #' . $order->order_number . ' — ' . $brandName)

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/miqans/orders') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-bold text-[#061E3A] hover:border-[#D4AF37] transition">
                ← Kembali
            </a>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-[#061E3A]/20 bg-white text-xs sm:text-sm font-bold text-[#061E3A] hover:bg-slate-50 transition">
                    🖨️ Cetak Halaman
                </button>
                <a href="{{ route('orders.invoice', $order) }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-miqa-gold-gradient text-[#041428] text-xs sm:text-sm font-extrabold shadow hover:brightness-105 transition">
                    ⬇ Unduh Invoice Digital (PDF)
                </a>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <!-- Executive Navy Header -->
            <div class="bg-miqa-navy text-white px-6 sm:px-8 py-6 border-b-4 border-[#D4AF37] flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <img src="{{ app(\App\Services\SiteSettingService::class)->logoWhiteUrl() }}" alt="{{ $brandName }}" class="h-12 w-auto">
                    <div>
                        <h1 class="text-lg sm:text-xl font-extrabold text-[#F4D57B]">INVOICE DIGITAL — {{ $brandName }}</h1>
                        <p class="text-xs text-slate-300">{{ $brandTagline }} • {{ $contactEmail }} • WA: {{ $contactWhatsapp }}</p>
                    </div>
                </div>

                @if ($order->payment_status === 'paid')
                    <span class="px-4 py-1.5 rounded-xl border-2 border-emerald-400 bg-emerald-500/20 text-emerald-200 text-xs sm:text-sm font-extrabold tracking-wider">
                        ✓ LUNAS (PAID)
                    </span>
                @else
                    <span class="px-4 py-1.5 rounded-xl border-2 border-amber-400 bg-amber-500/20 text-amber-200 text-xs sm:text-sm font-extrabold tracking-wider">
                        {{ strtoupper($order->payment_status) }}
                    </span>
                @endif
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                <!-- Billing & Invoice Meta -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pb-6 border-b border-slate-200 text-sm">
                    <div class="space-y-1">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Ditagihkan Kepada</p>
                        <p class="font-extrabold text-[#061E3A] text-base">{{ $order->user?->name ?? '-' }}</p>
                        <p class="text-slate-600 text-xs">Email: {{ $order->user?->email ?? '-' }}</p>
                        <p class="text-slate-600 text-xs">No. WA/HP: {{ $order->user?->phone ?? '-' }}</p>
                        @if ($order->shipping_address)
                            <p class="text-slate-600 text-xs">Alamat: {{ $order->shipping_address }}</p>
                        @endif
                    </div>

                    <div class="sm:text-right space-y-1">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Detail Transaksi</p>
                        <p class="text-xs text-slate-700"><strong>No. Invoice / Order:</strong> {{ $order->order_number }}</p>
                        <p class="text-xs text-slate-700"><strong>Tanggal Pesanan:</strong> {{ $order->created_at?->format('d M Y H:i') }} WIB</p>
                        @if ($order->paid_at)
                            <p class="text-xs text-emerald-700 font-bold"><strong>Tanggal Lunas:</strong> {{ $order->paid_at->format('d M Y H:i') }} WIB</p>
                        @endif
                        <p class="text-xs text-slate-700"><strong>Metode Pembayaran:</strong> {{ $order->latestPaymentTransaction?->paymentChannel?->name ?? '-' }}</p>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead>
                            <tr class="bg-[#061E3A] text-[#F4D57B]">
                                <th class="py-3 px-4 rounded-tl-xl">Produk / Program</th>
                                <th class="py-3 px-4 text-right">Qty</th>
                                <th class="py-3 px-4 text-right">Harga Satuan</th>
                                <th class="py-3 px-4 text-right rounded-tr-xl">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 border-x border-b border-slate-200">
                            @foreach ($order->items as $item)
                                @php $vName = $item->displayVariantName(); @endphp
                                <tr>
                                    <td class="py-3 px-4">
                                        <p class="font-bold text-[#061E3A]">
                                            {{ $item->product?->name ?? 'Produk' }}@if ($vName) — {{ $vName }}@endif
                                        </p>
                                        @if ($item->batch)
                                            <span class="block text-xs text-slate-500">Batch: {{ $item->batch->name }}</span>
                                        @endif
                                        @if ($vName)
                                            <span class="block text-xs text-slate-500">Paket / Varian: {{ $vName }}</span>
                                        @endif
                                        @if ($item->payment_scheme === 'installment')
                                            <span class="block text-xs text-amber-700 font-semibold">Skema: Cicilan / SPP Bulanan</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right text-slate-700">{{ $item->quantity }}</td>
                                    <td class="py-3 px-4 text-right text-slate-700">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                    <td class="py-3 px-4 text-right font-bold text-[#061E3A]">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Summary -->
                <div class="flex justify-end">
                    <div class="w-full sm:w-80 rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-xs sm:text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if ((float) $order->discount_amount > 0)
                            <div class="flex justify-between text-emerald-700">
                                <span>Diskon Kupon ({{ $order->coupon?->code ?? 'Promo' }})</span>
                                <span>- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if ((float) $order->shipping_cost > 0)
                            <div class="flex justify-between text-slate-600">
                                <span>Ongkos Kirim ({{ $order->courier ?? 'Kurir' }})</span>
                                <span>Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="pt-2 border-t border-slate-300 flex justify-between font-extrabold text-base text-[#061E3A]">
                            <span>Grand Total</span>
                            <span>Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 text-xs text-slate-500 flex flex-wrap items-center justify-between gap-2">
                    <span>Dokumen ini diterbitkan secara elektronik oleh {{ $brandName }} ({{ $contactAddress }}).</span>
                    <span>Ref: {{ $order->latestPaymentTransaction?->reference_code ?? $order->order_number }}</span>
                </div>
            </div>
        </div>
    </div>
@endsection
