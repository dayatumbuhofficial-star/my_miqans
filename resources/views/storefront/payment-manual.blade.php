@extends('layouts.storefront')

@section('title', 'Instruksi Pembayaran Manual & Upload Bukti — ' . $transaction->reference_code)

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12" x-data="{ copied: false }">
        <div class="bg-white rounded-2xl border-t-4 border-[#D4AF37] border border-slate-200 shadow-lg p-8 space-y-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-200">
                <div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider {{ $transaction->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($transaction->status === 'waiting_verification' ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-[#061E3A]') }}">
                        Status: {{ $transaction->status === 'waiting_verification' ? 'Menunggu Verifikasi Finance' : strtoupper($transaction->status) }}
                    </span>
                    <h1 class="text-2xl font-extrabold text-[#061E3A] mt-2">
                        Instruksi {{ $channel?->name ?? 'Pembayaran Manual' }}
                    </h1>
                    <p class="text-xs text-slate-500">Referensi: {{ $transaction->reference_code }} • Order: {{ $order?->order_number }}</p>
                </div>
                <img src="{{ asset('images/logo-miqa.png') }}" alt="MIQA" class="h-14 w-auto">
            </div>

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
            @if ($transaction->status !== 'paid')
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
            @else
                <div class="pt-4 border-t border-slate-200 text-center">
                    <a href="{{ route('payment.status', $transaction->reference_code) }}"
                       class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow">
                        Lihat Ringkasan Pesanan Lunas →
                    </a>
                </div>
            @endif
        </div>
    </div>
@endsection
