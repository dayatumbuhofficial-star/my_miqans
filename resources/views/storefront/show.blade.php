@extends('layouts.storefront')

@section('title', $product->name . ' — My MIQANS')

@section('content')
    @php
        $activeVariants = $product->activeVariants;
        $hasVariants = $activeVariants->isNotEmpty();

        $variantsData = $activeVariants->map(function ($variant) use ($product): array {
            $effectivePrice = $variant->effectivePrice($product);
            $comparePrice = $variant->compare_at_price !== null ? (float) $variant->compare_at_price : null;
            $discountPct = $variant->discountPercent($product);

            return [
                'id' => $variant->id,
                'name' => $variant->name,
                'price' => $effectivePrice,
                'compare_at_price' => $comparePrice,
                'discount_percent' => $discountPct,
                'description' => (string) ($variant->description ?? ''),
                'stock' => $variant->stock,
                'weight_grams' => $variant->weight_grams,
                'out_of_stock' => $variant->stock !== null && $variant->stock <= 0,
            ];
        })->values()->all();

        $defaultVariant = collect($variantsData)->first(fn ($v) => ! $v['out_of_stock']) ?? ($variantsData[0] ?? null);
        $initialVariantId = $defaultVariant['id'] ?? null;
        $initialPrice = $defaultVariant ? (float) $defaultVariant['price'] : (float) $product->price;

        $totalModules = $product->learningSessions->count();
        $totalMaterials = $product->learningSessions->sum(fn ($s) => $s->materials->count());

        $organizerName = ($product->creator_id && $product->creator)
            ? $product->creator->name
            : "Muslim Qur'anic Academy Aqsyanna (MIQA)";
        $organizerAvatar = ($product->creator_id && $product->creator)
            ? $product->creator->avatarUrl()
            : asset('images/logo-miqa.png');
        $organizerInitials = collect(explode(' ', $organizerName))
            ->filter()
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('');

        $isAlumniBlocked = $product->is_alumni_only && (! auth()->check() || ! auth()->user()->isAlumni());
        $isMerchandise = $product->type === 'merchandise';
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-10"
         x-data="{
            variants: @js($variantsData),
            selectedVariantId: @js($initialVariantId),
            basePrice: {{ (float) $product->price }},
            baseComparePrice: {{ $product->compare_at_price ? (float) $product->compare_at_price : 'null' }},
            baseDiscountPercent: {{ $product->discountPercent() }},
            qty: 1,
            activeTab: 'description',
            get selectedVariant() {
                return this.variants.find(v => v.id === this.selectedVariantId) || null;
            },
            get currentPrice() {
                return this.selectedVariant ? Number(this.selectedVariant.price) : this.basePrice;
            },
            get currentComparePrice() {
                if (this.selectedVariant) {
                    if (!this.selectedVariant.compare_at_price) return null;
                    const cp = Number(this.selectedVariant.compare_at_price);
                    return cp > this.currentPrice ? cp : null;
                }
                if (this.baseComparePrice && Number(this.baseComparePrice) > this.basePrice) {
                    return Number(this.baseComparePrice);
                }
                return null;
            },
            get currentDiscountPercent() {
                return this.selectedVariant ? Number(this.selectedVariant.discount_percent || 0) : this.baseDiscountPercent;
            },
            get currentSubtotal() {
                return Math.max(0, this.currentPrice * Math.max(1, Number(this.qty || 1)));
            },
            get maxStock() {
                if (!this.selectedVariant || this.selectedVariant.stock === null) return 50;
                return Math.max(1, Number(this.selectedVariant.stock));
            },
            selectVariant(id) {
                const v = this.variants.find(item => item.id === id);
                if (!v || v.out_of_stock) return;
                this.selectedVariantId = id;
                if (this.qty > this.maxStock) {
                    this.qty = this.maxStock;
                }
            },
            formatRupiah(val) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));
            }
         }">

        <!-- Breadcrumb -->
        <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-500">
            <a href="{{ route('storefront.index') }}" class="font-semibold hover:text-[#061E3A] transition">Beranda</a>
            <span>›</span>
            <a href="{{ route('storefront.index', ['type' => $product->type]) }}" class="font-semibold hover:text-[#061E3A] transition">
                Katalog {{ \App\Models\Product::parentTypeLabel($product->type) }}
            </a>
            @if ($product->category)
                <span>›</span>
                <span class="font-semibold text-slate-600">{{ $product->category->name }}</span>
            @endif
            <span>›</span>
            <span class="font-bold text-[#061E3A] line-clamp-1">{{ $product->name }}</span>
        </nav>

        <!-- Main 3-Column Modern E-Commerce Grid -->
        <form action="{{ route('cart.add') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            @if ($hasVariants)
                <input type="hidden" name="product_variant_id" :value="selectedVariantId">
            @endif

            <!-- COLUMN 1 (LEFT): Media Produk -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
                    <div class="relative rounded-xl bg-gradient-to-br from-[#041428] via-[#061E3A] to-[#08264A] overflow-hidden flex items-center justify-center min-h-[300px] sm:min-h-[360px] p-4">
                        @if ($product->thumbnail)
                            <img src="{{ asset('storage/' . $product->thumbnail) }}"
                                 alt="{{ $product->name }}"
                                 class="w-full max-h-[420px] object-contain rounded-lg shadow-md">
                        @else
                            <img src="{{ asset('images/logo-miqa.png') }}"
                                 alt="{{ $product->name }}"
                                 class="h-40 w-auto drop-shadow-xl">
                        @endif

                        <!-- Top-left Product Type Badge -->
                        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                            @if ($product->type === 'batch_class')
                                <span class="px-3 py-1 rounded-full text-[11px] font-extrabold bg-miqa-gold-gradient text-[#041428] shadow">Kelas Full Stack</span>
                            @elseif ($product->type === 'short_class')
                                <span class="px-3 py-1 rounded-full text-[11px] font-extrabold bg-amber-500 text-white shadow">Short Class</span>
                            @elseif ($product->type === 'digital_product')
                                <span class="px-3 py-1 rounded-full text-[11px] font-extrabold bg-sky-500 text-white shadow">Produk Digital</span>
                            @else
                                <span class="px-3 py-1 rounded-full text-[11px] font-extrabold bg-emerald-600 text-white shadow">Produk Fisik</span>
                            @endif

                            @if ($product->is_alumni_only)
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-extrabold bg-[#041428]/90 text-[#F4D57B] border border-[#D4AF37] shadow">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                    <span>Eksklusif Alumni</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Quick Metadata Chips -->
                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                        @if ($product->category)
                            <span class="px-3 py-1 rounded-lg bg-slate-100 text-[#061E3A] font-bold">
                                {{ $product->category->name }}
                            </span>
                        @endif
                        @if ($product->duration_months)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 font-bold">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Durasi {{ $product->duration_months }} Bulan</span>
                            </span>
                        @endif
                        @if ($totalModules > 0)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-sky-50 text-sky-900 border border-sky-200 font-bold">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                <span>{{ $totalModules }} Modul • {{ $totalMaterials }} Materi</span>
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- COLUMN 2 (CENTER): Info Produk, Pemilih Varian/Paket, & Tab Detail -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-5">
                    <!-- Title & Organizer -->
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#061E3A] leading-tight">
                            {{ $product->name }}
                        </h1>

                        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs">
                            @if ($product->creator_id && $product->creator && !empty($creatorPage))
                                <a href="{{ url('/toko/' . $creatorPage->slug) }}"
                                   class="group inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200 hover:border-[#D4AF37] hover:bg-amber-50/70 hover:shadow-sm transition">
                                    @if ($organizerAvatar)
                                        <img src="{{ $organizerAvatar }}" alt="{{ $organizerName }}" class="w-5 h-5 rounded-full object-cover border border-[#D4AF37]">
                                    @else
                                        <span class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B]">
                                            {{ $organizerInitials ?: 'M' }}
                                        </span>
                                    @endif
                                    <span class="font-bold text-[#061E3A] group-hover:text-[#9A7412] transition">
                                        Kelas Kreator • Oleh {{ $product->creator->name }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Terverifikasi</span>
                                    </span>
                                    <span class="text-[#C89B2B] font-extrabold group-hover:translate-x-0.5 transition">→</span>
                                </a>
                            @else
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200">
                                    @if ($organizerAvatar)
                                        <img src="{{ $organizerAvatar }}" alt="{{ $organizerName }}" class="w-5 h-5 rounded-full object-cover border border-[#D4AF37]">
                                    @else
                                        <span class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B]">
                                            {{ $organizerInitials ?: 'M' }}
                                        </span>
                                    @endif
                                    <span class="font-bold text-[#061E3A]">Resmi MIQA</span>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Terverifikasi</span>
                                    </span>
                                </div>
                            @endif

                            <span class="inline-flex items-center gap-1.5 text-slate-600 font-semibold">
                                <svg class="w-4 h-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <strong>{{ number_format($soldCount, 0, ',', '.') }}</strong> {{ $isMerchandise ? 'Terjual' : 'Peserta' }}
                            </span>
                        </div>
                    </div>

                    <!-- Real-Time Dynamic Price Block -->
                    <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 space-y-1.5">
                        <div class="flex flex-wrap items-baseline gap-3">
                            <span class="text-3xl font-extrabold text-[#061E3A]" x-text="formatRupiah(currentPrice)">
                                Rp {{ number_format($initialPrice, 0, ',', '.') }}
                            </span>

                            <template x-if="currentComparePrice">
                                <span class="text-sm font-semibold text-slate-400 line-through" x-text="formatRupiah(currentComparePrice)"></span>
                            </template>

                            <template x-if="currentDiscountPercent > 0">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-100 text-rose-700"
                                      x-text="'Hemat ' + currentDiscountPercent + '%'"></span>
                            </template>
                        </div>

                        @if ($product->supportsInstallment())
                            <p class="text-xs font-bold text-amber-800">
                                Opsi Cicilan / Biaya Pendidikan: Rp {{ number_format((float) $product->monthly_fee, 0, ',', '.') }} × {{ $product->effectiveBillingMonths() }} Bulan
                            </p>
                        @endif
                    </div>

                    <!-- Interactive Variant / Package Picker -->
                    @if ($hasVariants)
                        <div class="space-y-3 pt-1">
                            <div class="flex items-center justify-between">
                                <label class="text-sm font-extrabold text-[#061E3A]">
                                    {{ $isMerchandise ? 'Pilih Varian / Ukuran' : 'Pilih Paket / Varian' }} <span class="text-rose-600">*</span>
                                </label>
                                <span class="text-xs font-semibold text-slate-500" x-text="selectedVariant ? selectedVariant.name : ''"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($variantsData as $v)
                                    <button type="button"
                                            @click="selectVariant({{ $v['id'] }})"
                                            {{ $v['out_of_stock'] ? 'disabled' : '' }}
                                            :class="selectedVariantId === {{ $v['id'] }}
                                                ? 'border-[#D4AF37] bg-[#061E3A] text-white shadow-md ring-2 ring-[#D4AF37]/30'
                                                : 'border-slate-200 bg-white text-[#061E3A] hover:border-[#D4AF37]/70 hover:bg-amber-50/40'"
                                            class="text-left rounded-xl border p-3.5 transition-all {{ $v['out_of_stock'] ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <span class="text-xs sm:text-sm font-extrabold leading-snug"
                                                  :class="selectedVariantId === {{ $v['id'] }} ? 'text-[#F4D57B]' : 'text-[#061E3A]'">
                                                {{ $v['name'] }}
                                            </span>
                                            @if ($v['discount_percent'] > 0)
                                                <span class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-rose-500 text-white">
                                                    -{{ $v['discount_percent'] }}%
                                                </span>
                                            @endif
                                        </div>

                                        <div class="mt-1 flex items-baseline gap-2">
                                            <span class="text-xs font-bold"
                                                  :class="selectedVariantId === {{ $v['id'] }} ? 'text-white' : 'text-slate-700'">
                                                Rp {{ number_format((float) $v['price'], 0, ',', '.') }}
                                            </span>
                                            @if ($v['compare_at_price'] && $v['compare_at_price'] > $v['price'])
                                                <span class="text-[11px] line-through"
                                                      :class="selectedVariantId === {{ $v['id'] }} ? 'text-slate-300' : 'text-slate-400'">
                                                    Rp {{ number_format((float) $v['compare_at_price'], 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($v['stock'] !== null)
                                            <p class="mt-1 text-[11px]"
                                               :class="selectedVariantId === {{ $v['id'] }} ? 'text-slate-300' : 'text-slate-500'">
                                                {{ $v['out_of_stock'] ? 'Stok / Kuota Habis' : 'Tersedia: ' . $v['stock'] }}
                                            </p>
                                        @endif
                                    </button>
                                @endforeach
                            </div>

                            <!-- Selected Variant Detail & Benefit Box -->
                            <template x-if="selectedVariant && selectedVariant.description">
                                <div class="rounded-xl border border-[#D4AF37]/45 bg-amber-50/60 p-4 space-y-1">
                                    <p class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#061E3A]">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-[#C89B2B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                                        </svg>
                                        <span>Detail &amp; Benefit: <span x-text="selectedVariant.name"></span></span>
                                    </p>
                                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line" x-text="selectedVariant.description"></p>
                                </div>
                            </template>
                        </div>
                    @endif

                    <!-- Batch Selection for Full Stack Batch Class -->
                    @if ($product->type === 'batch_class')
                        <div class="pt-1">
                            <label for="batch_id" class="block text-sm font-extrabold text-[#061E3A] mb-2">
                                Pilih Angkatan / Batch Kelas <span class="text-rose-600">*</span>
                            </label>
                            @if ($product->batches->isEmpty())
                                <p class="text-xs text-rose-600 font-semibold">Saat ini belum ada Batch yang membuka pendaftaran untuk kelas ini.</p>
                            @else
                                <select name="batch_id" id="batch_id" required
                                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-[#061E3A] focus:border-[#D4AF37] focus:outline-none">
                                    @foreach ($product->batches as $batch)
                                        <option value="{{ $batch->id }}">
                                            {{ $batch->name }} ({{ $batch->code }}) — Mulai {{ $batch->start_date?->format('d M Y') }} (Kuota: {{ $batch->quota }})
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    @endif

                    <!-- Payment Scheme for Batch / Short Class -->
                    @if (in_array($product->type, ['batch_class', 'short_class'], true) && $product->allow_full_payment && $product->supportsInstallment())
                        <div class="space-y-2 pt-1">
                            <label class="block text-sm font-extrabold text-[#061E3A]">
                                Skema Pembayaran <span class="text-rose-600">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:border-[#D4AF37] cursor-pointer bg-slate-50/60">
                                    <input type="radio" name="payment_scheme" value="full" checked class="mt-1 text-[#061E3A]">
                                    <div>
                                        <span class="block text-xs font-extrabold text-[#061E3A]">Bayar Lunas Sekaligus</span>
                                        <span class="block text-[11px] text-slate-600">Tanpa tagihan bulanan</span>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-amber-200 hover:border-[#D4AF37] cursor-pointer bg-amber-50/40">
                                    <input type="radio" name="payment_scheme" value="installment" class="mt-1 text-[#061E3A]">
                                    <div>
                                        <span class="block text-xs font-extrabold text-[#061E3A]">Cicilan / Biaya Pendidikan Bulanan</span>
                                        <span class="block text-[11px] text-amber-900">Rp {{ number_format((float) $product->monthly_fee, 0, ',', '.') }} × {{ $product->effectiveBillingMonths() }} Bln</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    @elseif (in_array($product->type, ['batch_class', 'short_class'], true) && $product->supportsInstallment() && ! $product->allow_full_payment)
                        <input type="hidden" name="payment_scheme" value="installment">
                    @endif
                </div>

                <!-- Content Tabs (Deskripsi, Kurikulum, Info Kreator — Balanced 3-Column Bar, No Overflow Clipping) -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="grid grid-cols-3 border-b border-slate-200 bg-slate-50/80">
                        <button type="button"
                                @click="activeTab = 'description'"
                                :class="activeTab === 'description' ? 'border-b-2 border-[#D4AF37] text-[#061E3A] bg-white font-extrabold' : 'text-slate-500 hover:text-[#061E3A] font-semibold'"
                                class="px-3 py-3.5 text-xs sm:text-sm text-center transition">
                            Deskripsi
                        </button>
                        <button type="button"
                                @click="activeTab = 'curriculum'"
                                :class="activeTab === 'curriculum' ? 'border-b-2 border-[#D4AF37] text-[#061E3A] bg-white font-extrabold' : 'text-slate-500 hover:text-[#061E3A] font-semibold'"
                                class="px-3 py-3.5 text-xs sm:text-sm text-center transition">
                            Kurikulum
                        </button>
                        <button type="button"
                                @click="activeTab = 'organizer'"
                                :class="activeTab === 'organizer' ? 'border-b-2 border-[#D4AF37] text-[#061E3A] bg-white font-extrabold' : 'text-slate-500 hover:text-[#061E3A] font-semibold'"
                                class="px-3 py-3.5 text-xs sm:text-sm text-center transition">
                            Info Kreator
                        </button>
                    </div>

                    <div class="p-6">
                        <!-- Tab 1: Deskripsi -->
                        <div x-show="activeTab === 'description'" class="prose prose-sm max-w-none text-slate-600 leading-relaxed">
                            {!! $product->description !!}
                        </div>

                        <!-- Tab 2: Kurikulum / Materi -->
                        <div x-show="activeTab === 'curriculum'" style="display: none;" class="space-y-3">
                            @if ($product->learningSessions->isNotEmpty())
                                @foreach ($product->learningSessions->sortBy('meeting_number') as $idx => $session)
                                    <div class="rounded-xl border border-slate-200 p-4 space-y-2">
                                        <p class="text-sm font-extrabold text-[#061E3A]">
                                            {{ $session->meeting_number ? 'Modul ' . $session->meeting_number . ': ' : 'Sesi ' . ($idx + 1) . ': ' }}{{ $session->title }}
                                        </p>
                                        @if ($session->materials->isNotEmpty())
                                            <ul class="space-y-1.5 pl-1">
                                                @foreach ($session->materials as $mat)
                                                    <li class="flex items-center gap-2 text-xs text-slate-600">
                                                        <span class="text-[#C89B2B]">●</span>
                                                        <span>{{ $mat->title }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-xs text-slate-400">Materi pembelajaran disiapkan untuk peserta terdaftar.</p>
                                        @endif
                                    </div>
                                @endforeach
                            @elseif ($isMerchandise)
                                <div class="text-xs text-slate-600 space-y-2">
                                    <p class="font-bold text-[#061E3A]">Informasi Pengiriman Produk Fisik:</p>
                                    <p>Produk dikirim langsung dari Sekretariat MIQA dengan pilihan kurir ekspedisi reguler, kargo, maupun instan yang tersedia di halaman checkout.</p>
                                </div>
                            @else
                                <p class="text-xs text-slate-500">Detail kurikulum &amp; akses materi akan langsung tersedia di Portal MIQANS setelah pendaftaran selesai.</p>
                            @endif
                        </div>

                        <!-- Tab 3: Info Kreator / Penyelenggara -->
                        <div x-show="activeTab === 'organizer'" style="display: none;" class="space-y-4">
                            <div class="flex items-start gap-3.5">
                                @if ($organizerAvatar)
                                    <img src="{{ $organizerAvatar }}" alt="{{ $organizerName }}" class="w-14 h-14 rounded-full object-cover border-2 border-[#D4AF37] shrink-0">
                                @else
                                    <span class="w-14 h-14 rounded-full inline-flex items-center justify-center text-base font-extrabold bg-[#061E3A] text-[#F4D57B] shrink-0">
                                        {{ $organizerInitials ?: 'M' }}
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm sm:text-base font-extrabold text-[#061E3A]">{{ $creatorPage?->display_name ?: $organizerName }}</p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>Penyelenggara Terverifikasi My MIQANS</span>
                                        </span>
                                        @if ($product->creator_id && ($creatorProductsCount ?? 0) > 0)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900">
                                                <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                                </svg>
                                                <span>{{ $creatorProductsCount }} Produk Tayang</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if ($creatorPage?->tagline || $product->creator?->creator_specialty)
                                        <p class="text-xs text-slate-600 font-semibold mt-1">{{ $creatorPage?->tagline ?: $product->creator->creator_specialty }}</p>
                                    @endif
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                {{ $creatorPage?->about_me ?: ($product->creator?->creator_bio ?: 'Program resmi berkualitas tinggi di ekosistem My MIQANS dengan dukungan akses pembelajaran terpusat.') }}
                            </p>
                            @if ($product->creator_id && !empty($creatorPage))
                                <div class="pt-1">
                                    <a href="{{ url('/toko/' . $creatorPage->slug) }}"
                                       class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] shadow transition">
                                        <span>Kunjungi Toko &amp; Katalog Kreator →</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMN 3 (RIGHT): Sticky Purchase Action Box -->
            <div class="lg:col-span-3 lg:sticky lg:top-24 space-y-4">
                <div class="bg-white rounded-2xl border-t-4 border-[#D4AF37] border border-slate-200 shadow-md p-5 space-y-4">
                    <h2 class="text-sm font-extrabold text-[#061E3A]">Atur Pembelian</h2>

                    @if ($hasVariants)
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-xs">
                            <span class="text-slate-500 block">Paket / Varian Terpilih:</span>
                            <strong class="text-[#061E3A]" x-text="selectedVariant ? selectedVariant.name : '-'">
                                {{ $defaultVariant['name'] ?? '-' }}
                            </strong>
                        </div>
                    @endif

                    @if ($isMerchandise)
                        <div class="flex items-center justify-between gap-3">
                            <label for="quantity" class="text-xs font-bold text-slate-600">Jumlah (Qty)</label>
                            <div class="inline-flex items-center rounded-xl border border-slate-300 overflow-hidden bg-white">
                                <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-3 py-1.5 text-sm font-extrabold text-[#061E3A] hover:bg-slate-100">−</button>
                                <input type="number" name="quantity" id="quantity" x-model.number="qty" min="1" :max="maxStock" required
                                       class="w-12 text-center text-sm font-extrabold text-[#061E3A] border-x border-slate-200 py-1.5 focus:outline-none">
                                <button type="button" @click="qty = Math.min(maxStock, qty + 1)" class="px-3 py-1.5 text-sm font-extrabold text-[#061E3A] hover:bg-slate-100">+</button>
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="quantity" value="1">
                    @endif

                    <div class="pt-3 border-t border-slate-200 flex items-baseline justify-between">
                        <span class="text-xs font-bold text-slate-500">Subtotal</span>
                        <span class="text-xl font-extrabold text-[#061E3A]" x-text="formatRupiah(currentSubtotal)">
                            Rp {{ number_format($initialPrice, 0, ',', '.') }}
                        </span>
                    </div>

                    @if ($isAlumniBlocked)
                        <div class="rounded-xl border border-[#D4AF37]/50 bg-amber-50 p-3.5 space-y-2">
                            <p class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#061E3A]">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#C89B2B]" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                <span>Eksklusif Alumni MIQANS</span>
                            </p>
                            <p class="text-[11px] text-slate-700 leading-relaxed">
                                Produk ini khusus untuk pengguna berstatus <strong>Alumni MIQANS</strong>.
                            </p>
                            @guest
                                <a href="{{ url('/miqans/login') }}"
                                   class="block text-center px-3 py-2 rounded-lg bg-[#061E3A] text-[#F4D57B] text-xs font-bold hover:bg-[#08264A] transition">
                                    Login Akun Alumni →
                                </a>
                            @endguest
                        </div>
                    @endif

                    <div class="space-y-2.5 pt-1">
                        <button type="submit" name="redirect_to" value="checkout"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-miqa-gold-gradient text-[#041428] font-extrabold text-sm shadow-md hover:brightness-105 transition">
                            <span>Beli Sekarang →</span>
                        </button>

                        <button type="submit" name="redirect_to" value="cart"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#061E3A] hover:bg-[#08264A] text-white font-bold text-xs sm:text-sm shadow transition">
                            <span>+ Tambah ke Keranjang</span>
                        </button>
                    </div>

                    <!-- Trust & Access Highlights -->
                    <ul class="pt-3 border-t border-slate-100 space-y-2 text-[11px] text-slate-600">
                        <li class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ $isMerchandise ? 'Pengiriman aman & dukungan banyak ekspedisi' : 'Akses instan di Portal MIQANS setelah lunas' }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Invoice Digital resmi diterbitkan otomatis</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Pembayaran otomatis &amp; transfer manual terverifikasi</span>
                        </li>
                    </ul>
                </div>
            </div>
        </form>

        <!-- Related Products Section -->
        @if (isset($relatedProducts) && $relatedProducts->isNotEmpty())
            <section class="mt-14 pt-10 border-t border-slate-200 space-y-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-extrabold text-[#061E3A]">Produk &amp; Program Terkait</h2>
                        <p class="text-xs text-slate-500">Rekomendasi pilihan lainnya dari ekosistem My MIQANS</p>
                    </div>
                    <a href="{{ route('storefront.index') }}" class="text-xs font-extrabold text-[#C89B2B] hover:underline">
                        Lihat Semua Katalog →
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($relatedProducts as $rel)
                        @php
                            $relFirstVariant = $rel->activeVariants->first();
                            $relDisplayPrice = $relFirstVariant ? $relFirstVariant->effectivePrice($rel) : (float) $rel->price;
                        @endphp
                        <a href="{{ route('storefront.show', $rel->slug) }}"
                           class="group bg-white rounded-2xl border border-slate-200 hover:border-[#D4AF37] shadow-sm hover:shadow-md overflow-hidden flex flex-col transition">
                            <div class="h-44 bg-miqa-navy flex items-center justify-center p-4 overflow-hidden">
                                @if ($rel->thumbnail)
                                    <img src="{{ asset('storage/' . $rel->thumbnail) }}" alt="{{ $rel->name }}"
                                         class="h-full w-full object-contain group-hover:scale-105 transition-transform">
                                @else
                                    <img src="{{ asset('images/logo-miqa.png') }}" alt="{{ $rel->name }}" class="h-20 w-auto">
                                @endif
                            </div>
                            <div class="p-4 flex-1 flex flex-col justify-between space-y-2">
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#C89B2B]">
                                        {{ \App\Models\Product::parentTypeLabel($rel->type) }}
                                    </span>
                                    <h3 class="text-sm font-extrabold text-[#061E3A] line-clamp-2 mt-0.5 group-hover:text-[#C89B2B] transition">
                                        {{ $rel->name }}
                                    </h3>
                                </div>
                                <p class="text-sm font-extrabold text-[#061E3A] pt-1">
                                    Rp {{ number_format($relDisplayPrice, 0, ',', '.') }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.miqaTrackEvent === 'function') {
                window.miqaTrackEvent('ViewContent', {
                    content_id: {{ $product->id }},
                    content_name: @json($product->name),
                    content_type: @json($product->type),
                    value: {{ $initialPrice }},
                    currency: 'IDR'
                });
            }
        });
    </script>
@endsection
