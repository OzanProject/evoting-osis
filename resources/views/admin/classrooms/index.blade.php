@extends('layouts.admin')

@section('title', 'Data Kelas')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="m-0">Master Data Kelas &amp; Rekapitulasi Siswa</h1>
        <a href="{{ route('admin.classrooms.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Kelas
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <!-- 4 Kartu Ringkasan Total Keseluruhan -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-secondary shadow-sm"><i class="bi bi-diagram-3-fill"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Kelas</span>
                    <span class="info-box-number fs-5">{{ number_format($summary['total_classrooms']) }} rombel</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-gender-male"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Laki-laki (L)</span>
                    <span class="info-box-number fs-5">{{ number_format($summary['total_male']) }} siswa</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-danger shadow-sm"><i class="bi bi-gender-female"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Perempuan (P)</span>
                    <span class="info-box-number fs-5">{{ number_format($summary['total_female']) }} siswa</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-people-fill"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Keseluruhan</span>
                    <span class="info-box-number fs-5">{{ number_format($summary['total_students']) }} siswa</span>
                    @if ($summary['total_unspecified'] > 0)
                        <span class="small text-muted" style="font-size: 0.72rem;">({{ $summary['total_unspecified'] }} belum isi L/P)</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Bar Filter & Pengurutan A-Z -->
    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.classrooms.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="election_id" class="form-label small fw-semibold mb-1">Hitung Siswa per Periode</label>
                    <select name="election_id" id="election_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" @selected($electionParamValue === 'all')>Semua Periode</option>
                        @foreach ($elections as $election)
                            <option value="{{ $election->id }}" @selected($electionParamValue === (string) $election->id)>
                                {{ $election->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="grade_level" class="form-label small fw-semibold mb-1">Tingkat</label>
                    <select name="grade_level" id="grade_level" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Tingkat</option>
                        @foreach ($availableGrades as $grade)
                            <option value="{{ $grade }}" @selected($selectedGrade === (int) $grade)>
                                Kelas {{ $grade }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="sort" class="form-label small fw-semibold mb-1">Urutkan</label>
                    <select name="sort" id="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($sortOptions as $sortKey => $sortLabel)
                            <option value="{{ $sortKey }}" @selected($sort === $sortKey)>{{ $sortLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="search" class="form-label small fw-semibold mb-1">Cari Nama Kelas</label>
                    <input type="text" name="search" id="search" class="form-control form-control-sm"
                           value="{{ $search }}" placeholder="Contoh: 7A, 8B...">
                </div>

                <div class="col-md-1">
                    <label for="per_page" class="form-label small fw-semibold mb-1">Tampil</label>
                    <select name="per_page" id="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="bi bi-funnel-fill me-1"></i> Filter
                    </button>
                    @if ($search !== '' || $selectedGrade > 0 || $sort !== 'name_asc' || $perPage !== 25 || $electionParamValue === 'all')
                        <a href="{{ route('admin.classrooms.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @include('admin.partials.bulk-action-bar', [
        'action' => route('admin.classrooms.bulk-destroy'),
        'entityLabel' => 'data kelas',
    ])

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 44px;" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAllRows" title="Pilih semua yang dapat dihapus">
                        </th>
                        <th style="width: 55px;">No</th>
                        <th>
                            <a href="{{ route('admin.classrooms.index', array_merge(request()->query(), ['sort' => $sort === 'name_asc' ? 'name_desc' : 'name_asc'])) }}"
                               class="text-decoration-none text-dark d-inline-flex align-items-center gap-1">
                                Nama Kelas / Rombel
                                @if ($sort === 'name_asc')
                                    <i class="bi bi-sort-alpha-down text-primary"></i>
                                @elseif ($sort === 'name_desc')
                                    <i class="bi bi-sort-alpha-up-alt text-primary"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted small"></i>
                                @endif
                            </a>
                        </th>
                        <th class="text-center">Tingkat</th>
                        <th class="text-center" style="width: 110px;">L (Laki-laki)</th>
                        <th class="text-center" style="width: 120px;">P (Perempuan)</th>
                        <th class="text-center" style="width: 130px;">Total / Kelas</th>
                        <th class="text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classrooms as $classroom)
                        @php
                            $hasVoters = $classroom->voters_count > 0;
                            $unspecified = max(0, $classroom->scoped_voters_count - $classroom->male_voters_count - $classroom->female_voters_count);
                        @endphp
                        <tr>
                            <td class="text-center">
                                @if ($hasVoters)
                                    <span class="text-muted" title="Dikunci: kelas ini masih memiliki {{ $classroom->voters_count }} data DPT">
                                        <i class="bi bi-lock-fill"></i>
                                    </span>
                                @else
                                    <input type="checkbox"
                                           class="form-check-input js-row-checkbox"
                                           style="cursor: pointer;"
                                           value="{{ $classroom->id }}"
                                           title="Pilih kelas ini">
                                @endif
                            </td>
                            <td>{{ $classrooms->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">
                                <a href="{{ route('admin.voters.index', ['election_id' => $selectedElectionId, 'classroom_id' => $classroom->id]) }}"
                                   class="text-decoration-none text-dark" title="Lihat DPT kelas {{ $classroom->name }}">
                                    {{ $classroom->name }}
                                </a>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Kelas {{ $classroom->grade_level }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 fs-6">
                                    {{ number_format($classroom->male_voters_count) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 fs-6">
                                    {{ number_format($classroom->female_voters_count) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold fs-6 text-dark">{{ number_format($classroom->scoped_voters_count) }}</span>
                                <span class="text-muted small">siswa</span>
                                @if ($unspecified > 0)
                                    <div class="text-muted" style="font-size: 0.7rem;" title="Jumlah siswa tanpa keterangan jenis kelamin">
                                        (+{{ $unspecified }} belum isi L/P)
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.classrooms.edit', $classroom) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.classrooms.destroy', $classroom) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus kelas {{ $classroom->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($hasVoters) title="{{ $hasVoters ? 'Masih memiliki DPT' : 'Hapus' }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Belum ada data kelas sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($classrooms->isNotEmpty())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-end">TOTAL KESELURUHAN (SESUAI FILTER):</td>
                            <td class="text-center text-primary">L = {{ number_format($summary['total_male']) }}</td>
                            <td class="text-center text-danger">P = {{ number_format($summary['total_female']) }}</td>
                            <td class="text-center text-success">{{ number_format($summary['total_students']) }} siswa</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                @if ($classrooms->total() > 0)
                    Menampilkan <strong>{{ $classrooms->firstItem() }}–{{ $classrooms->lastItem() }}</strong> dari <strong>{{ $classrooms->total() }}</strong> kelas
                @else
                    Tidak ada data ditampilkan
                @endif
            </small>
            <div>{{ $classrooms->links() }}</div>
        </div>
    </div>
@stop

@section('js')
    @include('admin.partials.bulk-script')
@stop
