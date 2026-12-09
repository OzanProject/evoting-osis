@extends('layouts.voting')

@section('title', 'Suara Berhasil Disimpan')

@push('styles')
    <style>
        @keyframes pop-in {
            0% { transform: scale(0.5); opacity: 0; }
            70% { transform: scale(1.08); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }
        .success-pop {
            animation: pop-in 0.55s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .countdown-bar {
            height: 6px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .countdown-bar-fill {
            height: 100%;
            width: 100%;
            background: linear-gradient(90deg, #16a34a 0%, #2563eb 100%);
            transition: width 1s linear;
        }
    </style>
@endpush

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="glass-card text-center p-4 p-sm-5">
                    <div class="mb-3 success-pop">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm"
                             style="width: 96px; height: 96px; background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%); color: #16a34a;">
                            <i class="bi bi-check-circle-fill" style="font-size: 3.5rem;"></i>
                        </div>
                    </div>

                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-semibold mb-2">
                        <i class="bi bi-shield-check me-1"></i> Hak Suara Tercatat Anonim
                    </span>

                    <h1 class="h2 fw-bold text-dark mb-2" style="font-weight: 800;">Terima Kasih Sudah Memilih!</h1>
                    <p class="text-secondary mb-4">
                        Suaramu sangat berarti untuk kemajuan OSIS <strong>{{ $school?->name ?? 'sekolah' }}</strong>.
                        Sesi telah otomatis dikeluarkan demi keamanan bilik suara.
                    </p>

                    <div class="rounded-3 p-3 mb-4 text-start" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="d-flex justify-content-between small text-muted mb-2">
                            <span>Kembali otomatis ke halaman login</span>
                            <strong class="text-primary"><span id="countdown">4</span> detik</strong>
                        </div>
                        <div class="countdown-bar">
                            <div class="countdown-bar-fill" id="countdownFill"></div>
                        </div>
                    </div>

                    <div class="d-grid">
                        <a href="{{ route('voting.login') }}" class="btn btn-ev-gradient btn-lg rounded-4 fw-bold py-3">
                            <i class="bi bi-arrow-left-circle me-1"></i> Kembali ke Halaman Login Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let seconds = 4;
        const totalSeconds = 4;
        const counterEl = document.getElementById('countdown');
        const fillEl = document.getElementById('countdownFill');

        const timer = setInterval(function () {
            seconds -= 1;
            if (counterEl) {
                counterEl.textContent = String(Math.max(0, seconds));
            }
            if (fillEl) {
                fillEl.style.width = Math.max(0, (seconds / totalSeconds) * 100) + '%';
            }
            if (seconds <= 0) {
                clearInterval(timer);
                window.location.href = "{{ route('voting.login') }}";
            }
        }, 1000);
    </script>
@endpush
