@extends('layouts.admin')

@section('title', $classroom->exists ? 'Edit Kelas' : 'Tambah Kelas')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">{{ $classroom->exists ? 'Edit Data Kelas' : 'Tambah Data Kelas' }}</h1>
        <a href="{{ route('admin.classrooms.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card card-primary card-outline">
        <form action="{{ $classroom->exists ? route('admin.classrooms.update', $classroom) : route('admin.classrooms.store') }}" method="POST">
            @csrf
            @if ($classroom->exists)
                @method('PUT')
            @endif

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Nama Kelas / Rombel <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $classroom->name) }}" required placeholder="Contoh: 7A, VII-B, X TKJ 1, 4B">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="grade_level" class="form-label fw-semibold">Tingkat Kelas (1–12) <span class="text-danger">*</span></label>
                        <input type="number" name="grade_level" id="grade_level" min="1" max="12"
                               class="form-control @error('grade_level') is-invalid @enderror"
                               value="{{ old('grade_level', $classroom->grade_level ?? 7) }}" required>
                        <div class="form-text">SD: 1–6, SMP: 7–9, SMA/SMK: 10–12.</div>
                        @error('grade_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('admin.classrooms.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Kelas
                </button>
            </div>
        </form>
    </div>
@stop
