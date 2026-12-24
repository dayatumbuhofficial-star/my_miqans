<x-filament-panels::page>
    <style>
        .miqa-rfm-wrap {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .miqa-rfm-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 16px;
        }
        @media (min-width: 640px) {
            .miqa-rfm-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .miqa-rfm-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .miqa-rfm-kpi-card {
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
        .miqa-rfm-kpi-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 20px -6px rgba(6, 30, 58, 0.1);
            transform: translateY(-2px);
        }

        /* Unified RFM Explorer Card */
        .miqa-rfm-unified {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 4px 20px rgba(6, 30, 58, 0.04);
            overflow: hidden;
        }
        .miqa-rfm-unified-head {
            padding: 16px 22px;
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .miqa-rfm-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 6px;
            background: #f1f5f9;
            padding: 5px;
            border-radius: 12px;
        }
        .miqa-rfm-tab-btn {
            padding: 8px 14px;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            background: transparent;
            color: #475569;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .miqa-rfm-tab-btn:hover {
            color: #061E3A;
            background: rgba(255, 255, 255, 0.65);
        }
        .miqa-rfm-tab-btn.is-active {
            background: #061E3A;
            color: #F4D57B;
            box-shadow: 0 2px 8px rgba(6, 30, 58, 0.2);
        }

        /* 4 Horizontal Segment Cards */
        .miqa-rfm-buckets-grid {
            padding: 20px 22px;
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 14px;
            background: #ffffff;
        }
        @media (min-width: 640px) {
            .miqa-rfm-buckets-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .miqa-rfm-buckets-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .miqa-rfm-seg-card {
            text-align: left;
            padding: 16px 18px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.16s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 10px;
        }
        .miqa-rfm-seg-card:hover {
            border-color: #94a3b8;
            background: #ffffff;
            transform: translateY(-1px);
        }
        .miqa-rfm-seg-card.is-active {
            border-color: #061E3A;
            background: #ffffff;
            box-shadow: 0 6px 18px rgba(6, 30, 58, 0.1);
        }

        /* Explorer Table Section */
        .miqa-rfm-explorer-bar {
            padding: 15px 22px;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .miqa-rfm-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .miqa-rfm-table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 11px 16px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            white-space: nowrap;
        }
        .miqa-rfm-table tbody td {
            padding: 13px 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12.5px;
            color: #0f172a;
            vertical-align: middle;
        }
        .miqa-rfm-table tbody tr:hover td {
            background: #f8fafc;
        }
        .miqa-rfm-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #061E3A;
            white-space: nowrap;
        }
        .miqa-rfm-btn:hover {
            background: #f1f5f9;
        }
    </style>

    <div class="miqa-rfm-wrap">
        {{-- BAGIAN 1: 4 KARTU KPI RINGKASAN EKSEKUTIF --}}
        <div class="miqa-rfm-kpi-grid">
            {{-- KPI 1: Customer Teranalisa --}}
            <div class="miqa-rfm-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Customer Teranalisa
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #eef2f7; color: #061E3A; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px;">
                    <span style="font-size: 30px; line-height: 1.1; font-weight: 800; color: #061E3A; font-variant-numeric: tabular-nums;">
                        {{ number_format($kpi['analyzed_count'], 0, ',', '.') }}
                    </span>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #f1f5f9; color: #061E3A;">
                        Pernah Order
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        Total omzet lunas: Rp {{ number_format($kpi['total_revenue'], 0, ',', '.') }}
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ $kpi['analyzed_count'] > 0 ? 100 : 0 }}%; border-radius: 999px; background: #061E3A;"></div>
                    </div>
                </div>
            </div>

            {{-- KPI 2: Loyal & Champion --}}
            <div class="miqa-rfm-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Loyal &amp; Champion (&gt;= {{ $thresholds['frequency_warm_max'] + 1 }}x)
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #ecfdf5; color: #059669; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px;">
                    <span style="font-size: 30px; line-height: 1.1; font-weight: 800; color: #059669; font-variant-numeric: tabular-nums;">
                        {{ number_format($kpi['loyal_champion_count'], 0, ',', '.') }}
                    </span>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #ecfdf5; color: #047857;">
                        {{ number_format($kpi['loyal_champion_pct'], 1, ',', '.') }}% share
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        Pelanggan repeat tinggi (&gt;= {{ $thresholds['frequency_warm_max'] + 1 }} transaksi lunas)
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ min(100, $kpi['loyal_champion_pct']) }}%; border-radius: 999px; background: #059669;"></div>
                    </div>
                </div>
            </div>

            {{-- KPI 3: Berisiko Pasif / Churn --}}
            <div class="miqa-rfm-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Berisiko Pasif / Churn
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #fff1f2; color: #E11D48; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px;">
                    <span style="font-size: 30px; line-height: 1.1; font-weight: 800; color: #E11D48; font-variant-numeric: tabular-nums;">
                        {{ number_format($kpi['at_risk_count'], 0, ',', '.') }}
                    </span>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #fff1f2; color: #be123c;">
                        {{ number_format($kpi['at_risk_pct'], 1, ',', '.') }}% risiko
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        Belum repeat &gt; {{ $thresholds['recency_occasional_max'] }} hari sejak order terakhir
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ min(100, $kpi['at_risk_pct']) }}%; border-radius: 999px; background: #E11D48;"></div>
                    </div>
                </div>
            </div>

            {{-- KPI 4: Rata-Rata LTV Customer --}}
            <div class="miqa-rfm-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b;">
                        Rata-Rata LTV Customer
                    </span>
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #fffbeb; color: #D97706; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px;">
                    <span style="font-size: 22px; line-height: 1.15; font-weight: 800; color: #061E3A; font-variant-numeric: tabular-nums;">
                        Rp {{ number_format($kpi['avg_ltv'], 0, ',', '.') }}
                    </span>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: #fffbeb; color: #b45309;">
                        Avg / Buyer
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b;">
                        Nilai belanja lunas rata-rata per customer
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ $kpi['avg_ltv'] > 0 ? 100 : 0 }}%; border-radius: 999px; background: #D4AF37;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- BAGIAN 2 & 3: UNIFIED RFM EXPLORER CARD --}}
        <div class="miqa-rfm-unified">
            {{-- Header Card: 3 Tab Pilar RFM Modern --}}
            <div class="miqa-rfm-unified-head">
                <div>
                    <div style="font-size: 15px; font-weight: 800; color: #061E3A;">
                        Matriks &amp; Eksplorasi Segmen RFM
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                        {{ $selectedPillarMeta['subtitle'] }} — pilih salah satu kartu segmen untuk melihat daftar customer di bawah.
                    </div>
                </div>

                <div class="miqa-rfm-tabs" role="tablist">
                    @foreach ($pillars as $pKey => $pillar)
                        <button
                            type="button"
                            wire:click="selectPillar('{{ $pKey }}')"
                            class="miqa-rfm-tab-btn {{ $selectedPillar === $pKey ? 'is-active' : '' }}"
                            data-testid="rfm-tab-{{ $pKey }}"
                        >
                            {{ $pillar['tab_label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- 4 Kartu Segmen Horizontal (Lega & Bersih tanpa Header Navy Gelap) --}}
            <div class="miqa-rfm-buckets-grid">
                @foreach ($selectedPillarMeta['buckets'] as $bKey => $bucket)
                    @php
                        $isSelected = ($selectedSegment === $bKey);
                    @endphp
                    <button
                        type="button"
                        wire:key="rfm-card-{{ $selectedPillar }}-{{ $bKey }}"
                        wire:click="selectSegment('{{ $selectedPillar }}', '{{ $bKey }}')"
                        class="miqa-rfm-seg-card {{ $isSelected ? 'is-active' : '' }}"
                        data-testid="rfm-bucket-{{ $selectedPillar }}-{{ $bKey }}"
                    >
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; width: 100%;">
                            <div style="display: flex; align-items: center; gap: 7px; min-width: 0;">
                                <span style="width: 10px; height: 10px; border-radius: 9999px; background: {{ $bucket['accent'] }}; flex-shrink: 0;"></span>
                                <span style="font-size: 12.5px; font-weight: 800; color: #061E3A; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ $bucket['label'] }}
                                </span>
                            </div>

                            @if ($isSelected)
                                <span style="padding: 2px 8px; border-radius: 9999px; font-size: 10px; font-weight: 800; background: #061E3A; color: #F4D57B; flex-shrink: 0;">
                                    Dipilih
                                </span>
                            @endif
                        </div>

                        <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 8px; width: 100%;">
                            <span style="font-size: 28px; font-weight: 800; line-height: 1.1; color: #061E3A; font-variant-numeric: tabular-nums;">
                                {{ number_format($bucket['count'], 0, ',', '.') }}
                            </span>
                            <span style="font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 9999px; background: {{ $bucket['bg'] }}; color: {{ $bucket['text'] }};">
                                {{ number_format($bucket['percent'], 1, ',', '.') }}%
                            </span>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 6px; width: 100%;">
                            <span style="font-size: 11.5px; color: #64748b;">{{ $bucket['hint'] }}</span>
                            <div style="width: 100%; height: 5px; border-radius: 9999px; background: #e2e8f0; overflow: hidden;">
                                <div style="height: 100%; width: {{ min(100, max($bucket['count'] > 0 ? 5 : 0, $bucket['percent'])) }}%; border-radius: 9999px; background: {{ $bucket['accent'] }}; transition: width 0.25s ease;"></div>
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>

            {{-- BAGIAN 3: TABEL CUSTOMER SEGMEN TERPILIH --}}
            <div class="miqa-rfm-explorer-bar">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span style="font-size: 14px; font-weight: 800; color: #061E3A;">
                        Daftar Customer:
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 9999px; background: #061E3A; color: #F4D57B; font-size: 11.5px; font-weight: 800;">
                        <span>{{ $selectedSegmentMeta['label'] }}</span>
                        <span style="background: rgba(255,255,255,0.16); color: #ffffff; padding: 1px 7px; border-radius: 9999px;">
                            {{ number_format($explorerTotal, 0, ',', '.') }} orang
                        </span>
                    </span>
                </div>

                <div style="min-width: 240px; flex: 0 1 300px;">
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Cari nama, email, NIM, atau No. WA..."
                        style="width: 100%; padding: 8px 12px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; font-size: 12.5px; color: #0f172a; box-sizing: border-box;"
                    />
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="miqa-rfm-table">
                    <thead>
                        <tr>
                            <th>Nama Customer</th>
                            <th>No. WA &amp; Email</th>
                            <th>PIC / CS</th>
                            <th>Terakhir Belanja</th>
                            <th>Jml Order</th>
                            <th>Total LTV</th>
                            <th>Badge Segmen RFM</th>
                            <th style="text-align: right;">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($explorerRows as $row)
                            <tr wire:key="rfm-row-{{ $row['id'] }}">
                                <td>
                                    <div style="font-weight: 800; color: #061E3A;">{{ $row['name'] }}</div>
                                    <div style="font-size: 11px; color: #64748b;">
                                        {{ $row['nim'] ? "NIM: {$row['nim']}" : 'Customer Umum' }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #0f172a; white-space: nowrap;">{{ $row['phone'] ?: '-' }}</div>
                                    <div style="font-size: 11px; color: #64748b; max-width: 175px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $row['email'] }}">
                                        {{ $row['email'] }}
                                    </div>
                                </td>
                                <td>
                                    @if ($row['pic_name'])
                                        <span style="display: inline-block; padding: 3px 9px; border-radius: 9999px; font-size: 11px; font-weight: 700; background: #061E3A; color: #F4D57B; white-space: nowrap;">
                                            {{ $row['pic_name'] }}
                                        </span>
                                    @else
                                        <span style="display: inline-block; padding: 3px 9px; border-radius: 9999px; font-size: 11px; font-weight: 700; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; white-space: nowrap;">
                                            Belum Ada PIC
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight: 800; color: #061E3A;">{{ number_format($row['recency_days'], 0, ',', '.') }} hari lalu</div>
                                    <div style="font-size: 10.5px; color: #64748b;">
                                        {{ $row['last_paid_at'] ? $row['last_paid_at']->format('d M Y') : '-' }}
                                    </div>
                                </td>
                                <td>
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 800; background: #eff6ff; color: #1d4ed8;">
                                        {{ number_format($row['order_count'], 0, ',', '.') }}x
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight: 800; color: #059669; white-space: nowrap;">
                                        Rp {{ number_format($row['total_ltv'], 0, ',', '.') }}
                                    </span>
                                </td>
                                <td>
                                    <div style="display: inline-flex; align-items: center; gap: 4px; flex-wrap: wrap;">
                                        <span style="padding: 2px 7px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: {{ $row['recency_meta']['bg'] }}; color: {{ $row['recency_meta']['text'] }};">
                                            R: {{ $row['recency_meta']['short'] }}
                                        </span>
                                        <span style="padding: 2px 7px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: {{ $row['frequency_meta']['bg'] }}; color: {{ $row['frequency_meta']['text'] }};">
                                            F: {{ $row['frequency_meta']['short'] }}
                                        </span>
                                        <span style="padding: 2px 7px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: {{ $row['monetary_meta']['bg'] }}; color: {{ $row['monetary_meta']['text'] }};">
                                            M: {{ $row['monetary_meta']['short'] }}
                                        </span>
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: nowrap;">
                                        <a href="{{ $row['detail_url'] }}" class="miqa-rfm-btn">
                                            Detail
                                        </a>
                                        @if ($row['whatsapp_url'])
                                            <a
                                                href="{{ $row['whatsapp_url'] }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="miqa-rfm-btn"
                                                style="background: #f0fdf4; border-color: #25D366; color: #15803d;"
                                            >
                                                💬 Follow Up WA
                                            </a>
                                        @endif
                                        @if ($isLeader && $row['pic_id'] === null)
                                            <button
                                                type="button"
                                                wire:click="openAssignPicModal({{ $row['id'] }}, @js($row['name']))"
                                                class="miqa-rfm-btn"
                                                style="background: #fffbeb; border-color: #D4AF37; color: #92400e;"
                                            >
                                                + Tugaskan PIC
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 36px 16px; color: #64748b;">
                                    Belum ada customer yang masuk ke segmen <strong>{{ $selectedSegmentMeta['label'] }}</strong> pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding: 12px 22px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                <div style="font-size: 12px; color: #475569;">
                    Menampilkan <strong>{{ count($explorerRows) }}</strong> dari <strong>{{ number_format($explorerTotal, 0, ',', '.') }}</strong> customer
                    (Halaman <strong>{{ $explorerCurrentPage }}</strong> / <strong>{{ $explorerLastPage }}</strong>)
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <button
                        type="button"
                        wire:click="prevExplorerPage"
                        @disabled($explorerCurrentPage <= 1)
                        class="miqa-rfm-btn"
                        style="opacity: {{ $explorerCurrentPage <= 1 ? '0.45' : '1' }};"
                    >
                        ← Sebelumnya
                    </button>
                    <button
                        type="button"
                        wire:click="nextExplorerPage"
                        @disabled($explorerCurrentPage >= $explorerLastPage)
                        class="miqa-rfm-btn"
                        style="opacity: {{ $explorerCurrentPage >= $explorerLastPage ? '0.45' : '1' }};"
                    >
                        Berikutnya →
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- QUICK ASSIGN PIC MODAL (LEADERS ONLY) --}}
    @if ($assignModalOpen)
        <div
            style="position: fixed; inset: 0; z-index: 99999; background: rgba(4, 20, 40, 0.55); display: flex; align-items: center; justify-content: center; padding: 16px;"
            wire:click.self="closeAssignPicModal"
        >
            <div style="width: 100%; max-width: 440px; background: #ffffff; border-radius: 16px; border: 1px solid #cbd5e1; box-shadow: 0 25px 50px -12px rgba(6, 30, 58, 0.35); overflow: hidden;">
                <div style="background: #061E3A; color: #ffffff; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #D4AF37;">
                    <div style="font-size: 14px; font-weight: 800;">👤 Tugaskan PIC — {{ $assignCustomerName }}</div>
                    <button type="button" wire:click="closeAssignPicModal" style="background: rgba(255,255,255,0.12); border: none; color: #ffffff; width: 26px; height: 26px; border-radius: 6px; cursor: pointer; font-weight: 700;">✕</button>
                </div>

                <div style="padding: 18px; display: flex; flex-direction: column; gap: 14px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569; margin-bottom: 5px;">
                            Pilih PIC / CS Penanggung Jawab
                        </label>
                        <select wire:model="assignPicId" style="width: 100%; padding: 8px 11px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; font-size: 13px;">
                            <option value="">-- Pilih Anggota Tim --</option>
                            @foreach ($picOptions as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px;">
                        <button type="button" wire:click="closeAssignPicModal" class="miqa-rfm-btn" style="padding: 8px 14px;">
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="confirmAssignPic"
                            style="padding: 8px 16px; border-radius: 10px; border: none; background: #061E3A; color: #F4D57B; font-size: 12.5px; font-weight: 800; cursor: pointer;"
                        >
                            Simpan PIC
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
