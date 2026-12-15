@extends('backend.layout.admin_layout')
@section('admin')
    <div class="container-fluid">
        @include('backend.components.alerts')

        @include('backend.components.page-header', [
            'title' => 'Laporan Belum Selesai',
            'subtitle' => 'Laporan masuk (dikirim), diterima, diproses, dan dirujuk yang menunggu penyelesaian',
            'icon' => 'fa-clipboard-list',
        ])

        {{-- Filter server-side: otomatis diterapkan lewat live filter. --}}
        <div class="filter-bar mb-4">
            <form method="GET" action="{{ route('laporan_proses') }}" data-livewire-navigate data-live-debounce="300">
                <div class="filter-grid">
                    <div class="filter-field" style="flex: 2 1 280px;">
                        <label for="searchNama">Cari Pelapor / No. Tiket</label>
                        <input type="text" id="searchNama" name="search" value="{{ request('search') }}"
                            class="form-control" placeholder="Cari nama pelapor atau nomor tiket...">
                    </div>
                    <div class="filter-field">
                        <label for="filterStatus">Status</label>
                        <select id="filterStatus" name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="dikirim" {{ request('status') === 'dikirim' ? 'selected' : '' }}>
                                Dikirim
                            </option>
                            <option value="diterima" {{ request('status') === 'diterima' ? 'selected' : '' }}>
                                Diterima
                            </option>
                            <option value="diproses" {{ request('status') === 'diproses' ? 'selected' : '' }}>
                                Diproses
                            </option>
                            <option value="dirujuk" {{ request('status') === 'dirujuk' ? 'selected' : '' }}>
                                Dirujuk
                            </option>
                        </select>
                    </div>
                    <div class="filter-field" style="flex: 1 1 100%; min-width: 0;">
                        {{-- Area live terpisah agar tombol Reset ikut diperbarui
                             setelah filter parsial tanpa reload. --}}
                        <div class="filter-actions" data-live-region="ppa-laporan-proses-actions"
                            style="flex-wrap: wrap; justify-content: flex-end;">
                            @if (request()->hasAny(['search', 'status']))
                                <a href="{{ route('laporan_proses') }}" data-live-reset class="btn btn-light btn-pill"
                                    style="white-space: nowrap;">Reset</a>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- Area live: filter & polling menukar bagian ini saja (tanpa reload) --}}
        <div class="card" data-live-region="ppa-laporan-proses">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h4 class="card-title mb-0">Daftar Laporan</h4>
                    <p class="mb-0 text-muted" style="font-size: .8rem;">Diperbarui otomatis tiap 10 detik</p>
                </div>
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
                                    $isDinsos = Auth::user()->isAdminDinsos();
                                @endphp
                                <tr>
                                    <th>{{ $index + 1 }}</th>
                                    <td class="col-ticket">{{ $data->id_laporan }}</td>
                                    <td>{{ $data->kategori != 'unset' ? $data->kategori : '-' }}</td>
                                    <td>
                                        @include('backend.components.status-pill', ['status' => $data->status])
                                        @if ($rujukanTerakhir)
                                            <div class="mt-1">
                                                <small class="text-muted d-block" style="font-size: .74rem; line-height: 1.25;">
                                                    <i class="fas fa-share-square mr-1"></i>{{ $data->rujukan->count() }} rujukan:
                                                    {{ \Illuminate\Support\Str::limit($rujukanTerakhir->instansi_tujuan, 28) }}
                                                </small>
                                                @unless ($isDinsos)
                                                    <a href="{{ route('laporan.rujukan.surat', [$data->id_laporan, $rujukanTerakhir->id]) }}"
                                                        target="_blank" rel="noopener"
                                                        class="d-inline-block mt-1"
                                                        style="font-size: .72rem; font-weight: 600; color: #059652;">
                                                        <i class="fas fa-print mr-1"></i>Cetak Surat
                                                        @if ($rujukanTerakhir->hasBukti())
                                                            <span class="badge badge-success ml-1" style="font-size: .64rem;">Bukti</span>
                                                        @endif
                                                    </a>
                                                @endunless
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
                                            {{-- Preview cepat via modal AJAX --}}
                                            <button type="button" class="btn btn-action-icon preview-btn"
                                                data-id="{{ $data->id_laporan }}"
                                                title="Preview Laporan"
                                                aria-label="Preview Laporan {{ $data->id_laporan }}">
                                                <i class="fas fa-eye"></i>
                                            </button>

                                            {{-- Aksi utama kontekstual sesuai status (1 baris rapi, tanpa tombol disabled pudar) --}}
                                            @if ($data->status === 'dikirim')
                                                <form id="terima-form-{{ $data->id_laporan }}"
                                                    action="{{ route('laporan.terima', $data->id_laporan) }}"
                                                    method="POST" class="terima-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="button" class="btn btn-warning btn-pill btn-sm terima-btn"
                                                        data-id="{{ $data->id_laporan }}"
                                                        data-nama="{{ $data->detail_pelapor->nama ?? 'Tanpa Nama' }}"
                                                        title="Terima Laporan">
                                                        Terima
                                                    </button>
                                                </form>
                                            @elseif ($data->status === 'diterima')
                                                <form action="{{ route('laporan.proseskan', $data->id_laporan) }}"
                                                    method="POST" class="proses-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="btn btn-instansi-primary btn-pill btn-sm"
                                                        title="Proses & Edit Laporan">Proses</button>
                                                </form>
                                            @elseif ($data->status === 'diproses')
                                                <form action="{{ route('laporan.proseskan', $data->id_laporan) }}"
                                                    method="POST" class="proses-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="btn btn-instansi-primary btn-pill btn-sm"
                                                        title="Proses & Edit Laporan">Proses</button>
                                                </form>
                                                <form id="selesai-form-{{ $data->id_laporan }}"
                                                    action="{{ route('laporan.selesai', $data->id_laporan) }}"
                                                    method="POST" class="selesai-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="button" class="btn btn-hijau btn-pill btn-sm selesai-btn"
                                                        data-id="{{ $data->id_laporan }}"
                                                        data-nama="{{ $data->detail_pelapor->nama ?? 'Tanpa Nama' }}"
                                                        title="Tandai Laporan Selesai">
                                                        Selesai
                                                    </button>
                                                </form>
                                            @elseif ($data->status === 'dirujuk')
                                                <form id="selesai-form-{{ $data->id_laporan }}"
                                                    action="{{ route('laporan.selesai', $data->id_laporan) }}"
                                                    method="POST" class="selesai-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="button" class="btn btn-hijau btn-pill btn-sm selesai-btn"
                                                        data-id="{{ $data->id_laporan }}"
                                                        data-nama="{{ $data->detail_pelapor->nama ?? 'Tanpa Nama' }}"
                                                        title="Tandai Laporan Selesai">
                                                        Selesai
                                                    </button>
                                                </form>
                                                @unless ($isDinsos)
                                                    <button type="button" class="btn btn-instansi-soft btn-pill btn-sm rujuk-btn"
                                                        title="Tambah Rujukan Paralel"
                                                        data-id="{{ $data->id_laporan }}"
                                                        data-nama="{{ $data->detail_pelapor->nama ?? 'Tidak Diketahui' }}"
                                                        data-status="{{ $data->status }}"
                                                        data-action="{{ route('laporan.rujuk', $data->id_laporan) }}">
                                                        + Rujuk
                                                    </button>
                                                @endunless
                                            @endif

                                            {{-- Menu aksi sekunder (⋮) agar kolom Aksi selalu ringkas 1 baris --}}
                                            @unless ($isDinsos)
                                                <div class="dropdown ppa-action-dropdown">
                                                    <button type="button" class="btn btn-action-icon"
                                                        data-toggle="dropdown" data-boundary="window"
                                                        aria-haspopup="true" aria-expanded="false"
                                                        title="Aksi Lainnya"
                                                        aria-label="Aksi Lainnya untuk {{ $data->id_laporan }}">
                                                        <i class="fas fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right ppa-action-menu">
                                                        @if (in_array($data->status, ['dikirim', 'dirujuk'], true))
                                                            <form action="{{ route('laporan.proseskan', $data->id_laporan) }}"
                                                                method="POST" class="proses-form">
                                                                @csrf
                                                                @method('PUT')
                                                                <button type="submit" class="dropdown-item">
                                                                    <i class="fas fa-pen-to-square text-primary"></i>
                                                                    <span>Proses &amp; Edit Data</span>
                                                                </button>
                                                            </form>
                                                        @endif

                                                        @if ($data->status === 'diproses')
                                                            <button type="button" class="dropdown-item rujuk-btn"
                                                                data-id="{{ $data->id_laporan }}"
                                                                data-nama="{{ $data->detail_pelapor->nama ?? 'Tidak Diketahui' }}"
                                                                data-status="{{ $data->status }}"
                                                                data-action="{{ route('laporan.rujuk', $data->id_laporan) }}">
                                                                <i class="fas fa-share-from-square text-success"></i>
                                                                <span>Rujuk Eksternal</span>
                                                            </button>
                                                        @endif

                                                        @if ($rujukanTerakhir)
                                                            <a href="{{ route('laporan.rujukan.surat', [$data->id_laporan, $rujukanTerakhir->id]) }}"
                                                                target="_blank" rel="noopener"
                                                                class="dropdown-item">
                                                                <i class="fas fa-print text-success"></i>
                                                                <span>Cetak Surat Rujukan</span>
                                                            </a>
                                                        @endif

                                                        @if (in_array($data->status, ['dikirim', 'diterima', 'diproses'], true))
                                                            @if (in_array($data->status, ['dikirim', 'diproses'], true) || $rujukanTerakhir)
                                                                <div class="dropdown-divider"></div>
                                                            @endif
                                                            <button type="button" class="dropdown-item text-danger tolak-btn"
                                                                data-id="{{ $data->id_laporan }}"
                                                                data-nama="{{ $data->detail_pelapor->nama ?? 'Tanpa Nama' }}"
                                                                data-action="{{ route('laporan.tolak', $data->id_laporan) }}">
                                                                <i class="fas fa-ban"></i>
                                                                <span>Tolak Laporan</span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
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
            </div>
        </div>
    </div>

    {{-- Modal Preview Laporan --}}
    <div class="modal fade" id="previewModalProses" tabindex="-1" role="dialog"
        aria-labelledby="previewModalProsesLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="previewModalProsesLabel">Preview Laporan</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="modalContentProses">
                    <div class="text-center py-4">
                        <div class="spinner-border" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <p class="mt-2 mb-0">Memuat data laporan...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-pill" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    @unless (Auth::user()->isAdminDinsos())
        {{-- Modal Form Rujukan Eksternal PPA (Opsi 1) --}}
        <div class="modal fade" id="rujukModalProses" tabindex="-1" role="dialog"
            aria-labelledby="rujukModalProsesLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form id="modalRujukForm" method="POST" action="" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <div class="rujuk-modal-heading">
                                <span class="rujuk-modal-icon">
                                    <i class="fas fa-share-from-square"></i>
                                </span>
                                <div>
                                    <h4 class="modal-title mb-0" id="rujukModalProsesLabel">Rujuk Laporan PPA</h4>
                                    <p class="rujuk-modal-subtitle">Koordinasi layanan lanjutan ke instansi eksternal</p>
                                </div>
                            </div>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="rujuk-summary-card">
                                <div class="rujuk-summary-top">
                                    <span class="rujuk-meta-item">
                                        <strong>ID Laporan:</strong>
                                        <span id="rujukInfoId" class="rujuk-id-chip">-</span>
                                    </span>
                                    <span class="rujuk-meta-item">
                                        <strong>Pelapor:</strong>
                                        <span id="rujukInfoNama">-</span>
                                    </span>
                                </div>
                                <p class="rujuk-privacy-note">
                                    <i class="fas fa-shield-halved"></i>
                                    <span>Rujukan eksternal PPA bersifat privat dan tidak dibagikan ke panel Dinas Sosial.</span>
                                </p>
                            </div>

                            <div id="rujukModalError" class="alert alert-danger d-none py-2 px-3 mb-3" style="font-size: .84rem; border-radius: 10px;"></div>

                            <div class="rujuk-form-card">
                                <div class="rujuk-grid-2 rujuk-field">
                                    <div>
                                        <label class="rujuk-field-label" for="rujukInstansiTujuan">
                                            <span>Instansi Tujuan <span class="text-danger">*</span></span>
                                        </label>
                                        <select id="rujukInstansiTujuan" name="instansi_tujuan" class="form-control" required>
                                            <option value="">-- Pilih Instansi Tujuan --</option>
                                            @foreach (\App\Models\RujukanLaporan::INSTANSI_TUJUAN_OPTIONS as $instansi)
                                                <option value="{{ $instansi }}">{{ $instansi }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="rujuk-field-label" for="rujukJenisLayanan">
                                            <span>Jenis Layanan Rujukan <span class="text-danger">*</span></span>
                                        </label>
                                        <select id="rujukJenisLayanan" name="jenis_layanan" class="form-control" required>
                                            <option value="">-- Pilih Jenis Layanan --</option>
                                            @foreach (\App\Models\RujukanLaporan::JENIS_LAYANAN_OPTIONS as $layanan)
                                                <option value="{{ $layanan }}">{{ $layanan }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="rujuk-field d-none" id="rujukInstansiLainnyaGroup">
                                    <label class="rujuk-field-label" for="rujukInstansiLainnya">
                                        <span>Nama Instansi Tujuan Lainnya <span class="text-danger">*</span></span>
                                    </label>
                                    <input type="text" id="rujukInstansiLainnya" name="instansi_lainnya"
                                        class="form-control" maxlength="150"
                                        placeholder="Contoh: Kejaksaan Negeri / Klinik Mitra / Lembaga Pendamping">
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="rujukNomorSurat">
                                        <span>Nomor Surat Rujukan</span>
                                        <span class="rujuk-badge-optional">Otomatis bila kosong</span>
                                    </label>
                                    <input type="text" id="rujukNomorSurat" name="nomor_surat"
                                        class="form-control" maxlength="100"
                                        placeholder="Kosongkan untuk nomor draf otomatis atau isi nomor SRIKANDI (mis. 463/124/UPTD-PPA/XI/2026)">
                                    <span class="rujuk-field-hint">Bila dikosongkan, sistem menerbitkan nomor draf otomatis pada Surat Pengantar Rujukan.</span>
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="rujukRingkasanSurat">
                                        <span>Ringkasan Kasus untuk Surat Rujukan</span>
                                        <span class="rujuk-badge-optional">Tampil di Surat A4/PDF</span>
                                    </label>
                                    <textarea id="rujukRingkasanSurat" name="ringkasan_rujukan" rows="2"
                                        class="form-control" maxlength="3000"
                                        placeholder="Opsional. Kosongkan untuk memakai ringkasan kronologi kasus secara otomatis pada surat pengantar."></textarea>
                                    <span class="rujuk-field-hint">Dicetak di Surat Pengantar Rujukan ke instansi tujuan (terpisah dari catatan internal).</span>
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="rujukCatatanPetugas">
                                        <span>Catatan Internal Petugas</span>
                                        <span class="rujuk-badge-private">
                                            <i class="fas fa-lock"></i> Privat Admin PPA
                                        </span>
                                    </label>
                                    <textarea id="rujukCatatanPetugas" name="catatan_petugas" rows="3"
                                        class="form-control" maxlength="2000"
                                        placeholder="Ringkasan koordinasi, kontak PIC instansi tujuan, atau hasil asesmen internal..."></textarea>
                                    <span class="rujuk-field-hint">Hanya terlihat di Web Admin PPA; tidak dicetak di surat keluar dan tidak dikirim ke pelapor.</span>
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="rujukPesanPelapor">
                                        <span>Pesan / Arahan untuk Pelapor</span>
                                        <span class="rujuk-badge-mobile">
                                            <i class="fas fa-mobile-screen-button"></i> Tampil di Mobile
                                        </span>
                                    </label>
                                    <textarea id="rujukPesanPelapor" name="pesan_pelapor" rows="2"
                                        class="form-control" maxlength="1000"
                                        placeholder="Contoh: Petugas kami akan mendampingi jadwal visum pada hari kerja berikutnya."></textarea>
                                    <span class="rujuk-field-hint">Disertakan pada notifikasi dan kartu Informasi Rujukan di aplikasi mobile pelapor.</span>
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="rujukFileBukti">
                                        <span>Lampiran Bukti Rujukan / Tanda Terima</span>
                                        <span class="rujuk-badge-optional">Opsional · PDF/JPG/PNG ≤ 5 MB</span>
                                    </label>
                                    <input type="file" id="rujukFileBukti" name="file_bukti"
                                        class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                                    <span class="rujuk-field-hint">Scan surat bertanda tangan/stempel atau tanda terima mitra. Dapat juga disusulkan nanti melalui menu Preview Laporan.</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-pill px-4" data-dismiss="modal">Batal</button>
                            <button type="submit" id="btnSubmitRujuk" class="btn btn-instansi-primary btn-pill px-4">
                                <i class="fas fa-paper-plane mr-1"></i> Simpan Rujukan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal Tolak Laporan PPA (Pengganti Hapus Permanen) --}}
        <div class="modal fade" id="tolakModalProses" tabindex="-1" role="dialog"
            aria-labelledby="tolakModalProsesLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form id="modalTolakForm" method="POST" action="">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <div class="tolak-modal-heading">
                                <span class="tolak-modal-icon">
                                    <i class="fas fa-ban"></i>
                                </span>
                                <div>
                                    <h4 class="modal-title mb-0" id="tolakModalProsesLabel">Tolak Laporan PPA</h4>
                                    <p class="tolak-modal-subtitle">Catat alasan penolakan sebagai arsip audit resmi</p>
                                </div>
                            </div>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="tolak-summary-card">
                                <div class="tolak-summary-top">
                                    <span class="tolak-meta-item">
                                        <strong>ID Laporan:</strong>
                                        <span id="tolakInfoId" class="tolak-id-chip">-</span>
                                    </span>
                                    <span class="tolak-meta-item">
                                        <strong>Pelapor:</strong>
                                        <span id="tolakInfoNama">-</span>
                                    </span>
                                </div>
                                <p class="tolak-archive-note">
                                    <i class="fas fa-shield-halved mt-1"></i>
                                    <span>Laporan yang ditolak tidak dihapus permanen agar jejak audit dan nomor tiket pelapor tetap terjaga.</span>
                                </p>
                            </div>

                            <div id="tolakModalError" class="alert alert-danger d-none py-2 px-3 mb-3" style="font-size: .84rem; border-radius: 10px;"></div>

                            <div class="tolak-form-card">
                                <label class="tolak-field-label" for="tolakAlasanInput">
                                    <span>Alasan Penolakan <span class="text-danger">*</span></span>
                                    <span class="tolak-badge-required">Wajib Diisi</span>
                                </label>
                                <textarea id="tolakAlasanInput" name="alasan_penolakan" rows="4"
                                    class="form-control" required maxlength="1000"
                                    placeholder="Contoh: Laporan duplikat dengan tiket sebelumnya / laporan iseng (spam) / di luar kewenangan UPTD PPA."></textarea>
                                <span class="tolak-field-hint">
                                    Laporan yang ditolak akan dipindahkan ke Arsip Laporan (Status Ditolak) dan tidak akan masuk ke statistik Rekapan PPA.
                                </span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-pill px-4" data-dismiss="modal">Batal</button>
                            <button type="submit" id="btnSubmitTolak" class="btn btn-danger btn-pill px-4">
                                <i class="fas fa-ban mr-1"></i> Tolak Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endunless
@endsection

@push('scripts')

    <script>
        // Skrip halaman dapat dieksekusi ulang oleh Livewire (soft navigation),
        // jadi deklarasi dibungkus IIFE dan handler delegasi diberi namespace
        // agar tidak menumpuk. Baris tabel juga ditukar oleh live filter/polling,
        // sehingga aksi baris memakai delegasi di document.
        (function() {
            'use strict';

            var $ = window.jQuery;
            if (!$) return;

            // Catatan penting: admin_layout memuat @stack('scripts') SEBELUM global.min.js
            // (yang menimpa window.jQuery dengan jQuery + Bootstrap .modal). Karena itu
            // pemanggilan plugin Bootstrap (seperti .modal()) WAJIB memakai window.jQuery
            // saat runtime, bukan referensi closure lama.
            function getActiveJq() {
                return window.jQuery || window.$;
            }

            function toggleModal(selector, action) {
                var $active = getActiveJq();
                if ($active && $active.fn && typeof $active.fn.modal === 'function') {
                    $active(selector).modal(action);
                    return;
                }

                // Fallback DOM jika plugin Bootstrap modal belum terpasang
                var el = document.querySelector(selector);
                if (!el) return;
                if (action === 'show') {
                    el.classList.add('show');
                    el.style.display = 'block';
                    el.removeAttribute('aria-hidden');
                    document.body.classList.add('modal-open');
                } else {
                    el.classList.remove('show');
                    el.style.display = 'none';
                    el.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                }
            }

            function showMessage(message, type, extraActionHtml) {
                var $active = getActiveJq();
                var alertClass = type === 'success' ? 'alert-custom-success' : 'alert-danger';
                var alert = $active('<div class="alert ppa-flash-alert ' + alertClass + ' alert-dismissible fade show d-flex flex-wrap align-items-center justify-content-between" role="alert" style="gap: 8px;">' +
                    '<div class="d-flex flex-wrap align-items-center" style="gap: 10px;">' +
                    '<span>' + $active('<div>').text(message).html() + '</span>' +
                    (extraActionHtml || '') +
                    '</div>' +
                    '<button type="button" class="close position-static ml-auto" data-dismiss="alert" aria-label="Close">' +
                    '<span aria-hidden="true">&times;</span>' +
                    '</button>' +
                    '</div>');

                // Hapus hanya flash alert halaman, jangan hapus alert di dalam modal
                $active('.container-fluid > .alert.ppa-flash-alert').remove();

                // Add new alert at the top
                $active('.container-fluid').prepend(alert);

                // Auto hide (lebih lama bila ada tombol cetak surat)
                var duration = extraActionHtml ? 15000 : 5000;
                setTimeout(function() {
                    if (typeof alert.alert === 'function') {
                        alert.alert('close');
                    } else {
                        alert.remove();
                    }
                }, duration);
            }

            // Fungsi helper
            function updateRowNumbers() {
                $('#laporanTable tbody tr').each(function(index) {
                    $(this).find('th:first').text(index + 1);
                });
            }

            // Membuka Modal Form Rujukan Eksternal PPA
            function openRujukModal(id, nama, actionUrl, status) {
                var $active = getActiveJq();
                var form = $active('#modalRujukForm');
                if (!form.length) return;

                form[0].reset();
                form.attr('action', actionUrl);
                $active('#rujukInfoId').text(id);
                $active('#rujukInfoNama').text(nama);
                $active('#rujukModalProsesLabel').text(
                    status === 'dirujuk' ? 'Tambah Rujukan Paralel' : 'Rujuk Laporan PPA'
                );
                $active('#rujukInstansiLainnyaGroup').addClass('d-none');
                $active('#rujukInstansiLainnya').prop('required', false);
                $active('#rujukModalError').addClass('d-none').text('');
                $active('#btnSubmitRujuk').prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Simpan Rujukan');

                toggleModal('#rujukModalProses', 'show');
            }

            $(document).off('change.ppaRujukInstansi').on('change.ppaRujukInstansi', '#rujukInstansiTujuan', function() {
                var $active = getActiveJq();
                var isLainnya = $active(this).val() === 'Instansi Lainnya';
                $active('#rujukInstansiLainnyaGroup').toggleClass('d-none', !isLainnya);
                $active('#rujukInstansiLainnya').prop('required', isLainnya);
                if (!isLainnya) {
                    $active('#rujukInstansiLainnya').val('');
                }
            });

            $(document).off('submit.ppaModalRujukForm').on('submit.ppaModalRujukForm', '#modalRujukForm', function(e) {
                e.preventDefault();

                var $active = getActiveJq();
                var form = $active(this);
                var url = form.attr('action');
                var submitBtn = $active('#btnSubmitRujuk');
                var errorBox = $active('#rujukModalError');
                var formData = new FormData(form[0]);

                errorBox.addClass('d-none').text('');
                submitBtn.prop('disabled', true).text('Menyimpan...');

                $active.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $active('meta[name="csrf-token"]').attr('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        submitBtn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Simpan Rujukan');
                        if (response.success) {
                            toggleModal('#rujukModalProses', 'hide');
                            var suratBtnHtml = '';
                            if (response.surat_url) {
                                suratBtnHtml = '<a href="' + response.surat_url + '" target="_blank" rel="noopener" class="btn btn-sm btn-light btn-pill font-weight-bold">' +
                                    '<i class="fas fa-print mr-1"></i> Cetak / Simpan Surat Rujukan</a>';
                            }
                            showMessage(response.message, 'success', suratBtnHtml);
                            if (window.sentraLiveRefresh) {
                                window.sentraLiveRefresh();
                            } else {
                                window.location.reload();
                            }
                        } else {
                            errorBox.removeClass('d-none').text(response.message || 'Gagal menyimpan rujukan.');
                        }
                    },
                    error: function(xhr) {
                        submitBtn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Simpan Rujukan');
                        var msg = 'Terjadi kesalahan. Silakan periksa isian rujukan Anda.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.errors) {
                                var firstKey = Object.keys(xhr.responseJSON.errors)[0];
                                if (firstKey && xhr.responseJSON.errors[firstKey].length) {
                                    msg = xhr.responseJSON.errors[firstKey][0];
                                }
                            } else if (xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                        }
                        errorBox.removeClass('d-none').text(msg);
                    }
                });
            });

            // Fungsi konfirmasi selesai dengan AJAX
            function confirmSelesaiAjax(id, nama, button) {
                window.sentraConfirm({
                    title: 'Selesaikan Laporan?',
                    text: 'Laporan atas nama ' + nama + ' akan ditandai selesai dan dipindahkan ke arsip.',
                    variant: 'primary',
                    confirmText: 'Ya, Selesai',
                    cancelText: 'Batal'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        var form = $('#selesai-form-' + id);
                        var url = form.attr('action');
                        var row = button.closest('tr');
                        var formData = new FormData(form[0]);

                        button.prop('disabled', true).text('Processing..');

                        $.ajax({
                            url: url,
                            type: 'POST',
                            data: formData,
                            processData: false,
                            contentType: false,
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            success: function(response) {
                                if (response.success) {
                                    // Hapus row dari tabel karena laporan sudah selesai
                                    row.fadeOut(300, function() {
                                        $(this).remove();
                                        updateRowNumbers();
                                    });

                                    showMessage(response.message, 'success');
                                } else {
                                    button.prop('disabled', false).text('Selesai');
                                    showMessage(response.message || 'Terjadi kesalahan', 'error');
                                }
                            },
                            error: function(xhr, status, error) {
                                button.prop('disabled', false).text('Selesai');

                                var errorMessage = 'Terjadi kesalahan. Silakan coba lagi.';
                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    errorMessage = xhr.responseJSON.message;
                                }

                                showMessage(errorMessage, 'error');
                                console.error('Error:', error);
                            }
                        });
                    }
                });
            }

            // Event listener untuk form proses - hanya redirect, tidak update status di tabel
            $(document).off('submit.ppaLaporanProses').on('submit.ppaLaporanProses', '.proses-form', function(e) {
                e.preventDefault();

                var form = $(this);
                var url = form.attr('action');
                var formData = new FormData(form[0]);
                var submitButton = form.find('button[type="submit"]');

                // Disable button dan ubah text
                submitButton.prop('disabled', true).text('Processing..');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        if (response.success && response.redirect_url) {
                            // Langsung redirect ke halaman edit tanpa update status di tabel
                            showMessage(response.message, 'success');
                            setTimeout(function() {
                                window.location.href = response.redirect_url;
                            }, 1000);
                        } else {
                            submitButton.prop('disabled', false).text('Proses');
                            showMessage(response.message || 'Terjadi kesalahan', 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        submitButton.prop('disabled', false).text('Proses');

                        var errorMessage = 'Terjadi kesalahan. Silakan coba lagi.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }

                        showMessage(errorMessage, 'error');
                        console.error('Error:', error);
                    }
                });
            });

            // Event listener untuk button preview cepat
            $(document).off('click.ppaLaporanPreview').on('click.ppaLaporanPreview', '.preview-btn', function(e) {
                e.preventDefault();
                var $active = getActiveJq();
                var id = $active(this).data('id');
                toggleModal('#previewModalProses', 'show');
                $active('#modalContentProses').html(
                    '<div class="text-center py-4"><div class="spinner-border" role="status"></div><p class="mt-2 mb-0">Memuat data laporan...</p></div>'
                );
                $active.ajax({
                    url: '/laporan/preview/' + id,
                    type: 'GET',
                    success: function(response) {
                        $active('#modalContentProses').html(response);
                    },
                    error: function() {
                        $active('#modalContentProses').html(
                            '<div class="alert alert-danger mb-0">Gagal memuat detail laporan. Silakan coba lagi.</div>'
                        );
                    }
                });
            });

            // Event listener untuk button terima (dikirim -> diterima)
            $(document).off('click.ppaLaporanTerima').on('click.ppaLaporanTerima', '.terima-btn', function(e) {
                e.preventDefault();
                if ($(this).prop('disabled')) return;

                var button = $(this);
                var id = button.data('id');
                var nama = button.data('nama');

                window.sentraConfirm({
                    title: 'Terima Laporan?',
                    text: 'Laporan dari ' + nama + ' (#' + id + ') akan diterima dan masuk ke tahap penanganan.',
                    variant: 'primary',
                    confirmText: 'Ya, Terima',
                    cancelText: 'Batal'
                }).then(function (result) {
                    if (!result.isConfirmed) return;

                    var form = $('#terima-form-' + id);
                    var formData = new FormData(form[0]);
                    button.prop('disabled', true).text('Menerima..');

                    $.ajax({
                        url: form.attr('action'),
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        success: function(response) {
                            if (response.success) {
                                showMessage(response.message, 'success');
                                if (window.sentraLiveRefresh) {
                                    window.sentraLiveRefresh();
                                } else {
                                    window.location.reload();
                                }
                            } else {
                                button.prop('disabled', false).text('Terima');
                                showMessage(response.message || 'Gagal menerima laporan', 'error');
                            }
                        },
                        error: function(xhr) {
                            button.prop('disabled', false).text('Terima');
                            var errorMessage = (xhr.responseJSON && xhr.responseJSON.message)
                                ? xhr.responseJSON.message
                                : 'Terjadi kesalahan. Silakan coba lagi.';
                            showMessage(errorMessage, 'error');
                        }
                    });
                });
            });

            // Event listener untuk button rujuk
            $(document).off('click.ppaLaporanRujuk').on('click.ppaLaporanRujuk', '.rujuk-btn', function(e) {
                e.preventDefault();

                if ($(this).prop('disabled')) return;

                var button = $(this);
                var id = button.data('id');
                var nama = button.data('nama');
                var actionUrl = button.data('action');
                var status = button.data('status');

                openRujukModal(id, nama, actionUrl, status);
            });

            // Event listener untuk button selesai
            $(document).off('click.ppaLaporanSelesai').on('click.ppaLaporanSelesai', '.selesai-btn', function(e) {
                e.preventDefault();

                if ($(this).prop('disabled')) return;

                var button = $(this);
                var id = button.data('id');
                var nama = button.data('nama');

                confirmSelesaiAjax(id, nama, button);
            });

            // Event listener untuk button tolak (buka modal alasan penolakan)
            $(document).off('click.ppaLaporanTolak').on('click.ppaLaporanTolak', '.tolak-btn', function(e) {
                e.preventDefault();

                var $active = getActiveJq();
                var button = $active(this);
                var form = $active('#modalTolakForm');
                if (!form.length) return;

                form[0].reset();
                form.attr('action', button.data('action'));
                $active('#tolakInfoId').text(button.data('id'));
                $active('#tolakInfoNama').text(button.data('nama'));
                $active('#tolakModalError').addClass('d-none').text('');
                $active('#btnSubmitTolak').prop('disabled', false).html('<i class="fas fa-ban mr-1"></i> Tolak Laporan');

                toggleModal('#tolakModalProses', 'show');
            });

            $(document).off('submit.ppaModalTolakForm').on('submit.ppaModalTolakForm', '#modalTolakForm', function(e) {
                e.preventDefault();

                var $active = getActiveJq();
                var form = $active(this);
                var submitBtn = $active('#btnSubmitTolak');
                var errorBox = $active('#tolakModalError');
                var formData = new FormData(form[0]);

                errorBox.addClass('d-none').text('');
                submitBtn.prop('disabled', true).text('Menyimpan...');

                $active.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $active('meta[name="csrf-token"]').attr('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        submitBtn.prop('disabled', false).html('<i class="fas fa-ban mr-1"></i> Tolak Laporan');
                        if (response.success) {
                            toggleModal('#tolakModalProses', 'hide');
                            showMessage(response.message, 'success');
                            if (window.sentraLiveRefresh) {
                                window.sentraLiveRefresh();
                            } else {
                                window.location.reload();
                            }
                        } else {
                            errorBox.removeClass('d-none').text(response.message || 'Gagal menolak laporan.');
                        }
                    },
                    error: function(xhr) {
                        submitBtn.prop('disabled', false).html('<i class="fas fa-ban mr-1"></i> Tolak Laporan');
                        var msg = 'Gagal menolak laporan. Periksa alasan penolakan Anda.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.errors && xhr.responseJSON.errors.alasan_penolakan) {
                                msg = xhr.responseJSON.errors.alasan_penolakan[0];
                            } else if (xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                        }
                        errorBox.removeClass('d-none').text(msg);
                    }
                });
            });

            // Polling ringan: cukup tukar area hasil lewat live filter (tanpa
            // reload). Timer lama dibersihkan agar tidak menumpuk saat navigasi.
            if (window.__ppaProsesPollTimer) {
                clearInterval(window.__ppaProsesPollTimer);
            }

            window.__ppaProsesPollTimer = setInterval(function() {
                if (!document.querySelector('[data-live-region="ppa-laporan-proses"]')) {
                    clearInterval(window.__ppaProsesPollTimer);
                    window.__ppaProsesPollTimer = null;
                    return;
                }

                // Jangan menukar DOM tabel saat petugas sedang membuka dropdown aksi atau modal
                if (document.querySelector('.ppa-action-dropdown.show, .modal.show')) {
                    return;
                }

                if (window.sentraLiveRefresh) {
                    window.sentraLiveRefresh();
                }
            }, 10000);
        })();
    </script>
@endpush
