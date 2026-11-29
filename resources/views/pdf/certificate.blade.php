<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Sertifikat Kelulusan — {{ $certificate->certificate_number }}</title>
    <style>
        @page {
            margin: 0;
            size: A4 landscape;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 12mm;
            font-family: DejaVu Sans, sans-serif;
            background-color: #061E3A;
            color: #FFFFFF;
        }
        .outer-frame {
            width: 100%;
            height: 185mm;
            border: 4px solid #D4AF37;
            padding: 4mm;
            background-color: #061E3A;
        }
        .inner-frame {
            width: 100%;
            height: 100%;
            border: 1.5px solid #F4D57B;
            padding: 10mm 14mm;
            text-align: center;
            position: relative;
        }
        .header-logo {
            height: 46px;
            margin-bottom: 6px;
        }
        .academy-title {
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #F4D57B;
            margin-bottom: 4px;
        }
        .cert-main-heading {
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: #FFFFFF;
            margin: 4px 0;
        }
        .cert-number {
            font-size: 11px;
            color: #CBD5E1;
            letter-spacing: 1.5px;
            margin-bottom: 12px;
        }
        .given-to {
            font-size: 12px;
            color: #E2E8F0;
            margin-bottom: 4px;
        }
        .student-name {
            font-size: 26px;
            font-weight: bold;
            color: #F4D57B;
            border-bottom: 2px solid #D4AF37;
            display: inline-block;
            padding: 0 28px 6px 28px;
            margin-bottom: 6px;
        }
        .student-nim {
            font-size: 11px;
            color: #CBD5E1;
            margin-bottom: 12px;
        }
        .completion-text {
            font-size: 12px;
            line-height: 1.6;
            color: #E2E8F0;
            max-width: 680px;
            margin: 0 auto 10px auto;
        }
        .program-name {
            font-size: 18px;
            font-weight: bold;
            color: #FFFFFF;
            margin-bottom: 6px;
        }
        .predicate-badge {
            display: inline-block;
            background-color: #D4AF37;
            color: #041428;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 18px;
            border-radius: 14px;
            letter-spacing: 1px;
            margin-bottom: 14px;
        }
        .footer-table {
            width: 100%;
            margin-top: 8px;
            border-collapse: collapse;
        }
        .footer-table td {
            vertical-align: bottom;
            text-align: center;
        }
        .sig-title {
            font-size: 11px;
            color: #CBD5E1;
            margin-bottom: 34px;
        }
        .sig-name {
            font-size: 12px;
            font-weight: bold;
            color: #F4D57B;
            border-top: 1px solid #D4AF37;
            display: inline-block;
            padding-top: 4px;
            min-width: 170px;
        }
        .qr-box {
            background-color: #FFFFFF;
            padding: 6px;
            display: inline-block;
            border: 2px solid #D4AF37;
            border-radius: 8px;
        }
        .qr-caption {
            font-size: 9px;
            color: #CBD5E1;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    <div class="outer-frame">
        <div class="inner-frame">
            @if ($logoDataUri)
                <div>
                    <img src="{{ $logoDataUri }}" alt="Logo" class="header-logo">
                </div>
            @endif

            <div class="academy-title">{{ $brandTagline }} ({{ $brandName }})</div>
            <div class="cert-main-heading">Sertifikat Kelulusan</div>
            <div class="cert-number">Nomor: {{ $certificate->certificate_number }}</div>

            <div class="given-to">Diberikan dengan bangga kepada:</div>
            <div class="student-name">{{ $student?->name ?? 'Peserta MIQANS' }}</div>
            <div class="student-nim">Nomor Induk MIQANS (NIM): <strong>{{ $student?->nim ?? '-' }}</strong></div>

            <div class="completion-text">
                Telah menyelesaikan seluruh rangkaian pembelajaran, ujian evaluasi, dan pembinaan akademik pada program:
            </div>

            <div class="program-name">
                {{ $product?->name ?? 'Program Akademik MIQA' }}
                @if ($batch)
                    — {{ $batch->name }} ({{ $batch->code }})
                @endif
            </div>

            <div class="predicate-badge">
                Predikat Kelulusan: {{ strtoupper($certificate->predicate) }} (Nilai Akhir: {{ number_format((float) $certificate->final_score, 1) }} • Kehadiran: {{ number_format((float) $certificate->attendance_rate, 1) }}%)
            </div>

            <table class="footer-table">
                <tr>
                    <td style="width: 35%;">
                        <div class="sig-title">Direktur / Pimpinan Akademi</div>
                        <div class="sig-name">Pimpinan {{ $brandName }}</div>
                    </td>
                    <td style="width: 30%;">
                        <div class="qr-box">
                            <img src="{{ $qrDataUri }}" alt="QR Verify" style="width: 78px; height: 78px;">
                        </div>
                        <div class="qr-caption">
                            Diterbitkan: {{ ($certificate->issued_at ?? now())->format('d M Y') }}<br>
                            Verifikasi: {{ $verifyUrl }}
                        </div>
                    </td>
                    <td style="width: 35%;">
                        <div class="sig-title">Wali Kelas / Ketua Protokoler</div>
                        <div class="sig-name">{{ $batch?->ketuaProtokoler?->name ?? ($certificate->issuer?->name ?? 'Ketua Protokoler MIQA') }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
