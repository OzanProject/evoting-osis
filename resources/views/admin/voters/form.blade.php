@extends('layouts.admin')

@section('title', $voter->exists ? 'Edit Pemilih' : 'Tambah Pemilih')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">{{ $voter->exists ? 'Edit Data Pemilih (DPT)' : 'Tambah Data Pemilih (DPT)' }}</h1>
        <a href="{{ route('admin.voters.index', ['election_id' => $voter->election_id]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card card-primary card-outline">
        <form action="{{ $voter->exists ? route('admin.voters.update', $voter) : route('admin.voters.store') }}" method="POST">
            @csrf
            @if ($voter->exists)
                @method('PUT')
            @endif

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="election_id" class="form-label fw-semibold">Periode Pemilihan <span class="text-danger">*</span></label>
                        <select name="election_id" id="election_id" class="form-select @error('election_id') is-invalid @enderror" required>
                            @foreach ($elections as $election)
                                <option value="{{ $election->id }}" @selected((int) old('election_id', $voter->election_id) === $election->id)>
                                    {{ $election->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('election_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="classroom_id" class="form-label fw-semibold">Kelas <span class="text-danger">*</span></label>
                        <select name="classroom_id" id="classroom_id" class="form-select @error('classroom_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" @selected((int) old('classroom_id', $voter->classroom_id) === $classroom->id)>
                                    {{ $classroom->name }} (Tingkat {{ $classroom->grade_level }})
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="nisn" class="form-label fw-semibold">NISN <span class="text-danger">*</span></label>
                        <input type="text" name="nisn" id="nisn" class="form-control @error('nisn') is-invalid @enderror"
                               value="{{ old('nisn', $voter->nisn) }}" required placeholder="Contoh: 0091234567">
                        @error('nisn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-5">
                        <label for="name" class="form-label fw-semibold">Nama Lengkap Siswa <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $voter->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label for="gender" class="form-label fw-semibold">Jenis Kelamin (L / P)</label>
                        <select name="gender" id="gender" class="form-select @error('gender') is-invalid @enderror">
                            <option value="">-- Pilih L / P --</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->value }}" @selected(old('gender', $voter->gender?->value) === $gender->value)>
                                    {{ $gender->label() }} ({{ $gender->shortLabel() }})
                                </option>
                            @endforeach
                        </select>
                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('admin.voters.index', ['election_id' => $voter->election_id]) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Pemilih
                </button>
            </div>
        </form>
    </div>
@stop
