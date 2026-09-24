<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Hasil Studi (KHS) - {{ $student->nim }}</title>
    <style>
        @page {
            margin: 20mm 15mm 20mm 15mm;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .header h2 {
            margin: 3px 0 0 0;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            text-transform: uppercase;
        }
        .header p {
            margin: 3px 0 0 0;
            font-size: 10px;
            color: #64748b;
        }
        .document-title {
            text-align: center;
            margin-bottom: 16px;
        }
        .document-title h3 {
            margin: 0;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            color: #0f172a;
        }
        .document-title p {
            margin: 3px 0 0 0;
            font-size: 11px;
            font-weight: 500;
            color: #475569;
        }
        .bio-table {
            width: 100%;
            margin-bottom: 16px;
            font-size: 11px;
        }
        .bio-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .bio-table .label {
            width: 18%;
            font-weight: 600;
            color: #334155;
        }
        .bio-table .separator {
            width: 2%;
            text-align: center;
        }
        .bio-table .value {
            width: 30%;
            color: #0f172a;
        }
        .grades-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .grades-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: center;
        }
        .grades-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 10px;
        }
        .grades-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center {
            text-align: center;
        }
        .text-left {
            text-align: left;
        }
        .text-right {
            text-align: right;
        }
        .summary-box {
            width: 100%;
            margin-bottom: 24px;
            font-size: 11px;
        }
        .summary-card {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 10px 14px;
            border-radius: 4px;
        }
        .summary-card table {
            width: 100%;
        }
        .summary-card td {
            padding: 3px 0;
        }
        .signature-table {
            width: 100%;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 11px;
        }
        .signature-space {
            height: 60px;
        }
        .footer-note {
            margin-top: 20px;
            font-size: 9px;
            color: #94a3b8;
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
            text-align: justify;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>PORTAL AKADEMIK UNIVERSITAS</h1>
        <h2>{{ $student->program?->faculty?->name ?? 'FAKULTAS' }}</h2>
        <p>Program Studi: {{ $student->program?->name ?? '-' }} ({{ $student->program?->degree ?? '-' }})</p>
    </div>

    <div class="document-title">
        <h3>KARTU HASIL STUDI (KHS)</h3>
        <p>Periode Akademik: {{ $period->name }} ({{ $period->code }})</p>
    </div>

    <table class="bio-table">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td class="separator">:</td>
            <td class="value"><strong>{{ $student->full_name }}</strong></td>
            <td class="label">Tahun Masuk</td>
            <td class="separator">:</td>
            <td class="value">{{ $student->entry_year }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Induk (NIM)</td>
            <td class="separator">:</td>
            <td class="value"><strong>{{ $student->nim }}</strong></td>
            <td class="label">Semester</td>
            <td class="separator">:</td>
            <td class="value">{{ $student->current_semester }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="separator">:</td>
            <td class="value">{{ $student->program?->name }}</td>
            <td class="label">Status Akademik</td>
            <td class="separator">:</td>
            <td class="value">{{ ucfirst($student->academic_status) }}</td>
        </tr>
    </table>

    <table class="grades-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 15%;">Kode MK</th>
                <th style="width: 40%;">Mata Kuliah</th>
                <th style="width: 8%;">SKS</th>
                <th style="width: 10%;">Nilai</th>
                <th style="width: 10%;">Bobot</th>
                <th style="width: 12%;">Mutu (K × N)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($grades as $index => $grade)
                @php
                    $credits = (int) ($grade->courseClass?->course?->credits ?? 0);
                    $point = (float) $grade->grade_point;
                    $quality = $credits * $point;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center font-mono">{{ $grade->courseClass?->course?->code }}</td>
                    <td>{{ $grade->courseClass?->course?->name }}</td>
                    <td class="text-center">{{ $credits }}</td>
                    <td class="text-center"><strong>{{ $grade->letter_value }}</strong></td>
                    <td class="text-center">{{ number_format($point, 2) }}</td>
                    <td class="text-center">{{ number_format($quality, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 16px; color: #64748b;">
                        Belum ada nilai resmi yang dipublikasikan pada periode akademik ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary-box">
        <div class="summary-card">
            <table>
                <tr>
                    <td style="width: 25%;"><strong>Total SKS Semester</strong></td>
                    <td style="width: 25%;">: {{ $ipsData['total_credits'] }} SKS</td>
                    <td style="width: 25%;"><strong>Total SKS Kumulatif Lulus</strong></td>
                    <td style="width: 25%;">: {{ $ipkData['total_credits_passed'] }} SKS</td>
                </tr>
                <tr>
                    <td><strong>Total Mutu Semester</strong></td>
                    <td>: {{ number_format($ipsData['total_quality_points'], 2) }}</td>
                    <td><strong>Total Mutu Kumulatif</strong></td>
                    <td>: {{ number_format($ipkData['total_quality_points'], 2) }}</td>
                </tr>
                <tr>
                    <td><strong>Indeks Prestasi Semester (IPS)</strong></td>
                    <td>: <strong style="font-size: 13px; color: #0284c7;">{{ number_format($ipsData['ips'], 2) }}</strong></td>
                    <td><strong>Indeks Prestasi Kumulatif (IPK)</strong></td>
                    <td>: <strong style="font-size: 13px; color: #059669;">{{ number_format($ipkData['ipk'], 2) }}</strong></td>
                </tr>
            </table>
        </div>
    </div>

    <table class="signature-table">
        <tr>
            <td>
                Mengetahui,<br>
                Ketua Program Studi / DPA<br>
                <div class="signature-space"></div>
                <strong>( _______________________________ )</strong><br>
                NIP / NIDN.
            </td>
            <td>
                Dicetak pada: {{ now()->translatedFormat('d F Y') }}<br>
                Mahasiswa Yang Bersangkutan,<br>
                <div class="signature-space"></div>
                <strong><u>{{ $student->full_name }}</u></strong><br>
                NIM. {{ $student->nim }}
            </td>
        </tr>
    </table>

    <div class="footer-note">
        * Dokumen ini dicetak secara otomatis melalui Sistem Informasi Akademik Resmi Universitas. Seluruh data nilai yang tercantum merupakan dokumen otentik yang telah disahkan oleh dosen pengampu dan bagian akademik.
    </div>

</body>
</html>
