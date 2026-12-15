@extends('backend.layout.admin_layout')

@section('title', $title)

@section('admin')
    @php
        $filterRoute = $activeLayanan
            ? route('dinsos.layanan', str_replace('_', '-', $activeLayanan))
            : route('dinsos.laporan.index');
    @endphp

    <div class="container-fluid">
        @include('backend.components.alerts')

        @include('backend.components.page-header', [
            'title' => $title,
            'subtitle' => 'Kelola laporan PJSRK yang masuk ke Dinas Sosial',
            'icon' => 'fa-file-shield',
        ])

        {{-- FILTER --}}
        <div class="filter-bar" data-reveal style="--d:0ms">
            <form method="GET" action="{{ $filterRoute }}" data-livewire-navigate>
                <div class="filter-grid">
                    <div class="filter-field" style="flex: 2 1 260px;">
                        <label for="filterSearch">Pencarian</label>
                        <input type="text" id="filterSearch" name="search" value="{{ request('search') }}"
                            class="form-control" placeholder="Cari tiket, judul, pelapor, atau lokasi...">
                    </div>
                    <div class="filter-field">
                        <label for="filterStatus">Status</label>
                        <select id="filterStatus" name="status" class="form-control">
                            <option value="">Semua Status</option>
                            @foreach ($statusList as $value => $label)
                                <option value="{{ $value }}"
                                    {{ strcasecmp((string) request('status'), (string) $value) === 0 ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="filterKecamatan">Kecamatan</label>
                        <select id="filterKecamatan" name="kecamatan" class="form-control">
                            <option value="">Semua Kecamatan</option>
                            @foreach ($kecamatanList as $kecamatan)
                                <option value="{{ $kecamatan }}"
                                    {{ strcasecmp((string) request('kecamatan'), (string) $kecamatan) === 0 ? 'selected' : '' }}>
                                    {{ $kecamatan }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @unless ($activeLayanan)
                        <div class="filter-field">
                            <label for="filterLayanan">Layanan</label>
                            <select id="filterLayanan" name="layanan" class="form-control">
                                <option value="">Semua Layanan</option>
                                @foreach ($layananList as $value => $label)
                                    <option value="{{ $value }}"
                                        {{ strcasecmp((string) request('layanan'), (string) $value) === 0 ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endunless
                    {{-- Tombol aksi dibuat satu baris sendiri agar tidak
                         terpotong saat layar menyempit. --}}
                    <div class="filter-field" style="flex: 1 1 100%; min-width: 0;">
                        {{-- Aksi filter juga area live agar tombol Reset muncul /
                             hilang tanpa reload setelah filter parsial. --}}
                        <div class="filter-actions" data-live-region="dinsos-laporan-actions"
                            style="flex-wrap: wrap; justify-content: flex-end;">
                            @if (request()->hasAny(['search', 'status', 'layanan', 'kecamatan']))
                                <a href="{{ $filterRoute }}" data-live-reset class="btn btn-light btn-pill"
                                    style="white-space: nowrap;">Reset</a>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- TABEL LAPORAN — area live: filter & pagination menukar bagian ini saja --}}
        <div class="card" data-live-region="dinsos-laporan" data-reveal style="--d:80ms">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h4 class="card-title mb-1">Daftar Laporan</h4>
                    <p class="mb-0 text-muted" style="font-size: .82rem;">
                        {{ $laporan->total() }} laporan ditemukan
                    </p>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Tiket</th>
                                <th>Judul</th>
                                <th>Layanan</th>
                                <th>Lokasi</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th class="col-aksi">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($laporan as $index => $item)
                                @php
                                    $pj = $item->detail_pjsrk;
                                    $kasus = $item->detail_kasus;
                                    $dampak = optional($pj)->tingkat_dampak;
                                    $dampakClass = match ($dampak) {
                                        'Berat' => 'badge-danger',
                                        'Sedang' => 'badge-warning',
                                        'Ringan' => 'badge-success',
                                        default => 'badge-light',
                                    };
                                    $jumlahFoto = $pj ? count($pj->foto_urls ?? []) : 0;
                                    $jenisPermasalahan = optional($pj)->jenis_permasalahan;
                                    $adaBadge = $dampak || $jenisPermasalahan || ($pj && $pj->rahasia) || $jumlahFoto > 0;

                                    $tanggalKasus = $kasus && !empty($kasus->tanggal)
                                        ? \Illuminate\Support\Carbon::parse($kasus->tanggal)
                                        : null;
                                    $adaJam = $tanggalKasus && !empty($kasus->waktu_kejadian);
                                    if ($adaJam) {
                                        $jam = \Illuminate\Support\Carbon::parse($kasus->waktu_kejadian);
                                        $tanggalKasus->setTime((int) $jam->format('H'), (int) $jam->format('i'));
                                    }
                                    // Waktu laporan masuk tersimpan dalam UTC (APP_TIMEZONE=UTC),
                                    // jadi dikonversi ke WIB agar sama dengan jam sebenarnya.
                                    $tanggalMasuk = $item->created_at
                                        ? \Illuminate\Support\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')
                                        : null;
                                    // Waktu kejadian bencana diisi manual dari aplikasi dan sudah
                                    // memakai jam lokal, jadi ditampilkan apa adanya.
                                    $kejadianLokal = $adaJam && ($item->layanan_pjsrk === 'pengaduan_bencana'
                                        || !empty(optional($pj)->jenis_bencana));
                                    $tanggalTampil = $kejadianLokal ? $tanggalKasus : ($tanggalMasuk ?? $tanggalKasus);
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $laporan->firstItem() + $index }}</td>
                                    <td class="col-ticket">
                                        <a href="{{ route('dinsos.laporan.show', $item->id_laporan) }}"
                                            wire:navigate>
                                            {{ $item->id_laporan }}
                                        </a>
                                    </td>
                                    <td>
                                        <div>{{ $item->judul_tampil }}</div>
                                        @if ($adaBadge)
                                            <div class="d-flex flex-wrap align-items-center"
                                                style="gap: 4px; margin-top: 4px;">
                                                @if ($dampak)
                                                    <span class="badge {{ $dampakClass }}"
                                                        title="Tingkat dampak bencana">{{ $dampak }}</span>
                                                @endif
                                                @if ($jenisPermasalahan)
                                                    <span class="badge badge-info"
                                                        title="Jenis permasalahan sosial">{{ $jenisPermasalahan }}</span>
                                                @endif
                                                @if ($pj && $pj->rahasia)
                                                    <span class="badge badge-warning"
                                                        title="Pelapor meminta identitas dirahasiakan">
                                                        <i class="fa fa-lock"></i> Rahasia
                                                    </span>
                                                @endif
                                                @if ($jumlahFoto > 0)
                                                    <span class="badge badge-light"
                                                        title="{{ $jumlahFoto }} foto dilampirkan">
                                                        <i class="fa fa-image"></i> {{ $jumlahFoto }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $item->layanan_label !== '-' ? $item->layanan_label : '-' }}</td>
                                    <td>
                                        @php
                                            $alamatLengkap = trim((string) optional($item->detail_pjsrk)->alamat);
                                        @endphp
                                        <div>{{ $item->kecamatan_tampil }}</div>
                                        @if ($alamatLengkap !== '' && $alamatLengkap !== $item->kecamatan_tampil)
                                            <small class="text-muted" title="{{ $alamatLengkap }}">
                                                {{ \Illuminate\Support\Str::limit($alamatLengkap, 40) }}
                                            </small>
                                        @endif
                                    </td>
                                    <td class="text-muted col-tanggal">
                                        <div>{{ optional($tanggalTampil)->format('d-m-Y') ?? '-' }}</div>
                                        <small
                                            title="{{ $adaJam ? 'Waktu kejadian' : 'Waktu laporan masuk' }}">
                                            {{ optional($tanggalTampil)->format('H:i') ?? '-' }} WIB
                                        </small>
                                    </td>
                                    <td>
                                        @include('backend.components.status-pill', ['status' => $item->status])
                                    </td>
                                    <td class="col-aksi">
                                        @php
                                            $bisaTolak = in_array($item->status, ['dikirim', 'diterima', 'diproses'], true);
                                        @endphp
                                        <div class="action-group action-group-nowrap">
                                            <a href="{{ route('dinsos.laporan.show', $item->id_laporan) }}"
                                                wire:navigate class="btn-action-icon" title="Lihat Detail Laporan"
                                                aria-label="Lihat Detail Laporan">
                                                <i class="fa fa-eye"></i>
                                            </a>

                                            @if (in_array($item->status, ['dikirim', 'diterima'], true))
                                                <form method="POST"
                                                    action="{{ route('dinsos.laporan.verifikasi', $item->id_laporan) }}"
                                                    data-confirm
                                                    data-confirm-title="Verifikasi Laporan?"
                                                    data-confirm-text="Laporan {{ $item->id_laporan }} akan diverifikasi dan dilanjutkan ke tahap penanganan."
                                                    data-confirm-btn="Ya, Verifikasi"
                                                    data-confirm-variant="primary">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit"
                                                        class="btn btn-instansi-primary btn-sm btn-pill">Verifikasi</button>
                                                </form>
                                            @elseif ($item->status === 'diproses')
                                                <form method="POST"
                                                    action="{{ route('dinsos.laporan.selesai', $item->id_laporan) }}"
                                                    data-confirm
                                                    data-confirm-title="Selesaikan Laporan?"
                                                    data-confirm-text="Laporan {{ $item->id_laporan }} akan ditandai selesai dan dipindahkan ke arsip."
                                                    data-confirm-btn="Ya, Selesai"
                                                    data-confirm-variant="primary">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit"
                                                        class="btn btn-hijau btn-sm btn-pill">Selesai</button>
                                                </form>
                                            @endif

                                            @if ($bisaTolak)
                                                <div class="dropdown">
                                                    <button type="button" class="btn-action-icon" data-toggle="dropdown"
                                                        data-boundary="window" aria-haspopup="true" aria-expanded="false"
                                                        title="Aksi lainnya" aria-label="Aksi lainnya">
                                                        <i class="fa fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right ppa-action-menu">
                                                        <a href="{{ route('dinsos.laporan.show', $item->id_laporan) }}"
                                                            wire:navigate class="dropdown-item">
                                                            <i class="fa fa-file-lines"></i> Buka Detail Lengkap
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                        <button type="button" class="dropdown-item text-danger js-reject"
                                                            data-action="{{ route('dinsos.laporan.tolak', $item->id_laporan) }}"
                                                            data-ticket="{{ $item->id_laporan }}">
                                                            <i class="fa fa-ban"></i> Tolak Laporan
                                                        </button>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fa fa-folder-open"></i></div>
                                            <p class="mb-0">Tidak ada laporan yang sesuai dengan filter.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($laporan->hasPages())
                    <div class="d-flex justify-content-center p-3">
                        {{ $laporan->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Tolak (selaras dengan gaya institusional Modal Tolak PPA di instansi.css) --}}
    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="tolak-modal-heading">
                        <span class="tolak-modal-icon" aria-hidden="true"><i class="fa fa-ban"></i></span>
                        <div>
                            <h5 class="modal-title mb-0" id="rejectModalLabel">Tolak Laporan PJSRK</h5>
                            <p class="tolak-modal-subtitle">Berikan alasan penolakan yang jelas untuk catatan arsip &amp; pelapor</p>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" id="rejectForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="tolak-summary-card">
                            <div class="tolak-summary-top">
                                <span class="tolak-meta-item">
                                    <span>No. Tiket:</span>
                                    <span class="tolak-id-chip" id="rejectTicketChip">-</span>
                                </span>
                            </div>
                            <p id="rejectDescription" class="tolak-archive-note">
                                <i class="fa fa-circle-info mt-1"></i>
                                <span>Laporan yang ditolak tetap tersimpan dalam arsip untuk jejak audit layanan Dinsos.</span>
                            </p>
                        </div>
                        <div class="tolak-form-card">
                            <label class="tolak-field-label" for="rejectReasonInput">
                                <span>Alasan Penolakan</span>
                                <span class="tolak-badge-required">Wajib diisi</span>
                            </label>
                            <textarea id="rejectReasonInput" name="alasan_penolakan" class="form-control" rows="4" required maxlength="1000"
                                placeholder="Contoh: Laporan tidak sesuai dengan kewenangan layanan Dinsos atau data belum lengkap."></textarea>
                            <small class="tolak-field-hint">Maksimal 1.000 karakter. Alasan akan dicatat pada status laporan.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-pill" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-pill">
                            <i class="fa fa-ban"></i> Tolak Laporan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        #rejectModal {
            z-index: 1060;
        }
    </style>
@endpush

@push('scripts')
    <script>
        // Skrip ini bisa dieksekusi ulang oleh Livewire (soft navigation) dan
        // baris tabel ditukar oleh live filter, jadi listener dipasang sekali
        // (delegasi pada document) dan selalu mencari elemen terbaru.
        (function() {
            'use strict';

            function ambilModal() {
                var modalEl = document.getElementById('rejectModal');
                if (!modalEl) return null;

                // Modal dipindah ke <body> agar tidak terkurung di dalam
                // #main-wrapper/.content-body yang memiliki overflow dan stacking
                // context sendiri (penyebab modal terpotong atau tertimpa lapisan).
                if (modalEl.parentElement !== document.body) {
                    document.body.appendChild(modalEl);
                }

                return modalEl;
            }

            ambilModal();

            if (!window.__dinsosRejectBound) {
                window.__dinsosRejectBound = true;

                // Tombol "Tolak" pada setiap baris laporan (termasuk baris baru
                // hasil live filter) — fase capture agar data-api tema tidak
                // membuka modal sebelum form.action diperbarui.
                document.addEventListener('click', function(event) {
                    if (!event.target || typeof event.target.closest !== 'function') return;

                    var button = event.target.closest('.js-reject');
                    if (!button) return;

                    event.preventDefault();
                    event.stopPropagation();

                    var modalEl = ambilModal();
                    var form = document.getElementById('rejectForm');
                    var ticketChip = document.getElementById('rejectTicketChip');
                    if (!modalEl || !form) return;

                    form.action = button.dataset.action;
                    if (ticketChip) {
                        ticketChip.textContent = button.dataset.ticket || '-';
                    }

                    // Dibuka manual supaya tidak bergantung pada data-api tema.
                    var $modal = window.jQuery ? window.jQuery(modalEl) : null;
                    if ($modal && typeof $modal.modal === 'function') {
                        $modal.modal('show');
                    }
                }, true);

                var $doc = window.jQuery ? window.jQuery(document) : null;
                if ($doc) {
                    $doc.on('hidden.bs.modal.dinsosReject', '#rejectModal', function() {
                        var form = document.getElementById('rejectForm');
                        if (!form) return;
                        form.reset();
                        form.removeAttribute('action');
                    });
                }
            }
        })();
    </script>
@endpush
