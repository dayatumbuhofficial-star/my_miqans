<x-filament-panels::page>
    <style>
        .miqa-td-wrap {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }
        .miqa-td-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 16px;
        }
        @media (min-width: 640px) {
            .miqa-td-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .miqa-td-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .miqa-td-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 2px 10px -2px rgba(6, 30, 58, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.2s ease;
        }
        .miqa-td-kpi-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 20px -6px rgba(6, 30, 58, 0.1);
            transform: translateY(-2px);
        }
        .miqa-td-studio {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 4px 20px rgba(6, 30, 58, 0.05);
            overflow: hidden;
        }
        .miqa-td-studio-head {
            background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0b2d56 100%);
            padding: 18px 22px;
            color: #ffffff;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            border-bottom: 2px solid #D4AF37;
        }
        .miqa-td-tabs {
            display: inline-flex;
            background: rgba(255, 255, 255, 0.1);
            padding: 4px;
            border-radius: 12px;
            gap: 4px;
            border: 1px solid rgba(212, 175, 55, 0.25);
        }
        .miqa-td-tab-btn {
            padding: 8px 14px;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            transition: all 0.15s ease;
            color: #e2e8f0;
            background: transparent;
        }
        .miqa-td-tab-btn.is-active {
            background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 60%, #C89B2B 100%);
            color: #041428;
            box-shadow: 0 2px 8px rgba(212, 175, 55, 0.35);
        }
        .miqa-td-studio-body {
            padding: 20px 22px;
        }
        .miqa-td-panel-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 18px;
        }
        @media (min-width: 1024px) {
            .miqa-td-panel-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .miqa-td-subcard {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .miqa-td-label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            margin-bottom: 5px;
        }
        .miqa-td-input {
            width: 100%;
            padding: 8px 11px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 500;
            box-sizing: border-box;
        }
        .miqa-td-input:focus {
            outline: none;
            border-color: #061E3A;
            box-shadow: 0 0 0 2px rgba(6, 30, 58, 0.12);
        }
        .miqa-td-btn-navy {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 16px;
            border-radius: 10px;
            border: none;
            background: #061E3A;
            color: #F4D57B;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .miqa-td-btn-navy:hover {
            background: #0b2d56;
        }
        .miqa-td-btn-gold {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 16px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 60%, #C89B2B 100%);
            color: #041428;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: opacity 0.15s ease;
        }
        .miqa-td-btn-gold:hover {
            opacity: 0.92;
        }
        .miqa-td-table-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 4px 20px rgba(6, 30, 58, 0.04);
            overflow: hidden;
        }
        .miqa-td-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .miqa-td-table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 16px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            white-space: nowrap;
        }
        .miqa-td-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            color: #0f172a;
            vertical-align: middle;
        }
        .miqa-td-table tbody tr:hover td {
            background: #f8fafc;
        }
        .miqa-td-chip-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #061E3A;
            white-space: nowrap;
        }
        .miqa-td-chip-btn:hover {
            background: #f1f5f9;
        }
    </style>

    <div class="miqa-td-wrap">
        {{-- 1. 4 KPI CARDS (IDENTICAL DESIGN LANGUAGE TO CUSTOMER MASTER DATA) --}}
        <div class="miqa-td-kpi-grid">
            {{-- KPI 1: Data Baru (Tanpa PIC) --}}
            <div class="miqa-td-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Data Baru (Tanpa PIC)
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #fef2f2; color: #dc2626; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px; flex-wrap: wrap;">
                    <span style="font-size: 30px; line-height: 1.1; font-weight: 800; color: #061E3A; font-variant-numeric: tabular-nums;">
                        {{ number_format($summary['unassigned_total'], 0, ',', '.') }}
                    </span>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #fef2f2; color: #b91c1c;">
                        {{ number_format($unassignedRatio, 1, ',', '.') }}% antrean
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        {{ number_format($summary['unassigned_customers'], 0, ',', '.') }} customer • {{ number_format($summary['unassigned_leads'], 0, ',', '.') }} leads siap dibagi
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ min(100, $unassignedRatio) }}%; border-radius: 999px; background: #dc2626;"></div>
                    </div>
                </div>
            </div>

            {{-- KPI 2: Total Data Terdistribusi --}}
            <div class="miqa-td-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Total Data Terdistribusi
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #eff6ff; color: #2563EB; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px; flex-wrap: wrap;">
                    <span style="font-size: 30px; line-height: 1.1; font-weight: 800; color: #061E3A; font-variant-numeric: tabular-nums;">
                        {{ number_format($summary['distributed_total'], 0, ',', '.') }}
                    </span>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #eff6ff; color: #1d4ed8;">
                        {{ number_format($distributedRatio, 1, ',', '.') }}% dipegang
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        {{ number_format($summary['distributed_customers'], 0, ',', '.') }} customer • {{ number_format($summary['distributed_leads'], 0, ',', '.') }} leads milik PIC
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ min(100, $distributedRatio) }}%; border-radius: 999px; background: #2563EB;"></div>
                    </div>
                </div>
            </div>

            {{-- KPI 3: Anggota Tim CS/CRM Aktif --}}
            <div class="miqa-td-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Anggota Tim CS/CRM Aktif
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #eef2f7; color: #061E3A; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px; flex-wrap: wrap;">
                    <span style="font-size: 30px; line-height: 1.1; font-weight: 800; color: #061E3A; font-variant-numeric: tabular-nums;">
                        {{ number_format($summary['active_team_count'], 0, ',', '.') }}
                    </span>
                    <a href="{{ $usersManageUrl }}" style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #fffbeb; color: #b45309; text-decoration: none; border: 1px solid #fde68a;">
                        + Atur Role/User
                    </a>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        Tambah staf via <a href="{{ $usersManageUrl }}" style="color: #061E3A; font-weight: 700; text-decoration: underline;">Manajemen User</a> (role CS/Marketing)
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: 100%; border-radius: 999px; background: #061E3A;"></div>
                    </div>
                </div>
            </div>

            {{-- KPI 4: Omset Tim Terdistribusi --}}
            <div class="miqa-td-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Omset Tim Terdistribusi
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #ecfdf5; color: #059669; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px; flex-wrap: wrap;">
                    <span style="font-size: 24px; line-height: 1.15; font-weight: 800; color: #059669; font-variant-numeric: tabular-nums;">
                        Rp {{ number_format($summary['team_revenue'], 0, ',', '.') }}
                    </span>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #ecfdf5; color: #047857;">
                        {{ number_format($summary['team_paid_orders'], 0, ',', '.') }} order lunas
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        Akumulasi transaksi lunas dari data yang dipegang PIC
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ $summary['team_revenue'] > 0 ? 100 : 0 }}%; border-radius: 999px; background: #059669;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. STUDIO DISTRIBUSI DATA & HANDOVER --}}
        <div class="miqa-td-studio">
            <div class="miqa-td-studio-head">
                <div>
                    <div style="font-size: 16px; font-weight: 800; color: #ffffff;">
                        ⚡ Studio Distribusi Data &amp; Handover PIC
                    </div>
                    <div style="font-size: 12px; color: #cbd5e1; margin-top: 2px;">
                        Bagi antrean data baru anti-perebutan ke tim CS/CRM atau oper seluruh data antar PIC secara atomik.
                    </div>
                </div>

                <div class="miqa-td-tabs">
                    <button
                        type="button"
                        wire:click="setActiveTab('assign')"
                        class="miqa-td-tab-btn {{ $activeTab === 'assign' ? 'is-active' : '' }}"
                    >
                        Mode A — Antrean Data Baru
                    </button>
                    <button
                        type="button"
                        wire:click="setActiveTab('handover')"
                        class="miqa-td-tab-btn {{ $activeTab === 'handover' ? 'is-active' : '' }}"
                    >
                        Mode B — Handover / Oper PIC
                    </button>
                </div>
            </div>

            <div class="miqa-td-studio-body">
                @if ($activeTab === 'assign')
                    {{-- Shared Pool Filter Strip --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 18px; padding: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; align-items: end;">
                        <div>
                            <label class="miqa-td-label">Sumber Pool Data (Tanpa PIC)</label>
                            <select wire:model.live="poolSource" class="miqa-td-input">
                                @foreach ($poolOptions as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="miqa-td-label">Urutan Antrean Pool</label>
                            <select wire:model.live="sortOrder" class="miqa-td-input">
                                <option value="desc">Terbaru ke Terlama</option>
                                <option value="asc">Terlama ke Terbaru</option>
                            </select>
                        </div>
                        <div>
                            <label class="miqa-td-label">Set Kualitas Awal (Opsional)</label>
                            <select wire:model.live="defaultQuality" class="miqa-td-input">
                                <option value="">Biarkan Bawaan Data</option>
                                @foreach ($qualityOptions as $qKey => $qVal)
                                    <option value="{{ $qKey }}">{{ $qVal }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 9px 14px; background: #061E3A; color: #ffffff; border-radius: 10px;">
                            <span style="font-size: 11.5px; color: #cbd5e1; font-weight: 600;">Stok Pool Tersedia:</span>
                            <span style="font-size: 16px; font-weight: 800; color: #F4D57B;">{{ number_format($poolAvailableCount, 0, ',', '.') }} data</span>
                        </div>
                    </div>

                    <div class="miqa-td-panel-grid">
                        {{-- Panel A1: Distribusi Range Nomor --}}
                        <div class="miqa-td-subcard">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                <div>
                                    <div style="font-size: 14px; font-weight: 800; color: #061E3A;">1. Distribusi Urutan / Range Nomor</div>
                                    <div style="font-size: 11.5px; color: #64748b;">Tugaskan data urutan ke-X s.d. ke-Y langsung ke 1 PIC pilihan.</div>
                                </div>
                                <span style="padding: 3px 9px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">Range Batch</span>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                <div>
                                    <label class="miqa-td-label">Urutan Mulai (#)</label>
                                    <input type="number" min="1" wire:model.live="rangeStart" class="miqa-td-input" placeholder="1" />
                                </div>
                                <div>
                                    <label class="miqa-td-label">Urutan Akhir (#)</label>
                                    <input type="number" min="1" wire:model.live="rangeEnd" class="miqa-td-input" placeholder="100" />
                                </div>
                            </div>

                            <div>
                                <label class="miqa-td-label">PIC / CS Tujuan</label>
                                <select wire:model.live="targetPicId" class="miqa-td-input">
                                    <option value="">-- Pilih PIC Tujuan --</option>
                                    @foreach ($picOptions as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div style="padding: 10px 12px; border-radius: 10px; background: #eff6ff; border: 1px solid #bfdbfe; font-size: 12px; color: #1e3a8a; font-weight: 600;">
                                Pratinjau: Akan menugaskan <strong>{{ number_format($previewRangeCount, 0, ',', '.') }} data</strong>
                                (urutan <strong>#{{ max(1, (int) $rangeStart) }}</strong> s.d. <strong>#{{ max(max(1, (int) $rangeStart), (int) $rangeEnd) }}</strong>)
                                ke <strong>{{ $targetPicLabel }}</strong>.
                            </div>

                            <button type="button" wire:click="executeRangeDistribution" class="miqa-td-btn-navy">
                                Tugaskan Sesuai Range Sekarang
                            </button>
                        </div>

                        {{-- Panel A2: Bagi Rata Otomatis (Round-Robin) --}}
                        <div class="miqa-td-subcard">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                <div>
                                    <div style="font-size: 14px; font-weight: 800; color: #061E3A;">2. Bagi Rata Otomatis (Round-Robin)</div>
                                    <div style="font-size: 11.5px; color: #64748b;">Bagikan antrean pool secara adil &amp; merata ke beberapa PIC sekaligus.</div>
                                </div>
                                <span style="padding: 3px 9px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Adil Merata</span>
                            </div>

                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                                    <label class="miqa-td-label" style="margin-bottom: 0;">Centang PIC Penerima ({{ $selectedRrCount }} dipilih)</label>
                                    <div style="display: flex; gap: 8px; font-size: 11px; font-weight: 700;">
                                        <button type="button" wire:click="selectAllRoundRobinPics" style="background: none; border: none; color: #1d4ed8; cursor: pointer; padding: 0;">Pilih Semua</button>
                                        <button type="button" wire:click="clearRoundRobinPics" style="background: none; border: none; color: #64748b; cursor: pointer; padding: 0;">Kosongkan</button>
                                    </div>
                                </div>

                                <div style="max-height: 140px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 10px; background: #ffffff; padding: 8px; display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 6px;">
                                    @foreach ($picOptions as $id => $label)
                                        <label style="display: flex; align-items: center; gap: 7px; font-size: 12px; color: #0f172a; padding: 4px 6px; border-radius: 7px; cursor: pointer;">
                                            <input type="checkbox" value="{{ $id }}" wire:model.live="roundRobinPicIds" style="accent-color: #061E3A;" />
                                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="miqa-td-label">Batas Maksimal Data Dibagi (Kosongkan = Semua Pool)</label>
                                <input type="number" min="1" wire:model.live="roundRobinLimit" class="miqa-td-input" placeholder="Semua {{ $poolAvailableCount }} data tersedia" />
                            </div>

                            <div style="padding: 10px 12px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; font-size: 12px; color: #065f46; font-weight: 600;">
                                @if ($selectedRrCount > 0)
                                    Pratinjau: <strong>{{ number_format($rrPoolEffective, 0, ',', '.') }} data</strong> akan dibagi ke <strong>{{ $selectedRrCount }} PIC</strong> (~{{ number_format(floor($rrPoolEffective / $selectedRrCount), 0, ',', '.') }}–{{ number_format(ceil($rrPoolEffective / $selectedRrCount), 0, ',', '.') }} data/orang).
                                @else
                                    Centang minimal 1 PIC di atas untuk melihat estimasi pembagian.
                                @endif
                            </div>

                            <button type="button" wire:click="executeRoundRobin" class="miqa-td-btn-gold">
                                Bagi Rata Otomatis (Round-Robin)
                            </button>
                        </div>
                    </div>
                @else
                    {{-- Mode B: Handover / Oper Data Antar PIC --}}
                    <div class="miqa-td-subcard" style="max-width: 820px;">
                        <div>
                            <div style="font-size: 15px; font-weight: 800; color: #061E3A;">Handover / Oper Kepemilikan Data Antar PIC</div>
                            <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                Gunakan fitur ini saat anggota CS/CRM cuti, resign, atau dilakukan rotasi wilayah kerja. Pemindahan dieksekusi dalam 1 transaksi database atomik.
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                            <div>
                                <label class="miqa-td-label">Dari PIC Lama</label>
                                <select wire:model.live="handoverFromPicId" class="miqa-td-input">
                                    <option value="">-- Pilih PIC Asal --</option>
                                    @foreach ($picOptions as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="miqa-td-label">Ke PIC Baru / Pool Kosong</label>
                                <select wire:model.live="handoverToPicId" class="miqa-td-input">
                                    <option value="">-- Pilih Tujuan Handover --</option>
                                    <option value="__pool__">🔄 Kembalikan ke Pool Tanpa PIC</option>
                                    @foreach ($picOptions as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="miqa-td-label">Filter Sumber Data (Opsional)</label>
                                <select wire:model.live="handoverFilterSource" class="miqa-td-input">
                                    <option value="">Semua Sumber</option>
                                    @foreach ($sourceOptions as $sKey => $sLabel)
                                        <option value="{{ $sKey }}">{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="miqa-td-label">Filter Kualitas Lead (Opsional)</label>
                                <select wire:model.live="handoverFilterQuality" class="miqa-td-input">
                                    <option value="">Semua Kualitas</option>
                                    @foreach ($qualityOptions as $qKey => $qLabel)
                                        <option value="{{ $qKey }}">{{ $qLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div style="padding: 11px 14px; border-radius: 10px; background: #fffbeb; border: 1px solid #fde68a; font-size: 12.5px; color: #92400e; font-weight: 600;">
                            @if ((int) $handoverFromPicId > 0)
                                Ditemukan <strong>{{ number_format($previewHandoverCount, 0, ',', '.') }} data customer</strong> yang cocok dengan cakupan handover saat ini.
                            @else
                                Pilih <strong>Dari PIC Lama</strong> untuk melihat jumlah data yang akan di-handover.
                            @endif
                        </div>

                        <div>
                            <button
                                type="button"
                                wire:click="executeHandover"
                                wire:confirm="Yakin ingin memindahkan kepemilikan seluruh data yang dipilih?"
                                class="miqa-td-btn-navy"
                            >
                                Eksekusi Handover Data Sekarang
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- 3. TABEL PERFORMA & BEBAN KERJA TIM CS/CRM --}}
        <div class="miqa-td-table-card">
            <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
                <div>
                    <div style="font-size: 15px; font-weight: 800; color: #061E3A;">📊 Performa &amp; Beban Kerja Tim CS / CRM</div>
                    <div style="font-size: 12px; color: #64748b;">Total data dipegang per anggota, sebaran kualitas lead, transaksi lunas, dan omset pada periode terpilih.</div>
                </div>
                <span style="font-size: 11.5px; font-weight: 700; color: #061E3A; background: #f1f5f9; padding: 5px 11px; border-radius: 9999px;">
                    {{ count($summary['team_rows']) }} Anggota Tim
                </span>
            </div>

            <div style="overflow-x: auto;">
                <table class="miqa-td-table">
                    <thead>
                        <tr>
                            <th>Anggota Tim CS / CRM</th>
                            <th>Total Data Dipegang</th>
                            <th>Sebaran Kualitas (Hot / Warm / Cold)</th>
                            <th>Transaksi Lunas</th>
                            <th>Total Omset</th>
                            <th style="text-align: right;">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($summary['team_rows'] as $row)
                            <tr wire:key="team-row-{{ $row['id'] }}">
                                <td>
                                    <div style="font-weight: 800; color: #061E3A;">{{ $row['name'] }}</div>
                                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                                        <span style="background: #eef2f7; color: #061E3A; padding: 1px 7px; border-radius: 9999px; font-weight: 700; font-size: 10.5px;">{{ $row['roles_label'] }}</span>
                                        <span style="margin-left: 4px;">{{ $row['email'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-size: 16px; font-weight: 800; color: #061E3A;">{{ number_format($row['total_data'], 0, ',', '.') }}</span>
                                    <span style="font-size: 11px; color: #64748b;"> data</span>
                                </td>
                                <td>
                                    <div style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <span style="padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 800; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca;">
                                            Hot: {{ number_format($row['hot_count'], 0, ',', '.') }}
                                        </span>
                                        <span style="padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 800; background: #fffbeb; color: #d97706; border: 1px solid #fde68a;">
                                            Warm: {{ number_format($row['warm_count'], 0, ',', '.') }}
                                        </span>
                                        <span style="padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 800; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">
                                            Cold: {{ number_format($row['cold_count'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-weight: 700; color: #0f172a;">{{ number_format($row['paid_orders_count'], 0, ',', '.') }}x</span>
                                </td>
                                <td>
                                    <span style="font-weight: 800; color: {{ $row['paid_revenue'] > 0 ? '#059669' : '#64748b' }}; white-space: nowrap;">
                                        Rp {{ number_format($row['paid_revenue'], 0, ',', '.') }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: wrap;">
                                        <a href="{{ $crmListUrl }}?pic={{ $row['id'] }}" class="miqa-td-chip-btn">
                                            👁️ Lihat Data
                                        </a>
                                        <button
                                            type="button"
                                            wire:click="openQuickHandoverModal({{ $row['id'] }}, @js($row['name']))"
                                            class="miqa-td-chip-btn"
                                            style="border-color: #fde68a; background: #fffbeb; color: #92400e;"
                                        >
                                            🔄 Oper Semua Data
                                        </button>
                                        @if ($row['total_data'] > 0)
                                            <button
                                                type="button"
                                                wire:click="pullPicToPool({{ $row['id'] }})"
                                                wire:confirm="Tarik seluruh {{ $row['total_data'] }} data milik {{ $row['name'] }} kembali ke Pool Tanpa PIC?"
                                                class="miqa-td-chip-btn"
                                                style="border-color: #fecaca; background: #fef2f2; color: #b91c1c;"
                                            >
                                                ↩️ Tarik ke Pool Kosong
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 32px; color: #64748b;">
                                    Belum ada anggota tim CS/CRM terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- QUICK ROW HANDOVER MODAL --}}
    @if ($quickHandoverModalOpen)
        <div
            style="position: fixed; inset: 0; z-index: 99999; background: rgba(4, 20, 40, 0.55); display: flex; align-items: center; justify-content: center; padding: 16px;"
            wire:click.self="closeQuickHandoverModal"
        >
            <div style="width: 100%; max-width: 460px; background: #ffffff; border-radius: 16px; border: 1px solid #cbd5e1; box-shadow: 0 25px 50px -12px rgba(6, 30, 58, 0.35); overflow: hidden;">
                <div style="background: #061E3A; color: #ffffff; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #D4AF37;">
                    <div style="font-size: 14px; font-weight: 800;">🔄 Oper Semua Data — {{ $quickHandoverFromName }}</div>
                    <button type="button" wire:click="closeQuickHandoverModal" style="background: rgba(255,255,255,0.12); border: none; color: #ffffff; width: 26px; height: 26px; border-radius: 6px; cursor: pointer; font-weight: 700;">✕</button>
                </div>

                <div style="padding: 18px; display: flex; flex-direction: column; gap: 14px;">
                    <div style="font-size: 12.5px; color: #475569; line-height: 1.5;">
                        Seluruh customer &amp; leads yang saat ini dipegang oleh <strong>{{ $quickHandoverFromName }}</strong> akan dipindahkan secara atomik ke tujuan di bawah ini:
                    </div>

                    <div>
                        <label class="miqa-td-label">PIC Tujuan Baru</label>
                        <select wire:model="quickHandoverToId" class="miqa-td-input">
                            <option value="__pool__">🔄 Kembalikan ke Pool Tanpa PIC</option>
                            @foreach ($picOptions as $id => $label)
                                @if ((int) $id !== (int) $quickHandoverFromId)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; padding-top: 6px;">
                        <button type="button" wire:click="closeQuickHandoverModal" class="miqa-td-chip-btn" style="padding: 8px 14px;">
                            Batal
                        </button>
                        <button type="button" wire:click="confirmQuickHandover" class="miqa-td-btn-navy" style="padding: 8px 16px;">
                            Konfirmasi Oper Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
