<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Pemilih - {{ $election->title }}</title>
    <style>
        @page {
            margin: 12mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }
        .page-title {
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #374151;
        }
        table.grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
        }
        td.card-cell {
            width: 50%;
            vertical-align: top;
            border: 1px dashed #6b7280;
            border-radius: 6px;
            padding: 10px 12px;
            page-break-inside: avoid;
        }
        .card-header {
            border-bottom: 1.5px solid #1d4ed8;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-cell {
            width: 34px;
            vertical-align: middle;
        }
        .logo-img {
            width: 30px;
            height: 30px;
            object-fit: contain;
        }
        .school-name {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e3a8a;
        }
        .card-subtitle {
            font-size: 8.5px;
            color: #4b5563;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .info-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .info-label {
            width: 58px;
            color: #6b7280;
        }
        .info-val {
            font-weight: bold;
        }
        .token-box {
            background-color: #eff6ff;
            border: 1px solid #93c5fd;
            border-radius: 4px;
            text-align: center;
            padding: 6px 4px;
        }
        .token-caption {
            font-size: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #1e40af;
        }
        .token-code {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 4px;
            color: #111827;
            margin-top: 2px;
        }
        .card-note {
            margin-top: 6px;
            font-size: 7.5px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $logoFile = $school?->logo_path ? storage_path('app/public/' . $school->logo_path) : null;
        $logoSrc = null;
        if ($logoFile && is_file($logoFile)) {
            $mime = mime_content_type($logoFile) ?: 'image/png';
            $logoSrc = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoFile));
        }
        $rows = $voters->chunk(2);
    @endphp

    <div class="page-title">
        KARTU PEMILIH E-VOTING — {{ $school?->name ?? 'OSIS SEKOLAH' }} ({{ $election->title }})
    </div>

    <table class="grid">
        @foreach ($rows as $pair)
            <tr>
                @foreach ($pair as $voter)
                    <td class="card-cell">
                        <div class="card-header">
                            <table class="header-table">
                                <tr>
                                    @if ($logoSrc)
                                        <td class="logo-cell">
                                            <img src="{{ $logoSrc }}" alt="Logo" class="logo-img">
                                        </td>
                                    @endif
                                    <td>
                                        <div class="school-name">{{ $school?->name ?? 'E-VOTING OSIS' }}</div>
                                        <div class="card-subtitle">KARTU AKSES BILIK SUARA — {{ $election->title }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <table class="info-table">
                            <tr>
                                <td class="info-label">Nama</td>
                                <td class="info-val">: {{ $voter->name }}</td>
                            </tr>
                            <tr>
                                <td class="info-label">Kelas</td>
                                <td class="info-val">: {{ $voter->classroom->name }}</td>
                            </tr>
                            <tr>
                                <td class="info-label">NISN</td>
                                <td class="info-val">: {{ $voter->nisn }}</td>
                            </tr>
                        </table>

                        <div class="token-box">
                            <div class="token-caption">Token Rahasia (Sekali Pakai)</div>
                            <div class="token-code">{{ $voter->token }}</div>
                        </div>

                        <div class="card-note">
                            Jaga kerahasiaan token ini. Token otomatis hangus setelah Anda memilih.
                        </div>
                    </td>
                @endforeach

                @if ($pair->count() === 1)
                    <td style="width: 50%; border: none;"></td>
                @endif
            </tr>
        @endforeach
    </table>
</body>
</html>
