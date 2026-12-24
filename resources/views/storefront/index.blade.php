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
                    Daftar Intensive Class terstruktur, ikuti Short Class tematik, dan miliki Produk Digital serta Official Merchandise MIQANS dalam satu platform terpadu.
                </p>
            </div>
        </div>
    </section>

    @if (! $activeType || $activeType === 'batch_class')
        <x-storefront.intensive-class-section />
    @endif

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
                        'batch_class' => 'Intensive Class',
                        'short_class' => 'Short Class',
                        'digital_product' => 'Produk Digital',
                        'merchandise' => 'Merchandise',
                    ];
                @endphp
                @foreach ($filters as $typeKey => $label)
                    <a href="{{ route('storefront.products', $typeKey ? ['type' => $typeKey] : []) }}"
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
                <a href="{{ route('storefront.products') }}" class="mt-4 inline-block text-sm font-bold text-[#C89B2B] hover:underline">Lihat Semua Katalog →</a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach ($products as $product)
                    @php
                        $activeVariants = $product->variants->where('is_active', true);
                        $hasVariants = $activeVariants->isNotEmpty();
                        $displayPrice = $hasVariants
                            ? (float) $activeVariants->map(fn (\App\Models\ProductVariant $v): float => $v->effectivePrice($product))->min()
                            : (float) $product->price;
                    @endphp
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
                                        Intensive Class
                                    </span>
                                @elseif ($product->type === 'short_class')
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-sky-500 text-white shadow">
                                        Short Class
                                    </span>
                                @elseif ($product->type === 'digital_product')
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-indigo-600 text-white shadow">
                                        {{ filled($product->category?->name) ? $product->category->name : 'Produk Digital' }}
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow">
                                        Merchandise
                                    </span>
                                @endif

                                @if ($product->is_alumni_only)
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-[#041428] text-[#F4D57B] border border-[#D4AF37] shadow">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                        <span>Eksklusif Alumni</span>
                                    </span>
                                @endif
                            </div>

                            @if ($product->type === 'batch_class' && $product->has_monthly_billing)
                                <div class="absolute bottom-3 right-3">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#041428]/90 text-[#F4D57B] border border-[#D4AF37]/40">
                                        + Biaya Pendidikan Rp {{ number_format((float) $product->monthly_fee, 0, ',', '.') }}/bln ({{ $product->billing_months }}x)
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
                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-500">
                                                <svg class="w-3.5 h-3.5 shrink-0 text-[#C89B2B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                                </svg>
                                                <span>{{ $product->learning_sessions_count }} Modul</span>
                                            </span>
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
                                        {{ $product->type === 'batch_class' ? 'Biaya Pendaftaran Awal' : ($hasVariants ? 'Harga Mulai' : 'Harga') }}
                                    </span>
                                    <span class="text-lg font-extrabold text-[#061E3A]">
                                        Rp {{ number_format($displayPrice, 0, ',', '.') }}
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
