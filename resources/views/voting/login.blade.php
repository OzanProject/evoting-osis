@extends('layouts.voting')

@section('title', 'Masuk Bilik Suara')

@section('content')
    <div class="container">
        <div class="row align-items-center justify-content-center g-4 g-lg-5">
            <!-- Kolom Kiri: Hero Visual & Panduan 3 Langkah -->
            <div class="col-lg-6 order-2 order-lg-1">
                <div class="pe-lg-3">
                    @if ($activeElection !== null)
                        <div class="d-inline-flex align-items-center gap-2 bg-white border border-success-subtle rounded-pill px-3 py-2 shadow-sm mb-3">
                            <span class="live-dot live-dot-active"></span>
                            <span class="small fw-bold text-success">Bilik Suara Dibuka &bull; Sedang Berlangsung</span>
                        </div>
                    @else
                        <div class="d-inline-flex align-items-center gap-2 bg-white border border-warning-subtle rounded-pill px-3 py-2 shadow-sm mb-3">
                            <i class="bi bi-clock-fill text-warning"></i>
                            <span class="small fw-bold text-warning-emphasis">Menunggu Pembukaan Sesi Pemilihan</span>
                        </div>
                    @endif

                    <h1 class="display-6 fw-bold mb-3 lh-sm" style="font-weight: 800; letter-spacing: -0.02em;">
                        Suaramu Menentukan <span class="hero-gradient-text">Pemimpin OSIS</span> Berikutnya!
                    </h1>

                    <p class="text-secondary fs-6 mb-4">
                        @if ($activeElection !== null)
                            Gunakan hak pilihmu pada <strong>{{ $activeElection->title }}</strong> dengan cepat, mudah, dan aman. Cuma butuh kurang dari 1 menit!
                        @else
                            Platform pemilihan Ketua &amp; Wakil Ketua OSIS digital {{ $school?->name ?? 'sekolah' }} yang cepat, transparan, dan rahasia.
                        @endif
                    </p>

                    @if ($activeElection !== null)
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge bg-white text-dark border rounded-pill px-3 py-2 fw-semibold shadow-sm">
                                <i class="bi bi-calendar-event text-primary me-1"></i>
                                {{ $activeElection->start_at->format('d M Y, H:i') }} – {{ $activeElection->end_at->format('H:i') }} WIB
                            </span>
                            <span class="badge bg-white text-dark border rounded-pill px-3 py-2 fw-semibold shadow-sm">
                                <i class="bi bi-people-fill text-indigo me-1" style="color: #4f46e5;"></i>
                                {{ $activeElection->candidates_count ?? 0 }} Pasangan Calon
                            </span>
                        </div>
                    @endif

                    <!-- 3 Langkah Mudah -->
                    <div class="row g-2 mb-4">
                        <div class="col-sm-4">
                            <div class="step-mini-card h-100">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="step-icon bg-primary-subtle text-primary">
                                        <i class="bi bi-key-fill"></i>
                                    </span>
                                    <span class="fw-bold small">1. Login</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.8rem;">
                                    Masukkan NISN &amp; 6 digit token dari kartu pemilihmu.
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="step-mini-card h-100">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="step-icon bg-info-subtle text-info-emphasis">
                                        <i class="bi bi-hand-index-thumb-fill"></i>
                                    </span>
                                    <span class="fw-bold small">2. Pilih</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.8rem;">
                                    Cek visi-misi lalu klik paslon terbaik pilihanmu.
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="step-mini-card h-100">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="step-icon bg-success-subtle text-success">
                                        <i class="bi bi-shield-check"></i>
                                    </span>
                                    <span class="fw-bold small">3. Selesai</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.8rem;">
                                    Suara tersimpan anonim &amp; sesi otomatis keluar.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Asas LUBER Badges -->
                    <div class="d-flex align-items-center flex-wrap gap-2 small text-muted">
                        <span class="fw-semibold text-dark me-1"><i class="bi bi-patch-check-fill text-primary me-1"></i> Dijamin Asas:</span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">Langsung</span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">Umum</span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">Bebas</span>
                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Rahasia</span>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Kartu Login Bilik Suara -->
            <div class="col-md-9 col-lg-5 order-1 order-lg-2">
                <div class="glass-card overflow-hidden">
                    <div style="height: 6px; background: linear-gradient(90deg, #2563eb 0%, #4f46e5 50%, #06b6d4 100%);"></div>

                    <div class="p-4 p-sm-5">
                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-4 mb-3 shadow-sm"
                                 style="width: 60px; height: 60px; background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #fff;">
                                <i class="bi bi-box2-heart-fill fs-3"></i>
                            </div>
                            <h2 class="h4 fw-bold mb-1" style="font-weight: 800;">Masuk Bilik Suara</h2>
                            <p class="text-muted small mb-0">
                                Siapkan kartu pemilihmu, lalu masukkan NISN &amp; Token di bawah ini.
                            </p>
                        </div>

                        @if ($activeElection === null)
                            <div class="rounded-4 p-4 text-center" style="background: #fffbeb; border: 1px dashed #f59e0b;">
                                <i class="bi bi-hourglass-split fs-1 text-warning mb-2 d-block"></i>
                                <div class="fw-bold text-dark mb-1">Bilik Suara Belum Dibuka</div>
                                <p class="small text-muted mb-0">
                                    Saat ini belum ada sesi pemilihan yang aktif. Tunggu pengumuman dari Panitia Pemilihan OSIS, lalu muat ulang halaman ini.
                                </p>
                            </div>
                        @else
                            @if ($errors->any())
                                <div class="alert alert-danger rounded-3 border-0 shadow-sm d-flex align-items-start gap-2 py-3" role="alert">
                                    <i class="bi bi-exclamation-circle-fill fs-5 mt-1"></i>
                                    <div class="small fw-medium">
                                        @foreach ($errors->all() as $error)
                                            <div>{{ $error }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <form action="{{ route('voting.authenticate') }}" method="POST" autocomplete="off" id="voterLoginForm">
                                @csrf

                                <div class="mb-3">
                                    <label for="nisn" class="form-label fw-bold small text-uppercase text-secondary" style="letter-spacing: 0.04em;">
                                        NISN Siswa
                                    </label>
                                    <div class="input-group input-group-lg ev-input-group">
                                        <span class="input-group-text text-primary ps-3"><i class="bi bi-person-vcard-fill"></i></span>
                                        <input type="text"
                                               name="nisn"
                                               id="nisn"
                                               inputmode="numeric"
                                               class="form-control fw-semibold @error('nisn') is-invalid @enderror"
                                               value="{{ old('nisn') }}"
                                               placeholder="Contoh: 0091000001"
                                               autofocus
                                               required>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="token" class="form-label fw-bold small text-uppercase text-secondary mb-0" style="letter-spacing: 0.04em;">
                                            Token Rahasia (6 Karakter)
                                        </label>
                                        <span class="badge bg-light text-secondary border rounded-pill" id="tokenCounter">0 / 6</span>
                                    </div>
                                    <div class="input-group input-group-lg ev-input-group">
                                        <span class="input-group-text text-primary ps-3"><i class="bi bi-key-fill"></i></span>
                                        <input type="text"
                                               name="token"
                                               id="token"
                                               maxlength="6"
                                               class="form-control token-input text-center pe-4 @error('token') is-invalid @enderror"
                                               placeholder="••••••"
                                               required>
                                    </div>
                                    <div class="form-text text-center mt-2">
                                        <i class="bi bi-info-circle me-1"></i>Token otomatis berubah menjadi huruf kapital &amp; hangus setelah memilih.
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-ev-gradient btn-lg fw-bold py-3 rounded-4" id="loginSubmitBtn">
                                        Masuk ke Bilik Suara <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const tokenInput = document.getElementById('token');
        const tokenCounter = document.getElementById('tokenCounter');
        const loginForm = document.getElementById('voterLoginForm');
        const loginBtn = document.getElementById('loginSubmitBtn');

        if (tokenInput) {
            const syncTokenState = function () {
                tokenInput.value = tokenInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
                const len = tokenInput.value.length;
                if (tokenCounter) {
                    tokenCounter.textContent = len + ' / 6';
                    tokenCounter.classList.toggle('bg-success-subtle', len === 6);
                    tokenCounter.classList.toggle('text-success', len === 6);
                    tokenCounter.classList.toggle('bg-light', len !== 6);
                    tokenCounter.classList.toggle('text-secondary', len !== 6);
                }
            };
            tokenInput.addEventListener('input', syncTokenState);
            syncTokenState();
        }

        if (loginForm && loginBtn) {
            loginForm.addEventListener('submit', function () {
                loginBtn.disabled = true;
                loginBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memverifikasi...';
            });
        }
    </script>
@endpush
