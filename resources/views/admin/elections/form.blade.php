@extends('layouts.admin')

@section('title', $election->exists ? 'Edit Periode Pemilihan' : 'Buat Periode Pemilihan')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">{{ $election->exists ? 'Edit Periode Pemilihan' : 'Buat Periode Pemilihan Baru' }}</h1>
        <a href="{{ route('admin.elections.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card card-primary card-outline">
        <form action="{{ $election->exists ? route('admin.elections.update', $election) : route('admin.elections.store') }}" method="POST">
            @csrf
            @if ($election->exists)
                @method('PUT')
            @endif

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="title" class="form-label fw-semibold">Judul Periode Pemilihan <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title', $election->title) }}" required
                               placeholder="Contoh: Pemilihan Ketua & Wakil Ketua OSIS 2026/2027">
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="start_at" class="form-label fw-semibold">Waktu Mulai (Buka) <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="start_at" id="start_at" class="form-control @error('start_at') is-invalid @enderror"
                               value="{{ old('start_at', $election->start_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\T07:00')) }}" required>
                        @error('start_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="end_at" class="form-label fw-semibold">Waktu Selesai (Tutup) <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="end_at" id="end_at" class="form-control @error('end_at') is-invalid @enderror"
                               value="{{ old('end_at', $election->end_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\T15:00')) }}" required>
                        @error('end_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="committee_chair_name" class="form-label fw-semibold">Nama Ketua Panitia Pemilihan (Opsional)</label>
                        <input type="text" name="committee_chair_name" id="committee_chair_name"
                               class="form-control @error('committee_chair_name') is-invalid @enderror"
                               value="{{ old('committee_chair_name', $election->committee_chair_name) }}"
                               placeholder="Kosongkan untuk mengikuti default Profil Sekolah">
                        @error('committee_chair_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('admin.elections.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Periode
                </button>
            </div>
        </form>
    </div>
@stop
