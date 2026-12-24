<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }} — {{ $brandName }}</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #061E3A;
            font-size: 11px;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }
        .header-box {
            background-color: #061E3A;
            color: #FFFFFF;
            padding: 22px 28px;
            border-bottom: 4px solid #D4AF37;
            margin-bottom: 20px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-img {
            height: 44px;
            width: auto;
            vertical-align: middle;
        }
        .brand-kicker {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #F4D57B;
            margin: 0 0 4px 0;
        }
        .brand-title {
            margin: 0;
            font-size: 18px;
            font-weight: bold;
            color: #FFFFFF;
        }
        .brand-sub {
            margin: 5px 0 0 0;
            font-size: 9.5px;
            color: #CBD5E1;
        }
        .inv-num-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #CBD5E1;
            letter-spacing: 0.8px;
            margin-bottom: 3px;
        }
        .inv-num-val {
            font-size: 15px;
            font-weight: bold;
            color: #F4D57B;
            margin: 2px 0 9px 0;
        }
        .stamp {
            display: inline-block;
            padding: 5px 13px;
            font-size: 10px;
            font-weight: bold;
            border-radius: 99px;
            letter-spacing: 0.8px;
        }
        .stamp-paid {
            border: 1.5px solid #34D399;
            color: #ECFDF5;
            background-color: #065F46;
        }
        .stamp-unpaid {
            border: 1.5px solid #FBBF24;
            color: #FFFBEB;
            background-color: #92400E;
        }
        .meta-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 12px 0;
            margin: 0 -12px 18px -12px;
        }
        .meta-card {
            width: 50%;
            vertical-align: top;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 12px 14px;
        }
        .meta-heading {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748B;
            border-bottom: 1px solid #E2E8F0;
            padding-bottom: 5px;
            margin-bottom: 7px;
        }
        .meta-line {
            margin: 2px 0;
            font-size: 10.5px;
            color: #334155;
        }
        .badge-verif-paid {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            background-color: #DCFCE7;
            color: #166534;
        }
        .badge-verif-pending {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            background-color: #FEF3C7;
            color: #92400E;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.items th {
            background-color: #061E3A;
            color: #F4D57B;
            text-align: left;
            padding: 9px 10px;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        table.items td {
            border-bottom: 1px solid #E2E8F0;
            padding: 9px 10px;
            vertical-align: top;
        }
        .right { text-align: right; }
        .item-tag {
            font-size: 9px;
            color: #475569;
            margin-top: 2px;
        }
        .summary-wrap {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #CBD5E1;
        }
        .summary-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #E2E8F0;
            font-size: 10.5px;
        }
        .summary-grand td {
            background-color: #061E3A;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 12px;
            border-top: 2px solid #D4AF37;
            border-bottom: none;
            padding: 9px 10px;
        }
        .summary-grand td.gold {
            color: #F4D57B;
        }
        .footer {
            margin-top: 26px;
            font-size: 9px;
            color: #64748B;
            border-top: 1px solid #CBD5E1;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td style="width: 62%;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            @if (! empty($canRenderRasterImages) && ! empty($logoDataUri))
                                <td style="padding-right: 12px;">
                                    <img src="{{ $logoDataUri }}" alt="{{ $brandName }}" class="logo-img">
                                </td>
                            @else
                                <td style="padding-right: 12px;">
                                    <div style="background-color: #0F2D52; border: 2px solid #D4AF37; border-radius: 10px; color: #F4D57B; font-weight: bold; font-size: 13px; letter-spacing: 1.5px; padding: 11px 12px; text-align: center;">
                                        MIQA
                                    </div>
                                </td>
                            @endif
                            <td>
                                <div class="brand-kicker">Official Digital Invoice</div>
                                <h1 class="brand-title">{{ $brandName }}</h1>
                                <p class="brand-sub">{{ $brandTagline }} • {{ $contactEmail }} • WA: {{ $contactWhatsapp }}</p>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="right" style="width: 38%;">
                    <div class="inv-num-label">No. Invoice</div>
                    <div class="inv-num-val">#{{ $order->order_number }}</div>
                    @if ($order->payment_status === 'paid')
                        <span class="stamp stamp-paid">LUNAS</span>
                    @else
                        <span class="stamp stamp-unpaid">MENUNGGU PEMBAYARAN</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-grid">
        <tr>
            <td class="meta-card">
                <div class="meta-heading">Informasi Pembeli</div>
                <div class="meta-line" style="font-size: 12px; font-weight: bold; color: #061E3A;">{{ $order->user?->name ?? '-' }}</div>
                @if ($order->user?->nim)
                    <div class="meta-line">NIM: <strong>{{ $order->user->nim }}</strong></div>
                @endif
                <div class="meta-line">Email: {{ $order->user?->email ?? '-' }}</div>
                <div class="meta-line">No. WA/HP: {{ $order->user?->phone ?? '-' }}</div>
                @if ($order->shipping_address)
                    <div class="meta-line">Alamat: {{ $order->shipping_address }}</div>
                @endif
            </td>
            <td class="meta-card">
                <div class="meta-heading">Informasi Pembayaran</div>
                <div class="meta-line"><strong>Tanggal Terbit:</strong> {{ $order->created_at?->format('d M Y, H:i') }} WIB</div>
                @if ($order->paid_at)
                    <div class="meta-line" style="color: #047857;"><strong>Tanggal Lunas:</strong> {{ $order->paid_at->format('d M Y, H:i') }} WIB</div>
                @endif
                <div class="meta-line"><strong>Metode Bayar:</strong> {{ $paymentMethodName }}</div>
                <div class="meta-line">
                    <strong>Verifikasi:</strong>
                    <span class="{{ $order->payment_status === 'paid' ? 'badge-verif-paid' : 'badge-verif-pending' }}">
                        {{ $verificationBadge }}
                    </span>
                </div>
                @if ($order->coupon)
                    <div class="meta-line"><strong>Kupon:</strong> {{ $order->coupon->code }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 52%;">Produk / Program</th>
                <th class="right" style="width: 10%;">Qty</th>
                <th class="right" style="width: 19%;">Harga Satuan</th>
                <th class="right" style="width: 19%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                @php $vName = $item->displayVariantName(); @endphp
                <tr>
                    <td>
                        <strong style="color: #061E3A;">{{ $item->product?->name ?? 'Produk' }}</strong>
                        @if ($vName)
                            <div class="item-tag">Varian / Paket: {{ $vName }}</div>
                        @endif
                        @if ($item->batch)
                            <div class="item-tag">Batch: {{ $item->batch->name }}</div>
                        @endif
                        @if ($item->payment_scheme === 'installment')
                            <div class="item-tag" style="color: #B45309;">Skema: Cicilan / Biaya Pendidikan Bulanan</div>
                        @endif
                    </td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-wrap">
        <tr>
            <td style="width: 52%; vertical-align: top; font-size: 9.5px; color: #64748B;">
                <strong>Ref. Transaksi:</strong> {{ $order->latestPaymentTransaction?->reference_code ?? $order->order_number }}
                @if ($order->tracking_number)
                    <br><strong>Resi:</strong> {{ $order->courier ?? 'Kurir' }} — {{ $order->tracking_number }}
                @endif
            </td>
            <td style="width: 48%; vertical-align: top;">
                <table class="summary-table">
                    <tr>
                        <td>Subtotal</td>
                        <td class="right">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if ((float) $order->discount_amount > 0)
                        <tr>
                            <td style="color: #047857;">Diskon Kupon {{ $order->coupon ? '(' . $order->coupon->code . ')' : '' }}</td>
                            <td class="right" style="color: #047857;">- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if ((float) $order->shipping_cost > 0)
                        <tr>
                            <td>Ongkos Kirim ({{ $order->courier ?? 'Kurir' }})</td>
                            <td class="right">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr class="summary-grand">
                        <td>GRAND TOTAL</td>
                        <td class="right gold">Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Invoice ini diterbitkan secara elektronik oleh {{ $brandName }} ({{ $contactAddress }}) dan sah tanpa tanda tangan basah.
    </div>
</body>
</html>
