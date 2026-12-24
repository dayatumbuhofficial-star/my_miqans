<x-filament-panels::page>
    @php
        $memberInitials = collect(explode(' ', trim((string) $member->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'MQ';
        $memberAvatar = method_exists($member, 'avatarUrl') ? $member->avatarUrl() : null;
        $isAlumniMember = $member->isAlumni();
        $qBadge = \App\Filament\Resources\MiqansCrm\MiqansCrmResource::qualityBadgeMeta($member->crm_quality);
    @endphp

    <style>
        .miqa-crm-detail-root {
            width: 100%;
            max-width: 100%;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            box-sizing: border-box;
        }
        .miqa-crm-detail-root *,
        .miqa-crm-detail-root *::before,
        .miqa-crm-detail-root *::after {
            box-sizing: border-box;
        }
        .miqa-crm-detail-hero {
            background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #08264A 100%);
            border: 1px solid rgba(212, 175, 55, 0.45);
            border-radius: 18px;
            padding: 1.5rem;
            color: #ffffff;
            box-shadow: 0 10px 26px -8px rgba(4, 20, 40, 0.32);
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            width: 100%;
            min-width: 0;
        }
        .miqa-crm-detail-identity {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 0;
            flex: 1 1 auto;
        }
        .miqa-crm-detail-avatar {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            border: 2px solid #D4AF37;
            overflow: hidden;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 60%, #C89B2B 100%);
            color: #041428;
            font-size: 1.15rem;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.28);
        }
        .miqa-crm-detail-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .miqa-crm-detail-identity-text {
            min-width: 0;
            flex: 1 1 auto;
        }
        .miqa-crm-detail-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
            margin-bottom: 0.4rem;
        }
        .miqa-crm-detail-pill-gold {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.7rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 800;
            background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%);
            color: #041428;
            white-space: nowrap;
        }
        .miqa-crm-detail-pill-alumni {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.7rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: rgba(16, 185, 129, 0.18);
            color: #6ee7b7;
            border: 1px solid rgba(52, 211, 153, 0.4);
            white-space: nowrap;
        }
        .miqa-crm-detail-name {
            font-size: 1.4rem;
            line-height: 1.25;
            font-weight: 800;
            color: #ffffff;
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .miqa-crm-detail-submeta {
            font-size: 0.76rem;
            color: #cbd5e1;
            margin: 0.3rem 0 0 0;
            line-height: 1.45;
            word-break: break-word;
        }
        .miqa-crm-detail-metrics {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.75rem;
            width: 100%;
            min-width: 0;
        }
        .miqa-crm-detail-metric-box {
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.16);
            padding: 0.75rem 1rem;
            min-width: 0;
        }
        .miqa-crm-detail-metric-label {
            display: block;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #cbd5e1;
        }
        .miqa-crm-detail-metric-val {
            display: block;
            font-size: 1.05rem;
            font-weight: 800;
            margin-top: 0.2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .miqa-crm-detail-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 18px -6px rgba(15, 23, 42, 0.05);
            width: 100%;
            min-width: 0;
        }
        .dark .miqa-crm-detail-card {
            background: #061E3A;
            border-color: rgba(212, 175, 55, 0.2);
        }
        .miqa-crm-detail-card-hdr {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding-bottom: 0.85rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .dark .miqa-crm-detail-card-hdr {
            border-bottom-color: rgba(255, 255, 255, 0.1);
        }
        .miqa-crm-detail-grid-4 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.85rem;
            width: 100%;
        }
        .miqa-crm-detail-field {
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 0.85rem 1rem;
            min-width: 0;
        }
        .dark .miqa-crm-detail-field {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .miqa-crm-detail-field-lbl {
            display: block;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
        }
        .dark .miqa-crm-detail-field-lbl {
            color: #94a3b8;
        }
        .miqa-crm-detail-field-val {
            display: block;
            margin-top: 0.3rem;
            font-size: 0.85rem;
            font-weight: 700;
            color: #061E3A;
            word-break: break-word;
        }
        .dark .miqa-crm-detail-field-val {
            color: #ffffff;
        }
        .miqa-crm-detail-grid-2 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            width: 100%;
        }
        .miqa-crm-detail-list-row {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            min-width: 0;
        }
        .dark .miqa-crm-detail-list-row {
            border-color: rgba(255, 255, 255, 0.1);
        }
        @media (min-width: 640px) {
            .miqa-crm-detail-metrics {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            .miqa-crm-detail-grid-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .miqa-crm-detail-grid-4 {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
            .miqa-crm-detail-grid-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                align-items: start;
            }
        }
        @media (min-width: 1140px) {
            .miqa-crm-detail-hero {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
            .miqa-crm-detail-metrics {
                width: auto;
                min-width: 470px;
                flex-shrink: 0;
            }
            .miqa-crm-detail-metric-box {
                text-align: right;
            }
        }
    </style>

    <div class="miqa-crm-detail-root">
        {{-- Executive Header: Avatar + Identity + LTV, Total Order & Favorite Payment Method --}}
        <div class="miqa-crm-detail-hero">
            <div class="miqa-crm-detail-identity">
                <div class="miqa-crm-detail-avatar">
                    @if ($memberAvatar)
                        <img src="{{ $memberAvatar }}" alt="{{ $member->name }}">
                    @else
                        <span>{{ $memberInitials }}</span>
                    @endif
                </div>

                <div class="miqa-crm-detail-identity-text">
                    <div class="miqa-crm-detail-badges">
                        <span class="miqa-crm-detail-pill-gold">
                            {{ $member->nim ? "NIM: {$member->nim}" : $roleLabels }}
                        </span>
                        @if ($isAlumniMember)
                            <span class="miqa-crm-detail-pill-alumni">
                                <svg width="12" height="12" viewBox="0 0 20 20" fill="currentColor" style="flex-shrink:0;">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                <span>Alumni MIQANS</span>
                            </span>
                        @endif
                    </div>

                    <h2 class="miqa-crm-detail-name" title="{{ $member->name }}">{{ $member->name }}</h2>
                    <p class="miqa-crm-detail-submeta">
                        Email: <strong>{{ $member->email }}</strong>
                        @if ($member->phone)
                            • WA/HP: <strong>{{ $member->phone }}</strong>
                        @endif
                        • Bergabung: {{ $member->created_at?->format('d M Y') }}
                    </p>
                </div>
            </div>

            <div class="miqa-crm-detail-metrics">
                <div class="miqa-crm-detail-metric-box">
                    <span class="miqa-crm-detail-metric-label">Total LTV (Lunas)</span>
                    <span class="miqa-crm-detail-metric-val" style="color: #F4D57B;">Rp {{ number_format($ltvTotal, 0, ',', '.') }}</span>
                </div>
                <div class="miqa-crm-detail-metric-box">
                    <span class="miqa-crm-detail-metric-label">Total Order</span>
                    <span class="miqa-crm-detail-metric-val" style="color: #ffffff;">{{ number_format($totalOrdersCount, 0, ',', '.') }} Order</span>
                    <span style="display:block;font-size:10px;color:#6ee7b7;font-weight:700;margin-top:2px;">{{ $paidOrdersCount }} lunas</span>
                </div>
                <div class="miqa-crm-detail-metric-box">
                    <span class="miqa-crm-detail-metric-label">Metode Bayar Favorit</span>
                    <span class="miqa-crm-detail-metric-val" style="color: #bae6fd; font-size: 0.92rem;" title="{{ $favoritePayment['display'] }}">{{ $favoritePayment['display'] }}</span>
                </div>
            </div>
        </div>

        {{-- Full Customer Profile Card --}}
        <div class="miqa-crm-detail-card">
            <div class="miqa-crm-detail-card-hdr">
                <div>
                    <h3 style="display:inline-flex;align-items:center;gap:8px;margin:0;font-size:1rem;font-weight:800;" class="text-[#061E3A] dark:text-white">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#C89B2B;flex-shrink:0;">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                        </svg>
                        <span>Profil Lengkap Customer</span>
                    </h3>
                    <p style="margin:3px 0 0 0;font-size:0.75rem;" class="text-slate-500 dark:text-slate-300">
                        Informasi identitas, kontak, kepemilikan PIC, dan ringkasan perilaku belanja customer.
                    </p>
                </div>

                @if ($whatsappUrl)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                       style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:12px;font-size:12px;font-weight:800;background:#059669;color:#ffffff;text-decoration:none;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                        </svg>
                        <span>Chat WhatsApp</span>
                    </a>
                @endif
            </div>

            <div class="miqa-crm-detail-grid-4">
                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Nama Lengkap</span>
                    <span class="miqa-crm-detail-field-val">{{ $member->name }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Email</span>
                    <span class="miqa-crm-detail-field-val">{{ $member->email }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">No. WhatsApp / HP</span>
                    <span class="miqa-crm-detail-field-val">{{ $member->phone ?: 'Belum diisi' }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">NIM Peserta</span>
                    <span class="miqa-crm-detail-field-val" style="font-family:ui-monospace,monospace;">{{ $member->nim ?: '-' }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Role / Tipe Akun</span>
                    <span class="miqa-crm-detail-field-val">{{ $roleLabels }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Status Alumni</span>
                    <span style="margin-top:5px;display:inline-flex;align-items:center;gap:4px;padding:2px 10px;border-radius:9999px;font-size:11px;font-weight:700;{{ $isAlumniMember ? 'background:#d1fae5;color:#065f46;' : 'background:#e2e8f0;color:#334155;' }}">
                        {{ $isAlumniMember ? 'Alumni MIQANS' : 'Non-Alumni' }}
                    </span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Tanggal Bergabung</span>
                    <span class="miqa-crm-detail-field-val">{{ $member->created_at?->format('d M Y, H:i') ?? '-' }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Alamat / Kota Terakhir</span>
                    <span class="miqa-crm-detail-field-val" title="{{ $cityOrAddress }}">{{ $cityOrAddress }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Total Order Lunas</span>
                    <span class="miqa-crm-detail-field-val" style="color:#047857;">{{ number_format($paidOrdersCount, 0, ',', '.') }} Transaksi</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Rata-Rata Belanja (AOV)</span>
                    <span class="miqa-crm-detail-field-val">Rp {{ number_format($aov, 0, ',', '.') }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Transaksi Terakhir</span>
                    <span class="miqa-crm-detail-field-val">{{ $lastOrderDate?->format('d M Y, H:i') ?? 'Belum ada transaksi' }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Metode Bayar Favorit</span>
                    <span class="miqa-crm-detail-field-val" style="color:#0369a1;">{{ $favoritePayment['display'] }}</span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">PIC Penanggung Jawab</span>
                    @if ($member->crmPic)
                        <span style="margin-top:5px;display:inline-flex;align-items:center;padding:2px 10px;border-radius:9999px;font-size:11px;font-weight:800;background:#061E3A;color:#F4D57B;">
                            {{ $member->crmPic->name }}
                        </span>
                        @if ($member->crm_assigned_at)
                            <span style="display:block;font-size:10px;color:#64748b;margin-top:3px;">Sejak {{ $member->crm_assigned_at->format('d M Y, H:i') }}</span>
                        @endif
                    @else
                        <span style="margin-top:5px;display:inline-flex;align-items:center;padding:2px 10px;border-radius:9999px;font-size:11px;font-weight:700;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;">
                            Belum Ada PIC
                        </span>
                    @endif
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Sumber Masuk</span>
                    <span style="margin-top:5px;display:inline-flex;align-items:center;padding:2px 9px;border-radius:6px;font-size:11px;font-weight:700;background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;">
                        {{ $member->crm_source ?: 'Belum diatur' }}
                    </span>
                </div>

                <div class="miqa-crm-detail-field">
                    <span class="miqa-crm-detail-field-lbl">Kualitas Lead</span>
                    <span style="margin-top:5px;display:inline-flex;align-items:center;padding:2px 10px;border-radius:9999px;font-size:11px;font-weight:800;background:{{ $qBadge['bg'] }};color:{{ $qBadge['color'] }};border:1px solid {{ $qBadge['border'] }};">
                        {{ $qBadge['label'] }}
                    </span>
                </div>
            </div>
        </div>

        <div class="miqa-crm-detail-grid-2">
            {{-- Daftar Kelas & Produk Digital --}}
            <div class="miqa-crm-detail-card">
                <h3 style="display:inline-flex;align-items:center;gap:8px;margin:0 0 1rem 0;font-size:1rem;font-weight:800;" class="text-[#061E3A] dark:text-white">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#C89B2B;flex-shrink:0;">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                    <span>Daftar Kelas &amp; Produk Digital</span>
                </h3>
                @if ($member->enrollments->isEmpty())
                    <p style="font-size:12px;color:#64748b;margin:0;">Belum terdaftar pada kelas atau produk digital.</p>
                @else
                    <div style="display:flex;flex-direction:column;gap:0.6rem;">
                        @foreach ($member->enrollments as $enr)
                            <div class="miqa-crm-detail-list-row">
                                <div style="min-width:0;">
                                    <div style="font-size:13px;font-weight:700;" class="text-[#061E3A] dark:text-white">
                                        {{ $enr->product?->name ?? '-' }}
                                    </div>
                                    <div style="font-size:11.5px;margin-top:2px;" class="text-slate-500 dark:text-slate-300">
                                        {{ $enr->product?->parent_type_label }}
                                        @if ($enr->batch)
                                            • {{ $enr->batch->name }}
                                        @endif
                                    </div>
                                </div>
                                <span style="flex-shrink:0;padding:2px 10px;border-radius:9999px;font-size:10.5px;font-weight:800;text-transform:uppercase;background:#d1fae5;color:#065f46;">
                                    {{ $enr->status }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Riwayat Pesanan --}}
            <div class="miqa-crm-detail-card">
                <h3 style="display:inline-flex;align-items:center;gap:8px;margin:0 0 1rem 0;font-size:1rem;font-weight:800;" class="text-[#061E3A] dark:text-white">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#C89B2B;flex-shrink:0;">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    <span>Riwayat Pesanan</span>
                </h3>
                @if ($member->orders->isEmpty())
                    <p style="font-size:12px;color:#64748b;margin:0;">Belum ada riwayat pesanan.</p>
                @else
                    <div style="display:flex;flex-direction:column;gap:0.6rem;">
                        @foreach ($member->orders->sortByDesc('created_at') as $ord)
                            @php
                                $payMethod = $ord->latestPaymentTransaction?->paymentChannel?->name
                                    ?: ($ord->latestPaymentTransaction?->paymentGateway?->name ?: 'Belum dipilih');
                            @endphp
                            <div class="miqa-crm-detail-list-row">
                                <div style="min-width:0;flex:1;">
                                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                        <span style="font-family:ui-monospace,monospace;font-size:12px;font-weight:800;" class="text-[#061E3A] dark:text-[#F4D57B]">
                                            {{ $ord->order_number }}
                                        </span>
                                        <span style="padding:1.5px 8px;border-radius:9999px;font-size:10px;font-weight:700;background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;">
                                            {{ $payMethod }}
                                        </span>
                                    </div>
                                    <div style="font-size:11.5px;margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" class="text-slate-500 dark:text-slate-300">
                                        {{ $ord->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') ?: 'Produk MIQA' }}
                                    </div>
                                    <div style="font-size:10.5px;color:#94a3b8;margin-top:2px;">
                                        {{ $ord->created_at?->format('d M Y, H:i') }}
                                    </div>
                                </div>
                                <div style="text-align:right;flex-shrink:0;">
                                    <div style="font-size:13px;font-weight:800;" class="text-[#061E3A] dark:text-white">
                                        Rp {{ number_format((float) $ord->grand_total, 0, ',', '.') }}
                                    </div>
                                    <span style="display:inline-block;margin-top:2px;font-size:10px;font-weight:800;text-transform:uppercase;padding:1.5px 8px;border-radius:9999px;{{ $ord->payment_status === 'paid' ? 'background:#d1fae5;color:#065f46;' : 'background:#fef3c7;color:#92400e;' }}">
                                        {{ $ord->payment_status }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
