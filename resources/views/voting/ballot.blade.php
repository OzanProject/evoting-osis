@extends('layouts.voting')

@section('title', 'Surat Suara Digital')

@section('topbar_right')
    <div class="d-flex align-items-center gap-2 gap-md-3">
        <div class="d-flex align-items-center gap-2 bg-light border rounded-pill px-3 py-1">
            <i class="bi bi-person-circle text-primary fs-5"></i>
            <div class="lh-sm">
                <div class="fw-bold small">{{ $voter->name }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    Kelas {{ $voter->classroom->name }} &bull; {{ $voter->nisn }}
                </div>
            </div>
        </div>
        <form action="{{ route('voting.logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3" title="Keluar tanpa memilih">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar
            </button>
        </form>
    </div>
@endsection

@section('content')
    <div class="container">
        <!-- Stepper Progres -->
        <div class="d-flex justify-content-center mb-4">
            <div class="d-inline-flex align-items-center gap-2 gap-sm-3 bg-white border rounded-pill px-4 py-2 shadow-sm small fw-semibold">
                <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>1. Login</span>
                <i class="bi bi-chevron-right text-muted"></i>
                <span class="text-primary fw-bold"><i class="bi bi-record-circle-fill me-1"></i>2. Pilih Paslon</span>
                <i class="bi bi-chevron-right text-muted"></i>
                <span class="text-muted">3. Selesai</span>
            </div>
        </div>

        @php
            $hasAnyVice = $candidates->contains(fn ($c) => $c->hasVice());
        @endphp

        <div class="text-center mb-4 mb-md-5">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill mb-2 fw-semibold">
                <i class="bi bi-stars me-1"></i> {{ $election->title }}
            </span>
            <h1 class="h2 fw-bold mb-2" style="font-weight: 800; letter-spacing: -0.02em;">
                Halo, {{ Str::before($voter->name, ' ') }}! Pilih {{ $hasAnyVice ? 'Paslon' : 'Kandidat' }} Terbaik Pilihanmu
            </h1>
            <p class="text-secondary mb-0 mx-auto" style="max-width: 580px;">
                Klik <strong>Visi &amp; Misi</strong> untuk mengenal program kerja setiap kandidat, lalu tekan tombol <strong>Pilih</strong> pada kandidat pilihanmu.
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger rounded-4 border-0 shadow-sm text-center mb-4">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @php
            $avatarGradients = [
                'linear-gradient(135deg, #dbeafe 0%, #c7d2fe 100%)',
                'linear-gradient(135deg, #dcfce7 0%, #bae6fd 100%)',
                'linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%)',
                'linear-gradient(135deg, #fae8ff 0%, #ddd6fe 100%)',
            ];
        @endphp

        <div class="row g-4 justify-content-center">
            @foreach ($candidates as $candidate)
                @php
                    $bgGrad = $avatarGradients[$loop->index % count($avatarGradients)];
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card candidate-card h-100 overflow-hidden shadow-sm">
                        <div class="position-relative" style="height: 275px; background: {{ $bgGrad }};">
                            <div class="position-absolute top-0 start-0 m-3" style="z-index: 2;">
                                <span class="paslon-number-badge">
                                    {{ $candidate->roleBadgeLabel() }} {{ str_pad((string) $candidate->number, 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </div>

                            @if ($candidate->photo_path)
                                <img src="{{ Storage::url($candidate->photo_path) }}"
                                     alt="Foto {{ $candidate->numberedLabel() }}"
                                     class="w-100 h-100"
                                     style="object-fit: cover;">
                            @else
                                <div class="w-100 h-100 d-flex flex-column justify-content-center align-items-center text-primary">
                                    <div class="bg-white bg-opacity-75 rounded-circle d-flex align-items-center justify-content-center shadow-sm mb-2"
                                         style="width: 108px; height: 108px;">
                                        <i class="bi {{ $candidate->hasVice() ? 'bi-people-fill' : 'bi-person-fill' }}" style="font-size: 3.4rem;"></i>
                                    </div>
                                    <span class="badge bg-white text-dark rounded-pill px-3 py-1 shadow-sm fw-semibold">
                                        Kandidat Nomor {{ $candidate->number }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        <div class="card-body d-flex flex-column p-4">
                            <div class="text-center mb-3">
                                <span class="text-uppercase text-primary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.08em;">
                                    Calon Ketua OSIS
                                </span>
                                <h2 class="h5 fw-bold {{ $candidate->hasVice() ? 'mb-2' : 'mb-0' }}" style="font-weight: 800;">{{ $candidate->chairman_name }}</h2>

                                @if ($candidate->hasVice())
                                    <span class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.08em;">
                                        Calon Wakil Ketua OSIS
                                    </span>
                                    <div class="fw-semibold text-secondary">{{ $candidate->vice_name }}</div>
                                @endif
                            </div>

                            <div class="bg-light rounded-3 p-3 mb-4 small text-secondary text-center" style="border: 1px solid #eef2f7;">
                                <i class="bi bi-quote text-primary"></i>
                                {{ Str::limit($candidate->vision, 92) }}
                            </div>

                            <div class="mt-auto d-grid gap-2">
                                <button type="button"
                                        class="btn btn-outline-primary rounded-3 fw-semibold py-2"
                                        data-bs-toggle="modal"
                                        data-bs-target="#visiMisiModal{{ $candidate->id }}">
                                    <i class="bi bi-journal-richtext me-1"></i> Lihat Visi &amp; Misi Lengkap
                                </button>

                                <button type="button"
                                        class="btn btn-ev-gradient btn-lg rounded-3 fw-bold py-2 js-choose-btn"
                                        data-candidate-id="{{ $candidate->id }}"
                                        data-candidate-label="{{ $candidate->numberedLabel() }}"
                                        data-candidate-names="{{ $candidate->displayName() }}">
                                    <i class="bi bi-check2-circle me-1"></i> PILIH {{ $candidate->roleBadgeLabel() }} {{ $candidate->number }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Visi & Misi Paslon -->
                <div class="modal fade" id="visiMisiModal{{ $candidate->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                            <div class="modal-header text-white border-0 py-3 px-4"
                                 style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);">
                                <div>
                                    <span class="badge bg-white text-primary rounded-pill mb-1">{{ strtoupper($candidate->numberedLabel()) }}</span>
                                    <h5 class="modal-title fw-bold mb-0">
                                        {{ $candidate->displayName() }}
                                    </h5>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="p-3 rounded-3 mb-4" style="background: #eff6ff; border-left: 4px solid #2563eb;">
                                    <h6 class="text-primary fw-bold text-uppercase small mb-1">
                                        <i class="bi bi-lightbulb-fill me-1"></i> Visi
                                    </h6>
                                    <p class="mb-0 fs-6 fw-medium text-dark">{{ $candidate->vision }}</p>
                                </div>

                                <div>
                                    <h6 class="text-primary fw-bold text-uppercase small mb-2">
                                        <i class="bi bi-list-check me-1"></i> Misi &amp; Program Kerja
                                    </h6>
                                    <ol class="ps-3 mb-0">
                                        @foreach ($candidate->missionPoints() as $point)
                                            <li class="mb-2 text-secondary">{{ $point }}</li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                            <div class="modal-footer border-0 bg-light px-4 py-3 justify-content-between">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                                <button type="button"
                                        class="btn btn-ev-gradient rounded-pill px-4 fw-bold js-choose-btn"
                                        data-bs-dismiss="modal"
                                        data-candidate-id="{{ $candidate->id }}"
                                        data-candidate-label="{{ $candidate->numberedLabel() }}"
                                        data-candidate-names="{{ $candidate->displayName() }}">
                                    <i class="bi bi-check2-circle me-1"></i> Pilih {{ $candidate->numberedLabel() }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Modal Konfirmasi Pilihan Akhir -->
    <div class="modal fade" id="confirmVoteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('voting.cast') }}" method="POST" class="modal-content rounded-4 border-0 shadow-lg overflow-hidden" id="castVoteForm">
                @csrf
                <input type="hidden" name="candidate_id" id="selectedCandidateId" value="">

                <div class="modal-body text-center p-4 p-sm-5">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning mb-3"
                         style="width: 72px; height: 72px;">
                        <i class="bi bi-question-circle-fill" style="font-size: 2.5rem;"></i>
                    </div>

                    <h5 class="fw-bold fs-4 mb-2" id="confirmVoteText" style="font-weight: 800;">
                        Apakah Anda yakin memilih Paslon Nomor -?
                    </h5>
                    <p class="text-primary fw-bold fs-6 mb-3" id="confirmVoteNames"></p>

                    <div class="rounded-3 p-3 small text-muted mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <i class="bi bi-shield-lock-fill text-success me-1"></i>
                        Pilihanmu disimpan <strong>100% rahasia</strong> dan <strong>tidak dapat diubah</strong> setelah dikonfirmasi.
                    </div>

                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-semibold" data-bs-dismiss="modal">
                            Cek Lagi
                        </button>
                        <button type="submit" class="btn btn-success btn-lg rounded-pill fw-bold px-4 py-2 shadow-sm" id="confirmSubmitBtn">
                            <i class="bi bi-check-lg me-1"></i> Ya, Saya Yakin!
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('confirmVoteModal');
            const confirmModal = new bootstrap.Modal(modalEl);
            const candidateInput = document.getElementById('selectedCandidateId');
            const confirmText = document.getElementById('confirmVoteText');
            const confirmNames = document.getElementById('confirmVoteNames');
            const submitBtn = document.getElementById('confirmSubmitBtn');
            const castForm = document.getElementById('castVoteForm');

            document.querySelectorAll('.js-choose-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const id = this.getAttribute('data-candidate-id');
                    const label = this.getAttribute('data-candidate-label') || 'Kandidat';
                    const names = this.getAttribute('data-candidate-names');

                    candidateInput.value = id;
                    confirmText.textContent = 'Apakah Anda yakin memilih ' + label + '?';
                    confirmNames.textContent = names;
                    setTimeout(function () {
                        confirmModal.show();
                    }, 120);
                });
            });

            castForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan Suara...';
            });
        });
    </script>
@endpush
