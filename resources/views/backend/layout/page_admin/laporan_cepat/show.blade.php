@extends('backend.layout.admin_layout')

@section('title', 'Detail Laporan Cepat')

@section('admin')
    <div class="container-fluid">
        @include('backend.components.alerts')

        @include('backend.components.page-header', [
            'title' => 'Detail Laporan Cepat',
            'subtitle' => 'Laporan ' . $laporan->id_laporan . ' — status ' . ucfirst($laporan->status),
            'icon' => 'fa-bolt',
            'actionUrl' => route('laporan_cepat'),
            'actionLabel' => 'Kembali',
            'actionIcon' => 'fa-arrow-left',
            'actionClass' => 'btn-instansi-soft btn-pill',
        ])

        {{-- Bar Aksi Operasional (sinkron dengan alur status Mobile & /laporan) --}}
        @if (in_array($laporan->status, ['dikirim', 'diterima', 'diproses', 'dirujuk'], true))
            <div class="card mb-4">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
                    <div>
                        <span class="mr-2 font-weight-bold">Tindak Lanjut Laporan Cepat:</span>
                        @include('backend.components.status-pill', ['status' => $laporan->status])
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        @if ($laporan->status === 'dikirim')
                            <form action="{{ route('laporan.terima', $laporan->id_laporan) }}" method="POST"
                                style="display:inline;">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="btn btn-warning btn-pill btn-sm">
                                    <i class="fa fa-check mr-1"></i> Terima Laporan
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('laporan.edit', $laporan->id_laporan) }}" wire:navigate
                            class="btn btn-instansi-primary btn-pill btn-sm">
                            <i class="fa fa-pen-to-square mr-1"></i> Proses &amp; Lengkapi Data
                        </a>

                        @if (in_array($laporan->status, ['diproses', 'dirujuk'], true))
                            <button type="button" class="btn btn-instansi-soft btn-pill btn-sm"
                                data-toggle="modal" data-target="#rujukModalCepat">
                                <i class="fa fa-share mr-1"></i> {{ $laporan->status === 'dirujuk' ? '+ Rujuk Paralel' : 'Rujuk' }}
                            </button>
                        @endif

                        @if (in_array($laporan->status, ['diproses', 'dirujuk'], true))
                            <form action="{{ route('laporan.selesai', $laporan->id_laporan) }}" method="POST"
                                style="display:inline;"
                                data-confirm
                                data-confirm-title="Selesaikan Laporan Cepat?"
                                data-confirm-text="Laporan {{ $laporan->id_laporan }} akan ditandai selesai dan dipindahkan ke arsip."
                                data-confirm-btn="Ya, Selesai"
                                data-confirm-variant="primary">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="btn btn-hijau btn-pill btn-sm">
                                    <i class="fa fa-circle-check mr-1"></i> Selesai
                                </button>
                            </form>
                        @endif

                        @if (in_array($laporan->status, ['dikirim', 'diterima', 'diproses'], true))
                            <button type="button" class="btn btn-outline-danger btn-pill btn-sm"
                                data-toggle="modal" data-target="#tolakModalCepat">
                                <i class="fa fa-ban mr-1"></i> Tolak
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                {{-- Reuse partial detail Laporan PPA existing agar tampilan dan
                     penanganan nilai kosong (penerima manfaat/terlapor) konsisten.
                     Partial ini juga dipakai modal preview di halaman Laporan. --}}
                @include('backend.layout.page_admin.laporan.preview_content', ['laporan' => $laporan])
            </div>
        </div>
    </div>

    @if (in_array($laporan->status, ['diproses', 'dirujuk'], true))
        {{-- Modal Form Rujukan Eksternal PPA untuk Laporan Cepat --}}
        <div class="modal fade" id="rujukModalCepat" tabindex="-1" role="dialog"
            aria-labelledby="rujukModalCepatLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form method="POST" action="{{ route('laporan.rujuk', $laporan->id_laporan) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <div class="rujuk-modal-heading">
                                <span class="rujuk-modal-icon">
                                    <i class="fas fa-share-from-square"></i>
                                </span>
                                <div>
                                    <h4 class="modal-title mb-0" id="rujukModalCepatLabel">
                                        {{ $laporan->status === 'dirujuk' ? 'Tambah Rujukan Paralel' : 'Rujuk Laporan Cepat PPA' }}
                                    </h4>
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
                                        <span class="rujuk-id-chip">{{ $laporan->id_laporan }}</span>
                                    </span>
                                    <span class="rujuk-meta-item">
                                        <strong>Pelapor:</strong>
                                        <span>{{ optional($laporan->detail_pelapor)->nama ?: 'Anonim' }}</span>
                                    </span>
                                </div>
                                <p class="rujuk-privacy-note">
                                    <i class="fas fa-shield-halved"></i>
                                    <span>Rujukan eksternal PPA bersifat privat dan tidak dibagikan ke panel Dinas Sosial.</span>
                                </p>
                            </div>

                            <div class="rujuk-form-card">
                                <div class="rujuk-grid-2 rujuk-field">
                                    <div>
                                        <label class="rujuk-field-label" for="cepatInstansiTujuan">
                                            <span>Instansi Tujuan <span class="text-danger">*</span></span>
                                        </label>
                                        <select id="cepatInstansiTujuan" name="instansi_tujuan" class="form-control" required
                                            onchange="var g=document.getElementById('cepatInstansiLainnyaGroup');var i=document.getElementById('cepatInstansiLainnya');var on=this.value==='Instansi Lainnya';g.classList.toggle('d-none',!on);i.required=on;if(!on)i.value='';">
                                            <option value="">-- Pilih Instansi Tujuan --</option>
                                            @foreach (\App\Models\RujukanLaporan::INSTANSI_TUJUAN_OPTIONS as $instansi)
                                                <option value="{{ $instansi }}">{{ $instansi }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="rujuk-field-label" for="cepatJenisLayanan">
                                            <span>Jenis Layanan Rujukan <span class="text-danger">*</span></span>
                                        </label>
                                        <select id="cepatJenisLayanan" name="jenis_layanan" class="form-control" required>
                                            <option value="">-- Pilih Jenis Layanan --</option>
                                            @foreach (\App\Models\RujukanLaporan::JENIS_LAYANAN_OPTIONS as $layanan)
                                                <option value="{{ $layanan }}">{{ $layanan }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="rujuk-field d-none" id="cepatInstansiLainnyaGroup">
                                    <label class="rujuk-field-label" for="cepatInstansiLainnya">
                                        <span>Nama Instansi Tujuan Lainnya <span class="text-danger">*</span></span>
                                    </label>
                                    <input type="text" id="cepatInstansiLainnya" name="instansi_lainnya" class="form-control" maxlength="150"
                                        placeholder="Contoh: Kejaksaan Negeri / Klinik Mitra">
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="cepatNomorSurat">
                                        <span>Nomor Surat Rujukan</span>
                                        <span class="rujuk-badge-optional">Otomatis bila kosong</span>
                                    </label>
                                    <input type="text" id="cepatNomorSurat" name="nomor_surat" class="form-control" maxlength="100"
                                        placeholder="Kosongkan untuk nomor draf otomatis atau isi nomor SRIKANDI">
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="cepatRingkasan">
                                        <span>Ringkasan Kasus untuk Surat Rujukan</span>
                                        <span class="rujuk-badge-optional">Tampil di Surat A4/PDF</span>
                                    </label>
                                    <textarea id="cepatRingkasan" name="ringkasan_rujukan" rows="2" class="form-control" maxlength="3000"
                                        placeholder="Kosongkan untuk mengambil dari kronologi kasus secara otomatis."></textarea>
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="cepatCatatan">
                                        <span>Catatan Internal Petugas</span>
                                        <span class="rujuk-badge-private"><i class="fas fa-lock"></i> Privat Admin PPA</span>
                                    </label>
                                    <textarea id="cepatCatatan" name="catatan_petugas" rows="2" class="form-control" maxlength="2000"></textarea>
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="cepatPesanPelapor">
                                        <span>Pesan / Arahan untuk Pelapor</span>
                                        <span class="rujuk-badge-mobile"><i class="fas fa-mobile-screen-button"></i> Tampil di Mobile</span>
                                    </label>
                                    <textarea id="cepatPesanPelapor" name="pesan_pelapor" rows="2" class="form-control" maxlength="1000"></textarea>
                                </div>

                                <div class="rujuk-field">
                                    <label class="rujuk-field-label" for="cepatBukti">
                                        <span>Lampiran Bukti Rujukan / Tanda Terima</span>
                                        <span class="rujuk-badge-optional">Opsional · PDF/JPG/PNG ≤ 5 MB</span>
                                    </label>
                                    <input type="file" id="cepatBukti" name="file_bukti" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-pill px-4" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-instansi-primary btn-pill px-4">
                                <i class="fas fa-paper-plane mr-1"></i> Simpan Rujukan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if (in_array($laporan->status, ['dikirim', 'diterima', 'diproses'], true))
        {{-- Modal Tolak Laporan Cepat (Pengganti Hapus Permanen) --}}
        <div class="modal fade" id="tolakModalCepat" tabindex="-1" role="dialog"
            aria-labelledby="tolakModalCepatLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form method="POST" action="{{ route('laporan.tolak', $laporan->id_laporan) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <div class="tolak-modal-heading">
                                <span class="tolak-modal-icon">
                                    <i class="fas fa-ban"></i>
                                </span>
                                <div>
                                    <h4 class="modal-title mb-0" id="tolakModalCepatLabel">Tolak Laporan Cepat</h4>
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
                                        <span class="tolak-id-chip">{{ $laporan->id_laporan }}</span>
                                    </span>
                                    <span class="tolak-meta-item">
                                        <strong>Pelapor:</strong>
                                        <span>{{ optional($laporan->detail_pelapor)->nama ?: 'Anonim' }}</span>
                                    </span>
                                </div>
                                <p class="tolak-archive-note">
                                    <i class="fas fa-shield-halved mt-1"></i>
                                    <span>Laporan yang ditolak tidak dihapus permanen agar jejak audit dan nomor tiket tetap terjaga.</span>
                                </p>
                            </div>

                            <div class="tolak-form-card">
                                <label class="tolak-field-label" for="cepatAlasanPenolakan">
                                    <span>Alasan Penolakan <span class="text-danger">*</span></span>
                                    <span class="tolak-badge-required">Wajib Diisi</span>
                                </label>
                                <textarea id="cepatAlasanPenolakan" name="alasan_penolakan" rows="4"
                                    class="form-control" required maxlength="1000"
                                    placeholder="Contoh: Laporan spam / iseng / duplikat tiket sebelumnya / bukan kewenangan UPTD PPA."></textarea>
                                <span class="tolak-field-hint">
                                    Laporan yang ditolak akan dipindahkan ke Arsip (Status Ditolak) dan tidak masuk ke statistik Rekapan PPA.
                                </span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-pill px-4" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger btn-pill px-4">
                                <i class="fas fa-ban mr-1"></i> Tolak Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
