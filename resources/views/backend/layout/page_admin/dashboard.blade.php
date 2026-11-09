@extends('backend.layout.admin_layout')

@section('admin')
    @php
        // 5 warna kategorikal kontras tinggi (sinkron: grafik, legenda, & Sebaran Kategori)
        $ppaPalette = ['#C0392B', '#2563EB', '#7C3AED', '#D97706', '#0F766E'];

        $bulanTotals = array_fill(0, 12, 0);
        foreach ($series as $sItem) {
            foreach ($sItem['data'] as $mIdx => $val) {
                $bulanTotals[$mIdx] += (int) $val;
            }
        }
        $totalTuntasGrafik = array_sum($bulanTotals);
        $maxBulanVal = max($bulanTotals);
        $maxBulanIdx = $maxBulanVal > 0 ? array_search($maxBulanVal, $bulanTotals, true) : null;
        $bulanTertinggiLabel = $maxBulanIdx !== null
            ? ($bulan[$maxBulanIdx] ?? '-') . ' (' . number_format($maxBulanVal) . ' laporan)'
            : 'Belum ada data';

        $dominanItem = collect($kategori_list)->sortByDesc('total')->first();
        $kategoriDominanLabel = ($dominanItem && ($dominanItem['total'] ?? 0) > 0)
            ? $dominanItem['label'] . ' (' . $dominanItem['persen'] . '%)'
            : 'Belum ada data';
    @endphp
    <div class="container-fluid" id="ppa-dashboard-root" data-initial-fingerprint="{{ $fingerprint }}"
        data-stats-url="{{ route('dashboard.stats') }}">
        @include('backend.components.alerts')

        @include('backend.components.page-header', [
            'title' => 'Dashboard',
            'subtitle' => 'Ringkasan laporan masuk UPTD PPA tahun ' . $tahun_aktif,
            'icon' => 'fa-gauge-high',
        ])

        {{-- BARIS 1 — KPI (Structured Civic Command Metric Cards) --}}
        <div class="row">
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi h-100" data-reveal style="--d:0ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Total Masuk</div>
                                <span class="stat-icon"><i class="fa fa-inbox"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $total_masuk }}" data-kpi="total_masuk">0</div>
                            <div class="stat-hint">Semua status &middot; <span data-year-label>{{ $tahun_aktif }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi kpi-blue h-100" data-reveal style="--d:60ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Diproses</div>
                                <span class="stat-icon is-blue"><i class="fa fa-spinner"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $total_diproses }}" data-kpi="total_diproses">0</div>
                            <div class="stat-hint">Sedang ditangani petugas</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi kpi-green h-100" data-reveal style="--d:120ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Selesai</div>
                                <span class="stat-icon is-green"><i class="fa fa-circle-check"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $total_selesai }}" data-kpi="total_selesai">0</div>
                            <div class="stat-hint">Pendampingan tuntas</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi kpi-slate h-100" data-reveal style="--d:180ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Dirujuk</div>
                                <span class="stat-icon is-slate"><i class="fa fa-share"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $total_dirujuk }}" data-kpi="total_dirujuk">0</div>
                            <div class="stat-hint">Diteruskan ke instansi lain</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- BARIS 2 — GRAFIK + SEBARAN KATEGORI --}}
        <div class="row">
            <div class="col-xl-8 mb-4">
                <div class="card h-100" data-reveal style="--d:240ms">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                        <div>
                            <h4 class="card-title mb-1">Tren Laporan Selesai</h4>
                            <p class="mb-0 text-muted" style="font-size: .82rem;">
                                Jumlah laporan selesai &amp; dirujuk per kategori &mdash; tahun <span data-year-label>{{ $tahun_aktif }}</span>
                                &middot; <span id="ppa-last-sync">Diperbarui {{ $synced_at }}</span>
                            </p>
                        </div>
                        <div class="d-flex align-items-center" style="gap:8px;">
                            <label for="tahun-filter" class="mb-0 text-muted"
                                style="font-size:.78rem;font-weight:700;">Tahun</label>
                            <select class="form-control" id="tahun-filter" onchange="updateChart()"
                                style="width:110px;">
                                @foreach ($tahun_list as $tahun)
                                    <option value="{{ $tahun }}" {{ $tahun == $tahun_aktif ? 'selected' : '' }}>
                                        {{ $tahun }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-insights" aria-label="Ringkasan analitik grafik">
                            <div class="chart-insight-item">
                                <span class="chart-insight-label">Total Tuntas (<span data-year-label>{{ $tahun_aktif }}</span>)</span>
                                <span class="chart-insight-value"><span class="mono-num" id="ppa-insight-total">{{ number_format($totalTuntasGrafik) }}</span> laporan</span>
                            </div>
                            <div class="chart-insight-item">
                                <span class="chart-insight-label">Bulan Tertinggi</span>
                                <span class="chart-insight-value" id="ppa-insight-peak">{{ $bulanTertinggiLabel }}</span>
                            </div>
                            <div class="chart-insight-item">
                                <span class="chart-insight-label">Kategori Dominan</span>
                                <span class="chart-insight-value" id="ppa-insight-dominant">{{ $kategoriDominanLabel }}</span>
                            </div>
                        </div>

                        <div class="chart-wrap" style="height: 360px;">
                            <canvas id="laporanAreaChart"></canvas>
                        </div>
                        <p class="chart-legend-hint mb-0">
                            Setiap warna mewakili satu kategori kekerasan &middot; Klik nama kategori pada legenda untuk menyaring grafik.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 mb-4">
                <div class="card h-100" data-reveal style="--d:300ms">
                    <div class="card-header">
                        <h4 class="card-title mb-1">Sebaran Kategori</h4>
                        <p class="mb-0 text-muted" style="font-size: .82rem;">
                            Proporsi laporan selesai &amp; dirujuk tahun <span data-year-label>{{ $tahun_aktif }}</span>
                        </p>
                    </div>
                    <div class="card-body" id="ppa-kategori-list">
                        @foreach ($kategori_list as $kategori)
                            @php
                                $catColor = $ppaPalette[$loop->index % count($ppaPalette)];
                            @endphp
                            <div class="progress-line">
                                <div style="width: 100%;">
                                    <div class="progress-line-head">
                                        <span class="progress-line-label">
                                            <span class="cat-swatch" style="background-color: {{ $catColor }};" aria-hidden="true"></span>
                                            {{ $kategori['label'] }}
                                        </span>
                                        <span class="progress-line-value">{{ $kategori['total'] }} laporan</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar"
                                            style="width: {{ $kategori['persen'] }}%; background-color: {{ $catColor }}; --bar-delay: {{ 260 + ($loop->index * 70) }}ms;"
                                            aria-valuenow="{{ $kategori['persen'] }}" aria-valuemin="0"
                                            aria-valuemax="100"></div>
                                    </div>
                                    <div class="progress-line-meta">{{ $kategori['persen'] }}% dari total tuntas</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- BARIS 3 — LAPORAN TERBARU --}}
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card" data-reveal style="--d:360ms">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <h4 class="card-title mb-1">Laporan Terbaru</h4>
                            <p class="mb-0 text-muted" style="font-size: .82rem;">5 laporan terakhir yang masuk</p>
                        </div>
                        <a href="{{ route('laporan_proses') }}" wire:navigate class="btn btn-instansi-soft btn-pill btn-sm">
                            Lihat semua <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>ID Laporan</th>
                                        <th>Judul</th>
                                        <th>Kategori</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                        <th class="col-aksi">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="ppa-latest-tbody" data-stagger-rows>
                                    @forelse ($laporan_terbaru as $laporan)
                                        <tr>
                                            <td class="col-ticket">{{ $laporan->id_laporan }}</td>
                                            <td>{{ \Illuminate\Support\Str::limit($laporan->judul_tampil, 46) }}</td>
                                            <td class="text-muted">{{ $laporan->kategori && $laporan->kategori !== 'unset' ? $laporan->kategori : 'Belum Diklasifikasi' }}</td>
                                            <td>@include('backend.components.status-pill', ['status' => $laporan->status])</td>
                                            <td class="text-muted col-tanggal">
                                                {{ optional($laporan->created_at)->format('d M Y, H:i') }}</td>
                                            <td class="col-aksi">
                                                <a href="{{ route('laporan.show', $laporan->id_laporan) }}"
                                                    wire:navigate class="btn btn-instansi-soft btn-pill btn-sm">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">
                                                <div class="empty-state">
                                                    <div class="empty-icon"><i class="fa fa-folder-open"></i></div>
                                                    <p class="mb-0">Belum ada laporan pada tahun {{ $tahun_aktif }}.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            'use strict';

            var rootEl = document.getElementById('ppa-dashboard-root');
            if (!rootEl) return;

            var statsUrl = rootEl.getAttribute('data-stats-url');
            var lastFingerprint = rootEl.getAttribute('data-initial-fingerprint') || '';
            var isFetching = false;
            var POLL_INTERVAL_MS = 5000;

            // Token dibaca dari <body> agar override body.dinsos-admin ikut terbaca.
            var rootStyle = getComputedStyle(document.body);
            function token(name, fallback) {
                var value = (rootStyle.getPropertyValue(name) || '').trim();
                return value || fallback;
            }

            var palette = [
                token('--i-chart-1', '#C0392B'),
                token('--i-chart-2', '#2563EB'),
                token('--i-chart-3', '#7C3AED'),
                token('--i-chart-4', '#D97706'),
                token('--i-chart-5', '#0F766E'),
                token('--i-chart-6', '#64748B')
            ];

            var fullMonthNames = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];

            var activeYear = {{ (int) $tahun_aktif }};
            var initialLabels = @json($bulan);
            var initialSeries = @json($series);

            function toDatasets(seriesList) {
                return (seriesList || []).map(function(item, index) {
                    var color = palette[index % palette.length];
                    return {
                        label: item.label,
                        data: item.data,
                        backgroundColor: color,
                        hoverBackgroundColor: color,
                        borderColor: '#FFFFFF',
                        borderWidth: 1.5,
                        borderRadius: 4,
                        borderSkipped: false,
                        maxBarThickness: 36,
                        barPercentage: 0.74,
                        categoryPercentage: 0.78
                    };
                });
            }

            // Sorotan kolom tipis saat hover agar bulan yang diinspeksi langsung jelas
            var columnHoverHighlightPlugin = {
                id: 'columnHoverHighlight',
                beforeDatasetsDraw: function(chartInstance) {
                    var tooltip = chartInstance.tooltip;
                    if (!tooltip || !tooltip.getActiveElements) return;
                    var active = tooltip.getActiveElements();
                    if (!active || !active.length) return;

                    var idx = active[0].index;
                    var xScale = chartInstance.scales && chartInstance.scales.x;
                    var yScale = chartInstance.scales && chartInstance.scales.y;
                    if (!xScale || !yScale) return;

                    var xCenter = xScale.getPixelForValue(idx);
                    var step = xScale.width / Math.max(chartInstance.data.labels.length, 1);
                    var bandW = Math.min(step * 0.82, 54);
                    var ctx = chartInstance.ctx;

                    ctx.save();
                    ctx.fillStyle = 'rgba(20, 26, 23, 0.045)';
                    ctx.fillRect(xCenter - bandW / 2, yScale.top, bandW, yScale.bottom - yScale.top);
                    ctx.restore();
                }
            };

            // Label total langsung di puncak setiap batang bulan > 0 (ikut menyesuaikan filter legenda)
            var stackedBarTotalPlugin = {
                id: 'stackedBarTotal',
                afterDatasetsDraw: function(chartInstance) {
                    var ctx = chartInstance.ctx;
                    var labels = chartInstance.data.labels || [];
                    var datasets = chartInstance.data.datasets || [];
                    var xScale = chartInstance.scales && chartInstance.scales.x;
                    var yScale = chartInstance.scales && chartInstance.scales.y;
                    if (!xScale || !yScale) return;

                    ctx.save();
                    ctx.font = "700 11px 'JetBrains Mono', monospace";
                    ctx.fillStyle = '#141A17';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';

                    for (var i = 0; i < labels.length; i++) {
                        var sum = 0;
                        var topY = yScale.bottom;
                        var hasVisible = false;

                        for (var d = 0; d < datasets.length; d++) {
                            if (!chartInstance.isDatasetVisible(d)) continue;
                            var val = Number(datasets[d].data[i]) || 0;
                            if (val > 0) {
                                sum += val;
                                var meta = chartInstance.getDatasetMeta(d);
                                var barEl = meta && meta.data && meta.data[i];
                                if (barEl && barEl.y < topY) {
                                    topY = barEl.y;
                                    hasVisible = true;
                                }
                            }
                        }

                        if (sum > 0 && hasVisible) {
                            var xPos = xScale.getPixelForValue(i);
                            ctx.fillText(String(sum), xPos, topY - 6);
                        }
                    }

                    ctx.restore();
                }
            };

            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var chart = null;
            var didInitialSweep = false;

            function buildChart(labelsData, seriesData) {
                var canvas = document.getElementById('laporanAreaChart');
                if (!canvas || typeof Chart === 'undefined') return;

                if (chart) {
                    chart.destroy();
                }

                chart = new Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labelsData || initialLabels,
                        datasets: toDatasets(seriesData || initialSeries)
                    },
                    plugins: [columnHoverHighlightPlugin, stackedBarTotalPlugin],
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: reduceMotion ? false : {
                            duration: 680,
                            easing: 'easeOutQuart',
                            delay: function(ctx) {
                                if (didInitialSweep || ctx.type !== 'data' || ctx.mode !== 'default') {
                                    return 0;
                                }
                                return (ctx.dataIndex || 0) * 42 + (ctx.datasetIndex || 0) * 25;
                            },
                            onComplete: function() {
                                didInitialSweep = true;
                            }
                        },
                        interaction: { mode: 'index', intersect: false },
                        layout: {
                            padding: { top: 18, bottom: 4 }
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    usePointStyle: false,
                                    boxWidth: 11,
                                    boxHeight: 11,
                                    padding: 14,
                                    color: '#3B443F',
                                    font: { size: 11, family: "'IBM Plex Sans', sans-serif", weight: '600' }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#141A17',
                                padding: 12,
                                cornerRadius: 8,
                                boxWidth: 10,
                                boxHeight: 10,
                                boxPadding: 5,
                                titleFont: { family: "'IBM Plex Sans', sans-serif", size: 12, weight: '700' },
                                bodyFont: { family: "'IBM Plex Sans', sans-serif", size: 11.5 },
                                footerFont: { family: "'JetBrains Mono', monospace", size: 11, weight: '700' },
                                footerMarginTop: 8,
                                filter: function(tooltipItem, idx, items) {
                                    var totalMonth = items.reduce(function(acc, it) {
                                        return acc + (Number(it.raw) || 0);
                                    }, 0);
                                    if (totalMonth === 0) {
                                        return idx === 0;
                                    }
                                    return (Number(tooltipItem.raw) || 0) > 0;
                                },
                                callbacks: {
                                    title: function(items) {
                                        if (!items || !items.length) return '';
                                        var mIdx = items[0].dataIndex;
                                        var namaBulan = fullMonthNames[mIdx] || items[0].label;
                                        return namaBulan + ' ' + activeYear;
                                    },
                                    label: function(ctx) {
                                        var chartItems = ctx.chart.tooltip ? ctx.chart.tooltip.dataPoints : null;
                                        var totalMonth = 0;
                                        ctx.chart.data.datasets.forEach(function(ds, dIdx) {
                                            if (ctx.chart.isDatasetVisible(dIdx)) {
                                                totalMonth += Number(ds.data[ctx.dataIndex]) || 0;
                                            }
                                        });
                                        if (totalMonth === 0) {
                                            return 'Tidak ada laporan selesai/dirujuk pada bulan ini';
                                        }
                                        var val = Number(ctx.raw) || 0;
                                        var pct = totalMonth > 0 ? ((val / totalMonth) * 100).toFixed(1).replace('.', ',') : '0';
                                        return ' ' + ctx.dataset.label + ': ' + val + ' laporan (' + pct + '%)';
                                    },
                                    footer: function(items) {
                                        if (!items || !items.length) return '';
                                        var mIdx = items[0].dataIndex;
                                        var chartRef = items[0].chart;
                                        var totalMonth = 0;
                                        chartRef.data.datasets.forEach(function(ds, dIdx) {
                                            if (chartRef.isDatasetVisible(dIdx)) {
                                                totalMonth += Number(ds.data[mIdx]) || 0;
                                            }
                                        });
                                        return totalMonth > 0 ? ('Total: ' + totalMonth + ' laporan') : '';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                stacked: true,
                                grid: { display: false },
                                border: { color: '#E6EAF0' },
                                title: {
                                    display: true,
                                    text: 'Bulan (Tahun ' + activeYear + ')',
                                    color: '#656E69',
                                    font: { size: 11, weight: '600', family: "'IBM Plex Sans', sans-serif" },
                                    padding: { top: 6 }
                                },
                                ticks: {
                                    color: '#3B443F',
                                    font: { size: 11, weight: '600', family: "'IBM Plex Sans', sans-serif" }
                                }
                            },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                grace: '18%',
                                grid: { color: '#ECEAE3' },
                                border: { display: false },
                                title: {
                                    display: true,
                                    text: 'Jumlah Laporan',
                                    color: '#656E69',
                                    font: { size: 11, weight: '600', family: "'IBM Plex Sans', sans-serif" },
                                    padding: { bottom: 6 }
                                },
                                ticks: {
                                    precision: 0,
                                    color: '#656E69',
                                    font: { size: 11, family: "'JetBrains Mono', monospace" }
                                }
                            }
                        }
                    }
                });
            }

            function updateInsights(bulanList, seriesList, kategoriList) {
                var totals = [];
                for (var m = 0; m < 12; m++) totals[m] = 0;
                (seriesList || []).forEach(function(s) {
                    (s.data || []).forEach(function(v, idx) {
                        if (idx < 12) totals[idx] += (Number(v) || 0);
                    });
                });

                var sumAll = totals.reduce(function(a, b) { return a + b; }, 0);
                var maxVal = 0;
                var maxIdx = -1;
                totals.forEach(function(v, idx) {
                    if (v > maxVal) {
                        maxVal = v;
                        maxIdx = idx;
                    }
                });

                var totalEl = document.getElementById('ppa-insight-total');
                if (totalEl) totalEl.textContent = sumAll.toLocaleString('id-ID');

                var peakEl = document.getElementById('ppa-insight-peak');
                if (peakEl) {
                    peakEl.textContent = maxIdx >= 0
                        ? ((bulanList && bulanList[maxIdx]) || fullMonthNames[maxIdx]) + ' (' + maxVal.toLocaleString('id-ID') + ' laporan)'
                        : 'Belum ada data';
                }

                var domEl = document.getElementById('ppa-insight-dominant');
                if (domEl && Array.isArray(kategoriList)) {
                    var best = null;
                    kategoriList.forEach(function(item) {
                        if (!best || (Number(item.total) || 0) > (Number(best.total) || 0)) {
                            best = item;
                        }
                    });
                    domEl.textContent = (best && Number(best.total) > 0)
                        ? best.label + ' (' + best.persen + '%)'
                        : 'Belum ada data';
                }
            }

            function esc(str) {
                return String(str == null ? '' : str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            var statusMeta = {
                dikirim: { label: 'Dikirim', cls: 'is-amber' },
                diterima: { label: 'Diterima', cls: 'is-amber' },
                diproses: { label: 'Diproses', cls: 'is-blue' },
                selesai: { label: 'Selesai', cls: 'is-green' },
                dirujuk: { label: 'Dirujuk', cls: 'is-slate' },
                ditolak: { label: 'Ditolak', cls: 'is-rose' }
            };

            function renderStatusPill(status) {
                var meta = statusMeta[status] || {
                    label: status ? status.charAt(0).toUpperCase() + status.slice(1) : '-',
                    cls: 'is-slate'
                };
                return '<span class="status-pill ' + meta.cls + '">' + esc(meta.label) + '</span>';
            }

            function applyDashboardPayload(payload) {
                if (!payload) return;

                var syncEl = document.getElementById('ppa-last-sync');
                if (syncEl && payload.synced_at) {
                    syncEl.textContent = 'Diperbarui ' + payload.synced_at;
                }

                // Skip re-render chart & DOM jika fingerprint identik (0 flicker)
                if (payload.fingerprint && payload.fingerprint === lastFingerprint) {
                    return;
                }
                lastFingerprint = payload.fingerprint || '';

                // 1. Perbarui label tahun di seluruh kartu & judul sumbu X grafik
                if (payload.tahun_aktif) {
                    activeYear = payload.tahun_aktif;
                    document.querySelectorAll('[data-year-label]').forEach(function(el) {
                        el.textContent = payload.tahun_aktif;
                    });
                    var subtitleEl = document.querySelector('.page-head-subtitle');
                    if (subtitleEl) {
                        subtitleEl.textContent = 'Ringkasan laporan masuk UPTD PPA tahun ' + payload.tahun_aktif;
                    }
                    if (chart && chart.options && chart.options.scales && chart.options.scales.x && chart.options.scales.x.title) {
                        chart.options.scales.x.title.text = 'Bulan (Tahun ' + payload.tahun_aktif + ')';
                    }
                }

                // 2. Perbarui 4 KPI dengan animasi gulir vertikal halus
                if (payload.kpi) {
                    Object.keys(payload.kpi).forEach(function(key) {
                        var el = document.querySelector('[data-kpi="' + key + '"]');
                        if (el) {
                            var val = parseInt(payload.kpi[key], 10) || 0;
                            el.setAttribute('data-countup', val);
                            renderOdometer(el, val, { isUpdate: true });
                        }
                    });
                }

                // 3. Perbarui grafik Chart.js secara mulus tanpa destroy
                if (chart && Array.isArray(payload.series)) {
                    if (Array.isArray(payload.bulan)) {
                        chart.data.labels = payload.bulan;
                    }
                    if (chart.data.datasets.length === payload.series.length) {
                        payload.series.forEach(function(item, idx) {
                            chart.data.datasets[idx].label = item.label;
                            chart.data.datasets[idx].data = item.data;
                        });
                    } else {
                        chart.data.datasets = toDatasets(payload.series);
                    }
                    chart.update();
                }

                // 4. Perbarui ringkasan analitik & daftar Sebaran Kategori (warna sinkron)
                updateInsights(payload.bulan || initialLabels, payload.series || [], payload.kategori_list || []);

                var katContainer = document.getElementById('ppa-kategori-list');
                if (katContainer && Array.isArray(payload.kategori_list)) {
                    katContainer.innerHTML = payload.kategori_list.map(function(k, idx) {
                        var persen = Number(k.persen) || 0;
                        var delayMs = 80 + (idx * 55);
                        var catColor = palette[idx % palette.length];
                        return '<div class="progress-line">' +
                            '<div style="width: 100%;">' +
                            '<div class="progress-line-head">' +
                            '<span class="progress-line-label">' +
                            '<span class="cat-swatch" style="background-color: ' + esc(catColor) + ';" aria-hidden="true"></span>' +
                            esc(k.label) + '</span>' +
                            '<span class="progress-line-value">' + esc(k.total) + ' laporan</span>' +
                            '</div>' +
                            '<div class="progress">' +
                            '<div class="progress-bar" role="progressbar" style="width: ' + persen + '%; background-color: ' + esc(catColor) + '; --bar-delay: ' + delayMs + 'ms;" ' +
                            'aria-valuenow="' + persen + '" aria-valuemin="0" aria-valuemax="100"></div>' +
                            '</div>' +
                            '<div class="progress-line-meta">' + persen + '% dari total tuntas</div>' +
                            '</div></div>';
                    }).join('');
                }

                // 5. Perbarui tabel 5 Laporan Terbaru
                var tbody = document.getElementById('ppa-latest-tbody');
                if (tbody && Array.isArray(payload.laporan_terbaru)) {
                    if (payload.laporan_terbaru.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state">' +
                            '<div class="empty-icon"><i class="fa fa-folder-open"></i></div>' +
                            '<p class="mb-0">Belum ada laporan pada tahun ' + esc(payload.tahun_aktif) + '.</p>' +
                            '</div></td></tr>';
                    } else {
                        tbody.innerHTML = payload.laporan_terbaru.map(function(row) {
                            return '<tr>' +
                                '<td class="col-ticket">' + esc(row.id_laporan) + '</td>' +
                                '<td>' + esc(row.judul) + '</td>' +
                                '<td class="text-muted">' + esc(row.kategori) + '</td>' +
                                '<td>' + renderStatusPill(row.status) + '</td>' +
                                '<td class="text-muted col-tanggal">' + esc(row.tanggal) + '</td>' +
                                '<td class="col-aksi"><a href="' + esc(row.detail_url) + '" wire:navigate class="btn btn-instansi-soft btn-pill btn-sm">Detail</a></td>' +
                                '</tr>';
                        }).join('');
                    }
                }
            }

            function fetchRealtimeStats(force) {
                if (!document.getElementById('ppa-dashboard-root')) {
                    cleanupPolling();
                    return;
                }
                if (!force && document.hidden) return;
                if (isFetching || !statsUrl) return;

                var tahunSelect = document.getElementById('tahun-filter');
                var tahun = tahunSelect ? tahunSelect.value : '';
                var url = statsUrl + (tahun ? '?tahun=' + encodeURIComponent(tahun) : '');

                isFetching = true;
                fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    cache: 'no-store'
                })
                .then(function(res) {
                    if (!res.ok) return null;
                    return res.json();
                })
                .then(function(payload) {
                    if (payload) {
                        applyDashboardPayload(payload);
                    }
                })
                .catch(function() {
                    // Abaikan sementara jika koneksi putus sesaat; coba lagi pada tick berikutnya
                })
                .finally(function() {
                    isFetching = false;
                });
            }

            function cleanupPolling() {
                if (window.__ppaDashboardPollTimer) {
                    clearInterval(window.__ppaDashboardPollTimer);
                    window.__ppaDashboardPollTimer = null;
                }
                if (window.__ppaDashboardVisHandler) {
                    document.removeEventListener('visibilitychange', window.__ppaDashboardVisHandler);
                    window.__ppaDashboardVisHandler = null;
                }
            }

            function startPolling() {
                cleanupPolling();

                window.__ppaDashboardPollTimer = setInterval(function() {
                    fetchRealtimeStats(false);
                }, POLL_INTERVAL_MS);

                window.__ppaDashboardVisHandler = function() {
                    if (!document.hidden && document.getElementById('ppa-dashboard-root')) {
                        fetchRealtimeStats(true);
                    }
                };
                document.addEventListener('visibilitychange', window.__ppaDashboardVisHandler);
            }

            // Angka KPI bergulir vertikal per digit (Odometer Digit Reel ala referensi)
            function renderOdometer(el, targetValue, opts) {
                opts = opts || {};
                var val = Math.max(0, parseInt(targetValue, 10) || 0);
                var prevRaw = el.getAttribute('data-current-val');
                var prevVal = prevRaw !== null ? parseInt(prevRaw, 10) : null;
                var formatted = val.toLocaleString('id-ID');

                if (opts.isUpdate && prevVal === val) {
                    return;
                }
                el.setAttribute('data-current-val', String(val));

                if (reduceMotion || (!opts.isUpdate && val === 0)) {
                    el.textContent = formatted;
                    return;
                }

                var baseDelay = opts.isUpdate ? 0 : ((opts.cardIndex || 0) * 75 + 60);
                var wrap = document.createElement('span');
                wrap.className = 'odometer-wrap';
                wrap.setAttribute('aria-label', formatted);

                var reelsToAnimate = [];
                var digitCol = 0;
                var prevFormatted = prevVal !== null ? prevVal.toLocaleString('id-ID') : '';
                var prevDigits = prevFormatted.replace(/\D/g, '');
                var newDigits = formatted.replace(/\D/g, '');

                for (var i = 0; i < formatted.length; i++) {
                    var ch = formatted.charAt(i);
                    if (!/\d/.test(ch)) {
                        var sep = document.createElement('span');
                        sep.className = 'odometer-sep';
                        sep.textContent = ch;
                        wrap.appendChild(sep);
                        continue;
                    }

                    var targetDigit = parseInt(ch, 10);
                    var slot = document.createElement('span');
                    slot.className = 'odometer-slot';
                    var reel = document.createElement('span');
                    reel.className = 'odometer-reel';

                    var seq = [];
                    if (opts.isUpdate && prevVal !== null) {
                        var offsetFromRight = newDigits.length - 1 - digitCol;
                        var prevIdx = prevDigits.length - 1 - offsetFromRight;
                        var startDigit = prevIdx >= 0 ? parseInt(prevDigits.charAt(prevIdx), 10) : 0;
                        if (startDigit === targetDigit) {
                            seq.push(targetDigit);
                        } else {
                            var cur = startDigit;
                            seq.push(cur);
                            for (var guard = 0; guard < 10 && cur !== targetDigit; guard++) {
                                cur = (cur + 1) % 10;
                                seq.push(cur);
                            }
                        }
                    } else {
                        // Muat awal: beri putaran penuh 0..9..target pada digit belakang / angka kecil
                        // agar efek guliran vertikal terlihat mulus dan jelas.
                        var isRightmost = digitCol === newDigits.length - 1;
                        var fullLoop = isRightmost || targetDigit < 4;
                        if (fullLoop) {
                            for (var a = 0; a <= 9; a++) seq.push(a);
                        }
                        for (var b = 0; b <= targetDigit; b++) seq.push(b);
                    }

                    for (var s = 0; s < seq.length; s++) {
                        var dEl = document.createElement('span');
                        dEl.className = 'odometer-digit';
                        dEl.textContent = String(seq[s]);
                        reel.appendChild(dEl);
                    }

                    var steps = seq.length - 1;
                    var dur = opts.isUpdate ? 560 : (920 + digitCol * 110);
                    var delay = baseDelay + digitCol * 55;
                    reel.style.setProperty('--odo-dur', dur + 'ms');
                    reel.style.setProperty('--odo-delay', delay + 'ms');
                    reel.style.transform = 'translate3d(0, 0, 0)';

                    slot.appendChild(reel);
                    wrap.appendChild(slot);

                    if (steps > 0) {
                        reelsToAnimate.push({ reel: reel, steps: steps });
                    }
                    digitCol++;
                }

                el.innerHTML = '';
                el.appendChild(wrap);

                if (reelsToAnimate.length) {
                    requestAnimationFrame(function() {
                        requestAnimationFrame(function() {
                            reelsToAnimate.forEach(function(item) {
                                item.reel.style.transform = 'translate3d(0, -' + (item.steps * 1.12) + 'em, 0)';
                            });
                        });
                    });
                }
            }

            function runCountUp() {
                document.querySelectorAll('[data-countup]').forEach(function(el, idx) {
                    var target = parseInt(el.getAttribute('data-countup'), 10) || 0;
                    renderOdometer(el, target, { cardIndex: idx, isUpdate: false });
                });
            }

            function boot() {
                buildChart();
                runCountUp();
                startPolling();
            }

            if (document.readyState === 'loading' || typeof Chart === 'undefined') {
                window.addEventListener('load', boot, { once: true });
            } else {
                boot();
            }

            // Filter tahun langsung muat via JSON realtime tanpa reload halaman
            window.updateChart = function() {
                var tahunSelect = document.getElementById('tahun-filter');
                if (!tahunSelect) return;

                var tahun = tahunSelect.value;
                var newUrl = "{{ route('dashboard') }}?tahun=" + encodeURIComponent(tahun);
                if (window.history && typeof window.history.replaceState === 'function') {
                    window.history.replaceState({}, '', newUrl);
                }
                lastFingerprint = '';
                fetchRealtimeStats(true);
            };
        })();
    </script>
@endsection
