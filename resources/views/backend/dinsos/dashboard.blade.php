@extends('backend.layout.admin_layout')

@section('title', 'Dashboard Dinsos')

@section('admin')
    @php
        // 3 warna kategorikal kontras tinggi untuk layanan PJSRK (sinkron: grafik, legenda, & Sebaran Layanan)
        $dinsosPalette = ['#0F766E', '#C0392B', '#D97706'];

        $persen = static function ($jumlah) use ($totalLaporan) {
            return $totalLaporan > 0 ? round(($jumlah / $totalLaporan) * 100, 1) : 0;
        };

        $bulanTotals = array_fill(0, 12, 0);
        foreach ($series as $sItem) {
            foreach ($sItem['data'] as $mIdx => $val) {
                $bulanTotals[$mIdx] += (int) $val;
            }
        }
        $totalGrafik = array_sum($bulanTotals);
        $maxBulanVal = max($bulanTotals);
        $maxBulanIdx = $maxBulanVal > 0 ? array_search($maxBulanVal, $bulanTotals, true) : null;
        $bulanTertinggiLabel = $maxBulanIdx !== null
            ? ($bulan[$maxBulanIdx] ?? '-') . ' (' . number_format($maxBulanVal) . ' laporan)'
            : 'Belum ada data';

        $dominanItem = collect($layanan_list)->sortByDesc('total')->first();
        $layananDominanLabel = ($dominanItem && ($dominanItem['total'] ?? 0) > 0)
            ? $dominanItem['label'] . ' (' . $dominanItem['persen'] . '%)'
            : 'Belum ada data';
    @endphp

    <div class="container-fluid" id="dinsos-dashboard-root" data-initial-fingerprint="{{ $fingerprint }}"
        data-stats-url="{{ route('dinsos.dashboard.stats') }}">
        @include('backend.components.alerts')

        @include('backend.components.page-header', [
            'title' => 'Dashboard',
            'subtitle' => 'Ringkasan laporan PJSRK Dinas Sosial Nganjuk tahun ' . $tahun_aktif,
            'icon' => 'fa-gauge-high',
        ])

        {{-- BARIS 1 — KPI (Structured Metric Cards + Odometer Bergulir Vertikal) --}}
        <div class="row">
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi h-100" data-reveal style="--d:0ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Total Laporan</div>
                                <span class="stat-icon"><i class="fa fa-inbox"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $totalLaporan }}" data-kpi="total_laporan">0</div>
                            <div class="stat-hint">Seluruh layanan PJSRK &middot; <span data-year-label>{{ $tahun_aktif }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi kpi-amber h-100" data-reveal style="--d:60ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Menunggu Verifikasi</div>
                                <span class="stat-icon is-amber"><i class="fa fa-hourglass-half"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $menungguVerifikasi }}" data-kpi="menunggu_verifikasi">0</div>
                            <div class="stat-hint" data-kpi-hint="menunggu_verifikasi">{{ $persen($menungguVerifikasi) }}% dari total</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi kpi-blue h-100" data-reveal style="--d:120ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Sedang Diproses</div>
                                <span class="stat-icon is-blue"><i class="fa fa-spinner"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $sedangDiproses }}" data-kpi="sedang_diproses">0</div>
                            <div class="stat-hint" data-kpi-hint="sedang_diproses">{{ $persen($sedangDiproses) }}% dari total</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-4">
                <div class="card card-kpi kpi-green h-100" data-reveal style="--d:180ms">
                    <div class="card-body">
                        <div class="stat-card">
                            <div class="stat-top">
                                <div class="stat-label">Selesai</div>
                                <span class="stat-icon is-green"><i class="fa fa-circle-check"></i></span>
                            </div>
                            <div class="stat-value" data-countup="{{ $selesai }}" data-kpi="selesai">0</div>
                            <div class="stat-hint" data-kpi-hint="selesai">{{ $persen($selesai) }}% dari total</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- BARIS 2 — GRAFIK BATANG BERTUMPUK + SEBARAN LAYANAN & STATUS --}}
        <div class="row">
            <div class="col-xl-8 mb-4">
                <div class="card h-100" data-reveal style="--d:240ms">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                        <div>
                            <h4 class="card-title mb-1">Tren Laporan PJSRK</h4>
                            <p class="mb-0 text-muted" style="font-size: .82rem;">
                                Jumlah laporan masuk per layanan PJSRK &mdash; tahun <span data-year-label>{{ $tahun_aktif }}</span>
                                &middot; <span id="dinsos-last-sync">Diperbarui {{ $synced_at }}</span>
                            </p>
                        </div>
                        <div class="d-flex align-items-center" style="gap:8px;">
                            <label for="dinsos-tahun-filter" class="mb-0 text-muted"
                                style="font-size:.78rem;font-weight:700;">Tahun</label>
                            <select class="form-control" id="dinsos-tahun-filter" onchange="updateDinsosChart()"
                                style="width:110px;">
                                @foreach ($tahun_list as $tahun)
                                    <option value="{{ $tahun }}" {{ $tahun == $tahun_aktif ? 'selected' : '' }}>
                                        {{ $tahun }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-insights" aria-label="Ringkasan analitik grafik PJSRK">
                            <div class="chart-insight-item">
                                <span class="chart-insight-label">Total Laporan (<span data-year-label>{{ $tahun_aktif }}</span>)</span>
                                <span class="chart-insight-value"><span class="mono-num" id="dinsos-insight-total">{{ number_format($totalGrafik) }}</span> laporan</span>
                            </div>
                            <div class="chart-insight-item">
                                <span class="chart-insight-label">Bulan Tertinggi</span>
                                <span class="chart-insight-value" id="dinsos-insight-peak">{{ $bulanTertinggiLabel }}</span>
                            </div>
                            <div class="chart-insight-item">
                                <span class="chart-insight-label">Layanan Dominan</span>
                                <span class="chart-insight-value" id="dinsos-insight-dominant">{{ $layananDominanLabel }}</span>
                            </div>
                        </div>

                        <div class="chart-wrap" style="height: 360px;">
                            <canvas id="dinsosBarChart"></canvas>
                        </div>
                        <p class="chart-legend-hint mb-0">
                            Setiap warna mewakili satu layanan PJSRK &middot; Klik nama layanan pada legenda untuk menyaring grafik.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 mb-4">
                <div class="card h-100" data-reveal style="--d:300ms">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <h4 class="card-title mb-1">Sebaran Layanan &amp; Status</h4>
                            <p class="mb-0 text-muted" style="font-size: .82rem;">
                                Distribusi layanan PJSRK tahun <span data-year-label>{{ $tahun_aktif }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="section-title mb-2">Per Layanan</div>
                        <div id="dinsos-layanan-list">
                            @foreach ($layanan_list as $layanan)
                                @php
                                    $lColor = $dinsosPalette[$loop->index % count($dinsosPalette)];
                                @endphp
                                <div class="progress-line">
                                    <div style="width: 100%;">
                                        <div class="progress-line-head">
                                            <span class="progress-line-label">
                                                <span class="cat-swatch" style="background-color: {{ $lColor }};" aria-hidden="true"></span>
                                                {{ $layanan['label'] }}
                                            </span>
                                            <span class="progress-line-value">{{ number_format($layanan['total']) }} laporan</span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar" role="progressbar"
                                                style="width: {{ $layanan['persen'] }}%; background-color: {{ $lColor }}; --bar-delay: {{ 260 + ($loop->index * 70) }}ms;"
                                                aria-valuenow="{{ $layanan['persen'] }}" aria-valuemin="0"
                                                aria-valuemax="100"></div>
                                        </div>
                                        <div class="progress-line-meta">{{ $layanan['persen'] }}% dari total laporan</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="soft-separator"></div>

                        <div class="section-title mb-2">Status Penanganan</div>
                        <div id="dinsos-status-list">
                            @foreach ($status_ringkas as $status)
                                <div class="progress-line">
                                    <div style="width: 100%;">
                                        <div class="progress-line-head">
                                            <span class="progress-line-label">
                                                <span class="cat-swatch {{ $status['class'] }}" aria-hidden="true"></span>
                                                {{ $status['label'] }}
                                            </span>
                                            <span class="progress-line-value">{{ number_format($status['jumlah']) }} laporan</span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar {{ $status['class'] }}" role="progressbar"
                                                style="width: {{ $status['persen'] }}%; --bar-delay: {{ 360 + ($loop->index * 65) }}ms;"
                                                aria-valuenow="{{ $status['persen'] }}" aria-valuemin="0"
                                                aria-valuemax="100"></div>
                                        </div>
                                        <div class="progress-line-meta">{{ $status['persen'] }}% dari total</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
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
                            <p class="mb-0 text-muted" style="font-size: .82rem;">8 laporan terakhir pada layanan PJSRK</p>
                        </div>
                        <a href="{{ route('dinsos.laporan.index') }}" wire:navigate class="btn btn-instansi-soft btn-pill btn-sm">
                            Lihat semua <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>No. Tiket</th>
                                        <th>Judul</th>
                                        <th>Layanan</th>
                                        <th>Kecamatan</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th class="col-aksi">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="dinsos-latest-tbody" data-stagger-rows>
                                    @forelse ($laporanTerbaru as $item)
                                        <tr>
                                            <td class="col-ticket">
                                                <a href="{{ route('dinsos.laporan.show', $item->id_laporan) }}"
                                                    wire:navigate>{{ $item->id_laporan }}</a>
                                            </td>
                                            <td>{{ \Illuminate\Support\Str::limit($item->judul_tampil, 42) }}</td>
                                            <td class="text-muted">{{ $item->layanan_label !== '-' ? $item->layanan_label : '-' }}</td>
                                            <td class="text-muted">{{ $item->kecamatan_tampil }}</td>
                                            <td class="text-muted col-tanggal">{{ optional($item->created_at)->format('d M Y') }}</td>
                                            <td>@include('backend.components.status-pill', ['status' => $item->status])</td>
                                            <td class="col-aksi">
                                                <a href="{{ route('dinsos.laporan.show', $item->id_laporan) }}"
                                                    wire:navigate class="btn btn-instansi-soft btn-pill btn-sm">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7">
                                                <div class="empty-state">
                                                    <div class="empty-icon"><i class="fa fa-folder-open"></i></div>
                                                    <p class="mb-0">Belum ada laporan yang masuk ke layanan Dinsos.</p>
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

            var rootEl = document.getElementById('dinsos-dashboard-root');
            if (!rootEl) return;

            var statsUrl = rootEl.getAttribute('data-stats-url');
            var lastFingerprint = rootEl.getAttribute('data-initial-fingerprint') || '';
            var isFetching = false;
            var POLL_INTERVAL_MS = 5000;

            var rootStyle = getComputedStyle(document.body);
            function token(name, fallback) {
                var value = (rootStyle.getPropertyValue(name) || '').trim();
                return value || fallback;
            }

            var palette = [
                token('--i-chart-1', '#0F766E'),
                token('--i-chart-2', '#C0392B'),
                token('--i-chart-3', '#D97706')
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
                id: 'dinsosColumnHoverHighlight',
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

            // Label total langsung di puncak setiap batang bulan > 0
            var stackedBarTotalPlugin = {
                id: 'dinsosStackedBarTotal',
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
                var canvas = document.getElementById('dinsosBarChart');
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
                                        var totalMonth = 0;
                                        ctx.chart.data.datasets.forEach(function(ds, dIdx) {
                                            if (ctx.chart.isDatasetVisible(dIdx)) {
                                                totalMonth += Number(ds.data[ctx.dataIndex]) || 0;
                                            }
                                        });
                                        if (totalMonth === 0) {
                                            return 'Tidak ada laporan PJSRK pada bulan ini';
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

            function updateInsights(bulanList, seriesList, layananList) {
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

                var totalEl = document.getElementById('dinsos-insight-total');
                if (totalEl) totalEl.textContent = sumAll.toLocaleString('id-ID');

                var peakEl = document.getElementById('dinsos-insight-peak');
                if (peakEl) {
                    peakEl.textContent = maxIdx >= 0
                        ? ((bulanList && bulanList[maxIdx]) || fullMonthNames[maxIdx]) + ' (' + maxVal.toLocaleString('id-ID') + ' laporan)'
                        : 'Belum ada data';
                }

                var domEl = document.getElementById('dinsos-insight-dominant');
                if (domEl && Array.isArray(layananList)) {
                    var best = null;
                    layananList.forEach(function(item) {
                        if (!best || (Number(item.total) || 0) > (Number(best.total) || 0)) {
                            best = item;
                        }
                    });
                    domEl.textContent = (best && Number(best.total) > 0)
                        ? best.label + ' (' + best.persen + '%)'
                        : 'Belum ada data';
                }
            }

            // Angka KPI bergulir vertikal per digit (Odometer Digit Reel)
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
                        var isRightmost = digitCol === newDigits.length - 1;
                        if (isRightmost || targetDigit < 4) {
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

            function applyDashboardPayload(payload) {
                if (!payload) return;

                var syncEl = document.getElementById('dinsos-last-sync');
                if (syncEl && payload.synced_at) {
                    syncEl.textContent = 'Diperbarui ' + payload.synced_at;
                }

                if (payload.fingerprint && payload.fingerprint === lastFingerprint) {
                    return;
                }
                lastFingerprint = payload.fingerprint || '';

                // 1. Perbarui label tahun
                if (payload.tahun_aktif) {
                    activeYear = payload.tahun_aktif;
                    document.querySelectorAll('[data-year-label]').forEach(function(el) {
                        el.textContent = payload.tahun_aktif;
                    });
                    var subtitleEl = document.querySelector('.page-head-subtitle');
                    if (subtitleEl) {
                        subtitleEl.textContent = 'Ringkasan laporan PJSRK Dinas Sosial Nganjuk tahun ' + payload.tahun_aktif;
                    }
                    if (chart && chart.options && chart.options.scales && chart.options.scales.x && chart.options.scales.x.title) {
                        chart.options.scales.x.title.text = 'Bulan (Tahun ' + payload.tahun_aktif + ')';
                    }
                }

                // 2. Perbarui 4 KPI & persentase hint
                if (payload.kpi) {
                    var totalAll = parseInt(payload.kpi.total_laporan, 10) || 0;
                    ['total_laporan', 'menunggu_verifikasi', 'sedang_diproses', 'selesai'].forEach(function(key) {
                        var el = document.querySelector('[data-kpi="' + key + '"]');
                        var val = parseInt(payload.kpi[key], 10) || 0;
                        if (el) {
                            el.setAttribute('data-countup', val);
                            renderOdometer(el, val, { isUpdate: true });
                        }
                        var hintEl = document.querySelector('[data-kpi-hint="' + key + '"]');
                        if (hintEl) {
                            var pct = totalAll > 0 ? Math.round((val / totalAll) * 1000) / 10 : 0;
                            hintEl.textContent = pct + '% dari total';
                        }
                    });
                }

                // 3. Perbarui grafik Chart.js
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

                // 4. Perbarui ringkasan analitik, Sebaran Layanan, & Status Penanganan
                updateInsights(payload.bulan || initialLabels, payload.series || [], payload.layanan_list || []);

                var layananBox = document.getElementById('dinsos-layanan-list');
                if (layananBox && Array.isArray(payload.layanan_list)) {
                    layananBox.innerHTML = payload.layanan_list.map(function(l, idx) {
                        var persen = Number(l.persen) || 0;
                        var delayMs = 80 + (idx * 55);
                        var color = palette[idx % palette.length];
                        return '<div class="progress-line">' +
                            '<div style="width: 100%;">' +
                            '<div class="progress-line-head">' +
                            '<span class="progress-line-label">' +
                            '<span class="cat-swatch" style="background-color: ' + esc(color) + ';" aria-hidden="true"></span>' +
                            esc(l.label) + '</span>' +
                            '<span class="progress-line-value">' + Number(l.total || 0).toLocaleString('id-ID') + ' laporan</span>' +
                            '</div>' +
                            '<div class="progress">' +
                            '<div class="progress-bar" role="progressbar" style="width: ' + persen + '%; background-color: ' + esc(color) + '; --bar-delay: ' + delayMs + 'ms;" ' +
                            'aria-valuenow="' + persen + '" aria-valuemin="0" aria-valuemax="100"></div>' +
                            '</div>' +
                            '<div class="progress-line-meta">' + persen + '% dari total laporan</div>' +
                            '</div></div>';
                    }).join('');
                }

                var statusBox = document.getElementById('dinsos-status-list');
                if (statusBox && Array.isArray(payload.status_ringkas)) {
                    statusBox.innerHTML = payload.status_ringkas.map(function(st, idx) {
                        var persen = Number(st.persen) || 0;
                        var delayMs = 140 + (idx * 55);
                        return '<div class="progress-line">' +
                            '<div style="width: 100%;">' +
                            '<div class="progress-line-head">' +
                            '<span class="progress-line-label">' +
                            '<span class="cat-swatch ' + esc(st.class) + '" aria-hidden="true"></span>' +
                            esc(st.label) + '</span>' +
                            '<span class="progress-line-value">' + Number(st.jumlah || 0).toLocaleString('id-ID') + ' laporan</span>' +
                            '</div>' +
                            '<div class="progress">' +
                            '<div class="progress-bar ' + esc(st.class) + '" role="progressbar" style="width: ' + persen + '%; --bar-delay: ' + delayMs + 'ms;" ' +
                            'aria-valuenow="' + persen + '" aria-valuemin="0" aria-valuemax="100"></div>' +
                            '</div>' +
                            '<div class="progress-line-meta">' + persen + '% dari total</div>' +
                            '</div></div>';
                    }).join('');
                }

                // 5. Perbarui tabel Laporan Terbaru
                var tbody = document.getElementById('dinsos-latest-tbody');
                if (tbody && Array.isArray(payload.laporan_terbaru)) {
                    if (payload.laporan_terbaru.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state">' +
                            '<div class="empty-icon"><i class="fa fa-folder-open"></i></div>' +
                            '<p class="mb-0">Belum ada laporan yang masuk ke layanan Dinsos.</p>' +
                            '</div></td></tr>';
                    } else {
                        tbody.innerHTML = payload.laporan_terbaru.map(function(row) {
                            return '<tr>' +
                                '<td class="col-ticket"><a href="' + esc(row.detail_url) + '" wire:navigate>' + esc(row.id_laporan) + '</a></td>' +
                                '<td>' + esc(row.judul) + '</td>' +
                                '<td class="text-muted">' + esc(row.layanan) + '</td>' +
                                '<td class="text-muted">' + esc(row.kecamatan) + '</td>' +
                                '<td class="text-muted col-tanggal">' + esc(row.tanggal) + '</td>' +
                                '<td>' + renderStatusPill(row.status) + '</td>' +
                                '<td class="col-aksi"><a href="' + esc(row.detail_url) + '" wire:navigate class="btn btn-instansi-soft btn-pill btn-sm">Detail</a></td>' +
                                '</tr>';
                        }).join('');
                    }
                }
            }

            function fetchRealtimeStats(force) {
                if (!document.getElementById('dinsos-dashboard-root')) {
                    cleanupPolling();
                    return;
                }
                if (!force && document.hidden) return;
                if (isFetching || !statsUrl) return;

                var tahunSelect = document.getElementById('dinsos-tahun-filter');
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
                .catch(function() {})
                .finally(function() {
                    isFetching = false;
                });
            }

            function cleanupPolling() {
                if (window.__dinsosDashboardPollTimer) {
                    clearInterval(window.__dinsosDashboardPollTimer);
                    window.__dinsosDashboardPollTimer = null;
                }
                if (window.__dinsosDashboardVisHandler) {
                    document.removeEventListener('visibilitychange', window.__dinsosDashboardVisHandler);
                    window.__dinsosDashboardVisHandler = null;
                }
            }

            function startPolling() {
                cleanupPolling();

                window.__dinsosDashboardPollTimer = setInterval(function() {
                    fetchRealtimeStats(false);
                }, POLL_INTERVAL_MS);

                window.__dinsosDashboardVisHandler = function() {
                    if (!document.hidden && document.getElementById('dinsos-dashboard-root')) {
                        fetchRealtimeStats(true);
                    }
                };
                document.addEventListener('visibilitychange', window.__dinsosDashboardVisHandler);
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

            window.updateDinsosChart = function() {
                var tahunSelect = document.getElementById('dinsos-tahun-filter');
                if (!tahunSelect) return;

                var tahun = tahunSelect.value;
                var newUrl = "{{ route('dinsos.dashboard') }}?tahun=" + encodeURIComponent(tahun);
                if (window.history && typeof window.history.replaceState === 'function') {
                    window.history.replaceState({}, '', newUrl);
                }
                lastFingerprint = '';
                fetchRealtimeStats(true);
            };
        })();
    </script>
@endsection
