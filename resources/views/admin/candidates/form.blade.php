@extends('layouts.admin')

@section('title', $candidate->exists ? 'Edit Paslon' : 'Tambah Paslon')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">{{ $candidate->exists ? 'Edit Pasangan Calon' : 'Tambah Pasangan Calon' }}</h1>
        <a href="{{ route('admin.candidates.index', ['election_id' => $candidate->election_id]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card card-primary card-outline">
        <form action="{{ $candidate->exists ? route('admin.candidates.update', $candidate) : route('admin.candidates.store') }}"
              method="POST" enctype="multipart/form-data">
            @csrf
            @if ($candidate->exists)
                @method('PUT')
            @endif

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="election_id" class="form-label fw-semibold">Periode Pemilihan <span class="text-danger">*</span></label>
                        <select name="election_id" id="election_id" class="form-select @error('election_id') is-invalid @enderror" required>
                            @foreach ($elections as $election)
                                <option value="{{ $election->id }}" @selected((int) old('election_id', $candidate->election_id) === $election->id)>
                                    {{ $election->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('election_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label for="number" class="form-label fw-semibold">Nomor Urut <span class="text-danger">*</span></label>
                        <input type="number" name="number" id="number" min="1" max="99"
                               class="form-control @error('number') is-invalid @enderror"
                               value="{{ old('number', $candidate->number ?? 1) }}" required>
                        @error('number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="chairman_name" class="form-label fw-semibold">Nama Calon Ketua / Kandidat Utama <span class="text-danger">*</span></label>
                        <input type="text" name="chairman_name" id="chairman_name"
                               class="form-control @error('chairman_name') is-invalid @enderror"
                               value="{{ old('chairman_name', $candidate->chairman_name) }}" required
                               placeholder="Nama lengkap calon ketua OSIS">
                        @error('chairman_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="vice_name" class="form-label fw-semibold">
                            Nama Calon Wakil Ketua <span class="badge bg-light text-secondary border ms-1">Opsional</span>
                        </label>
                        <input type="text" name="vice_name" id="vice_name"
                               class="form-control @error('vice_name') is-invalid @enderror"
                               value="{{ old('vice_name', $candidate->vice_name) }}"
                               placeholder="Kosongkan jika pemilihan Ketua saja (tanpa wakil)">
                        <div class="form-text">Isi untuk format <strong>Pasangan Calon (Ketua &amp; Wakil)</strong>, atau kosongkan untuk <strong>Calon Tunggal (Ketua Saja)</strong>.</div>
                        @error('vice_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="photo" class="form-label fw-semibold">Foto Resmi Kandidat (JPG/JPEG/PNG/WEBP, Maks 2MB)</label>
                        <input type="file" name="photo" id="photo"
                               class="form-control @error('photo') is-invalid @enderror"
                               accept=".jpg,.jpeg,.png,.webp">
                        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 d-flex align-items-center">
                        @if ($candidate->photo_path)
                            <img src="{{ Storage::url($candidate->photo_path) }}" alt="Foto Paslon" class="img-thumbnail mt-3 mt-md-0" style="max-height: 90px;">
                        @endif
                    </div>

                    <div class="col-12">
                        <label for="vision" class="form-label fw-semibold">Visi <span class="text-danger">*</span></label>
                        <textarea name="vision" id="vision" rows="3" class="form-control @error('vision') is-invalid @enderror" required>{{ old('vision', $candidate->vision) }}</textarea>
                        @error('vision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="mission" class="form-label fw-semibold">Misi (Pisahkan setiap poin dengan baris baru) <span class="text-danger">*</span></label>
                        <textarea name="mission" id="mission" rows="5" class="form-control @error('mission') is-invalid @enderror" required
                                  placeholder="1. Poin misi pertama&#10;2. Poin misi kedua">{{ old('mission', $candidate->mission) }}</textarea>
                        @error('mission')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('admin.candidates.index', ['election_id' => $candidate->election_id]) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Paslon
                </button>
            </div>
        </form>
    </div>
@stop
