<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Rekapitulasi Suara - {{ $election->title }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 16mm 12mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.6px;
            line-height: 1.42;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .letterhead {
            border-bottom: 3px double #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-col {
            width: 62px;
            vertical-align: middle;
        }
        .logo-img {
            width: 54px;
            height: 54px;
            object-fit: contain;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
        }
        .kop-sub {
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.6px;
            color: #334155;
            text-transform: uppercase;
        }
        .kop-instansi {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #0f172a;
            margin-top: 1px;
        }
        .kop-address {
            font-size: 8.5px;
            color: #475569;
            margin-top: 2px;
        }
        .doc-title {
            text-align: center;
            margin: 10px 0 12px 0;
        }
        .doc-title h1 {
            font-size: 12px;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0 0 3px 0;
        }
        .doc-number {
            font-size: 9px;
            color: #475569;
            margin: 0 0 2px 0;
        }
        .doc-agenda {
            font-size: 10px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0;
        }
        .paragraph {
            text-align: justify;
            margin: 0 0 10px 0;
        }
        .section-heading {
            font-size: 9.8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.3px;
            margin: 10px 0 5px 0;
        }
        table.kpi-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }
        table.kpi-grid td {
            width: 25%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-radius: 4px;
            padding: 7px 6px;
            text-align: center;
            vertical-align: middle;
        }
        table.kpi-grid td.kpi-highlight {
            border-color: #93c5fd;
            background-color: #eff6ff;
        }
        .kpi-label {
            font-size: 7.8px;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.3px;
        }
        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .kpi-highlight .kpi-value {
            color: #1d4ed8;
        }
        .kpi-unit {
            font-size: 7.8px;
            color: #64748b;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 10px 0;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #475569;
            padding: 5px 8px;
            vertical-align: middle;
        }
        table.data-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            color: #0f172a;
            font-size: 9px;
            text-transform: uppercase;
        }
        table.data-table tr.zebra td {
            background-color: #f8fafc;
        }
        table.data-table tr.winner-row td {
            background-color: #eff6ff;
        }
        table.data-table tr.total-row td {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .winner-box {
            border: 1.5px solid #1d4ed8;
            border-left: 5px solid #1d4ed8;
            background-color: #eff6ff;
            padding: 8px 11px;
            margin: 6px 0 10px 0;
            border-radius: 3px;
        }
        .winner-title {
            font-size: 8.2px;
            text-transform: uppercase;
            color: #1e40af;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
        }
        .winner-name {
            font-size: 10.5px;
            font-weight: bold;
            color: #0f172a;
        }
        .sig-date-line {
            text-align: right;
            font-size: 9.2px;
            margin: 12px 0 6px 0;
        }
        table.signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
            page-break-inside: avoid;
        }
        table.signatures td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 2px 6px;
        }
        .sig-role {
            font-size: 9.2px;
            line-height: 1.3;
            min-height: 24px;
        }
        .sig-space {
            height: 50px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 9.4px;
        }
        .sig-nip {
            font-size: 8.2px;
            color: #475569;
            margin-top: 1px;
        }
        .doc-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.5px;
            color: #64748b;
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
        $committeeChair = $election->committee_chair_name ?: ($school?->committee_chair_name ?: '....................................');
        $winnerCandidateId = $winner['candidate']->id ?? null;
        $hasAnyVice = $results->contains(fn ($item) => $item['candidate']->hasVice());
    @endphp

    <div class="letterhead">
        <table class="letterhead-table">
            <tr>
                @if ($logoSrc)
                    <td class="logo-col">
                        <img src="{{ $logoSrc }}" alt="Logo Sekolah" class="logo-img">
                    </td>
                @endif
                <td class="kop-text">
                    <div class="kop-sub">PANITIA PEMILIHAN {{ $hasAnyVice ? 'KETUA & WAKIL KETUA OSIS' : 'KETUA OSIS' }}</div>
                    <div class="kop-instansi">{{ $school?->name ?? 'E-VOTING OSIS SEKOLAH' }}</div>
                    @if ($school?->address)
                        <div class="kop-address">{{ $school->address }}</div>
                    @endif
                </td>
                @if ($logoSrc)
                    <td class="logo-col"></td>
                @endif
            </tr>
        </table>
    </div>

    <div class="doc-title">
        <h1>BERITA ACARA REKAPITULASI HASIL PEMUNGUTAN SUARA</h1>
        <p class="doc-number">Nomor: {{ $documentNumber ?? ('BA/OSIS/'.$printedAt->format('Y').'/'.str_pad((string) $election->id, 3, '0', STR_PAD_LEFT)) }}</p>
        <p class="doc-agenda">{{ $election->title }}</p>
    </div>

    <p class="paragraph">
        Pada hari <strong>{{ $printedAt->translatedFormat('l') }}</strong> tanggal <strong>{{ $printedAt->translatedFormat('d F Y') }}</strong>
        pukul <strong>{{ $printedAt->format('H:i') }} WIB</strong>, Panitia Pemilihan OSIS
        <strong>{{ $school?->name ?? 'Sekolah' }}</strong> telah menyelesaikan pemungutan dan penghitungan suara secara elektronik (<em>E-Voting</em>)
        untuk agenda <strong>{{ $election->title }}</strong> (jadwal: {{ $election->start_at->format('d/m/Y H:i') }} s.d. {{ $election->end_at->format('d/m/Y H:i') }} WIB)
        dengan menjunjung tinggi asas Langsung, Umum, Bebas, dan Rahasia (LUBER).
    </p>

    <div class="section-heading">A. Rekapitulasi Partisipasi Pemilih (DPT)</div>
    <table class="kpi-grid">
        <tr>
            <td>
                <div class="kpi-label">Total DPT Terdaftar</div>
                <div class="kpi-value">{{ number_format($totalVoters) }}</div>
                <div class="kpi-unit">siswa</div>
            </td>
            <td>
                <div class="kpi-label">Suara Sah Masuk</div>
                <div class="kpi-value">{{ number_format($votedCount) }}</div>
                <div class="kpi-unit">suara</div>
            </td>
            <td>
                <div class="kpi-label">Tidak Memilih</div>
                <div class="kpi-value">{{ number_format($notVotedCount) }}</div>
                <div class="kpi-unit">siswa</div>
            </td>
            <td class="kpi-highlight">
                <div class="kpi-label">Tingkat Partisipasi</div>
                <div class="kpi-value">{{ number_format($participationRate, 2) }}%</div>
                <div class="kpi-unit">dari total DPT</div>
            </td>
        </tr>
    </table>

    <div class="section-heading">B. Rekapitulasi Perolehan Suara {{ $hasAnyVice ? 'Pasangan Calon' : 'Kandidat' }}</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 56px;">No. Urut</th>
                <th>{{ $hasAnyVice ? 'Calon Ketua & Wakil Ketua OSIS' : 'Nama Calon Ketua OSIS' }}</th>
                <th class="text-right" style="width: 105px;">Perolehan Suara</th>
                <th class="text-right" style="width: 85px;">Persentase</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($results as $item)
                @php
                    $isWinner = $winnerCandidateId !== null && $item['candidate']->id === $winnerCandidateId;
                @endphp
                <tr class="{{ $isWinner ? 'winner-row' : ($loop->even ? 'zebra' : '') }}">
                    <td class="text-center"><strong>{{ $item['candidate']->number }}</strong></td>
                    <td>
                        <strong>{{ $item['candidate']->chairman_name }}</strong>@if ($item['candidate']->hasVice()) &amp; {{ $item['candidate']->vice_name }}@endif
                    </td>
                    <td class="text-right">{{ number_format($item['votes']) }} suara</td>
                    <td class="text-right"><strong>{{ number_format($item['percentage'], 2) }}%</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Tidak ada data kandidat.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="2" class="text-right">TOTAL SUARA SAH MASUK</td>
                <td class="text-right">{{ number_format($totalVotes) }} suara</td>
                <td class="text-right">{{ $totalVotes > 0 ? '100.00%' : '0.00%' }}</td>
            </tr>
        </tbody>
    </table>

    @if ($winner !== null)
        <div class="winner-box">
            <div class="winner-title">Penetapan {{ $winner['candidate']->hasVice() ? 'Pasangan Calon' : 'Kandidat' }} Peraih Suara Terbanyak</div>
            <div class="winner-name">
                {{ $winner['candidate']->numberedLabel() }}: {{ $winner['candidate']->displayName() }}
                — {{ number_format($winner['votes']) }} suara ({{ number_format($winner['percentage'], 2) }}%)
            </div>
        </div>
    @endif

    <p class="paragraph">
        Demikian Berita Acara Rekapitulasi Hasil Pemungutan Suara ini dibuat dengan sebenar-benarnya berdasarkan data sah dari Sistem E-Voting OSIS
        untuk dipergunakan sebagaimana mestinya.
    </p>

    <div class="sig-date-line">
        Ditetapkan pada tanggal {{ $printedAt->translatedFormat('d F Y') }}
    </div>

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-role">Mengetahui,<br>Kepala {{ $school?->name ?? 'Sekolah' }}</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $school?->principal_name ?? '....................................' }}</div>
                @if ($school?->principal_nip)
                    <div class="sig-nip">NIP. {{ $school->principal_nip }}</div>
                @endif
            </td>
            <td>
                <div class="sig-role"><br>Pembina OSIS</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $school?->advisor_name ?? '....................................' }}</div>
                @if ($school?->advisor_nip)
                    <div class="sig-nip">NIP. {{ $school->advisor_nip }}</div>
                @endif
            </td>
            <td>
                <div class="sig-role"><br>Ketua Panitia Pemilihan</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $committeeChair }}</div>
                <div class="sig-nip">Panitia Pemilihan OSIS</div>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        Dokumen resmi dicetak otomatis oleh Sistem E-Voting OSIS pada {{ $printedAt->translatedFormat('d F Y') }} pukul {{ $printedAt->format('H:i') }} WIB &bull; Integritas Asas LUBER (Langsung, Umum, Bebas, Rahasia)
    </div>
</body>
</html>
