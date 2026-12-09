@extends('layouts.admin')

@section('title', 'Akun Pengelola')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="m-0">Akun Admin &amp; Panitia Pemilihan</h1>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus me-1"></i> Tambah Akun
        </a>
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="role" class="form-label small fw-semibold mb-1">Filter Peran</label>
                    <select name="role" id="role" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Peran</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="search" class="form-label small fw-semibold mb-1">Cari Nama / Email</label>
                    <input type="text" name="search" id="search" class="form-control form-control-sm"
                           value="{{ $search }}" placeholder="Ketik nama atau email...">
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
                    @if ($search !== '' || $roleFilter !== '' || $perPage !== 25)
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @include('admin.partials.bulk-action-bar', [
        'action' => route('admin.users.bulk-destroy'),
        'entityLabel' => 'akun pengelola',
    ])

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 44px;" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAllRows" title="Pilih semua akun selain akun Anda">
                        </th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran (Role)</th>
                        <th class="text-end" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $managedUser)
                        @php $isSelf = $managedUser->id === auth()->id(); @endphp
                        <tr>
                            <td class="text-center">
                                @if ($isSelf)
                                    <span class="text-muted" title="Dikunci: akun Anda sendiri tidak dapat dihapus">
                                        <i class="bi bi-lock-fill"></i>
                                    </span>
                                @else
                                    <input type="checkbox"
                                           class="form-check-input js-row-checkbox"
                                           style="cursor: pointer;"
                                           value="{{ $managedUser->id }}"
                                           title="Pilih akun ini">
                                @endif
                            </td>
                            <td class="fw-semibold">
                                {{ $managedUser->name }}
                                @if ($isSelf)
                                    <span class="badge bg-light text-dark border ms-1">Anda</span>
                                @endif
                            </td>
                            <td>{{ $managedUser->email }}</td>
                            <td>
                                <span class="badge {{ $managedUser->role->badgeClass() }}">
                                    {{ $managedUser->role->label() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.users.edit', $managedUser) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if (! $isSelf)
                                    <form action="{{ route('admin.users.destroy', $managedUser) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus akun {{ $managedUser->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada akun pengelola sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                @if ($users->total() > 0)
                    Menampilkan <strong>{{ $users->firstItem() }}–{{ $users->lastItem() }}</strong> dari <strong>{{ $users->total() }}</strong> akun
                @else
                    Tidak ada data ditampilkan
                @endif
            </small>
            <div>{{ $users->links() }}</div>
        </div>
    </div>
@stop

@section('js')
    @include('admin.partials.bulk-script')
@stop
