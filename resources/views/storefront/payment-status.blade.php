@extends('layouts.storefront')

@section('title', 'Status Pembayaran & Pesanan — ' . $transaction->reference_code)

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="bg-white rounded-2xl border-t-4 border-[#D4AF37] border border-slate-200 shadow-lg p-8 space-y-6">
            <div class="flex items-center justify-between pb-6 border-b border-slate-200">
                <div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $transaction->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                        Status Pembayaran: {{ strtoupper($transaction->status) }}
                    </span>
                    <h1 class="text-2xl font-extrabold text-[#061E3A] mt-2">
                        @if ($order)
                            Order #{{ $order->order_number }}
                        @elseif (!empty($billingInvoice))
                            Invoice Biaya Pendidikan #{{ $billingInvoice->invoice_number }} (Bulan ke-{{ $billingInvoice->month_number }})
                        @else
                            Transaksi #{{ $transaction->reference_code }}
                        @endif
                    </h1>
                    <p class="text-xs text-slate-500">Ref Transaksi: {{ $transaction->reference_code }}</p>
                </div>
                <img src="{{ asset('images/logo-miqa.png') }}" alt="MIQA" class="h-14 w-auto">
            </div>

            @if ($order)
                <div class="space-y-3">
                    <h2 class="text-sm font-extrabold text-[#061E3A] uppercase tracking-wider">Rincian Item Pesanan</h2>
                    <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 p-4">
                        @foreach ($order->items as $item)
                            <div class="py-2.5 first:pt-0 last:pb-0 flex justify-between text-sm">
                                <div>
                                    <span class="font-bold text-[#061E3A]">{{ $item->product?->name }}</span>
                                    @if ($item->batch)
                                        <span class="text-xs text-amber-800 font-semibold block">Batch: {{ $item->batch->name }}</span>
                                    @endif
                                    @if ($item->productVariant)
                                        <span class="text-xs text-emerald-800 font-semibold block">Varian: {{ $item->productVariant->name }} (×{{ $item->quantity }})</span>
                                    @endif
                                </div>
                                <span class="font-extrabold text-[#061E3A]">
                                    Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($order->enrollments->isNotEmpty())
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 space-y-2">
                        <p class="text-sm font-extrabold text-emerald-950">✓ Akses Kelas & Enrollment Aktif</p>
                        @foreach ($order->enrollments as $enrollment)
                            <p class="text-xs text-emerald-900">
                                • Terdaftar di <strong>{{ $enrollment->product?->name }}</strong>
                                @if ($enrollment->billingInvoices->isNotEmpty())
                                    ({{ $enrollment->billingInvoices->count() }} jadwal tagihan Biaya Pendidikan bulanan otomatis telah dibuat)
                                @endif
                            </p>
                        @endforeach
                    </div>
                @endif
            @elseif (!empty($billingInvoice))
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-5 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-600">Program Kelas:</span>
                        <span class="font-bold text-[#061E3A]">{{ $billingInvoice->enrollment?->product?->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Periode Tagihan:</span>
                        <span class="font-bold text-[#061E3A]">Bulan ke-{{ $billingInvoice->month_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Nominal Biaya Pendidikan:</span>
                        <span class="font-extrabold text-[#061E3A]">Rp {{ number_format((float) $billingInvoice->amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Status Tagihan:</span>
                        <span class="font-extrabold uppercase {{ $billingInvoice->status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $billingInvoice->status }}
                        </span>
                    </div>
                </div>
            @endif

            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('storefront.index') }}"
                       class="px-5 py-3 rounded-xl border border-slate-300 text-sm font-bold text-[#061E3A] hover:border-[#D4AF37]">
                        ← Kembali ke Katalog
                    </a>

                    @if ($order && ($transaction->status === 'paid' || $order->payment_status === 'paid'))
                        <a href="{{ route('orders.invoice.view', $order) }}"
                           class="px-4 py-3 rounded-xl border border-[#061E3A]/20 bg-white text-sm font-bold text-[#061E3A] hover:border-[#D4AF37]">
                            🧾 Invoice Digital
                        </a>
                        <a href="{{ route('orders.invoice', $order) }}"
                           class="px-4 py-3 rounded-xl bg-[#061E3A] text-[#F4D57B] text-sm font-bold hover:bg-[#08264A]">
                            ⬇ Unduh PDF
                        </a>
                    @endif
                </div>

                <a href="{{ url('/miqans') }}"
                   class="px-6 py-3 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow-md hover:brightness-105 transition">
                    Masuk ke Portal Peserta (/miqans) →
                </a>
            </div>
        </div>
    </div>

    @if ($transaction->status === 'paid')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof window.miqaTrackEvent === 'function') {
                    window.miqaTrackEvent('Purchase', {
                        transaction_id: @json($order?->order_number ?? $transaction->reference_code),
                        value: {{ (float) $transaction->amount }},
                        currency: 'IDR'
                    });
                }
            });
        </script>
    @endif
@endsection
