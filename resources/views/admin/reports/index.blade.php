@extends('layouts.admin')

@section('title', 'Berita Acara PDF')

@section('content_header')
    <h1 class="m-0">Berita Acara Rekapitulasi Suara (PDF)</h1>
@stop

@section('content')
    @php
        /** @var \App\Models\SchoolSetting|null $school */
        $defaultCommitteeChair = $school instanceof \App\Models\SchoolSetting ? $school->committee_chair_name : null;
    @endphp
    @include('admin.partials.alerts')

    @if ($school === null)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Profil sekolah belum diatur. Lengkapi <a href="{{ route('admin.school-settings.edit') }}" class="alert-link">Profil Sekolah</a> terlebih dahulu agar kop surat dan tanda tangan Berita Acara lengkap.
        </div>
    @endif

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Periode Pemilihan</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Total DPT</th>
                        <th class="text-center">Suara Masuk</th>
                        <th class="text-center">Partisipasi</th>
                        <th class="text-end">Cetak Resmi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($elections as $election)
                        @php
                            $rate = $election->voters_count > 0
                                ? round(($election->voted_voters_count / $election->voters_count) * 100, 1)
                                : 0;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $election->title }}</div>
                                <small class="text-muted">
                                    {{ $election->start_at->format('d M Y H:i') }} s.d. {{ $election->end_at->format('d M Y H:i') }}
                                    &bull; Ketua Panitia: <strong>{{ $election->committee_chair_name ?: ($defaultCommitteeChair ?: '-') }}</strong>
                                </small>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $election->status->badgeClass() }}">{{ $election->status->label() }}</span>
                            </td>
                            <td class="text-center">{{ $election->voters_count }}</td>
                            <td class="text-center">{{ $election->votes_count }}</td>
                            <td class="text-center fw-semibold">{{ $rate }}%</td>
                            <td class="text-end">
                                <a href="{{ route('admin.reports.berita-acara', $election) }}" target="_blank" class="btn btn-sm btn-danger">
                                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh Berita Acara PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada periode pemilihan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop
