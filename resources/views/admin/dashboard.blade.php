@extends('layouts.admin')

@section('title', 'Dashboard Monitoring')
@section('plugins.Chartjs', true)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="m-0">Dashboard Monitoring Real-Time</h1>
            @if ($selectedElection)
                <small class="text-muted">
                    Periode: <strong>{{ $selectedElection->title }}</strong>
                    <span class="badge {{ $selectedElection->status->badgeClass() }} ms-1">{{ $selectedElection->status->label() }}</span>
                    &bull; Diperbarui: <span id="lastUpdated">{{ $stats['updated_at'] }}</span> WIB
                </small>
            @endif
        </div>

        @if ($elections->isNotEmpty())
            <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2">
                <select name="election_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($elections as $election)
                        <option value="{{ $election->id }}" @selected($selectedElection?->id === $election->id)>
                            {{ $election->title }} ({{ $election->status->label() }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>
@stop

@section('content')
    @include('admin.partials.alerts')

    @if ($selectedElection === null || $stats === null)
        <div class="alert alert-info">
            <i class="bi bi-info-circle-fill me-2"></i>
            Belum ada periode pemilihan. Silakan buat periode baru melalui menu <strong>Periode Pemilihan</strong>.
        </div>
    @else
        <!-- 4 Metrik Pantau Cepat -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-people-fill"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total DPT Terdaftar</span>
                        <span class="info-box-number fs-4" id="metricTotalVoters">{{ number_format($stats['total_voters']) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-check2-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Suara Sah Masuk</span>
                        <span class="info-box-number fs-4" id="metricVotedCount">{{ number_format($stats['voted_count']) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-warning shadow-sm"><i class="bi bi-hourglass-split"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Belum Memilih</span>
                        <span class="info-box-number fs-4" id="metricNotVoted">{{ number_format($stats['not_voted_count']) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-info shadow-sm"><i class="bi bi-pie-chart-fill"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Partisipasi Akumulatif</span>
                        <span class="info-box-number fs-4"><span id="metricParticipation">{{ $stats['participation_rate'] }}</span>%</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            @if ($canViewQuickCount)
                @php
                    $defaultShowResults = $selectedElection->isClosed();
                @endphp
                <div class="col-lg-7">
                    <div class="card card-primary card-outline h-100">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h3 class="card-title mb-0">
                                <i class="bi bi-bar-chart-fill me-1"></i> Grafik Quick Count Perolehan Suara
                            </h3>
                            <div class="d-flex gap-2">
                                <button type="button" id="toggleResultsBtn" class="btn btn-sm {{ $defaultShowResults ? 'btn-outline-secondary' : 'btn-warning' }}">
                                    <i class="bi {{ $defaultShowResults ? 'bi-eye-slash' : 'bi-eye' }} me-1"></i>
                                    <span id="toggleResultsLabel">
                                        {{ $defaultShowResults ? 'Sembunyikan Hasil Sementara' : 'Tampilkan Hasil Sementara' }}
                                    </span>
                                </button>
                                <a href="{{ route('admin.reports.berita-acara', $selectedElection) }}" target="_blank" class="btn btn-sm btn-danger">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Berita Acara
                                </a>
                            </div>
                        </div>

                        <div class="card-body">
                            <div id="quickCountHiddenNotice" class="{{ $defaultShowResults ? 'd-none' : '' }} text-center py-5">
                                <i class="bi bi-shield-lock display-4 text-warning"></i>
                                <h5 class="fw-bold mt-3">Hasil Sementara Disembunyikan</h5>
                                <p class="text-muted small mx-auto" style="max-width: 420px;">
                                    Untuk menjaga netralitas dan mencegah kebocoran tren suara kepada pemilih yang belum hadir, grafik perolehan suara disembunyikan secara default selama pemilihan berlangsung.
                                </p>
                            </div>

                            <div id="quickCountContainer" class="{{ $defaultShowResults ? '' : 'd-none' }}">
                                <div style="height: 290px;">
                                    <canvas id="quickCountChart"></canvas>
                                </div>

                                <div class="table-responsive mt-3">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="text-center" style="width: 60px;">No</th>
                                                <th>Kandidat / Pasangan Calon</th>
                                                <th class="text-end" style="width: 110px;">Suara</th>
                                                <th class="text-end" style="width: 100px;">Persentase</th>
                                            </tr>
                                        </thead>
                                        <tbody id="quickCountTableBody">
                                            @forelse ($stats['candidates'] as $cand)
                                                <tr>
                                                    <td class="text-center fw-bold">{{ $cand['number'] }}</td>
                                                    <td>{{ $cand['display_name'] ?? $cand['chairman_name'] }}</td>
                                                    <td class="text-end fw-semibold">{{ number_format($cand['votes']) }}</td>
                                                    <td class="text-end fw-bold text-primary">{{ $cand['percentage'] }}%</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted">Belum ada kandidat terdaftar.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Matriks Kehadiran per Kelas -->
            <div class="{{ $canViewQuickCount ? 'col-lg-5' : 'col-12' }}">
                <div class="card card-info card-outline h-100">
                    <div class="card-header">
                        <h3 class="card-title mb-0">
                            <i class="bi bi-table me-1"></i> Matriks Kehadiran per Kelas
                        </h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kelas</th>
                                    <th class="text-center">Sudah / DPT</th>
                                    <th>Progres Partisipasi</th>
                                    <th class="text-end" style="width: 70px;">%</th>
                                </tr>
                            </thead>
                            <tbody id="classAttendanceBody">
                                @forelse ($stats['class_attendance'] as $row)
                                    @php
                                        $barClass = $row['percentage'] >= 80
                                            ? 'bg-success'
                                            : ($row['percentage'] >= 40 ? 'bg-warning' : 'bg-danger');
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $row['name'] }}</td>
                                        <td class="text-center small">
                                            <strong>{{ $row['voted'] }}</strong> / {{ $row['total'] }}
                                            @if ($row['remaining'] > 0)
                                                <div class="text-muted" style="font-size: 0.72rem;">Sisa {{ $row['remaining'] }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar {{ $barClass }}" style="width: {{ $row['percentage'] }}%"></div>
                                            </div>
                                        </td>
                                        <td class="text-end fw-bold small">{{ $row['percentage'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Belum ada data DPT pada periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
@stop

@if ($selectedElection !== null && $stats !== null)
    @section('js')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const canViewQuickCount = @json($canViewQuickCount);
                const statsUrl = @json(route('admin.dashboard.stats', ['election_id' => $selectedElection->id]));
                let quickCountChart = null;
                let resultsVisible = @json($selectedElection->isClosed());

                const palette = ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2'];

                function renderChart(candidates) {
                    const canvas = document.getElementById('quickCountChart');
                    if (!canvas || typeof Chart === 'undefined') {
                        return;
                    }

                    const labels = candidates.map(c => (c.short_label || ('Calon #' + c.number)) + ' (' + c.chairman_name.split(' ')[0] + ')');
                    const data = candidates.map(c => c.votes);
                    const colors = candidates.map((_, idx) => palette[idx % palette.length]);

                    if (quickCountChart) {
                        quickCountChart.data.labels = labels;
                        quickCountChart.data.datasets[0].data = data;
                        quickCountChart.data.datasets[0].backgroundColor = colors;
                        quickCountChart.update();
                        return;
                    }

                    quickCountChart = new Chart(canvas, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Jumlah Suara Sah',
                                data: data,
                                backgroundColor: colors,
                                borderRadius: 6,
                                maxBarThickness: 64
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 }
                                }
                            }
                        }
                    });
                }

                if (canViewQuickCount) {
                    const initialCandidates = @json($stats['candidates']);
                    renderChart(initialCandidates);

                    const toggleBtn = document.getElementById('toggleResultsBtn');
                    const toggleLabel = document.getElementById('toggleResultsLabel');
                    const hiddenNotice = document.getElementById('quickCountHiddenNotice');
                    const container = document.getElementById('quickCountContainer');

                    if (toggleBtn) {
                        toggleBtn.addEventListener('click', function () {
                            resultsVisible = !resultsVisible;
                            hiddenNotice.classList.toggle('d-none', resultsVisible);
                            container.classList.toggle('d-none', !resultsVisible);
                            toggleLabel.textContent = resultsVisible
                                ? 'Sembunyikan Hasil Sementara'
                                : 'Tampilkan Hasil Sementara';
                            toggleBtn.classList.toggle('btn-outline-secondary', resultsVisible);
                            toggleBtn.classList.toggle('btn-warning', !resultsVisible);
                            if (resultsVisible && quickCountChart) {
                                quickCountChart.resize();
                            }
                        });
                    }
                }

                function escapeHtml(text) {
                    const div = document.createElement('div');
                    div.textContent = text;
                    return div.innerHTML;
                }

                async function pollStats() {
                    try {
                        const res = await fetch(statsUrl, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const payload = await res.json();
                        if (!payload.stats) return;

                        const s = payload.stats;
                        document.getElementById('metricTotalVoters').textContent = s.total_voters.toLocaleString('id-ID');
                        document.getElementById('metricVotedCount').textContent = s.voted_count.toLocaleString('id-ID');
                        document.getElementById('metricNotVoted').textContent = s.not_voted_count.toLocaleString('id-ID');
                        document.getElementById('metricParticipation').textContent = s.participation_rate;
                        document.getElementById('lastUpdated').textContent = s.updated_at;

                        if (canViewQuickCount && Array.isArray(s.candidates)) {
                            renderChart(s.candidates);
                            const tbody = document.getElementById('quickCountTableBody');
                            if (tbody) {
                                tbody.innerHTML = s.candidates.map(c => `
                                    <tr>
                                        <td class="text-center fw-bold">${c.number}</td>
                                        <td>${escapeHtml(c.display_name || c.chairman_name)}</td>
                                        <td class="text-end fw-semibold">${c.votes.toLocaleString('id-ID')}</td>
                                        <td class="text-end fw-bold text-primary">${c.percentage}%</td>
                                    </tr>
                                `).join('');
                            }
                        }

                        const classBody = document.getElementById('classAttendanceBody');
                        if (classBody && Array.isArray(s.class_attendance)) {
                            classBody.innerHTML = s.class_attendance.map(r => {
                                const barClass = r.percentage >= 80 ? 'bg-success' : (r.percentage >= 40 ? 'bg-warning' : 'bg-danger');
                                const rem = r.remaining > 0 ? `<div class="text-muted" style="font-size:0.72rem;">Sisa ${r.remaining}</div>` : '';
                                return `
                                    <tr>
                                        <td class="fw-semibold">${escapeHtml(r.name)}</td>
                                        <td class="text-center small"><strong>${r.voted}</strong> / ${r.total}${rem}</td>
                                        <td><div class="progress" style="height:10px;"><div class="progress-bar ${barClass}" style="width:${r.percentage}%"></div></div></td>
                                        <td class="text-end fw-bold small">${r.percentage}%</td>
                                    </tr>
                                `;
                            }).join('');
                        }
                    } catch (err) {
                        // Silent fail during temporary network hiccup
                    }
                }

                setInterval(pollStats, 20000);
            });
        </script>
    @stop
@endif
