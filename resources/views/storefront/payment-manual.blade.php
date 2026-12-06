@extends('layouts.storefront')

@php
    $isPaid = ($transaction->status === 'paid')
        || ($order && $order->payment_status === 'paid')
        || (! empty($billingInvoice) && $billingInvoice->status === 'paid');
    $paidAt = $order?->paid_at ?? $transaction->paid_at;
@endphp

@section('title', ($isPaid ? 'Pembayaran Lunas (Terverifikasi)' : 'Instruksi Pembayaran Manual & Upload Bukti') . ' — ' . $transaction->reference_code)

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12" x-data="{ copied: false }">
        <div class="bg-white rounded-2xl border-t-4 border-[#D4AF37] border border-slate-200 shadow-lg p-8 space-y-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-200">
                <div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider {{ $isPaid ? 'bg-emerald-100 text-emerald-800' : ($transaction->status === 'waiting_verification' ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-[#061E3A]') }}">
                        @if ($isPaid)
                            Status: Lunas (Terverifikasi)
                        @elseif ($transaction->status === 'waiting_verification')
                            Status: Menunggu Verifikasi Finance
                        @else
                            Status: {{ strtoupper($transaction->status) }}
                        @endif
                    </span>
                    <h1 class="text-2xl font-extrabold text-[#061E3A] mt-2">
                        @if ($isPaid)
                            Pembayaran Lunas (Terverifikasi)
                        @else
                            Instruksi {{ $channel?->name ?? 'Pembayaran Manual' }}
                        @endif
                    </h1>
                    <p class="text-xs text-slate-500">Referensi: {{ $transaction->reference_code }}@if ($order) • Order: {{ $order->order_number }}@endif</p>
                </div>
                <img src="{{ asset('images/logo-miqa.png') }}" alt="MIQA" class="h-14 w-auto">
            </div>

            @if ($isPaid)
                <!-- Paid Confirmation Summary Card -->
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-6 space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white font-extrabold">✓</span>
                        <div>
                            <h2 class="text-base font-extrabold text-emerald-950">Terima kasih! Pembayaran Anda telah dikonfirmasi lunas.</h2>
                            <p class="text-xs text-emerald-800 mt-0.5">Akses kelas / produk digital serta pencatatan invoice resmi Anda telah aktif.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-emerald-200/80 text-xs">
                        <div>
                            <span class="text-emerald-700 block">Nominal Lunas</span>
                            <strong class="text-base text-emerald-950">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</strong>
                        </div>
                        <div>
                            <span class="text-emerald-700 block">Waktu Verifikasi Lunas</span>
                            <strong class="text-emerald-950">{{ $paidAt ? $paidAt->format('d M Y H:i') . ' WIB' : 'Terverifikasi Lunas' }}</strong>
                        </div>
                    </div>
                </div>

                @if ($order && $order->items->isNotEmpty())
                    <div class="space-y-2.5">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Rincian Item Dibeli</h3>
                        <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 p-4">
                            @foreach ($order->items as $item)
                                <div class="py-2 first:pt-0 last:pb-0 flex justify-between text-sm">
                                    <div>
                                        <span class="font-bold text-[#061E3A]">{{ $item->product?->name ?? 'Produk' }}</span>
                                        <span class="text-xs text-slate-500 block">Qty: {{ $item->quantity }}</span>
                                    </div>
                                    <span class="font-extrabold text-[#061E3A]">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($order)
                            <a href="{{ route('orders.invoice.view', $order) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-[#061E3A]/20 bg-white text-xs sm:text-sm font-bold text-[#061E3A] hover:border-[#D4AF37] transition">
                                🧾 Lihat Invoice Digital
                            </a>
                            <a href="{{ route('orders.invoice', $order) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#061E3A] text-[#F4D57B] text-xs sm:text-sm font-bold hover:bg-[#08264A] transition">
                                ⬇ Unduh Invoice (PDF)
                            </a>
                        @endif
                    </div>

                    <a href="{{ url('/miqans/enrollments') }}"
                       class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow hover:brightness-105 transition">
                        Masuk ke Kelas / Portal MIQANS →
                    </a>
                </div>
            @else
                <!-- Rejection Alert if previously rejected -->
                @if ($transaction->rejection_reason)
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-rose-900">
                        <p class="text-sm font-extrabold">Bukti Transfer Sebelumnya Ditolak:</p>
                        <p class="text-xs mt-1">{{ $transaction->rejection_reason }}</p>
                        <p class="text-xs font-semibold mt-2">Silakan unggah ulang bukti transfer yang valid di bawah ini.</p>
                    </div>
                @endif

                <!-- Nominal & Account / QRIS Card -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-200">
                        <span class="text-sm font-bold text-slate-600">Nominal yang Harus Ditransfer:</span>
                        <span class="text-2xl font-extrabold text-[#061E3A]">
                            Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                        </span>
                    </div>

                    @if ($channel?->account_number)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <span class="block text-xs text-slate-500">Nomor Rekening / Tujuan:</span>
                                <span class="text-lg font-extrabold text-[#061E3A]">{{ $channel->account_number }}</span>
                                @if ($channel->account_name)
                                    <span class="block text-xs font-semibold text-slate-600">a.n. {{ $channel->account_name }}</span>
                                @endif
                            </div>
                            <button type="button"
                                    @click="navigator.clipboard.writeText('{{ $channel->account_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="px-4 py-2 rounded-xl bg-[#061E3A] text-[#F4D57B] text-xs font-bold hover:bg-[#08264A] transition">
                                <span x-text="copied ? '✓ Tersalin!' : 'Salin Nomor Rekening'">Salin Nomor Rekening</span>
                            </button>
                        </div>
                    @endif

                    @if ($channel?->qris_image_path || str_contains(strtolower((string) $channel?->code), 'qris'))
                        <div class="pt-4 border-t border-slate-200 flex flex-col items-center text-center">
                            <p class="text-xs font-bold text-[#061E3A] mb-3">Scan Kode QRIS Statis MIQA:</p>
                            <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-sm">
                                @if ($channel?->qris_image_path)
                                    <img src="{{ asset('storage/' . $channel->qris_image_path) }}" alt="QRIS Statis MIQA" class="max-h-64 w-auto mx-auto">
                                @else
                                    <img src="{{ asset('images/logo-miqa.png') }}" alt="QRIS MIQA" class="h-36 w-auto mx-auto">
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($channel?->instructions)
                        <div class="pt-3 border-t border-slate-200 text-xs text-slate-600 leading-relaxed">
                            <p class="font-bold text-[#061E3A] mb-1">Petunjuk Pembayaran:</p>
                            <p>{{ $channel->instructions }}</p>
                        </div>
                    @endif
                </div>

                <!-- Proof Preview if already uploaded -->
                @if ($transaction->proof_image_path)
                    <div class="rounded-2xl bg-amber-50/60 border border-amber-200 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-extrabold text-[#061E3A]">Bukti Pembayaran Telah Diunggah</p>
                                <p class="text-xs text-slate-600">Status saat ini: <strong>{{ $transaction->status === 'waiting_verification' ? 'Menunggu Verifikasi Tim Finance MIQA' : strtoupper($transaction->status) }}</strong></p>
                            </div>
                            <a href="{{ asset('storage/' . $transaction->proof_image_path) }}" target="_blank"
                               class="px-3.5 py-2 rounded-xl bg-white border border-slate-300 text-xs font-bold text-[#061E3A] hover:border-[#D4AF37]">
                                Lihat File Bukti ↗
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Upload Proof Form -->
                <form action="{{ route('payment.manual.proof', $transaction->reference_code) }}" method="POST" enctype="multipart/form-data"
                      class="pt-4 border-t border-slate-200 space-y-4">
                    @csrf
                    <div>
                        <label for="proof_file" class="block text-sm font-extrabold text-[#061E3A] mb-2">
                            {{ $transaction->proof_image_path ? 'Unggah Ulang Bukti Transfer (JPG, PNG, WEBP, atau PDF maks. 5MB)' : 'Unggah Bukti Transfer / Bukti Bayar QRIS' }}
                            <span class="text-rose-600">*</span>
                        </label>
                        <input type="file" name="proof_file" id="proof_file" required accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-[#061E3A] file:px-4 file:py-2 file:text-xs file:font-bold file:text-[#F4D57B]">
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 px-6 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow-md hover:brightness-105 transition">
                        Kirim Bukti Pembayaran untuk Diverifikasi →
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
