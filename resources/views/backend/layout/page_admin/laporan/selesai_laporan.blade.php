@extends('backend.layout.admin_layout')
@section('admin')
    <div class="container-fluid">
        @include('backend.components.alerts')

        @include('backend.components.page-header', [
            'title' => 'Arsip Laporan',
            'subtitle' => 'Arsip permanen laporan yang telah selesai ditangani atau ditolak',
            'icon' => 'fa-circle-check',
        ])

        {{-- Filter server-side: otomatis diterapkan lewat live filter. --}}
        <div class="filter-bar mb-4">
            <form method="GET" action="{{ route('selesai') }}" data-livewire-navigate data-live-debounce="300">
                <div class="filter-grid">
                    <div class="filter-field" style="flex: 2 1 260px;">
                        <label for="searchNama">Cari Pelapor / No. Tiket</label>
                        <input type="text" id="searchNama" name="search" value="{{ request('search') }}"
                            class="form-control" placeholder="Cari nama pelapor atau nomor tiket...">
                    </div>
                    <div class="filter-field">
                        <label for="filterStatusArsip">Status Arsip</label>
                        <select id="filterStatusArsip" name="status" class="form-control">
                            <option value="selesai" {{ ($statusFilter ?? 'selesai') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak" {{ ($statusFilter ?? 'selesai') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                            <option value="semua" {{ ($statusFilter ?? 'selesai') === 'semua' ? 'selected' : '' }}>Semua Arsip</option>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="filterKategori">Kategori</label>
                        <select id="filterKategori" name="kategori" class="form-control">
                            <option value="">Semua Kategori</option>
                            @foreach (array_merge(\App\Models\Laporan::PPA_CATEGORIES, ['unset']) as $kategori)
                                <option value="{{ $kategori }}"
                                    {{ request('kategori') === $kategori ? 'selected' : '' }}>{{ $kategori === 'unset' ? 'Belum Diklasifikasi' : $kategori }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-field" style="flex: 1 1 100%; min-width: 0;">
                        {{-- Area live terpisah agar tombol Reset ikut diperbarui
                             setelah filter parsial tanpa reload. --}}
                        <div class="filter-actions" data-live-region="ppa-laporan-selesai-actions"
                            style="flex-wrap: wrap; justify-content: flex-end;">
                            @if (request()->hasAny(['search', 'kategori']) || ($statusFilter ?? 'selesai') !== 'selesai')
                                <a href="{{ route('selesai') }}" data-live-reset class="btn btn-light btn-pill"
                                    style="white-space: nowrap;">Reset</a>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- Area live: filter menukar bagian ini saja (tanpa reload) --}}
        <div class="card" data-live-region="ppa-laporan-selesai">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <h4 class="card-title mb-0">Arsip Laporan</h4>
                <span class="badge badge-primary">{{ $laporan->count() }} laporan</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="laporanTable" class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Laporan</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Tanggal Laporan</th>
                                <th>Nama Pelapor</th>
                                <th>Nama Penerima</th>
                                <th>Nama Terlapor</th>
                                <th class="col-aksi">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($laporan as $index => $data)
                                @php
                                    $rujukanTerakhir = ($data->rujukan && $data->rujukan->count() > 0) ? $data->rujukan->first() : null;
                                @endphp
                                <tr>
                                    <th>{{ $index + 1 }}</th>
                                    <td class="col-ticket">{{ $data->id_laporan }}</td>
                                    <td>{{ $data->kategori != 'unset' ? $data->kategori : '-' }}</td>
                                    <td>
                                        @include('backend.components.status-pill', ['status' => $data->status])
                                        @if ($rujukanTerakhir)
                                            <div class="mt-1">
                                                <small class="text-muted d-block" style="font-size: .74rem;">
                                                    <i class="fas fa-share-square mr-1"></i>Dirujuk ({{ $data->rujukan->count() }})
                                                </small>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="col-tanggal">
                                        <div>{{ $data->created_at->format('d-m-Y') }}</div>
                                        <small class="text-muted">{{ $data->created_at->format('H:i') }} WIB</small>
                                    </td>
                                    <td>{{ $data->detail_pelapor->nama ?? '-' }}</td>
                                    <td>{{ $data->detail_penerima_manfaat->nama ?? '-' }}</td>
                                    <td>{{ $data->detail_terlapor->nama ?? '-' }}</td>
                                    <td class="col-aksi">
                                        <div class="action-group action-group-nowrap">
                                            <button type="button" class="btn btn-instansi-soft btn-pill btn-sm"
                                                title="Preview Laporan" onclick="showPreview('{{ $data->id_laporan }}')">
                                                <i class="fas fa-eye"></i> Preview
                                            </button>
                                            @if ($rujukanTerakhir && ! Auth::user()->isAdminDinsos())
                                                <a href="{{ route('laporan.rujukan.surat', [$data->id_laporan, $rujukanTerakhir->id]) }}"
                                                    target="_blank" rel="noopener"
                                                    class="btn btn-action-icon"
                                                    title="Cetak Surat Rujukan"
                                                    aria-label="Cetak Surat Rujukan {{ $data->id_laporan }}">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fa fa-folder-open"></i></div>
                                            <p class="mb-0">Belum ada laporan selesai.</p>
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

    {{-- Modal Preview Laporan --}}
    <div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-labelledby="previewModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="previewModalLabel">Preview Laporan</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="modalContent">
                    {{-- Content akan dimuat via AJAX --}}
                    <div class="empty-state">
                        <div class="empty-icon"><i class="fa fa-spinner"></i></div>
                        <p>Memuat data laporan...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-pill" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    {{-- JavaScript untuk Modal --}}
    <script>
        // Filter dijalankan server-side lewat live filter, sehingga DataTables
        // tidak lagi dipakai di halaman ini. Fungsi tetap global karena dipanggil
        // dari atribut onclick pada baris tabel.
        function showPreview(laporanId) {
            // Tampilkan modal
            $('#previewModal').modal('show');

            // Reset content dengan loading
            $('#modalContent').html(`
        <div class="text-center">
            <div class="spinner-border" role="status">
                <span class="sr-only">Loading...</span>
            </div>
            <p>Memuat data laporan...</p>
        </div>
    `);

            // Load content via AJAX
            $.ajax({
                url: '/laporan/preview/' + laporanId,
                type: 'GET',
                success: function(response) {
                    $('#modalContent').html(response);
                },
                error: function(xhr, status, error) {
                    $('#modalContent').html(`
                <div class="alert alert-danger">
                    <h5>Error!</h5>
                    <p>Gagal memuat data laporan. Silakan coba lagi.</p>
                </div>
            `);
                }
            });
        }
    </script>
@endpush
