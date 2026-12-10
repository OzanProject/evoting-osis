@extends('layouts.admin')

@section('title', 'Kandidat / Paslon')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="m-0">Kandidat / Pasangan Calon</h1>
        <a href="{{ route('admin.candidates.create', ['election_id' => $selectedElectionId]) }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Paslon
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.candidates.index') }}" class="row g-2 align-items-center">
                <div class="col-auto">
                    <label for="election_id" class="col-form-label fw-semibold">Filter Periode:</label>
                </div>
                <div class="col-md-5">
                    <select name="election_id" id="election_id" class="form-select" onchange="this.form.submit()">
                        @foreach ($elections as $election)
                            <option value="{{ $election->id }}" @selected($selectedElectionId === $election->id)>
                                {{ $election->title }} ({{ $election->status->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($candidates as $candidate)
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <div class="position-relative bg-light text-center" style="height: 220px; overflow: hidden;">
                        <span class="badge bg-primary position-absolute top-0 start-0 m-2 fs-5 px-3 py-2">
                            No. {{ $candidate->number }}
                        </span>
                        @if ($candidate->photo_path)
                            <img src="{{ Storage::url($candidate->photo_path) }}" alt="Paslon {{ $candidate->number }}"
                                 class="w-100 h-100" style="object-fit: cover;">
                        @else
                            <div class="d-flex flex-column justify-content-center align-items-center h-100 text-muted">
                                <i class="bi bi-person-badge display-3"></i>
                                <span class="small">Belum ada foto</span>
                            </div>
                        @endif
                    </div>
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-1">{{ $candidate->chairman_name }}</h5>
                        @if ($candidate->hasVice())
                            <p class="text-muted small mb-2">Wakil: {{ $candidate->vice_name }}</p>
                        @else
                            <p class="mb-2"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Calon Ketua (Tunggal)</span></p>
                        @endif
                        <p class="small mb-0"><strong>Visi:</strong> {{ Str::limit($candidate->vision, 110) }}</p>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between">
                        <a href="{{ route('admin.candidates.edit', $candidate) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil me-1"></i> Edit
                        </a>
                        <form action="{{ route('admin.candidates.destroy', $candidate) }}" method="POST"
                              onsubmit="return confirm('Hapus Paslon Nomor {{ $candidate->number }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash me-1"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5 text-muted">
                        Belum ada pasangan calon pada periode yang dipilih.
                    </div>
                </div>
            </div>
        @endforelse
    </div>
@stop
