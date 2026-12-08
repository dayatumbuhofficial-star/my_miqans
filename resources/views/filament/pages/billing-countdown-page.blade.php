<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Top 3-Tab Navigation Bar --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-2 shadow-sm flex flex-wrap items-center gap-2">
            @foreach([
                'dashboard' => '📊 Dashboard & Riwayat Blasting',
                'email_builder' => '✉️ Email Builder (Visual)',
                'api_settings' => '⚙️ Pengaturan API Channel (WA & Web Push)',
            ] as $tabKey => $tabLabel)
                <button type="button"
                        wire:click="$set('activeTab', '{{ $tabKey }}')"
                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === $tabKey ? 'bg-[#061E3A] text-[#F4D57B] shadow dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10' }}">
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        {{-- TAB 1: DASHBOARD & RIWAYAT BLASTING --}}
        @if($activeTab === 'dashboard')
            {{-- Date Picker & Filter Bar --}}
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 shadow-sm flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Periode Analitik</label>
                    <select wire:model.live="dateFilterMode"
                            class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                        <option value="all">Semua Waktu</option>
                        <option value="date">Tanggal Spesifik</option>
                        <option value="range">Rentang Tanggal</option>
                        <option value="month">Bulan &amp; Tahun</option>
                    </select>
                </div>

                @if($dateFilterMode === 'date')
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Pilih Tanggal</label>
                        <input type="date" wire:model.live="specificDate"
                               class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                    </div>
                @elseif($dateFilterMode === 'range')
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Dari Tanggal</label>
                        <input type="date" wire:model.live="dateFrom"
                               class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Sampai Tanggal</label>
                        <input type="date" wire:model.live="dateTo"
                               class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                    </div>
                @elseif($dateFilterMode === 'month')
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Bulan</label>
                        <select wire:model.live="filterMonth"
                                class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tahun</label>
                        <input type="number" wire:model.live="filterYear" min="2024" max="2035"
                               class="w-24 rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-800 dark:text-white">
                    </div>
                @endif

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Kategori</label>
                    <select wire:model.live="categoryFilter"
                            class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                        <option value="all">Semua Kategori</option>
                        @foreach(\App\Models\NotificationCampaign::CATEGORIES as $ck => $cl)
                            <option value="{{ $ck }}">{{ $cl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex-1 min-w-[200px]">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Cari Campaign</label>
                    <input type="search" wire:model.live.debounce.300ms="searchCampaign"
                           placeholder="Cari nama blasting atau judul pesan..."
                           class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
                </div>
            </div>

            {{-- 4 Dynamic Analytics KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Blasting / Campaign</div>
                    <div class="mt-2 text-3xl font-black text-[#061E3A] dark:text-white">{{ number_format($kpi['total_campaigns']) }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Campaign terkirim sesuai filter</div>
                </div>
                <div class="rounded-2xl border border-sky-200/80 dark:border-sky-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-300">Total Terkirim (Delivered)</div>
                    <div class="mt-2 text-3xl font-black text-sky-700 dark:text-sky-200">{{ number_format($kpi['total_delivered']) }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Penerima berhasil menerima pesan</div>
                </div>
                <div class="rounded-2xl border border-emerald-200/80 dark:border-emerald-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-300">Read / Open Rate</div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-3xl font-black text-emerald-600 dark:text-emerald-300">{{ $kpi['read_rate'] }}%</span>
                        <span class="text-xs font-bold text-slate-400">({{ number_format($kpi['total_read']) }} dibaca)</span>
                    </div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Persentase penerima melihat notifikasi</div>
                </div>
                <div class="rounded-2xl border border-amber-200/80 dark:border-amber-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-300">Click Rate / CTR</div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-3xl font-black text-amber-600 dark:text-amber-300">{{ $kpi['click_rate'] }}%</span>
                        <span class="text-xs font-bold text-slate-400">({{ number_format($kpi['total_click']) }} klik)</span>
                    </div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Persentase klik tombol / tautan CTA</div>
                </div>
            </div>

            {{-- Broadcast History Table --}}
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-white/10 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">Riwayat &amp; Hasil Blasting Omnichannel</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-300">Pantau performa pengiriman, open rate, dan klik CTA per campaign.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-[#041428] text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-100 dark:border-white/10">
                            <tr>
                                <th class="px-5 py-3 font-extrabold">Nama Blasting &amp; Kategori</th>
                                <th class="px-4 py-3 font-extrabold">Target Audiens</th>
                                <th class="px-4 py-3 font-extrabold">Channel Aktif</th>
                                <th class="px-4 py-3 font-extrabold">Waktu Kirim</th>
                                <th class="px-4 py-3 font-extrabold">Ringkasan Analitik</th>
                                <th class="px-5 py-3 text-right font-extrabold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse($campaigns as $camp)
                                <tr class="hover:bg-amber-50/40 dark:hover:bg-white/5 transition">
                                    <td class="px-5 py-3.5">
                                        <div class="font-extrabold text-[#061E3A] dark:text-white text-sm">{{ $camp->title }}</div>
                                        <span class="mt-1 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#D4AF37]/15 text-[#9A7412] dark:text-[#F4D57B]">
                                            {{ $camp->categoryLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 font-semibold text-slate-700 dark:text-slate-200">
                                        {{ $camp->audienceLabel() }}
                                        <div class="text-[11px] text-slate-400">{{ $camp->total_recipients }} target</div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach((array) $camp->channels as $ch)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                                                    {{ \App\Models\NotificationCampaign::CHANNELS[$ch] ?? $ch }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                        {{ $camp->sent_at?->format('d M Y • H:i') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                            <span class="text-sky-600 dark:text-sky-300">Terkirim: {{ $camp->sent_count }}</span>
                                            <span class="text-emerald-600 dark:text-emerald-300">Dilihat: {{ $camp->readRate() }}%</span>
                                            <span class="text-amber-600 dark:text-amber-300">Diklik: {{ $camp->clickRate() }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <button type="button"
                                                wire:click="openDetailModal({{ $camp->id }})"
                                                class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] transition">
                                            Detail Analitik
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                        Belum ada riwayat blasting pada periode ini. Klik <strong>+ Buat Push Notif</strong> di kanan atas untuk memulai.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        {{-- TAB 2: VISUAL EMAIL BUILDER --}}
        @elseif($activeTab === 'email_builder')
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                <div class="xl:col-span-6 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
                    <div>
                        <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">✉️ Email Builder Visual (Promo, Umum &amp; SPP)</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">
                            Placeholder didukung: <code>{nama}</code>, <code>{judul}</code>, <code>{pesan}</code>, <code>{link_cta}</code>, <code>{nama_miqans}</code>, <code>{program}</code>, <code>{nominal}</code>, <code>{jatuh_tempo}</code>, <code>{nomor_invoice}</code>, <code>{link_bayar}</code>.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">Subjek Email Default</label>
                            <input type="text" wire:model.live="emailBuilder.subject"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">Judul Banner Header</label>
                            <input type="text" wire:model.live="emailBuilder.banner_title"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Warna Header</label>
                            <input type="color" wire:model.live="emailBuilder.header_color" class="h-10 w-full rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Warna Tombol CTA</label>
                            <input type="color" wire:model.live="emailBuilder.button_color" class="h-10 w-full rounded-xl border border-slate-200">
                        </div>
                        <div class="sm:col-span-2 flex items-center gap-2">
                            <input type="checkbox" wire:model.live="emailBuilder.show_logo" id="eb_show_logo" class="rounded">
                            <label for="eb_show_logo" class="text-xs font-bold">Tampilkan Logo MIQA di Header Email</label>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">Teks Footer</label>
                            <textarea wire:model.live="emailBuilder.footer_text" rows="2"
                                      class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs"></textarea>
                        </div>
                    </div>

                    <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-white/10">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Blok Konten Modular</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" wire:click="addEmailBlock('paragraph')" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-white/10">+ Paragraf</button>
                                <button type="button" wire:click="addEmailBlock('invoice_summary')" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-white/10">+ Kotak Ringkasan</button>
                                <button type="button" wire:click="addEmailBlock('cta_button')" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-white/10">+ Tombol CTA</button>
                                <button type="button" wire:click="addEmailBlock('info_note')" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-white/10">+ Catatan</button>
                            </div>
                        </div>

                        @foreach(($emailBuilder['blocks'] ?? []) as $idx => $block)
                            <div class="rounded-xl border border-slate-200 dark:border-white/10 p-3 space-y-2 bg-slate-50/70 dark:bg-[#041428]/60">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-extrabold uppercase text-[#9A7412] dark:text-[#F4D57B]">{{ $block['type'] ?? 'paragraph' }}</span>
                                    <div class="flex items-center gap-1.5 text-[11px]">
                                        <button type="button" wire:click="moveEmailBlock({{ $idx }}, 'up')" class="px-1.5 py-0.5 rounded bg-white dark:bg-white/10">↑</button>
                                        <button type="button" wire:click="moveEmailBlock({{ $idx }}, 'down')" class="px-1.5 py-0.5 rounded bg-white dark:bg-white/10">↓</button>
                                        <button type="button" wire:click="removeEmailBlock({{ $idx }})" class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold">Hapus</button>
                                    </div>
                                </div>
                                <textarea wire:model.live="emailBuilder.blocks.{{ $idx }}.content" rows="2"
                                          class="w-full rounded-lg border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-1.5 text-xs"></textarea>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="button" wire:click="saveEmailBuilder"
                                class="px-5 py-2.5 rounded-xl text-xs font-extrabold bg-[#D4AF37] text-[#041428] shadow hover:brightness-110 transition">
                            Simpan Desain Email Builder
                        </button>
                        <button type="button" wire:click="resetEmailBuilder"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                            Reset Default
                        </button>
                    </div>
                </div>

                <div class="xl:col-span-6 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">👁️ Live Preview Email</h3>
                        <span class="text-[11px] font-semibold text-slate-400 truncate max-w-xs">{{ $previewSubject }}</span>
                    </div>
                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-100">
                        <iframe srcdoc="{{ $previewHtml }}" class="w-full min-h-[540px] border-0"></iframe>
                    </div>
                </div>
            </div>

        {{-- TAB 3: PENGATURAN API CHANNEL (WHATSAPP & WEB PUSH) --}}
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- WhatsApp Third-Party API Settings --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">💬 WhatsApp API Pihak Ketiga</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">Hubungkan Fonnte, Wablas, Whacenter, atau Custom REST API.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-extrabold cursor-pointer">
                            <input type="checkbox" wire:model="waConfig.enabled" class="rounded text-[#D4AF37]">
                            <span>Aktifkan WA API</span>
                        </label>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">Provider WhatsApp</label>
                            <select wire:model="waConfig.provider"
                                    class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs font-bold">
                                @foreach(\App\Services\Notifications\WhatsAppGatewayService::PROVIDERS as $pk => $pl)
                                    <option value="{{ $pk }}">{{ $pl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Endpoint URL</label>
                            <input type="url" wire:model="waConfig.endpoint" placeholder="https://api.fonnte.com/send"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">API Key / Token</label>
                            <input type="password" wire:model="waConfig.api_key" placeholder="Masukkan token API provider WA..."
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Sender Number / Device ID</label>
                            <input type="text" wire:model="waConfig.sender" placeholder="62812xxxxxxxx"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                    </div>

                    <button type="button" wire:click="saveWhatsAppSettings"
                            class="px-5 py-2.5 rounded-xl text-xs font-extrabold bg-[#D4AF37] text-[#041428] shadow hover:brightness-110 transition">
                        Simpan Pengaturan API WhatsApp
                    </button>
                </div>

                {{-- Web Push Smartphone / Browser (VAPID Keys) --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">📱 Web Push Smartphone / Browser (VAPID)</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">Kirim notifikasi langsung ke layar HP &amp; browser PWA My MIQANS.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-extrabold cursor-pointer">
                            <input type="checkbox" wire:model="webPushConfig.enabled" class="rounded text-[#D4AF37]">
                            <span>Aktifkan Web Push</span>
                        </label>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">VAPID Public Key</label>
                            <input type="text" wire:model="webPushConfig.public_key" placeholder="BEl62iUYgUivxIkv69yViEuiBIa..."
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">VAPID Private Key</label>
                            <input type="password" wire:model="webPushConfig.private_key" placeholder="Masukkan VAPID Private Key..."
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">VAPID Subject</label>
                            <input type="text" wire:model="webPushConfig.subject" placeholder="mailto:admin@miqa.web.id"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                    </div>

                    <button type="button" wire:click="saveWebPushSettings"
                            class="px-5 py-2.5 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] transition">
                        Simpan Pengaturan Web Push
                    </button>
                </div>
            </div>
        @endif
    </div>

    {{-- POP-UP MODAL: + BUAT PUSH NOTIF / BLASTING --}}
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-2xl rounded-3xl border border-[#D4AF37]/40 bg-white dark:bg-[#061E3A] shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-4 flex items-center justify-between border-b border-slate-100 dark:border-white/10"
                     style="background: linear-gradient(135deg, #041428 0%, #061E3A 100%); color: #FFFFFF;">
                    <div>
                        <h3 class="text-base font-extrabold text-[#F4D57B]">🚀 Buat Push Notif / Blasting Omnichannel</h3>
                        <p class="text-[11px] text-slate-300">Kirim notifikasi tersegmentasi anti-spam ke audiens MIQANS.</p>
                    </div>
                    <button type="button" wire:click="closeCreateModal" class="text-slate-300 hover:text-white text-lg font-bold px-2">✕</button>
                </div>

                <form wire:submit="sendCampaign" class="p-6 space-y-4 max-h-[78vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">Nama Blasting / Campaign *</label>
                            <input type="text" wire:model="campaignForm.title" required
                                   placeholder="Misal: Pengingat SPP Batch 9 H-7"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Kategori *</label>
                            <select wire:model="campaignForm.category"
                                    class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs font-bold">
                                @foreach(\App\Models\NotificationCampaign::CATEGORIES as $ck => $cl)
                                    <option value="{{ $ck }}">{{ $cl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Audience Segment + Live Estimator --}}
                    <div class="rounded-2xl border border-[#D4AF37]/30 bg-[#D4AF37]/5 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">🎯 Target Audiens (Anti-Spam)</span>
                            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#061E3A] text-[#F4D57B]">
                                Target terdeteksi: {{ number_format($estimatedRecipients) }} Penerima
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <select wire:model.live="campaignForm.audience_type"
                                        class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                                    @foreach(\App\Models\NotificationCampaign::AUDIENCE_TYPES as $ak => $al)
                                        <option value="{{ $ak }}">{{ $al }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if(in_array($campaignForm['audience_type'] ?? '', ['batch_intensive', 'unpaid_spp'], true))
                                <div>
                                    <select wire:model.live="campaignForm.batch_id"
                                            class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                                        <option value="">-- {{ ($campaignForm['audience_type'] ?? '') === 'unpaid_spp' ? 'Semua Batch' : 'Pilih Batch Intensive' }} --</option>
                                        @foreach($batches as $b)
                                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->product?->name ?? 'Intensive' }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Message Content --}}
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">Judul Notifikasi *</label>
                            <input type="text" wire:model="campaignForm.message_title" required
                                   placeholder="Misal: Halo {nama}, Pengingat SPP Bulan Ini"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Isi Pesan * <span class="font-normal text-slate-400">(mendukung {nama})</span></label>
                            <textarea wire:model="campaignForm.message_body" rows="3" required
                                      class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Teks Tombol CTA (Opsional)</label>
                                <input type="text" wire:model="campaignForm.cta_label" placeholder="Bayar / Lihat Detail"
                                       class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Tipe Link CTA</label>
                                <select wire:model.live="campaignForm.cta_link_mode"
                                        class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold">
                                    <option value="internal">Pilih Halaman / Produk</option>
                                    <option value="custom">Input URL Bebas</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Tujuan CTA</label>
                                @if(($campaignForm['cta_link_mode'] ?? 'internal') === 'internal')
                                    <select wire:model="campaignForm.cta_internal_url"
                                            class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                                        @foreach($linkOptions as $u => $lbl)
                                            <option value="{{ $u }}">{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="url" wire:model="campaignForm.cta_custom_url" placeholder="https://..."
                                           class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Channel Checklist --}}
                    <div class="space-y-2">
                        <label class="block text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">📡 Channel Pengiriman (Pilih 1 atau Lebih)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach(\App\Models\NotificationCampaign::CHANNELS as $chKey => $chLabel)
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 dark:border-white/15 px-3.5 py-2.5 text-xs font-bold cursor-pointer hover:border-[#D4AF37]">
                                    <input type="checkbox" wire:model="campaignForm.channels" value="{{ $chKey }}" class="rounded text-[#D4AF37]">
                                    <span>{{ $chLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-white/10 flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeCreateModal"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                                class="px-6 py-2.5 rounded-xl text-xs font-extrabold shadow-lg transition hover:brightness-110"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            🚀 Kirim Blasting Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- POP-UP MODAL: DETAIL ANALITIK CAMPAIGN --}}
    @if($detailCampaign)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-4xl rounded-3xl border border-[#D4AF37]/40 bg-white dark:bg-[#061E3A] shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-4 flex items-center justify-between border-b border-slate-100 dark:border-white/10"
                     style="background: linear-gradient(135deg, #041428 0%, #061E3A 100%); color: #FFFFFF;">
                    <div>
                        <h3 class="text-base font-extrabold text-[#F4D57B]">📊 Detail Analitik — {{ $detailCampaign->title }}</h3>
                        <p class="text-[11px] text-slate-300">{{ $detailCampaign->audienceLabel() }} • Dikirim {{ $detailCampaign->sent_at?->format('d M Y H:i') }}</p>
                    </div>
                    <button type="button" wire:click="closeDetailModal" class="text-slate-300 hover:text-white text-lg font-bold px-2">✕</button>
                </div>

                <div class="p-6 space-y-5 max-h-[78vh] overflow-y-auto">
                    @php
                        $unreadCount = max(0, $detailCampaign->sent_count - $detailCampaign->read_count);
                    @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="rounded-xl border border-slate-200 dark:border-white/10 p-3.5 text-center">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Terkirim</div>
                            <div class="text-2xl font-black text-sky-600 dark:text-sky-300">{{ $detailCampaign->sent_count }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 dark:border-emerald-500/30 p-3.5 text-center">
                            <div class="text-[10px] font-bold uppercase text-emerald-600">Sudah Melihat</div>
                            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-300">{{ $detailCampaign->read_count }}</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 dark:border-white/10 p-3.5 text-center">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Belum Melihat</div>
                            <div class="text-2xl font-black text-slate-600 dark:text-slate-300">{{ $unreadCount }}</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 dark:border-amber-500/30 p-3.5 text-center">
                            <div class="text-[10px] font-bold uppercase text-amber-600">Sudah Klik CTA</div>
                            <div class="text-2xl font-black text-amber-600 dark:text-amber-300">{{ $detailCampaign->click_count }}</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @foreach(['all' => 'Semua', 'read' => 'Sudah Melihat', 'unread' => 'Belum Melihat', 'clicked' => 'Sudah Klik'] as $fk => $fl)
                            <button type="button" wire:click="$set('detailStatusFilter', '{{ $fk }}')"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $detailStatusFilter === $fk ? 'bg-[#061E3A] text-[#F4D57B] dark:bg-[#D4AF37] dark:text-[#041428]' : 'bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300' }}">
                                {{ $fl }}
                            </button>
                        @endforeach
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 dark:bg-[#041428] text-[11px] uppercase text-slate-500 dark:text-slate-300">
                                <tr>
                                    <th class="px-4 py-2.5 font-extrabold">Nama Penerima</th>
                                    <th class="px-4 py-2.5 font-extrabold">Kontak</th>
                                    <th class="px-4 py-2.5 font-extrabold">Channel</th>
                                    <th class="px-4 py-2.5 font-extrabold">Status Baca / Klik</th>
                                    <th class="px-4 py-2.5 font-extrabold">Waktu Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                                @forelse($detailRecipients as $rec)
                                    <tr>
                                        <td class="px-4 py-2.5 font-bold text-[#061E3A] dark:text-white">{{ $rec->recipient_name }}</td>
                                        <td class="px-4 py-2.5 text-slate-500 dark:text-slate-300">
                                            <div>{{ $rec->recipient_email ?: '-' }}</div>
                                            <div class="text-[11px]">{{ $rec->recipient_phone ?: '' }}</div>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <div class="flex flex-wrap gap-1">
                                                @foreach((array) $rec->channel_statuses as $ck => $cs)
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ ($cs['status'] ?? '') === 'sent' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}"
                                                          title="{{ $cs['note'] ?? '' }}">
                                                        {{ strtoupper($ck) }}: {{ $cs['note'] ?? ($cs['status'] ?? '-') }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            @if($rec->clicked_at)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">✓ Sudah Klik CTA</span>
                                            @elseif($rec->read_at)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">👁️ Sudah Melihat</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Belum Melihat</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 text-slate-500 dark:text-slate-300 whitespace-nowrap">
                                            {{ $rec->clicked_at?->format('d M H:i') ?? ($rec->read_at?->format('d M H:i') ?? '-') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada penerima untuk filter status ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
