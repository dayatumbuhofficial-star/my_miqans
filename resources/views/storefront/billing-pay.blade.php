@extends('layouts.storefront')

@section('title', 'Pembayaran Tagihan Biaya Pendidikan #' . $invoice->invoice_number . ' — My MIQANS')

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="mb-6">
            <a href="{{ url('/miqans') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#061E3A] hover:text-[#C89B2B]">
                <span>← Kembali ke Portal My MIQANS</span>
            </a>
        </div>

        <div class="bg-white rounded-2xl border-t-4 border-[#D4AF37] border border-slate-200 shadow-lg p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-200">
                <div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $invoice->status === 'overdue' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900' }}">
                        Tagihan Biaya Pendidikan Bulan ke-{{ $invoice->month_number }} ({{ strtoupper($invoice->status) }})
                    </span>
                    <h1 class="text-2xl font-extrabold text-[#061E3A] mt-2">
                        Invoice #{{ $invoice->invoice_number }}
                    </h1>
                    <p class="text-xs text-slate-500">
                        Peserta: {{ $invoice->user?->name }} • Jatuh Tempo: {{ $invoice->due_date?->format('d M Y') }}
                    </p>
                </div>
                <img src="{{ asset('images/logo-miqa.png') }}" alt="MIQA" class="h-14 w-auto">
            </div>

            <!-- Invoice Summary -->
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-2">
                <div class="flex justify-between text-sm">
                    <span class="text-slate-600 font-medium">Program Kelas / Batch:</span>
                    <span class="font-bold text-[#061E3A]">
                        {{ $invoice->enrollment?->product?->name ?? 'Kelas Batch MIQA' }}
                        @if ($invoice->enrollment?->batch)
                            ({{ $invoice->enrollment->batch->name }})
                        @endif
                    </span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-slate-600 font-medium">Periode Tagihan:</span>
                    <span class="font-bold text-[#061E3A]">Biaya Pendidikan Bulan ke-{{ $invoice->month_number }}</span>
                </div>
                <div class="flex justify-between items-center pt-3 border-t border-slate-200">
                    <span class="text-sm font-bold text-[#061E3A]">Total Nominal Biaya Pendidikan:</span>
                    <span class="text-2xl font-extrabold text-[#061E3A]">
                        Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- Payment Method Selection Form -->
            <form action="{{ route('billing.pay.process', $invoice) }}" method="POST" class="space-y-6">
                @csrf

                <!-- Automatic Payment Gateways -->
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

                <!-- Manual Transfer & Static QRIS -->
                @if ($manualChannels->isNotEmpty())
                    <div class="pt-4 border-t border-slate-200">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">Transfer Manual & QRIS Statis</span>
                            <h3 class="text-sm font-bold text-slate-700">Upload Bukti Transfer (Verifikasi Finance)</h3>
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

                <button type="submit"
                        class="w-full py-4 px-6 rounded-2xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-base shadow-lg hover:brightness-105 transition">
                    Lanjutkan Pembayaran Biaya Pendidikan →
                </button>
            </form>
        </div>
    </div>
@endsection
