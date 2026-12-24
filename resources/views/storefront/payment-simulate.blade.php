@extends('layouts.storefront')

@section('title', 'Simulasi Pembayaran Sandbox — ' . $transaction->reference_code)

@section('content')
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="bg-white rounded-2xl border-t-4 border-[#D4AF37] border border-slate-200 shadow-lg p-8">
            <div class="flex items-center justify-between pb-6 border-b border-slate-200">
                <div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-900">
                        Sandbox Payment Simulator ({{ strtoupper($transaction->paymentGateway->code) }})
                    </span>
                    <h1 class="text-2xl font-extrabold text-[#061E3A] mt-2">
                        {{ $transaction->paymentChannel?->name ?? $transaction->paymentGateway->name }}
                    </h1>
                    <p class="text-xs text-slate-500">
                        Ref: {{ $transaction->reference_code }}
                        @if ($order)
                            • Order: {{ $order->order_number }}
                        @elseif (!empty($billingInvoice))
                            • Tagihan Biaya Pendidikan: {{ $billingInvoice->invoice_number }} (Bulan ke-{{ $billingInvoice->month_number }})
                        @endif
                    </p>
                </div>
                <img src="{{ asset('images/logo-miqa.png') }}" alt="MIQA" class="h-14 w-auto">
            </div>

            <div class="py-6 space-y-4">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 flex items-center justify-between">
                    <span class="text-sm font-bold text-slate-600">Total Nominal Pembayaran:</span>
                    <span class="text-2xl font-extrabold text-[#061E3A]">
                        Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                    </span>
                </div>

                @if ($order)
                    <div class="text-xs text-slate-600 space-y-1">
                        <p class="font-bold text-[#061E3A]">Item dalam Pesanan:</p>
                        @foreach ($order->items as $item)
                            <p>• {{ $item->product?->name }} ({{ $item->quantity }}x) — Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</p>
                        @endforeach
                    </div>
                @elseif (!empty($billingInvoice))
                    <div class="text-xs text-slate-600 space-y-1">
                        <p class="font-bold text-[#061E3A]">Rincian Tagihan Biaya Pendidikan:</p>
                        <p>• {{ $billingInvoice->enrollment?->product?->name }} — Biaya Pendidikan Bulan ke-{{ $billingInvoice->month_number }} ({{ $billingInvoice->invoice_number }})</p>
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row gap-4">
                <form action="{{ route('payment.simulate.process', $transaction->reference_code) }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="action" value="paid">
                    <button type="submit"
                            class="w-full py-3.5 px-6 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow-md hover:brightness-105 transition">
                        ✓ Simulasikan Bayar Lunas
                    </button>
                </form>

                <form action="{{ route('payment.simulate.process', $transaction->reference_code) }}" method="POST" class="flex-1">
                    @csrf
                    <input type="hidden" name="action" value="expired">
                    <button type="submit"
                            class="w-full py-3.5 px-6 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm shadow transition">
                        ✕ Simulasikan Expired
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
