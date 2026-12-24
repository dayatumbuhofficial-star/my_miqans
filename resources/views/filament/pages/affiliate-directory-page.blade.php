<x-filament-panels::page>
    <div class="space-y-6" x-data="{ copiedKey: null }">
        {{-- Banner Pengingat Pencairan Pending untuk Tim Keuangan --}}
        <div class="rounded-2xl border {{ $pendingPayoutCount > 0 ? 'border-amber-300 bg-amber-50/80 dark:bg-amber-950/30 dark:border-amber-500/40' : 'border-slate-200 bg-white dark:bg-[#061E3A] dark:border-white/10' }} p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-sm">
            <div class="space-y-1">
                <div class="text-sm font-extrabold text-[#061E3A] dark:text-[#F4D57B] flex items-center gap-2">
                    <span>💳 Koordinasi Pencairan Komisi Affiliate</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $pendingPayoutCount > 0 ? 'bg-amber-200 text-amber-900' : 'bg-slate-100 text-slate-600' }}">
                        {{ $pendingPayoutCount }} Pending
                    </span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    @if($pendingPayoutCount > 0)
                        Terdapat <strong>{{ $pendingPayoutCount }} pengajuan pencairan</strong> menunggu proses transfer oleh Tim Keuangan senilai <strong>Rp {{ number_format($pendingPayoutAmount, 0, ',', '.') }}</strong>.
                    @else
                        Saat ini tidak ada pengajuan pencairan Affiliate yang menunggu diproses.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" wire:click="notifyFinanceTeam"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 shadow transition cursor-pointer">
                    🔔 Ingatkan Tim Keuangan
                </button>
                @if($canOpenFinance && $financePayoutUrl)
                    <a href="{{ $financePayoutUrl }}"
                       class="px-4 py-2 rounded-xl text-xs font-extrabold border border-[#D4AF37] bg-white dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-amber-50 transition">
                        Buka di Modul Keuangan →
                    </a>
                @endif
            </div>
        </div>

        {{-- 4 KPI Summary Cards (Executive Standard) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Affiliate & Channel</span>
                    <span class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-white/10 flex items-center justify-center text-sm">🤝</span>
                </div>
                <p class="text-2xl font-extrabold text-[#061E3A] dark:text-white mt-2">{{ number_format($kpi['total'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-1">
                    Affiliate: {{ $kpi['user_count'] }} • Channel Manual: {{ $kpi['manual_count'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-950/30 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Affiliate & Channel Aktif</span>
                    <span class="w-8 h-8 rounded-xl bg-emerald-100 dark:bg-emerald-900/40 flex items-center justify-center text-sm">✓</span>
                </div>
                <p class="text-2xl font-extrabold text-emerald-800 dark:text-emerald-200 mt-2">{{ number_format($kpi['active'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-1">Link tracking aktif & menerima atribusi</p>
            </div>

            <div class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/30 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-[#F4D57B]">Menunggu Persetujuan</span>
                    <span class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/40 flex items-center justify-center text-sm">⏳</span>
                </div>
                <p class="text-2xl font-extrabold text-amber-900 dark:text-[#F4D57B] mt-2">{{ number_format($kpi['pending'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-amber-700 dark:text-slate-300 mt-1">Perlu verifikasi KTP & medsos admin</p>
            </div>

            <div class="rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50/60 dark:bg-sky-950/30 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">Kunjungan & Order Referral</span>
                    <span class="w-8 h-8 rounded-xl bg-sky-100 dark:bg-sky-900/40 flex items-center justify-center text-sm">📈</span>
                </div>
                <p class="text-2xl font-extrabold text-sky-900 dark:text-sky-200 mt-2">
                    {{ number_format($kpi['total_visits'], 0, ',', '.') }} Klik
                </p>
                <p class="text-[11px] text-sky-700 dark:text-sky-300 mt-1">
                    {{ number_format($kpi['total_paid_orders'], 0, ',', '.') }} order lunas • Komisi Rp {{ number_format($kpi['total_commission'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Filter & Table Card --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach (['all' => 'Semua Status', 'active' => 'Aktif', 'pending' => 'Pending', 'inactive' => 'Nonaktif', 'rejected' => 'Ditolak'] as $val => $lbl)
                        <button type="button" wire:click="$set('statusFilter', '{{ $val }}')"
                                class="px-3 py-1.5 rounded-xl text-xs font-extrabold border transition cursor-pointer {{ $statusFilter === $val ? 'bg-[#061E3A] text-[#F4D57B] border-[#D4AF37]' : 'bg-slate-50 dark:bg-white/5 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/10' }}">
                            {{ $lbl }}
                        </button>
                    @endforeach

                    <span class="hidden sm:inline-block h-5 w-px bg-slate-200 dark:bg-white/15 mx-1"></span>

                    @foreach (['all' => 'Semua Tipe', 'user_affiliate' => 'Affiliate MIQANS', 'manual' => 'Channel Manual'] as $tVal => $tLbl)
                        <button type="button" wire:click="$set('typeFilter', '{{ $tVal }}')"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $typeFilter === $tVal ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-white dark:bg-white/5 text-slate-500 dark:text-slate-300 border-slate-200 dark:border-white/10' }}">
                            {{ $tLbl }}
                        </button>
                    @endforeach
                </div>

                <input type="search" wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama, tipe channel, WA, atau kode ref..."
                       class="w-full xl:w-80 rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3.5 py-2 text-xs text-slate-800 dark:text-white focus:border-[#D4AF37] focus:outline-none">
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-300 bg-slate-50/70 dark:bg-white/5">
                            <th class="py-3 px-3">Nama & Tipe Channel</th>
                            <th class="py-3 px-3">Kode Referral</th>
                            <th class="py-3 px-3">Komisi</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3 text-right">Klik</th>
                            <th class="py-3 px-3 text-right">Leads</th>
                            <th class="py-3 px-3 text-right">Order Lunas</th>
                            <th class="py-3 px-3 text-right">Total Komisi</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse ($rows as $row)
                            @php
                                /** @var \App\Models\AffiliateProfile $p */
                                $p = $row['profile'];
                                $cColors = $row['channel_colors'];
                            @endphp
                            <tr wire:click="openDetail({{ $p->id }})"
                                class="hover:bg-slate-50/90 dark:hover:bg-white/5 cursor-pointer transition">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-extrabold text-[#061E3A] dark:text-white">{{ $p->name }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border whitespace-nowrap"
                                              style="background:{{ $cColors['bg'] }};color:{{ $cColors['color'] }};border-color:{{ $cColors['border'] }};">
                                            {{ $row['channel_label'] }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5 flex items-center gap-2 flex-wrap">
                                        @if ($p->email)
                                            <span>{{ $p->email }}</span>
                                        @endif
                                        @if ($row['phone'])
                                            <span class="font-mono">• {{ $row['phone'] }}</span>
                                        @endif
                                        @if ($row['products_count'] > 0)
                                            <span class="text-sky-700 dark:text-sky-300 font-semibold">• {{ $row['products_count'] }} produk</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-1 rounded-md bg-slate-100 dark:bg-white/10 font-mono text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B] whitespace-nowrap">
                                        ?ref={{ $p->referral_code }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if ($row['has_explicit_rate'] && (float) $p->commission_rate <= 0)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">0% (Tracking)</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-900">
                                            {{ rtrim(rtrim(number_format($row['effective_rate'], 2, '.', ''), '0'), '.') }}%
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if ($row['status'] === 'active')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Aktif</span>
                                    @elseif ($row['status'] === 'pending')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Pending</span>
                                    @elseif ($row['status'] === 'rejected')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Ditolak</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-slate-200 text-slate-700">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-[#061E3A] dark:text-white">{{ number_format($row['visits_count'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-bold text-sky-700 dark:text-sky-300">{{ number_format($row['leads_count'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-bold text-emerald-700 dark:text-emerald-300">{{ number_format($row['paid_orders_count'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-extrabold text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                                    Rp {{ number_format($row['total_commission'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap" wire:click.stop>
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="openDetail({{ $p->id }})"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 cursor-pointer">
                                            Detail & Link
                                        </button>

                                        @if ($row['wa_url'])
                                            <a href="{{ $row['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                                               class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-emerald-600 text-white hover:bg-emerald-700">
                                                WA
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-400">
                                    Belum ada pendaftar Affiliate maupun Channel Tracking Manual yang terdaftar. Klik <strong>+ Tambah Affiliate / Channel Manual</strong> untuk membuat channel pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal Detail Affiliate / Channel & Produk Terdaftar --}}
    @if ($selectedDetail)
        @php
            /** @var \App\Models\AffiliateProfile $dp */
            $dp = $selectedDetail['profile'];
            $dColors = $selectedDetail['channel_colors'];
            $mainRefUrl = url('/?ref=' . $dp->referral_code);
        @endphp
        <div class="fixed inset-0 flex items-center justify-center p-4"
             style="z-index: 9999; background: rgba(4, 20, 40, 0.72); backdrop-filter: blur(4px);"
             wire:click.self="closeDetail">
            <div class="w-full overflow-hidden shadow-2xl"
                 style="background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 20px; max-width: 980px; max-height: 90vh; display: flex; flex-direction: column;">
                {{-- Header Modal Sticky --}}
                <div class="flex items-center justify-between gap-4 px-6 py-4"
                     style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); border-bottom: 2px solid #D4AF37; flex-shrink: 0;">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border"
                                  style="background:{{ $dColors['bg'] }};color:{{ $dColors['color'] }};border-color:{{ $dColors['border'] }};">
                                {{ $dp->channelLabel() }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-white/15 text-[#F4D57B] font-mono">
                                ?ref={{ $dp->referral_code }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $dp->status === 'active' ? 'bg-emerald-500 text-white' : ($dp->status === 'pending' ? 'bg-amber-400 text-[#041428]' : 'bg-rose-500 text-white') }}">
                                {{ \App\Models\AffiliateProfile::STATUS_LABELS[$dp->status] ?? ucfirst($dp->status) }}
                            </span>
                        </div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-white truncate">{{ $dp->name }}</h3>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($dp->is_manual)
                            @if ($dp->status !== 'active')
                                <button type="button" wire:click="updateProfileStatus({{ $dp->id }}, 'active')"
                                        class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-500 text-white hover:bg-emerald-600 cursor-pointer shadow-sm">
                                    ✓ Aktifkan
                                </button>
                            @else
                                <button type="button" wire:click="updateProfileStatus({{ $dp->id }}, 'inactive')"
                                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-white/15 text-amber-200 hover:bg-white/25 cursor-pointer">
                                    ⏸ Nonaktifkan
                                </button>
                            @endif
                        @endif

                        <button type="button" wire:click="closeDetail"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white/10 text-white hover:bg-white/20 cursor-pointer">
                            ✕ Tutup
                        </button>
                    </div>
                </div>

                {{-- Body Scrollable --}}
                <div class="p-5 sm:p-6 space-y-5" style="flex: 1; overflow-y: auto;">
                    {{-- 5 Metric Tiles (1 Baris Sejajar di Desktop) --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Kunjungan Link</span>
                            <p class="text-lg font-extrabold text-[#061E3A] mt-0.5">{{ number_format($selectedDetail['visits_count'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Leads Masuk</span>
                            <p class="text-lg font-extrabold text-sky-700 mt-0.5">{{ number_format($selectedDetail['leads_count'], 0, ',', '.') }}</p>
                            <span class="block text-[10px] text-slate-500 mt-0.5">{{ number_format($selectedDetail['form_leads_count'], 0, ',', '.') }} Leads • {{ number_format($selectedDetail['checkout_orders_count'], 0, ',', '.') }} Order</span>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Transaksi Lunas</span>
                            <p class="text-lg font-extrabold text-emerald-700 mt-0.5">{{ number_format($selectedDetail['paid_orders_count'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Rasio Konversi</span>
                            <p class="text-lg font-extrabold text-indigo-700 mt-0.5">{{ number_format($selectedDetail['conversion_rate'], 1, ',', '.') }}%</p>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-3">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-amber-800">Total Komisi</span>
                            <p class="text-base font-extrabold text-[#061E3A] mt-0.5">Rp {{ number_format($selectedDetail['total_commission'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    {{-- Verifikasi Pendaftar (Khusus User Affiliate) --}}
                    @if (! $dp->is_manual)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#061E3A]">
                                    🪪 Verifikasi KTP, Media Sosial & Persetujuan Pendaftar
                                </h4>
                                @if ($dp->approver)
                                    <span class="text-[11px] text-slate-500">
                                        Disetujui oleh <strong>{{ $dp->approver->name }}</strong> ({{ $dp->approved_at?->format('d M Y H:i') }})
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                <div class="md:col-span-4 rounded-xl border border-slate-200 bg-white p-3 space-y-1.5">
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Foto KTP & NIK</span>
                                    @if ($dp->ktpUrl())
                                        <a href="{{ $dp->ktpUrl() }}" target="_blank" rel="noopener noreferrer" class="block">
                                            <img src="{{ $dp->ktpUrl() }}" alt="KTP {{ $dp->name }}" class="w-full max-h-28 rounded-lg object-contain border border-slate-200 bg-slate-50">
                                        </a>
                                        <a href="{{ $dp->ktpUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-block text-[11px] font-bold text-sky-700 hover:underline">
                                            🔍 Buka Penuh
                                        </a>
                                    @else
                                        <p class="text-xs text-slate-400 italic">Tidak ada KTP terunggah.</p>
                                    @endif
                                    @if (filled($dp->nik))
                                        <p class="text-[11px] font-mono font-bold text-[#061E3A]">NIK: {{ $dp->nik }}</p>
                                    @endif
                                </div>

                                <div class="md:col-span-8 rounded-xl border border-slate-200 bg-white p-3 space-y-2.5">
                                    <div>
                                        <span class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Akun Media Sosial Aktif</span>
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse ((array) ($dp->social_media_accounts ?? []) as $platform => $handle)
                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-50 text-sky-900 border border-sky-200">
                                                    {{ ucfirst($platform) }}: {{ $handle }}
                                                </span>
                                            @empty
                                                <span class="text-xs text-slate-400 italic">Belum ada data media sosial.</span>
                                            @endforelse
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div class="rounded-lg px-2.5 py-1.5 text-[11px] {{ $dp->agreed_rules_at ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $dp->agreed_rules_at ? '✓ Setuju Peraturan (' . $dp->agreed_rules_at->format('d M Y') . ')' : 'Belum centang peraturan' }}
                                        </div>
                                        <div class="rounded-lg px-2.5 py-1.5 text-[11px] {{ $dp->agreed_commission_at ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $dp->agreed_commission_at ? '✓ Setuju Komisi (' . $dp->agreed_commission_at->format('d M Y') . ')' : 'Belum centang komisi' }}
                                        </div>
                                    </div>

                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
                                        <input type="text" wire:model="adminNote" placeholder="Catatan verifikasi / alasan penolakan (opsional)..."
                                               class="flex-1 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 focus:border-[#D4AF37] focus:outline-none">

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            @if ($dp->status !== 'active')
                                                <button type="button" wire:click="updateProfileStatus({{ $dp->id }}, 'active')"
                                                        class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer">
                                                    ✓ Setujui
                                                </button>
                                            @endif
                                            @if ($dp->status === 'pending')
                                                <button type="button" wire:click="updateProfileStatus({{ $dp->id }}, 'rejected')"
                                                        class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-rose-600 text-white hover:bg-rose-700 cursor-pointer">
                                                    ✕ Tolak
                                                </button>
                                            @endif
                                            @if ($dp->status === 'active')
                                                <button type="button" wire:click="updateProfileStatus({{ $dp->id }}, 'inactive')"
                                                        class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-200 text-slate-700 hover:bg-slate-300 cursor-pointer">
                                                    ⏸ Nonaktifkan
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Link Storefront Utama (1 Baris Ringkas) --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
                         x-data="{ copiedMain: false }">
                        <div class="min-w-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Link Storefront Utama</span>
                            <p class="font-mono text-xs font-bold text-[#061E3A] truncate">{{ $mainRefUrl }}</p>
                        </div>
                        <button type="button"
                                @click="navigator.clipboard.writeText('{{ e($mainRefUrl) }}'); copiedMain = true; setTimeout(() => copiedMain = false, 2000)"
                                class="px-3.5 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 cursor-pointer shrink-0">
                            <span x-text="copiedMain ? '✓ Tersalin!' : '📋 Salin Link Utama'">📋 Salin Link Utama</span>
                        </button>
                    </div>

                    {{-- Produk Terdaftar (Form 1 Baris + Grid Card Produk Ber-Thumbnail) --}}
                    <div class="space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-sm font-extrabold text-[#061E3A]">🛍️ Produk Terdaftar & Link Referral</h4>
                            <span class="text-[11px] text-slate-500">UTM dari Ads Manager otomatis tertangkap oleh sistem.</span>
                        </div>

                        <form wire:submit="assignProductToProfile"
                              class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5">
                            <select wire:model="assignProductId"
                                    class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">
                                <option value="">-- Pilih Produk untuk Didaftarkan --</option>
                                @foreach ($activeProducts as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }} (Rp {{ number_format((float) $prod->price, 0, ',', '.') }})</option>
                                @endforeach
                            </select>

                            <input type="number" step="0.1" min="0" max="100" wire:model="assignCustomRate"
                                   placeholder="Komisi % (opsional)"
                                   class="sm:w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">

                            <button type="submit"
                                    class="px-4 py-2 rounded-lg text-xs font-extrabold cursor-pointer shadow-sm hover:brightness-110 shrink-0"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                + Tambah
                            </button>
                        </form>

                        @if ($dp->affiliateProducts->isNotEmpty())
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px;">
                                @foreach ($dp->affiliateProducts as $affProd)
                                    @if ($affProd->product)
                                        @php
                                            $prod = $affProd->product;
                                            $cleanProdUrl = route('storefront.show', $prod->slug) . '?ref=' . $dp->referral_code;
                                            $thumbUrl = filled($prod->thumbnail)
                                                ? \Illuminate\Support\Facades\Storage::disk('public')->url($prod->thumbnail)
                                                : null;
                                            $effectivePct = $affProd->custom_commission_rate !== null
                                                ? (float) $affProd->custom_commission_rate
                                                : ($dp->commission_rate !== null ? (float) $dp->commission_rate : $defaultCommissionRate);
                                        @endphp
                                        <div class="relative rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm flex flex-col justify-between"
                                             x-data="{ copiedCard: false }">
                                            {{-- Tombol Hapus Kecil di Pojok Kanan Atas --}}
                                            <button type="button"
                                                    wire:click="removeProductFromProfile({{ $affProd->id }})"
                                                    title="Lepas produk dari channel"
                                                    style="position: absolute; top: 8px; right: 8px; z-index: 10; width: 24px; height: 24px; border-radius: 9999px; background: rgba(15, 23, 42, 0.72); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; cursor: pointer; border: none;">
                                                ×
                                            </button>

                                            <div>
                                                @if ($thumbUrl)
                                                    <img src="{{ $thumbUrl }}" alt="{{ $prod->name }}"
                                                         style="width: 100%; height: 112px; object-fit: cover; display: block; background: #f1f5f9;">
                                                @else
                                                    <div style="width: 100%; height: 112px; background: linear-gradient(135deg, #061E3A 0%, #0F2D52 100%); display: flex; align-items: center; justify-content: center; color: #F4D57B; font-size: 11px; font-weight: 800; letter-spacing: 0.08em;">
                                                        MY MIQANS
                                                    </div>
                                                @endif

                                                <div class="p-3.5 space-y-1.5">
                                                    <h5 class="text-xs font-extrabold text-[#061E3A] line-clamp-2 leading-snug">{{ $prod->name }}</h5>
                                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                                        <span class="text-xs font-extrabold text-emerald-700">
                                                            Rp {{ number_format((float) $prod->price, 0, ',', '.') }}
                                                        </span>
                                                        @if ($effectivePct > 0)
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900">
                                                                Komisi {{ rtrim(rtrim(number_format($effectivePct, 2, '.', ''), '0'), '.') }}%
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="px-3.5 pb-3.5">
                                                <button type="button"
                                                        @click="navigator.clipboard.writeText('{{ e($cleanProdUrl) }}'); copiedCard = true; setTimeout(() => copiedCard = false, 2000)"
                                                        class="w-full py-2 px-3 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 transition cursor-pointer">
                                                    <span x-text="copiedCard ? '✓ Tersalin!' : '📋 Salin Link'">📋 Salin Link</span>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-slate-400 text-center py-5 border border-dashed border-slate-200 rounded-xl">
                                Belum ada produk yang didaftarkan. Pilih produk di atas lalu klik <strong>+ Tambah</strong>.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
