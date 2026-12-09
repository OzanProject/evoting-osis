@extends('layouts.admin')

@section('title', 'Daftar Pemilih Tetap (DPT)')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="m-0">Daftar Pemilih Tetap (DPT) &amp; Token</h1>
        <div class="d-flex gap-2 flex-wrap">
            @can('create', \App\Models\Voter::class)
                <a href="{{ route('admin.voters.create', ['election_id' => $selectedElectionId]) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus me-1"></i> Tambah DPT
                </a>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importDptModal">
                    <i class="bi bi-file-earmark-excel me-1"></i> Impor Excel / CSV
                </button>
                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#generateTokenModal">
                    <i class="bi bi-key-fill me-1"></i> Generate Token Massal
                </button>
            @endcan

            @if ($selectedElectionId)
                <a href="{{ route('admin.voters.print-cards', ['election_id' => $selectedElectionId, 'classroom_id' => $selectedClassroomId ?: null]) }}"
                   target="_blank" class="btn btn-danger btn-sm">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Kartu Pemilih (PDF)
                </a>
            @endif
        </div>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.voters.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="election_id" class="form-label small fw-semibold mb-1">Periode Pemilihan</label>
                    <select name="election_id" id="election_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($elections as $election)
                            <option value="{{ $election->id }}" @selected($selectedElectionId === $election->id)>
                                {{ $election->title }} ({{ $election->status->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="classroom_id" class="form-label small fw-semibold mb-1">Kelas</label>
                    <select name="classroom_id" id="classroom_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($selectedClassroomId === $classroom->id)>
                                {{ $classroom->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="status" class="form-label small fw-semibold mb-1">Status Memilih</label>
                    <select name="status" id="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="unvoted" @selected($voteStatus === 'unvoted')>Belum Memilih</option>
                        <option value="voted" @selected($voteStatus === 'voted')>Sudah Memilih</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="token_status" class="form-label small fw-semibold mb-1">Status Token</label>
                    <select name="token_status" id="token_status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Token</option>
                        <option value="has_token" @selected($tokenStatus === 'has_token')>Sudah Bertoken</option>
                        <option value="no_token" @selected($tokenStatus === 'no_token')>Belum Ada Token</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="search" class="form-label small fw-semibold mb-1">Cari NISN / Nama</label>
                    <input type="text" name="search" id="search" class="form-control form-control-sm"
                           value="{{ $search }}" placeholder="Ketik NISN atau nama siswa...">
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
                        <i class="bi bi-funnel-fill me-1"></i> Terapkan Filter
                    </button>
                    @if ($search !== '' || $selectedClassroomId > 0 || $voteStatus !== '' || $tokenStatus !== '' || $perPage !== 25)
                        <a href="{{ route('admin.voters.index', ['election_id' => $selectedElectionId]) }}"
                           class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @php
        $isElectionActive = $selectedElection?->isActive() ?? false;
        $isAdmin = auth()->user()?->isAdmin() ?? false;
        $canBulkDelete = $isAdmin && ! $isElectionActive;
    @endphp

    @if ($isElectionActive)
        <div class="alert alert-light border border-warning-subtle small text-dark py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock-fill text-warning"></i>
                <span>
                    Periode pemilihan sedang <strong>Aktif</strong>: penghapusan data siswa (DPT) dikunci otomatis demi menjaga integritas pemilihan.
                    Anda tetap dapat mencentang siswa yang belum memilih untuk <strong>Reset Token Massal</strong>.
                </span>
            </div>
            @if ($isAdmin)
                <a href="{{ route('admin.elections.index') }}" class="btn btn-xs btn-outline-dark">
                    <i class="bi bi-calendar-event me-1"></i> Kelola Status Periode
                </a>
            @endif
        </div>
    @endif

    <div id="bulkActionBar" class="alert alert-light border border-primary-subtle shadow-sm d-none align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary rounded-pill px-3 py-2" id="bulkSelectedCount">0</span>
            <span class="fw-semibold text-dark small">pemilih (DPT) dipilih</span>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="bulkClearSelection">
                <i class="bi bi-x-lg me-1"></i> Batalkan
            </button>

            <form action="{{ route('admin.voters.bulk-reset-tokens') }}"
                  method="POST"
                  class="d-inline"
                  data-confirm-message="Reset / buat ulang token baru untuk {count} pemilih yang dipilih? (Pemilih yang sudah memilih akan dilewati otomatis.)">
                @csrf
                <div class="js-bulk-inputs"></div>
                <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                    <i class="bi bi-arrow-clockwise me-1"></i> Reset Token Terpilih
                </button>
            </form>

            @if ($canBulkDelete)
                <form action="{{ route('admin.voters.bulk-destroy') }}"
                      method="POST"
                      id="bulkDeleteForm"
                      data-entity-label="data pemilih (DPT)"
                      class="d-inline">
                    @csrf
                    @method('DELETE')
                    <div class="js-bulk-inputs" id="bulkDeleteInputs"></div>
                    <button type="submit" class="btn btn-sm btn-danger">
                        <i class="bi bi-trash-fill me-1"></i> Hapus Terpilih
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 44px;" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAllRows" title="Pilih semua baris yang tersedia">
                        </th>
                        <th>NISN</th>
                        <th>Nama Lengkap</th>
                        <th>Kelas</th>
                        <th class="text-center">Token</th>
                        <th class="text-center">Status Memilih</th>
                        <th class="text-end" style="width: 210px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($voters as $voter)
                        @php
                            $canSelectRow = $canBulkDelete || ! $voter->has_voted;
                        @endphp
                        <tr>
                            <td class="text-center">
                                @if (! $canSelectRow)
                                    <span class="text-muted" title="Dikunci: pemilih sudah memilih & periode pemilihan masih Aktif">
                                        <i class="bi bi-lock-fill"></i>
                                    </span>
                                @else
                                    <input type="checkbox"
                                           class="form-check-input js-row-checkbox"
                                           style="cursor: pointer;"
                                           value="{{ $voter->id }}"
                                           title="Pilih pemilih ini">
                                @endif
                            </td>
                            <td class="font-monospace fw-semibold">{{ $voter->nisn }}</td>
                            <td>
                                <span>{{ $voter->name }}</span>
                                @if ($voter->gender)
                                    <span class="badge {{ $voter->gender->badgeClass() }} ms-1" title="{{ $voter->gender->label() }}">
                                        {{ $voter->gender->shortLabel() }}
                                    </span>
                                @endif
                            </td>
                            <td><span class="badge bg-secondary">{{ $voter->classroom->name }}</span></td>
                            <td class="text-center">
                                @if ($voter->has_voted)
                                    <span class="text-muted small fst-italic">Hangus (Dipakai)</span>
                                @elseif ($voter->token)
                                    <code class="fs-6 fw-bold px-2 py-1 bg-light border rounded">{{ $voter->token }}</code>
                                @else
                                    <span class="badge bg-warning text-dark">Belum Dibuat</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($voter->has_voted)
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i> Sudah Memilih
                                    </span>
                                    <div class="small text-muted">{{ $voter->voted_at?->format('d/m H:i') }}</div>
                                @else
                                    <span class="badge bg-light text-dark border">Belum Memilih</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @if (! $voter->has_voted)
                                        <form action="{{ route('admin.voters.reset-token', $voter) }}" method="POST"
                                              onsubmit="return confirm('Reset / buat token baru untuk {{ $voter->name }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset / Regenerate Token">
                                                <i class="bi bi-arrow-clockwise"></i> Token
                                            </button>
                                        </form>
                                    @endif

                                    @can('update', $voter)
                                        <a href="{{ route('admin.voters.edit', $voter) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan

                                    @can('delete', $voter)
                                        <form action="{{ route('admin.voters.destroy', $voter) }}" method="POST"
                                              onsubmit="return confirm('Hapus pemilih {{ $voter->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data pemilih sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                @if ($voters->total() > 0)
                    Menampilkan <strong>{{ $voters->firstItem() }}–{{ $voters->lastItem() }}</strong> dari <strong>{{ $voters->total() }}</strong> pemilih
                @else
                    Tidak ada data ditampilkan
                @endif
            </small>
            <div>{{ $voters->links() }}</div>
        </div>
    </div>

    @can('import', \App\Models\Voter::class)
        <!-- Modal Impor Excel/CSV -->
        <div class="modal fade" id="importDptModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('admin.voters.import') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-file-earmark-excel text-success me-2"></i>Impor DPT dari Excel / CSV</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="import_election_id" class="form-label fw-semibold">Periode Pemilihan</label>
                            <select name="election_id" id="import_election_id" class="form-select" required>
                                @foreach ($elections as $election)
                                    <option value="{{ $election->id }}" @selected($selectedElectionId === $election->id)>
                                        {{ $election->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="file" class="form-label fw-semibold">Berkas Excel / CSV (.xlsx, .xls, .csv)</label>
                            <input type="file" name="file" id="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            <div class="form-text mb-2">
                                Kolom pada baris pertama: <code>nisn</code>, <code>nama_lengkap</code>, <code>jenis_kelamin</code> (opsional: <code>L</code>/<code>P</code>), <code>nama_kelas</code>.
                                Disarankan menggunakan format <strong>Excel (.xlsx)</strong> agar angka <code>0</code> di awal NISN tetap aman.
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('admin.voters.template', ['format' => 'xlsx']) }}" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Unduh Template Excel (.xlsx)
                                </a>
                                <a href="{{ route('admin.voters.template', ['format' => 'csv']) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-filetype-csv me-1"></i> Unduh Template CSV (.csv)
                                </a>
                            </div>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="1" id="generate_tokens" name="generate_tokens" checked>
                            <label class="form-check-label" for="generate_tokens">
                                Langsung generate token 6 karakter untuk siswa yang baru diimpor
                            </label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="auto_create_classrooms" name="auto_create_classrooms">
                            <label class="form-check-label" for="auto_create_classrooms">
                                Otomatis buat kelas baru jika nama kelas di file belum ada di Master Kelas
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-upload me-1"></i> Mulai Impor
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Generate Token Massal -->
        <div class="modal fade" id="generateTokenModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('admin.voters.generate-tokens') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-key-fill text-warning me-2"></i>Generate Token Massal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Token terdiri dari 6 karakter alfanumerik huruf kapital tanpa karakter ambigu (<code>0</code>, <code>O</code>, <code>1</code>, <code>I</code>, <code>L</code>).
                            Siswa yang sudah memilih tidak akan terpengaruh.
                        </p>
                        <div class="mb-3">
                            <label for="token_election_id" class="form-label fw-semibold">Periode Pemilihan</label>
                            <select name="election_id" id="token_election_id" class="form-select" required>
                                @foreach ($elections as $election)
                                    <option value="{{ $election->id }}" @selected($selectedElectionId === $election->id)>
                                        {{ $election->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="overwrite" name="overwrite">
                            <label class="form-check-label" for="overwrite">
                                Timpa / buat ulang token bagi pemilih yang sudah memiliki token (dan belum memilih)
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-lightning-fill me-1"></i> Generate Token
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@stop

@section('js')
    @include('admin.partials.bulk-script')
@stop
