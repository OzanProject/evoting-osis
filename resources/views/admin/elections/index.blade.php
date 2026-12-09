@extends('layouts.admin')

@section('title', 'Periode Pemilihan')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="m-0">Periode Pemilihan OSIS</h1>
        <a href="{{ route('admin.elections.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Buat Periode Baru
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="alert alert-info py-2 small">
        <i class="bi bi-info-circle-fill me-2"></i>
        <strong>Aturan Sistem:</strong> Hanya <strong>1 (satu)</strong> periode pemilihan yang dapat berstatus <strong>Aktif</strong> pada waktu yang sama.
    </div>

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.elections.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="status" class="form-label small fw-semibold mb-1">Filter Status</label>
                    <select name="status" id="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="search" class="form-label small fw-semibold mb-1">Cari Judul Periode</label>
                    <input type="text" name="search" id="search" class="form-control form-control-sm"
                           value="{{ $search }}" placeholder="Ketik kata kunci periode...">
                </div>

                <div class="col-md-2">
                    <label for="per_page" class="form-label small fw-semibold mb-1">Tampilkan</label>
                    <select name="per_page" id="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} data</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="bi bi-funnel-fill me-1"></i> Terapkan
                    </button>
                    @if ($search !== '' || $statusFilter !== '' || $perPage !== 10)
                        <a href="{{ route('admin.elections.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @include('admin.partials.bulk-action-bar', [
        'action' => route('admin.elections.bulk-destroy'),
        'entityLabel' => 'periode pemilihan',
    ])

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 44px;" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAllRows" title="Pilih semua periode yang dapat dihapus">
                        </th>
                        <th>Judul Periode</th>
                        <th>Jadwal Pelaksanaan</th>
                        <th class="text-center">Paslon</th>
                        <th class="text-center">DPT</th>
                        <th class="text-center">Suara</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 280px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($elections as $election)
                        <tr>
                            <td class="text-center">
                                @if ($election->isActive())
                                    <span class="text-muted" title="Dikunci: periode pemilihan yang sedang aktif tidak dapat dihapus">
                                        <i class="bi bi-lock-fill"></i>
                                    </span>
                                @else
                                    <input type="checkbox"
                                           class="form-check-input js-row-checkbox"
                                           style="cursor: pointer;"
                                           value="{{ $election->id }}"
                                           title="Pilih periode ini">
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $election->title }}</div>
                                @if ($election->committee_chair_name)
                                    <small class="text-muted">Ketua Panitia: {{ $election->committee_chair_name }}</small>
                                @endif
                            </td>
                            <td class="small">
                                <div>Buka: {{ $election->start_at->format('d M Y, H:i') }}</div>
                                <div>Tutup: {{ $election->end_at->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="text-center">{{ $election->candidates_count }}</td>
                            <td class="text-center">{{ $election->voters_count }}</td>
                            <td class="text-center">{{ $election->votes_count }}</td>
                            <td class="text-center">
                                <span class="badge {{ $election->status->badgeClass() }}">{{ $election->status->label() }}</span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                    @if ($election->isDraft() || $election->isClosed())
                                        <form action="{{ route('admin.elections.status', $election) }}" method="POST"
                                              onsubmit="return confirm('Aktifkan bilik suara untuk periode ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn btn-sm btn-success" title="Aktifkan Pemilihan">
                                                <i class="bi bi-play-fill"></i> Aktifkan
                                            </button>
                                        </form>
                                    @endif

                                    @if ($election->isActive())
                                        <form action="{{ route('admin.elections.status', $election) }}" method="POST"
                                              onsubmit="return confirm('Tutup periode pemilihan ini? Siswa tidak akan bisa memilih lagi.')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="closed">
                                            <button type="submit" class="btn btn-sm btn-dark" title="Tutup Pemilihan">
                                                <i class="bi bi-stop-fill"></i> Tutup
                                            </button>
                                        </form>
                                    @endif

                                    @if (! $election->isActive() && $election->votes_count > 0)
                                        <form action="{{ route('admin.elections.reset-votes', $election) }}" method="POST"
                                              onsubmit="return confirm('Reset seluruh {{ $election->votes_count }} suara masuk pada periode ini? Status memilih DPT yang tersisa juga akan dikembalikan ke Belum Memilih. Tindakan ini tidak dapat dibatalkan.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset Suara (Bersihkan Suara Masuk)">
                                                <i class="bi bi-arrow-counterclockwise"></i> Reset Suara
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.elections.edit', $election) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if (! $election->isActive())
                                        <form action="{{ route('admin.elections.destroy', $election) }}" method="POST"
                                              onsubmit="return confirm('Hapus periode pemilihan ini beserta seluruh DPT, paslon, dan suaranya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Belum ada periode pemilihan sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                @if ($elections->total() > 0)
                    Menampilkan <strong>{{ $elections->firstItem() }}–{{ $elections->lastItem() }}</strong> dari <strong>{{ $elections->total() }}</strong> periode
                @else
                    Tidak ada data ditampilkan
                @endif
            </small>
            <div>{{ $elections->links() }}</div>
        </div>
    </div>
@stop

@section('js')
    @include('admin.partials.bulk-script')
@stop
