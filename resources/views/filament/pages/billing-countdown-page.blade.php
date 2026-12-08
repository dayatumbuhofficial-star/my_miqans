<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Top Mode Tabs: Pengingat SPP vs Visual Email Builder --}}
        <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-2 shadow-sm">
            <button type="button"
                    wire:click="$set('activeTab', 'reminders')"
                    class="flex-1 min-w-[180px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'reminders' ? 'bg-[#061E3A] text-[#F4D57B] shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5' }}">
                🔔 Daftar &amp; Kirim Pengingat SPP
            </button>
            <button type="button"
                    wire:click="$set('activeTab', 'email_builder')"
                    class="flex-1 min-w-[180px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'email_builder' ? 'bg-[#061E3A] text-[#F4D57B] shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5' }}">
                🎨 Email Builder Pengingat SPP (Visual)
            </button>
        </div>

        @if ($activeTab === 'reminders')
            {{-- 4 Summary Countdown Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <button type="button" wire:click="$set('countdownRange', 'overdue')"
                        class="text-left rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-rose-50/80 dark:bg-rose-950/40 p-5 shadow-sm hover:brightness-95 transition">
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">Overdue (Terlambat)</div>
                    <div class="text-3xl font-extrabold text-rose-800 dark:text-rose-200 mt-1">{{ $summary['overdue'] }}</div>
                    <div class="text-[11px] text-rose-600 dark:text-rose-300 mt-1">Tagihan melewati jatuh tempo</div>
                </button>

                <button type="button" wire:click="$set('countdownRange', 'h0_h3')"
                        class="text-left rounded-2xl border border-red-200 dark:border-red-500/30 bg-red-50/80 dark:bg-red-950/40 p-5 shadow-sm hover:brightness-95 transition">
                    <div class="text-xs font-bold uppercase tracking-wider text-red-700 dark:text-red-300">Hari H (0 Hari)</div>
                    <div class="text-3xl font-extrabold text-red-800 dark:text-red-200 mt-1">{{ $summary['h0'] }}</div>
                    <div class="text-[11px] text-red-600 dark:text-red-300 mt-1">Jatuh tempo tepat hari ini</div>
                </button>

                <button type="button" wire:click="$set('countdownRange', 'h0_h3')"
                        class="text-left rounded-2xl border border-orange-200 dark:border-orange-500/30 bg-orange-50/80 dark:bg-orange-950/40 p-5 shadow-sm hover:brightness-95 transition">
                    <div class="text-xs font-bold uppercase tracking-wider text-orange-700 dark:text-orange-300">H-1 s/d H-3</div>
                    <div class="text-3xl font-extrabold text-orange-800 dark:text-orange-200 mt-1">{{ $summary['h1_h3'] }}</div>
                    <div class="text-[11px] text-orange-600 dark:text-orange-300 mt-1">Prioritas tinggi menjelang jatuh tempo</div>
                </button>

                <button type="button" wire:click="$set('countdownRange', 'h4_h7')"
                        class="text-left rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50/80 dark:bg-sky-950/40 p-5 shadow-sm hover:brightness-95 transition">
                    <div class="text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">H-4 s/d H-7</div>
                    <div class="text-3xl font-extrabold text-sky-800 dark:text-sky-200 mt-1">{{ $summary['h4_h7'] }}</div>
                    <div class="text-[11px] text-sky-600 dark:text-sky-300 mt-1">Pengingat awal 4-7 hari sebelum jatuh tempo</div>
                </button>
            </div>

            {{-- Filters, In-App + Email Toggle & Countdown Table --}}
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-white/10 pb-4">
                    <div>
                        <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                            🔔 Daftar Tagihan SPP Urut Paling Mendesak
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-300">
                            Pengiriman utama menggunakan <strong>Notifikasi In-App</strong> langsung ke lonceng &amp; Dashboard MIQANS. Centang opsi di kanan untuk mengirim juga via Email.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-[#D4AF37]/50 bg-amber-50/70 dark:bg-white/5 text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B] cursor-pointer">
                            <input type="checkbox" wire:model.live="alsoSendEmail" class="rounded border-slate-300 text-[#061E3A] focus:ring-[#D4AF37]">
                            <span>Kirim juga via Email</span>
                        </label>

                        <select wire:model.live="countdownRange"
                                class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                            @foreach ($rangeOptions as $val => $label)
                                <option value="{{ $val }}" class="text-slate-900">{{ $label }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="productFilter"
                                class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                            <option value="" class="text-slate-900">Semua Program</option>
                            @foreach ($products as $pid => $pname)
                                <option value="{{ $pid }}" class="text-slate-900">{{ $pname }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="batchFilter"
                                class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                            <option value="" class="text-slate-900">Semua Batch</option>
                            @foreach ($batches as $bid => $bname)
                                <option value="{{ $bid }}" class="text-slate-900">{{ $bname }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($invoices->isEmpty())
                    <div class="py-12 text-center text-sm text-slate-500 dark:text-slate-300">
                        Alhamdulillah, tidak ada tagihan SPP yang sesuai dengan filter rentang ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                                    <th class="py-2.5 px-3">Countdown</th>
                                    <th class="py-2.5 px-3">Murid &amp; NIM</th>
                                    <th class="py-2.5 px-3">Program / Batch</th>
                                    <th class="py-2.5 px-3">Bulan</th>
                                    <th class="py-2.5 px-3 text-right">Nominal</th>
                                    <th class="py-2.5 px-3">Jatuh Tempo</th>
                                    <th class="py-2.5 px-3">Pengingat Terakhir</th>
                                    <th class="py-2.5 px-3 text-right">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                                @foreach ($invoices as $invoice)
                                    @php
                                        $meta = $invoice->countdownMeta($today);
                                        $waUrl = $invoice->whatsappReminderUrl();
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5 transition">
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold {{ $meta['badge_classes'] }}">
                                                {{ $meta['label'] }}
                                            </span>
                                        </td>

                                        <td class="py-3 px-3">
                                            <div class="font-bold text-[#061E3A] dark:text-white">{{ $invoice->user?->name ?? '-' }}</div>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-300 font-mono">
                                                {{ $invoice->user?->nim ?? 'No NIM' }} • {{ $invoice->user?->email }}
                                            </div>
                                        </td>

                                        <td class="py-3 px-3">
                                            <div class="font-semibold text-xs text-[#061E3A] dark:text-white">
                                                {{ $invoice->enrollment?->product?->name ?? '-' }}
                                            </div>
                                            @if ($invoice->enrollment?->batch)
                                                <div class="text-[11px] text-amber-700 dark:text-amber-300">
                                                    {{ $invoice->enrollment->batch->name }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="py-3 px-3 whitespace-nowrap text-xs font-semibold">
                                            Bulan ke-{{ $invoice->month_number }}
                                            <div class="text-[10px] font-mono text-slate-400">{{ $invoice->invoice_number }}</div>
                                        </td>

                                        <td class="py-3 px-3 text-right whitespace-nowrap font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                            Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                                        </td>

                                        <td class="py-3 px-3 whitespace-nowrap text-xs">
                                            {{ $invoice->due_date?->format('d M Y') }}
                                        </td>

                                        <td class="py-3 px-3 whitespace-nowrap text-xs text-slate-500 dark:text-slate-300">
                                            {{ $invoice->latestReminderLabel() }}
                                        </td>

                                        <td class="py-3 px-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                        wire:click="sendSingleReminder({{ $invoice->id }})"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 transition">
                                                    🔔 {{ $alsoSendEmail ? 'In-App + Email' : 'Kirim In-App' }}
                                                </button>

                                                @if ($waUrl)
                                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                                       class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition">
                                                        💬 Chat WA
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @else
            {{-- TAB 2: Visual Email Builder + Live Preview --}}
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                <!-- Left: Builder Controls -->
                <div class="xl:col-span-6 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-white/10">
                        <div>
                            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">🎨 Pengaturan Visual Email Builder</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-300">Susun blok email pengingat SPP tanpa koding.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="resetEmailBuilder"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-white/20 text-xs font-bold text-slate-600 dark:text-slate-200 hover:border-[#D4AF37]">
                                Reset Default
                            </button>
                            <button type="button" wire:click="saveEmailBuilder"
                                    class="px-4 py-1.5 rounded-lg text-xs font-extrabold shadow transition hover:brightness-105"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                💾 Simpan Desain
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-[#061E3A] dark:text-slate-200 mb-1">Subjek Email</label>
                            <input type="text" wire:model.live="emailBuilder.subject"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs text-slate-800 dark:text-white">
                        </div>

                        <div>
                            <label class="block font-bold text-[#061E3A] dark:text-slate-200 mb-1">Warna Header</label>
                            <div class="flex items-center gap-2">
                                <input type="color" wire:model.live="emailBuilder.header_color" class="h-9 w-12 rounded-lg border border-slate-300">
                                <input type="text" wire:model.live="emailBuilder.header_color" class="flex-1 rounded-xl border border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-[#061E3A] dark:text-slate-200 mb-1">Warna Tombol &amp; Aksen</label>
                            <div class="flex items-center gap-2">
                                <input type="color" wire:model.live="emailBuilder.button_color" class="h-9 w-12 rounded-lg border border-slate-300">
                                <input type="text" wire:model.live="emailBuilder.button_color" class="flex-1 rounded-xl border border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-mono">
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-bold text-[#061E3A] dark:text-slate-200 mb-1">Judul Banner Header</label>
                            <input type="text" wire:model.live="emailBuilder.banner_title"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs text-slate-800 dark:text-white">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="inline-flex items-center gap-2 font-bold text-[#061E3A] dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model.live="emailBuilder.show_logo" class="rounded border-slate-300">
                                <span>Tampilkan Logo MIQA di Header Email</span>
                            </label>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-bold text-[#061E3A] dark:text-slate-200 mb-1">Teks Footer Email</label>
                            <input type="text" wire:model.live="emailBuilder.footer_text"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs text-slate-800 dark:text-white">
                        </div>
                    </div>

                    <!-- Placeholders Reference -->
                    <div class="rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-3 text-[11px] space-y-1.5">
                        <p class="font-extrabold text-[#061E3A] dark:text-[#F4D57B]">Variabel Dinamis yang Didukung:</p>
                        <div class="flex flex-wrap gap-1.5 font-mono">
                            @foreach (['{nama_miqans}', '{program}', '{nominal}', '{jatuh_tempo}', '{nomor_invoice}', '{link_bayar}'] as $var)
                                <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/15 text-[#061E3A] dark:text-slate-200">{{ $var }}</span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Modular Content Blocks Repeater -->
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Blok Konten Modular</p>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" wire:click="addEmailBlock('paragraph')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-[11px] font-bold hover:bg-amber-100">+ Paragraf</button>
                                <button type="button" wire:click="addEmailBlock('invoice_summary')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-[11px] font-bold hover:bg-amber-100">+ Ringkasan Tagihan</button>
                                <button type="button" wire:click="addEmailBlock('cta_button')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-[11px] font-bold hover:bg-amber-100">+ Tombol CTA</button>
                                <button type="button" wire:click="addEmailBlock('info_note')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-[11px] font-bold hover:bg-amber-100">+ Catatan Info</button>
                            </div>
                        </div>

                        @foreach (($emailBuilder['blocks'] ?? []) as $idx => $block)
                            <div class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-white/5 p-3.5 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <select wire:model.live="emailBuilder.blocks.{{ $idx }}.type"
                                            class="rounded-lg border border-slate-300 dark:border-white/20 bg-white dark:bg-slate-900 px-2.5 py-1 text-xs font-bold text-[#061E3A] dark:text-white">
                                        <option value="paragraph">Paragraf Teks</option>
                                        <option value="invoice_summary">Kotak Ringkasan Tagihan</option>
                                        <option value="cta_button">Tombol CTA Bayar</option>
                                        <option value="info_note">Info / Catatan Tambahan</option>
                                    </select>

                                    <div class="flex items-center gap-1">
                                        <button type="button" wire:click="moveEmailBlock({{ $idx }}, 'up')" class="px-2 py-1 rounded bg-white dark:bg-white/10 border border-slate-200 text-xs">↑</button>
                                        <button type="button" wire:click="moveEmailBlock({{ $idx }}, 'down')" class="px-2 py-1 rounded bg-white dark:bg-white/10 border border-slate-200 text-xs">↓</button>
                                        <button type="button" wire:click="removeEmailBlock({{ $idx }})" class="px-2 py-1 rounded bg-rose-50 text-rose-600 border border-rose-200 text-xs font-bold">✕</button>
                                    </div>
                                </div>

                                <textarea wire:model.live="emailBuilder.blocks.{{ $idx }}.content"
                                          rows="2"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/20 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-800 dark:text-white"></textarea>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Right: Live Email Preview -->
                <div class="xl:col-span-6 rounded-2xl border border-slate-200 dark:border-white/10 bg-slate-100 dark:bg-slate-950 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">👁️ Live Preview Desain Email</h3>
                            <p class="text-[11px] text-slate-500">Subjek: <strong class="text-[#061E3A] dark:text-[#F4D57B]">{{ $previewSubject }}</strong></p>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-slate-200/70 dark:bg-slate-900 p-4 overflow-x-auto">
                        {!! $previewHtml !!}
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
