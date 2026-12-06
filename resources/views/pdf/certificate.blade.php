<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Sertifikat Kelulusan — {{ $certificate->certificate_number }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 297mm;
            height: 208mm;
            overflow: hidden;
            font-family: DejaVu Sans, sans-serif;
            background-color: #061E3A;
            color: #061E3A;
        }
        .page-wrapper {
            width: 297mm;
            height: 208mm;
            padding: 9mm;
            background-color: #061E3A;
            overflow: hidden;
        }
        .outer-frame {
            width: 100%;
            height: 189mm;
            background-color: #FFFDF8;
            border: 3.5px solid #D4AF37;
            padding: 3mm;
        }
        .inner-frame {
            width: 100%;
            height: 100%;
            border: 1.5px solid #D4AF37;
            padding: 6mm 12mm;
            background-color: #FFFDF8;
        }
        .layout-table {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
        }
        .layout-table td {
            padding: 0;
            text-align: center;
        }
        .header-logo {
            height: 58px;
            margin-bottom: 5px;
        }
        .academy-title {
            font-size: 10.5px;
            font-weight: bold;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: #B68A1E;
            margin-bottom: 3px;
        }
        .cert-main-heading {
            font-size: 27px;
            font-weight: bold;
            letter-spacing: 3.5px;
            text-transform: uppercase;
            color: #061E3A;
            margin: 2px 0 3px 0;
        }
        .cert-number {
            font-size: 10.5px;
            font-weight: bold;
            color: #475569;
            letter-spacing: 1.2px;
        }
        .gold-divider {
            width: 90px;
            height: 2px;
            background-color: #D4AF37;
            margin: 8px auto;
        }
        .given-to {
            font-size: 11.5px;
            color: #475569;
            margin-bottom: 4px;
        }
        .student-name {
            font-size: 26px;
            font-weight: bold;
            color: #061E3A;
            border-bottom: 2.5px solid #D4AF37;
            display: inline-block;
            padding: 0 32px 5px 32px;
            margin-bottom: 5px;
        }
        .student-nim {
            font-size: 10.5px;
            color: #475569;
            margin-bottom: 8px;
        }
        .completion-text {
            font-size: 11.5px;
            color: #334155;
            margin-bottom: 5px;
        }
        .program-name {
            font-size: 17px;
            font-weight: bold;
            color: #061E3A;
            margin-bottom: 8px;
        }
        .meta-pill {
            display: inline-block;
            background-color: #061E3A;
            color: #F4D57B;
            border: 1.5px solid #D4AF37;
            font-size: 10.5px;
            font-weight: bold;
            padding: 5px 18px;
            border-radius: 14px;
            letter-spacing: 0.4px;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-table td {
            vertical-align: bottom;
            text-align: center;
            padding: 0 6px;
        }
        .sig-space {
            height: 36px;
        }
        .sig-line {
            width: 185px;
            border-top: 1.5px solid #D4AF37;
            margin: 0 auto 4px auto;
        }
        .sig-name {
            font-size: 11.5px;
            font-weight: bold;
            color: #061E3A;
            margin-bottom: 2px;
        }
        .sig-role {
            font-size: 9.5px;
            color: #475569;
        }
        .qr-box {
            display: inline-block;
            background-color: #FFFFFF;
            border: 1.5px solid #D4AF37;
            border-radius: 6px;
            padding: 4px;
            margin-bottom: 3px;
        }
        .qr-caption {
            font-size: 8.5px;
            font-weight: bold;
            color: #061E3A;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .qr-code-short {
            font-size: 8.5px;
            color: #475569;
            margin-top: 1px;
        }
    </style>
</head>
<body>
    @php
        $isBatchCourse = ($certificate->batch_id !== null) || (($product?->type ?? null) === 'batch_class');
        $issuedDateText = ($certificate->issued_at ?? now())->format('d M Y');
        $rightSignerName = $isBatchCourse
            ? ($batch?->ketuaProtokoler?->name ?? ($certificate->issuer?->name ?? 'Koordinator Batch MIQA'))
            : ($product?->creator?->name ?? 'Tim Akademi MIQA');
        $rightSignerRole = $isBatchCourse
            ? 'Ketua Protokoler / Koordinator Batch'
            : 'Instruktur / Koordinator Akademik';
    @endphp

    <div class="page-wrapper">
        <div class="outer-frame">
            <div class="inner-frame">
                <table class="layout-table">
                    {{-- Row 1: Header --}}
                    <tr>
                        <td style="vertical-align: top; padding-bottom: 4px;">
                            @if ($logoDataUri)
                                <div>
                                    <img src="{{ $logoDataUri }}" alt="Logo MIQA" class="header-logo">
                                </div>
                            @endif
                            <div class="academy-title">MUSLIM QUR'ANIC ACADEMY AQSYANNA (MIQA)</div>
                            <div class="cert-main-heading">Sertifikat Kelulusan</div>
                            <div class="cert-number">Nomor: {{ $certificate->certificate_number }}</div>
                            <div class="gold-divider"></div>
                        </td>
                    </tr>

                    {{-- Row 2: Main Body --}}
                    <tr>
                        <td style="vertical-align: middle; padding: 2px 0 8px 0;">
                            <div class="given-to">Diberikan dengan bangga kepada:</div>
                            <div class="student-name">{{ $student?->name ?? 'Peserta MIQANS' }}</div>

                            @if (filled($student?->nim))
                                <div class="student-nim">Nomor Induk MIQANS (NIM): <strong>{{ $student->nim }}</strong></div>
                            @endif

                            <div class="completion-text">Telah menyelesaikan program pembelajaran dengan baik:</div>

                            <div class="program-name">
                                {{ $product?->name ?? 'Program Akademik MIQA' }}
                                @if ($isBatchCourse && $batch)
                                    — {{ $batch->name }} ({{ $batch->code }})
                                @endif
                            </div>

                            <div class="meta-pill">
                                @if ($isBatchCourse)
                                    Predikat: {{ strtoupper($certificate->predicate) }}
                                    &nbsp;•&nbsp; Nilai Akhir: {{ number_format((float) $certificate->final_score, 1) }}
                                    &nbsp;•&nbsp; Kehadiran: {{ number_format((float) $certificate->attendance_rate, 1) }}%
                                    &nbsp;•&nbsp; {{ $issuedDateText }}
                                @else
                                    Progres Materi: 100% Selesai
                                    &nbsp;•&nbsp; Predikat: {{ strtoupper($certificate->predicate) }}
                                    &nbsp;•&nbsp; Diterbitkan: {{ $issuedDateText }}
                                @endif
                            </div>
                        </td>
                    </tr>

                    {{-- Row 3: 3-Column Aligned Footer --}}
                    <tr>
                        <td style="vertical-align: bottom; padding-top: 6px;">
                            <table class="footer-table">
                                <tr>
                                    <td style="width: 35%;">
                                        <div class="sig-space"></div>
                                        <div class="sig-line"></div>
                                        <div class="sig-name">Pimpinan {{ $brandName }}</div>
                                        <div class="sig-role">Pimpinan MIQA / Aqsyanna</div>
                                    </td>
                                    <td style="width: 30%;">
                                        <div class="qr-box">
                                            <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 66px; height: 66px; display: block;">
                                        </div>
                                        <div class="qr-caption">Scan QR Verifikasi</div>
                                        <div class="qr-code-short">{{ $certificate->certificate_number }}</div>
                                    </td>
                                    <td style="width: 35%;">
                                        <div class="sig-space"></div>
                                        <div class="sig-line"></div>
                                        <div class="sig-name">{{ $rightSignerName }}</div>
                                        <div class="sig-role">{{ $rightSignerRole }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
