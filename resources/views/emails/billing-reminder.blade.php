<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $stageLabel }} — My MIQANS</title>
</head>
<body style="margin:0;padding:0;background-color:#F6F8FB;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#061E3A;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#F6F8FB;padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E2E8F0;box-shadow:0 8px 24px rgba(6,30,58,0.08);">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#041428 0%,#061E3A 60%,#08264A 100%);padding:28px 32px;border-bottom:4px solid #D4AF37;text-align:center;">
                            <div style="display:inline-block;padding:4px 14px;border-radius:999px;background-color:rgba(212,175,55,0.2);color:#F4D57B;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;margin-bottom:8px;">
                                {{ $stageLabel }}
                            </div>
                            <h1 style="margin:0;color:#FFFFFF;font-size:22px;font-weight:800;">
                                Muslim Qur'anic Academy (<span style="color:#F4D57B;">MIQA</span>)
                            </h1>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">
                                Assalamu'alaikum Warahmatullahi Wabarakatuh, <strong>{{ $invoice->user?->name ?? 'Peserta MIQANS' }}</strong>,
                            </p>
                            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">
                                Semoga Anda senantiasa dalam keadaan sehat dan diberkahi Allah SWT. Berikut adalah informasi tagihan Biaya Pendidikan bulanan program pembelajaran Anda di My MIQANS:
                            </p>

                            <!-- Invoice Box -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#F8FAFC;border:1px solid #E2E8F0;border-left:4px solid #D4AF37;border-radius:12px;padding:20px;margin-bottom:24px;">
                                <tr>
                                    <td style="padding:6px 0;font-size:13px;color:#64748B;">Nomor Invoice</td>
                                    <td align="right" style="padding:6px 0;font-size:13px;font-weight:700;color:#061E3A;">{{ $invoice->invoice_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;font-size:13px;color:#64748B;">Program Kelas / Batch</td>
                                    <td align="right" style="padding:6px 0;font-size:13px;font-weight:700;color:#061E3A;">
                                        {{ $invoice->enrollment?->product?->name ?? 'Kelas Batch MIQA' }}
                                        @if ($invoice->enrollment?->batch)
                                            ({{ $invoice->enrollment->batch->name }})
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;font-size:13px;color:#64748B;">Periode Tagihan</td>
                                    <td align="right" style="padding:6px 0;font-size:13px;font-weight:700;color:#061E3A;">Bulan ke-{{ $invoice->month_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;font-size:13px;color:#64748B;">Tanggal Jatuh Tempo</td>
                                    <td align="right" style="padding:6px 0;font-size:13px;font-weight:700;color:#B45309;">{{ $invoice->due_date?->format('d M Y') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 0 4px;font-size:14px;font-weight:700;color:#061E3A;border-top:1px solid #E2E8F0;">Total Biaya Pendidikan</td>
                                    <td align="right" style="padding:12px 0 4px;font-size:18px;font-weight:800;color:#061E3A;border-top:1px solid #E2E8F0;">
                                        Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Button -->
                            <div style="text-align:center;margin:28px 0;">
                                <a href="{{ $payUrl }}"
                                   style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg,#F4D57B 0%,#D4AF37 55%,#C89B2B 100%);color:#041428;font-size:14px;font-weight:800;text-decoration:none;border-radius:12px;box-shadow:0 4px 12px rgba(212,175,55,0.35);">
                                    Bayar Biaya Pendidikan Sekarang →
                                </a>
                            </div>

                            <p style="margin:0;font-size:12px;color:#64748B;line-height:1.6;text-align:center;">
                                Anda dapat melakukan pembayaran secara otomatis (QRIS / Virtual Account) maupun Transfer Bank Manual / QRIS Statis melalui portal peserta My MIQANS.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#041428;padding:20px 32px;text-align:center;color:#94A3B8;font-size:12px;">
                            &copy; {{ date('Y') }} Muslim Qur'anic Academy Aqsyanna (MIQA) • my.miqa.web.id
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
