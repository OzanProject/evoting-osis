<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bilik Suara') — {{ $school?->name ?? config('app.name') }}</title>
    @include('partials.favicon')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --ev-primary: #2563eb;
            --ev-indigo: #4f46e5;
            --ev-cyan: #06b6d4;
            --ev-ink: #0f172a;
            --ev-muted: #64748b;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            color: var(--ev-ink);
            background-color: #f4f7fe;
            background-image:
                radial-gradient(at 8% 12%, rgba(59, 130, 246, 0.16) 0px, transparent 48%),
                radial-gradient(at 92% 10%, rgba(99, 102, 241, 0.16) 0px, transparent 46%),
                radial-gradient(at 80% 90%, rgba(6, 182, 212, 0.14) 0px, transparent 48%),
                radial-gradient(rgba(148, 163, 184, 0.22) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 26px 26px;
        }
        .voting-topbar {
            background: rgba(255, 255, 255, 0.84);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .brand-logo-wrap {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%);
            border: 1px solid rgba(99, 102, 241, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .hero-gradient-text {
            background: linear-gradient(135deg, #1d4ed8 0%, #4f46e5 55%, #0284c7 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 20px 50px -15px rgba(30, 58, 138, 0.14), 0 4px 12px rgba(15, 23, 42, 0.04);
            border-radius: 1.5rem;
        }
        .live-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
            position: relative;
        }
        .live-dot-active {
            background-color: #16a34a;
            box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.55);
            animation: pulse-green 1.8s infinite;
        }
        @keyframes pulse-green {
            0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.55); }
            70% { box-shadow: 0 0 0 9px rgba(22, 163, 74, 0); }
            100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
        }
        .step-mini-card {
            background: rgba(255, 255, 255, 0.78);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 1rem;
            padding: 0.9rem 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .step-mini-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -10px rgba(37, 99, 235, 0.18);
        }
        .step-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .btn-ev-gradient {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            border: none;
            color: #ffffff;
            box-shadow: 0 10px 24px -6px rgba(37, 99, 235, 0.45);
            transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
        }
        .btn-ev-gradient:hover, .btn-ev-gradient:focus {
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 14px 28px -6px rgba(79, 70, 229, 0.52);
            filter: brightness(1.04);
        }
        .btn-ev-gradient:active {
            transform: translateY(0);
        }
        .ev-input-group {
            border-radius: 0.9rem;
            overflow: hidden;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .ev-input-group:focus-within {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.14);
        }
        .ev-input-group .input-group-text,
        .ev-input-group .form-control {
            border: 0 !important;
            box-shadow: none !important;
            background: transparent;
        }
        .token-input {
            letter-spacing: 0.38em;
            text-transform: uppercase;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 800;
            font-size: 1.4rem;
            color: #1e3a8a;
        }
        .candidate-card {
            background: rgba(255, 255, 255, 0.96);
            border: 2px solid rgba(226, 232, 240, 0.95);
            border-radius: 1.35rem;
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        }
        .candidate-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 24px 44px -16px rgba(37, 99, 235, 0.22);
            border-color: #3b82f6;
        }
        .paslon-number-badge {
            padding: 0.45rem 0.9rem;
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            border-radius: 999px;
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            color: #ffffff;
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.38);
        }
        .voting-footer {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(226, 232, 240, 0.9);
        }
    </style>
    @stack('styles')
</head>
<body class="d-flex flex-column">
    <header class="voting-topbar py-2 py-md-3">
        <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
            <a href="{{ route('voting.login') }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset">
                <div class="brand-logo-wrap shadow-sm">
                    @if ($school?->hasLogo())
                        <img src="{{ $school->logoUrl() }}" alt="Logo {{ $school->name }}" style="height: 36px; width: 36px; object-fit: contain;">
                    @else
                        <i class="bi bi-check2-square fs-4 text-primary"></i>
                    @endif
                </div>
                <div>
                    <div class="fw-extrabold fs-6 fs-md-5 lh-sm" style="font-weight: 800;">
                        {{ $school?->name ?? 'E-Voting Pemilihan OSIS' }}
                    </div>
                    <div class="text-muted d-flex align-items-center gap-2" style="font-size: 0.78rem;">
                        <span>Portal E-Voting OSIS</span>
                        @if ($school?->level)
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-2">{{ $school->level }}</span>
                        @endif
                    </div>
                </div>
            </a>

            @hasSection('topbar_right')
                @yield('topbar_right')
            @else
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-white text-secondary border rounded-pill px-3 py-2 d-none d-sm-inline-flex align-items-center gap-1 shadow-sm">
                        <i class="bi bi-shield-lock-fill text-success"></i> 100% Rahasia (LUBER)
                    </span>
                    <a href="{{ route('login') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="bi bi-person-gear me-1"></i> Panitia
                    </a>
                </div>
            @endif
        </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-center py-4 py-lg-5">
        @yield('content')
    </main>

    <footer class="voting-footer py-3 text-muted small">
        <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>&copy; {{ date('Y') }} <strong>{{ $school?->name ?? 'E-Voting OSIS' }}</strong> &bull; Pemilihan Ketua &amp; Wakil Ketua OSIS</span>
            <a href="{{ route('login') }}" class="text-decoration-none text-secondary fw-medium">
                <i class="bi bi-shield-lock me-1"></i> Panel Admin / Panitia
            </a>
        </div>
    </footer>

    @if (! file_exists(public_path('build/manifest.json')))
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @endif
    @stack('scripts')
</body>
</html>
