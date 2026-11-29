<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor & Transkrip Akademik — {{ $student?->name }}</title>
    <style>
        @page {
            margin: 14mm 16mm;
            size: A4 portrait;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0F172A;
            line-height: 1.45;
        }
        .header-table {
            width: 100%;
            border-bottom: 3px solid #061E3A;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand-title {
            font-size: 16px;
            font-weight: bold;
            color: #061E3A;
            text-transform: uppercase;
        }
        .brand-subtitle {
            font-size: 11px;
            color: #B48A1E;
            font-weight: bold;
        }
        .doc-heading {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            color: #061E3A;
            margin-bottom: 14px;
            letter-spacing: 1px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
        }
        .info-table td {
            padding: 6px 10px;
            font-size: 11px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #061E3A;
            text-transform: uppercase;
            border-left: 4px solid #D4AF37;
            padding-left: 8px;
            margin: 16px 0 8px 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .data-table th {
            background-color: #061E3A;
            color: #F4D57B;
            font-size: 10px;
            text-transform: uppercase;
            padding: 7px 8px;
            border: 1px solid #061E3A;
            text-align: left;
        }
        .data-table td {
            padding: 7px 8px;
            border: 1px solid #CBD5E1;
            font-size: 10.5px;
            vertical-align: top;
        }
        .summary-box {
            width: 100%;
            border: 2px solid #D4AF37;
            background-color: #FFFBEB;
            padding: 10px 12px;
            margin-top: 12px;
        }
        .notes-box {
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            padding: 10px 12px;
            margin-top: 10px;
            font-style: italic;
        }
        .signature-table {
            width: 100%;
            margin-top: 28px;
        }
        .signature-table td {
            text-align: center;
            vertical-align: bottom;
        }
    </style>
</head>
<body>
    {{-- Kop Resmi MIQA --}}
    <table class="header-table">
        <tr>
            <td style="width: 70px;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo" style="height: 52px;">
                @endif
            </td>
            <td>
                <div class="brand-title">{{ $brandTagline }}</div>
                <div class="brand-subtitle">Portal Akademi & Evaluasi Pembelajaran — {{ $brandName }}</div>
                <div style="font-size: 9.5px; color: #475569;">Transkrip Nilai Resmi & Rekapitulasi Kehadiran Peserta</div>
            </td>
            <td style="text-align: right; font-size: 10px; color: #475569;">
                @if ($certificate)
                    <strong>No. Sertifikat:</strong><br>{{ $certificate->certificate_number }}
                @else
                    <strong>ID Enrollment:</strong><br>#{{ $enrollment->id }}
                @endif
            </td>
        </tr>
    </table>

    <div class="doc-heading">Rapor & Transkrip Nilai Akhir Batch</div>

    {{-- Identitas Murid --}}
    <table class="info-table">
        <tr>
            <td style="width: 22%;"><strong>Nama Lengkap</strong></td>
            <td style="width: 32%;">: {{ $student?->name ?? '-' }}</td>
            <td style="width: 20%;"><strong>Program Kelas</strong></td>
            <td style="width: 26%;">: {{ $product?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Nomor Induk (NIM)</strong></td>
            <td>: <strong>{{ $student?->nim ?? '-' }}</strong></td>
            <td><strong>Batch / Angkatan</strong></td>
            <td>: {{ $batch ? $batch->name . ' (' . $batch->code . ')' : 'Short Class' }}</td>
        </tr>
        <tr>
            <td><strong>Status Akademik</strong></td>
            <td>: {{ strtoupper($enrollment->status) }}</td>
            <td><strong>Predikat Akhir</strong></td>
            <td>: <strong>{{ strtoupper($predicate) }}</strong></td>
        </tr>
    </table>

    {{-- Ringkasan Kehadiran --}}
    <div class="section-title">1. Rekapitulasi Kehadiran Sesi Pembelajaran</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="text-align: center;">Hadir</th>
                <th style="text-align: center;">Izin</th>
                <th style="text-align: center;">Sakit</th>
                <th style="text-align: center;">Alpha</th>
                <th style="text-align: center;">Total Sesi Tercatat</th>
                <th style="text-align: center;">Persentase Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align: center; font-weight: bold;">{{ $attendanceSummary['hadir'] }}</td>
                <td style="text-align: center;">{{ $attendanceSummary['izin'] }}</td>
                <td style="text-align: center;">{{ $attendanceSummary['sakit'] }}</td>
                <td style="text-align: center;">{{ $attendanceSummary['alpha'] }}</td>
                <td style="text-align: center;">{{ $attendanceSummary['total'] }}</td>
                <td style="text-align: center; font-weight: bold;">{{ number_format((float) $attendanceSummary['percentage'], 1) }}%</td>
            </tr>
        </tbody>
    </table>

    {{-- Daftar Nilai Ujian, Kuis & Tugas --}}
    <div class="section-title">2. Daftar Evaluasi Ujian, Kuis & Tugas Praktik</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 34%;">Nama Evaluasi / Ujian / Tugas</th>
                <th style="width: 16%;">Tipe</th>
                <th style="width: 14%; text-align: center;">Nilai</th>
                <th style="width: 30%;">Feedback & Catatan Mentor</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($exams as $idx => $exam)
                @php
                    $grade = $exam->studentGrades->first();
                    $typeLabel = match ($exam->type) {
                        'quiz' => 'Kuis Pilihan Ganda',
                        'assignment' => 'Tugas Online',
                        default => 'Ujian Evaluasi',
                    };
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $exam->title }}</strong></td>
                    <td>{{ $typeLabel }}</td>
                    <td style="text-align: center; font-weight: bold;">
                        {{ $grade ? number_format((float) $grade->score, 1) . ' / ' . number_format((float) $exam->max_score, 0) : 'Belum Dinilai' }}
                    </td>
                    <td>{{ $grade?->feedback ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center;">Belum ada komponen ujian atau tugas pada kelas ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Ringkasan Nilai Akhir & Predikat --}}
    <div class="summary-box">
        <strong>Nilai Akhir Rata-Rata:</strong> {{ number_format((float) $averageScore, 2) }} / 100.00
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Predikat Kelulusan:</strong> {{ strtoupper($predicate) }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Persentase Kehadiran:</strong> {{ number_format((float) $attendanceSummary['percentage'], 1) }}%
    </div>

    {{-- Catatan Wali Kelas --}}
    <div class="section-title">3. Catatan Wali Kelas / Ketua Protokoler</div>
    <div class="notes-box">
        "{{ $certificate?->notes ?: 'Alhamdulillah, teruslah istiqamah mengamalkan ilmu dan mengembangkan dakwah Qur\'ani yang santun serta berdampak.' }}"
    </div>

    {{-- Tanda Tangan --}}
    <table class="signature-table">
        <tr>
            <td style="width: 50%;">
                <div>Mengetahui,<br>Pimpinan Akademi {{ $brandName }}</div>
                <br><br><br>
                <div><strong><u>Pimpinan {{ $brandName }}</u></strong></div>
            </td>
            <td style="width: 50%;">
                <div>Diterbitkan pada {{ ($certificate?->issued_at ?? now())->format('d M Y') }}<br>Wali Kelas / Ketua Protokoler</div>
                <br><br><br>
                <div><strong><u>{{ $batch?->ketuaProtokoler?->name ?? 'Ketua Protokoler MIQA' }}</u></strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
