<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }} — {{ $brandName }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #061E3A; font-size: 11px; margin: 0; padding: 26px; }
        .header { background-color: #061E3A; color: #FFFFFF; padding: 18px 22px; border-bottom: 4px solid #D4AF37; margin-bottom: 18px; }
        .header h1 { margin: 0; font-size: 18px; color: #F4D57B; }
        .header p { margin: 4px 0 0 0; font-size: 10px; color: #E2E8F0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta-table td { vertical-align: top; width: 50%; padding: 6px 0; }
        .stamp { display: inline-block; padding: 6px 14px; font-size: 13px; font-weight: bold; border-radius: 6px; letter-spacing: 1px; }
        .stamp-paid { border: 2px solid #047857; color: #047857; background: #ECFDF5; }
        .stamp-unpaid { border: 2px solid #B45309; color: #B45309; background: #FFFBEB; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.items th { background: #061E3A; color: #F4D57B; text-align: left; padding: 8px; font-size: 10px; }
        table.items td { border-bottom: 1px solid #E2E8F0; padding: 8px; }
        .right { text-align: right; }
        .summary { width: 48%; margin-left: 52%; border-collapse: collapse; }
        .summary td { padding: 5px 8px; border-bottom: 1px solid #E2E8F0; }
        .summary .grand { background: #FEF3C7; font-weight: bold; font-size: 13px; border-top: 2px solid #D4AF37; }
        .footer { margin-top: 28px; font-size: 9px; color: #64748B; border-top: 1px solid #CBD5E1; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>INVOICE RESMI — {{ $brandName }}</h1>
        <p>{{ $brandTagline }} • {{ $contactEmail }} • WA: {{ $contactWhatsapp }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td>
                <strong>Ditagihkan Kepada:</strong><br>
                {{ $order->user?->name ?? '-' }}<br>
                Email: {{ $order->user?->email ?? '-' }}<br>
                No. WA/HP: {{ $order->user?->phone ?? '-' }}
                @if ($order->shipping_address)
                    <br>Alamat: {{ $order->shipping_address }}
                @endif
            </td>
            <td class="right">
                <strong>No. Invoice:</strong> {{ $order->order_number }}<br>
                <strong>Tanggal:</strong> {{ $order->created_at?->format('d M Y H:i') }} WIB<br>
                <strong>Metode Bayar:</strong> {{ $order->latestPaymentTransaction?->paymentChannel?->name ?? '-' }}<br><br>
                @if ($order->payment_status === 'paid')
                    <span class="stamp stamp-paid">LUNAS</span>
                @else
                    <span class="stamp stamp-unpaid">BELUM LUNAS</span>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Produk / Program</th>
                <th class="right">Qty</th>
                <th class="right">Harga Satuan</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                @php $vName = $item->displayVariantName(); @endphp
                <tr>
                    <td>
                        <strong>{{ $item->product?->name ?? 'Produk' }}@if ($vName) — {{ $vName }}@endif</strong>
                        @if ($item->batch)
                            <br><span style="font-size: 9px; color: #64748B;">Batch: {{ $item->batch->name }}</span>
                        @endif
                        @if ($vName)
                            <br><span style="font-size: 9px; color: #64748B;">Paket / Varian: {{ $vName }}</span>
                        @endif
                        @if ($item->payment_scheme === 'installment')
                            <br><span style="font-size: 9px; color: #B45309;">Skema: Cicilan / SPP Bulanan</span>
                        @endif
                    </td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Subtotal</td>
            <td class="right">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if ((float) $order->discount_amount > 0)
            <tr>
                <td>Diskon Kupon {{ $order->coupon ? '(' . $order->coupon->code . ')' : '' }}</td>
                <td class="right">- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ((float) $order->shipping_cost > 0)
            <tr>
                <td>Ongkos Kirim ({{ $order->courier ?? 'Kurir' }})</td>
                <td class="right">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="grand">
            <td>GRAND TOTAL</td>
            <td class="right">Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="footer">
        Invoice ini diterbitkan secara elektronik oleh {{ $brandName }} ({{ $contactAddress }}) dan sah tanpa tanda tangan basah.
    </div>
</body>
</html>
