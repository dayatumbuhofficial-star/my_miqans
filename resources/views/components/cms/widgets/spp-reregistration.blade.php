@props(['widget', 'page' => null])

@php
    $settings = $widget->settings ?? [];
    $mode = $settings['mode'] ?? 'both';
    $title = $settings['title'] ?? 'Layanan Biaya Pendidikan & Pendaftaran Ulang MIQANS';
    $subtitle = $settings['subtitle'] ?? 'Cek tagihan Biaya Pendidikan bulanan secara instan menggunakan NIM, No. WhatsApp, atau Email, atau lakukan pendaftaran ulang program lanjutan.';
    $sppButtonText = $settings['spp_button_text'] ?? 'Cek Tagihan Biaya Pendidikan';
    $reregButtonText = $settings['rereg_button_text'] ?? 'Kirim Pendaftaran Ulang';
    $paymentInstructions = $settings['payment_instructions'] ?? null;
    $targetBatchId = filled($settings['target_batch_id'] ?? null) ? (int) $settings['target_batch_id'] : null;
    $targetProductId = filled($settings['target_product_id'] ?? null) ? (int) $settings['target_product_id'] : null;

    $sourceSlug = $page?->slug ?? request()->route('slug') ?? 'homepage';
    $sourceTitle = $page?->title ?? 'Layanan Biaya Pendidikan & Daftar Ulang';

    $authUser = auth()->user();
    $initialInvoices = [];
    if ($authUser && $mode !== 'reregistration_only') {
        $initialInvoices = \App\Models\BillingInvoice::with(['enrollment.product', 'enrollment.batch'])
            ->where('user_id', $authUser->id)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->orderBy('due_date', 'asc')
            ->get()
            ->map(fn ($inv): array => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'program' => $inv->enrollment?->product?->name ?? 'Program MIQA',
                'batch' => $inv->enrollment?->batch?->name ?? '-',
                'month_number' => $inv->month_number,
                'due_date' => $inv->due_date?->format('d M Y') ?? '-',
                'amount_formatted' => 'Rp ' . number_format((float) $inv->amount, 0, ',', '.'),
                'status' => $inv->status,
                'pay_url' => route('billing.pay', $inv),
            ])
            ->values()
            ->all();
    }

    $availableBatches = \App\Models\Batch::with('product')
        ->whereIn('status', ['open', 'ongoing'])
        ->orderByDesc('id')
        ->get();

    $defaultTab = $mode === 'reregistration_only' ? 'rereg' : 'spp';
@endphp

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10"
     x-data="{
        activeTab: '{{ $defaultTab }}',
        identifier: '{{ $authUser ? ($authUser->nim ?: $authUser->email) : '' }}',
        loading: false,
        searched: {{ $authUser ? 'true' : 'false' }},
        found: {{ $authUser ? 'true' : 'false' }},
        studentName: '{{ $authUser ? e($authUser->name) : '' }}',
        studentNim: '{{ $authUser ? e($authUser->nim ?? '') : '' }}',
        statusMessage: '',
        invoices: @js($initialInvoices),
        async lookupSpp() {
            if (!this.identifier.trim()) {
                this.statusMessage = 'Masukkan NIM MIQANS, No. WhatsApp, atau Email terlebih dahulu.';
                return;
            }
            this.loading = true;
            this.statusMessage = '';
            try {
                const res = await fetch('{{ route('cms.spp.lookup') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ identifier: this.identifier.trim() }),
                });
                const data = await res.json();
                this.searched = true;
                this.found = !!data.found;
                this.studentName = data.student_name || '';
                this.studentNim = data.student_nim || '';
                this.invoices = data.invoices || [];
                this.statusMessage = data.message || '';
            } catch (e) {
                this.statusMessage = 'Gagal memeriksa tagihan. Silakan coba lagi.';
            } finally {
                this.loading = false;
            }
        }
     }">
    <div class="rounded-3xl border border-[#D4AF37]/35 bg-white dark:bg-[#061E3A] text-slate-900 dark:text-white shadow-2xl overflow-hidden">
        {{-- Header --}}
        <div class="px-6 sm:px-10 py-8 text-center text-white"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0a2f5c 100%);">
            <span class="inline-flex items-center px-3.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/40">
                💳 Layanan Cepat MIQANS
            </span>
            <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $title }}</h2>
            @if(filled($subtitle))
                <p class="mt-2 text-sm sm:text-base text-slate-300 max-w-2xl mx-auto leading-relaxed">{{ $subtitle }}</p>
            @endif

            @if($mode === 'both')
                <div class="mt-6 inline-flex rounded-2xl bg-white/10 p-1.5 gap-1.5 border border-white/15">
                    <button type="button"
                            @click="activeTab = 'spp'"
                            :class="activeTab === 'spp' ? 'bg-[#D4AF37] text-[#041428] shadow' : 'text-white/85 hover:text-white'"
                            class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition">
                        💳 Bayar Biaya Pendidikan
                    </button>
                    <button type="button"
                            @click="activeTab = 'rereg'"
                            :class="activeTab === 'rereg' ? 'bg-[#D4AF37] text-[#041428] shadow' : 'text-white/85 hover:text-white'"
                            class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition">
                        📝 Pendaftaran Ulang
                    </button>
                </div>
            @endif
        </div>

        <div class="p-6 sm:p-10 space-y-6">
            @if(session('cms_rereg_success'))
                <div class="rounded-2xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-200 px-4 py-3 text-sm font-semibold">
                    {{ session('cms_rereg_success') }}
                </div>
            @endif

            {{-- TAB 1: BAYAR SPP BULANAN --}}
            @if($mode !== 'reregistration_only')
                <div x-show="activeTab === 'spp'" class="space-y-6">
                    <form @submit.prevent="lookupSpp()" class="flex flex-col sm:flex-row gap-3">
                        <input type="text"
                               x-model="identifier"
                               placeholder="Masukkan NIM MIQANS, No. WhatsApp (08...), atau Email"
                               class="flex-1 rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-4 py-3 text-sm text-slate-900 dark:text-white focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                        <button type="submit"
                                :disabled="loading"
                                class="px-6 py-3 rounded-xl font-extrabold text-sm shadow-lg transition hover:brightness-110 shrink-0"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            <span x-text="loading ? 'Mencari...' : '{{ $sppButtonText }}'">{{ $sppButtonText }}</span>
                        </button>
                    </form>

                    <template x-if="statusMessage">
                        <div class="rounded-xl border px-4 py-3 text-xs font-bold"
                             :class="found ? 'border-sky-200 bg-sky-50 text-sky-800 dark:bg-sky-900/30 dark:text-sky-200' : 'border-rose-200 bg-rose-50 text-rose-800 dark:bg-rose-900/30 dark:text-rose-200'"
                             x-text="statusMessage"></div>
                    </template>

                    <template x-if="found && invoices.length > 0">
                        <div class="space-y-3">
                            <div class="text-xs font-bold text-slate-500 dark:text-slate-300">
                                Tagihan Biaya Pendidikan atas nama <strong class="text-[#061E3A] dark:text-[#F4D57B]" x-text="studentName"></strong>
                                <span x-show="studentNim" x-text="'(' + studentNim + ')'"></span>:
                            </div>

                            <template x-for="inv in invoices" :key="inv.id">
                                <div class="rounded-2xl border border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-[#041428]/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-extrabold text-sm text-[#061E3A] dark:text-white" x-text="inv.program"></span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B]" x-text="'Bulan ke-' + inv.month_number"></span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                                                  :class="inv.status === 'overdue' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800'"
                                                  x-text="inv.status === 'overdue' ? 'Terlambat' : 'Belum Lunas'"></span>
                                        </div>
                                        <div class="text-xs text-slate-500 dark:text-slate-300">
                                            <span x-text="inv.batch"></span> • Jatuh Tempo: <strong x-text="inv.due_date"></strong> • <span x-text="inv.invoice_number"></span>
                                        </div>
                                        <div class="text-base font-black text-[#D4AF37]" x-text="inv.amount_formatted"></div>
                                    </div>

                                    <a :href="inv.pay_url"
                                       class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110 shrink-0"
                                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                        Bayar Sekarang →
                                    </a>
                                </div>
                            </template>
                        </div>
                    </template>

                    @if(filled($paymentInstructions))
                        <div class="rounded-xl border border-[#D4AF37]/30 bg-[#D4AF37]/10 px-4 py-3 text-xs text-slate-700 dark:text-slate-200">
                            ℹ️ {{ $paymentInstructions }}
                        </div>
                    @endif
                </div>
            @endif

            {{-- TAB 2: PENDAFTARAN ULANG --}}
            @if($mode !== 'spp_only')
                <div x-show="activeTab === 'rereg'" @if($mode === 'both') x-cloak @endif>
                    <form method="POST" action="{{ route('cms.reregistration.submit') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="source_page_slug" value="{{ $sourceSlug }}">
                        <input type="hidden" name="source_page_title" value="{{ $sourceTitle }}">
                        @if($targetProductId)
                            <input type="hidden" name="product_id" value="{{ $targetProductId }}">
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                                <input type="text" name="name" required value="{{ old('name', $authUser?->name) }}"
                                       placeholder="Nama lengkap peserta"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-4 py-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1">NIM MIQANS (Opsional)</label>
                                <input type="text" name="nim" value="{{ old('nim', $authUser?->nim) }}"
                                       placeholder="Misal: MIQA-2026-0001"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-4 py-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1">No. WhatsApp *</label>
                                <input type="tel" name="phone" required value="{{ old('phone', $authUser?->phone) }}"
                                       placeholder="0812xxxxxxxx"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-4 py-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1">Email Aktif *</label>
                                <input type="email" name="email" required value="{{ old('email', $authUser?->email) }}"
                                       placeholder="email@domain.com"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-4 py-2.5 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1">Pilih Program / Batch Lanjutan</label>
                                <select name="batch_id"
                                        class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-4 py-2.5 text-sm font-semibold">
                                    <option value="">-- Pilih Batch / Program Lanjutan --</option>
                                    @foreach($availableBatches as $b)
                                        <option value="{{ $b->id }}" @selected((int) old('batch_id', $targetBatchId) === $b->id)>
                                            {{ $b->name }} — {{ $b->product?->name ?? 'Program Intensive' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1">Catatan Tambahan (Opsional)</label>
                                <textarea name="notes" rows="2" placeholder="Catatan jadwal atau pertanyaan..."
                                          class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-4 py-2.5 text-sm">{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" name="go_to_product" value="1" checked class="rounded text-[#D4AF37]">
                                <span>Lanjutkan langsung ke halaman Checkout program setelah kirim</span>
                            </label>

                            <button type="submit"
                                    class="px-6 py-3 rounded-xl font-extrabold text-sm shadow-lg transition hover:brightness-110"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                {{ $reregButtonText }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
