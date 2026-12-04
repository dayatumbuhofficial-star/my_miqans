@extends('layouts.storefront')

@section('title', 'My MIQANS — Katalog Program Akademi & Official Merchandise MIQA')

@section('content')
    <!-- Executive Hero Banner -->
    <section class="bg-miqa-navy relative overflow-hidden border-b border-[#D4AF37]/30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-16 relative z-10">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/40 mb-4">
                    Official Storefront & Akademi MIQANS
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">
                    Bangun Karakter & Retorika Dakwah Bersama <span class="text-[#F4D57B]">MIQA</span>
                </h1>
                <p class="mt-4 text-base sm:text-lg text-slate-300 leading-relaxed">
                    Daftar Kelas Batch Reguler, ikuti Short Class tematik, dan miliki Official Merchandise MIQANS dalam satu keranjang transaksi hybrid yang praktis.
                </p>
            </div>
        </div>
    </section>

    <!-- Catalog Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Mobile & Desktop Filter Pills -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-2xl font-extrabold text-[#061E3A]">Katalog Program & Merchandise</h2>
                <p class="text-sm text-slate-600">Pilih program pembelajaran atau merchandise eksklusif MIQANS</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @php
                    $filters = [
                        null => 'Semua',
                        'batch_class' => 'Kelas Batch',
                        'short_class' => 'Short Class',
                        'merchandise' => 'Merchandise',
                    ];
                @endphp
                @foreach ($filters as $typeKey => $label)
                    <a href="{{ route('storefront.index', $typeKey ? ['type' => $typeKey] : []) }}"
                       class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition {{ $activeType === $typeKey ? 'bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]' : 'bg-white text-slate-700 border border-slate-200 hover:border-[#D4AF37]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Product Grid -->
        @if ($products->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
                <p class="text-lg font-bold text-[#061E3A]">Belum ada produk pada kategori ini.</p>
                <a href="{{ route('storefront.index') }}" class="mt-4 inline-block text-sm font-bold text-[#C89B2B] hover:underline">Lihat Semua Katalog →</a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach ($products as $product)
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col overflow-hidden group">
                        <!-- Thumbnail / Header Cover -->
                        <div class="relative h-52 bg-miqa-navy flex items-center justify-center overflow-hidden">
                            @if ($product->thumbnail)
                                <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <img src="{{ asset('images/logo-miqa.png') }}" alt="{{ $product->name }}" class="h-24 w-auto opacity-90 group-hover:scale-105 transition-transform duration-300">
                            @endif

                            <!-- Type Badge -->
                            <div class="absolute top-4 left-4 flex flex-wrap items-center gap-1.5">
                                @if ($product->type === 'batch_class')
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-miqa-gold-gradient text-[#041428] shadow">
                                        Kelas Batch
                                    </span>
                                @elseif ($product->type === 'short_class')
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-sky-500 text-white shadow">
                                        Short Class
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow">
                                        Merchandise
                                    </span>
                                @endif

                                @if ($product->is_alumni_only)
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#041428] text-[#F4D57B] border border-[#D4AF37] shadow">
                                        ★ Eksklusif Alumni
                                    </span>
                                @endif
                            </div>

                            @if ($product->type === 'batch_class' && $product->has_monthly_billing)
                                <div class="absolute bottom-3 right-3">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#041428]/90 text-[#F4D57B] border border-[#D4AF37]/40">
                                        + SPP Rp {{ number_format((float) $product->monthly_fee, 0, ',', '.') }}/bln ({{ $product->billing_months }}x)
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Card Content -->
                        <div class="p-6 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="text-xl font-extrabold text-[#061E3A] group-hover:text-[#C89B2B] transition">
                                    <a href="{{ route('storefront.show', $product->slug) }}">{{ $product->name }}</a>
                                </h3>
                                @if ($product->creator_id && $product->creator)
                                    @php
                                        $creatorInitials = collect(explode(' ', $product->creator->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                    @endphp
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-50 text-[#061E3A] border border-[#D4AF37]/50">
                                            @if ($product->creator->avatarUrl())
                                                <img src="{{ $product->creator->avatarUrl() }}" alt="{{ $product->creator->name }}" class="w-4 h-4 rounded-full object-cover">
                                            @else
                                                <span class="w-4 h-4 rounded-full inline-flex items-center justify-center text-[9px] bg-[#061E3A] text-[#F4D57B]">{{ $creatorInitials ?: 'K' }}</span>
                                            @endif
                                            <span>Kelas Kreator • Oleh {{ $product->creator->name }}</span>
                                        </span>
                                        @if (($product->learning_sessions_count ?? 0) > 0)
                                            <span class="text-[11px] font-bold text-slate-500">📑 {{ $product->learning_sessions_count }} Modul</span>
                                        @endif
                                    </div>
                                @endif
                                <div class="mt-2 text-sm text-slate-600 line-clamp-3">
                                    {!! strip_tags((string) $product->description) !!}
                                </div>
                            </div>

                            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between gap-4">
                                <div>
                                    <span class="block text-xs text-slate-500 font-medium">
                                        {{ $product->type === 'batch_class' ? 'Biaya Pendaftaran Awal' : 'Harga' }}
                                    </span>
                                    <span class="text-lg font-extrabold text-[#061E3A]">
                                        Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                    </span>
                                </div>

                                <a href="{{ route('storefront.show', $product->slug) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#061E3A] hover:bg-[#08264A] text-[#F4D57B] text-xs sm:text-sm font-bold transition shadow-sm">
                                    <span>Pilih & Detail</span>
                                    <span>→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
