@extends('layouts.storefront')

@section('title', 'Invoice Digital #' . $order->order_number . ' — ' . $brandName)

@section('content')
    <style>
        .miqa-inv-container {
            max-width: 860px;
            width: 100%;
            margin-left: auto;
            margin-right: auto;
        }
        .miqa-inv-navy-header {
            background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0b2d56 100%);
            border-bottom: 4px solid #D4AF37;
            padding: 28px 34px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        .miqa-inv-header-left {
            display: flex;
            align-items: center;
            gap: 18px;
            flex: 1;
            min-width: 0;
        }
        .miqa-inv-header-right {
            flex-shrink: 0;
            text-align: left;
            white-space: nowrap;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        @media (min-width: 640px) {
            .miqa-inv-navy-header {
                flex-wrap: nowrap;
            }
            .miqa-inv-header-right {
                text-align: right;
                align-items: flex-end;
            }
        }
        @media print {
            header, nav, footer, .miqa-inv-actions {
                display: none !important;
            }
            body {
                background: #ffffff !important;
            }
            .miqa-inv-sheet {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                margin: 0 !important;
            }
        }
    </style>

    <div class="miqa-inv-container px-4 sm:px-6 lg:px-8 py-10">
        {{-- Action Bar --}}
        <div class="miqa-inv-actions mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/miqans/orders') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-bold text-[#061E3A] hover:border-[#D4AF37] transition">
                ← Kembali
            </a>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-[#061E3A]/20 bg-white text-xs sm:text-sm font-bold text-[#061E3A] hover:bg-slate-50 transition">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Cetak Halaman</span>
                </button>
                <a href="{{ route('orders.invoice', $order) }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-[#041428] text-xs sm:text-sm font-extrabold shadow hover:brightness-105 transition"
                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%);">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Unduh Invoice Digital (PDF)</span>
                </a>
            </div>
        </div>

        {{-- Invoice Card --}}
        <div class="miqa-inv-sheet bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
            {{-- Executive Navy Header with Gold Accent --}}
            <div class="miqa-inv-navy-header">
                <div class="miqa-inv-header-left">
                    <div class="bg-white/10 border border-[#D4AF37]/40 rounded-xl flex items-center justify-center" style="padding: 10px 12px; flex-shrink: 0;">
                        <img src="{{ $logoWhiteUrl }}" alt="{{ $brandName }}" class="h-11 w-auto object-contain">
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px; min-width: 0;">
                        <div class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#F4D57B]">
                            Official Digital Invoice
                        </div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight" style="margin: 0; line-height: 1.2;">
                            {{ $brandName }}
                        </h1>
                        <p class="text-slate-300" style="margin: 2px 0 0 0; font-size: 12px; line-height: 1.45;">
                            {{ $brandTagline }} • {{ $contactEmail }} • WA: {{ $contactWhatsapp }}
                        </p>
                    </div>
                </div>

                <div class="miqa-inv-header-right">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-300">No. Invoice</div>
                    <div class="text-lg font-extrabold font-mono text-[#F4D57B]" style="line-height: 1.2;">#{{ $order->order_number }}</div>
                    <div style="margin-top: 6px;">
                        @if ($order->payment_status === 'paid')
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-extrabold tracking-wide bg-emerald-500/20 text-emerald-200 border border-emerald-400/50">
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>LUNAS</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-extrabold tracking-wide bg-amber-500/20 text-amber-200 border border-amber-400/50">
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <span>MENUNGGU PEMBAYARAN</span>
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                {{-- 2-Column Buyer & Payment Info --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#061E3A]/60 border-b border-slate-200 pb-1.5 mb-2">
                            Informasi Pembeli
                        </p>
                        <p class="font-extrabold text-[#061E3A] text-base">{{ $order->user?->name ?? '-' }}</p>
                        @if ($order->user?->nim)
                            <p class="text-xs font-mono font-bold text-amber-700">NIM: {{ $order->user->nim }}</p>
                        @endif
                        <p class="text-xs text-slate-600">Email: <strong class="text-slate-800">{{ $order->user?->email ?? '-' }}</strong></p>
                        <p class="text-xs text-slate-600">No. WA/HP: <strong class="text-slate-800">{{ $order->user?->phone ?? '-' }}</strong></p>
                        @if ($order->shipping_address)
                            <p class="text-xs text-slate-600">Alamat: {{ $order->shipping_address }}</p>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#061E3A]/60 border-b border-slate-200 pb-1.5 mb-2">
                            Informasi Pembayaran &amp; Verifikasi
                        </p>
                        <div class="flex justify-between gap-2 text-xs">
                            <span class="text-slate-500">Tanggal Terbit:</span>
                            <span class="font-bold text-[#061E3A]">{{ $order->created_at?->format('d M Y, H:i') }} WIB</span>
                        </div>
                        @if ($order->paid_at)
                            <div class="flex justify-between gap-2 text-xs">
                                <span class="text-slate-500">Tanggal Lunas:</span>
                                <span class="font-bold text-emerald-700">{{ $order->paid_at->format('d M Y, H:i') }} WIB</span>
                            </div>
                        @endif
                        <div class="flex justify-between gap-2 text-xs">
                            <span class="text-slate-500">Metode Bayar:</span>
                            <span class="font-bold text-[#061E3A]">{{ $paymentMethodName }}</span>
                        </div>
                        <div class="flex justify-between items-center gap-2 text-xs">
                            <span class="text-slate-500">Status Verifikasi:</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $verificationBadge }}
                            </span>
                        </div>
                        @if ($order->coupon)
                            <div class="flex justify-between items-center gap-2 text-xs">
                                <span class="text-slate-500">Kode Kupon:</span>
                                <span class="font-mono font-extrabold text-amber-800 bg-amber-100 px-2 py-0.5 rounded">
                                    {{ $order->coupon->code }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Items Table --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead>
                            <tr style="background-color: #061E3A; color: #F4D57B;">
                                <th class="py-3.5 px-4 font-extrabold uppercase text-[11px] tracking-wider">Produk / Program</th>
                                <th class="py-3.5 px-4 text-right font-extrabold uppercase text-[11px] tracking-wider">Qty</th>
                                <th class="py-3.5 px-4 text-right font-extrabold uppercase text-[11px] tracking-wider">Harga Satuan</th>
                                <th class="py-3.5 px-4 text-right font-extrabold uppercase text-[11px] tracking-wider">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($order->items as $item)
                                @php $vName = $item->displayVariantName(); @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-4">
                                        <p class="font-extrabold text-[#061E3A]">
                                            {{ $item->product?->name ?? 'Produk' }}
                                        </p>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            @if ($vName)
                                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-semibold">
                                                    Varian: {{ $vName }}
                                                </span>
                                            @endif
                                            @if ($item->batch)
                                                <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[11px] font-semibold">
                                                    {{ $item->batch->name }}
                                                </span>
                                            @endif
                                            @if ($item->payment_scheme === 'installment')
                                                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 text-[11px] font-semibold">
                                                    Skema Cicilan / Biaya Pendidikan Bulanan
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-slate-700">{{ $item->quantity }}</td>
                                    <td class="py-3.5 px-4 text-right text-slate-700">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                    <td class="py-3.5 px-4 text-right font-extrabold text-[#061E3A]">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Totals Box --}}
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="text-xs text-slate-500 space-y-1">
                        <p><strong class="text-slate-700">Referensi Transaksi:</strong> <span class="font-mono">{{ $order->latestPaymentTransaction?->reference_code ?? $order->order_number }}</span></p>
                        @if ($order->tracking_number)
                            <p><strong class="text-slate-700">Resi Pengiriman:</strong> {{ $order->courier ?? 'Kurir' }} — <span class="font-mono font-bold">{{ $order->tracking_number }}</span></p>
                        @endif
                    </div>

                    <div class="w-full sm:w-80 rounded-xl border border-slate-200 overflow-hidden text-xs sm:text-sm">
                        <div class="bg-slate-50 p-4 space-y-2">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal</span>
                                <span class="font-semibold">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                            </div>
                            @if ((float) $order->discount_amount > 0)
                                <div class="flex justify-between text-emerald-700 font-semibold">
                                    <span>Diskon Kupon ({{ $order->coupon?->code ?? 'Promo' }})</span>
                                    <span>- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            @if ((float) $order->shipping_cost > 0)
                                <div class="flex justify-between text-slate-600">
                                    <span>Ongkos Kirim ({{ $order->courier ?? 'Kurir' }})</span>
                                    <span class="font-semibold">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                        <div style="background-color: #061E3A; border-top: 2px solid #D4AF37;"
                             class="px-4 py-3 flex justify-between items-center font-extrabold text-base text-white">
                            <span>Grand Total</span>
                            <span class="text-[#F4D57B]">Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="pt-4 border-t border-slate-200 text-xs text-slate-500 flex flex-wrap items-center justify-between gap-2">
                    <span>Dokumen ini diterbitkan secara elektronik oleh <strong>{{ $brandName }}</strong> ({{ $contactAddress }}) dan sah tanpa tanda tangan basah.</span>
                    <span class="font-semibold text-[#061E3A]">Terima kasih atas kepercayaan Anda.</span>
                </div>
            </div>
        </div>
    </div>
@endsection
