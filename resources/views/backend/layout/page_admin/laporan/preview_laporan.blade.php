@extends('backend.layout.admin_layout')

@section('title', 'Preview Laporan')

@section('admin')
    <div class="container-fluid">
        @include('backend.components.alerts')

        @include('backend.components.page-header', [
            'title' => 'Preview Laporan',
            'subtitle' => 'Laporan ' . $laporan->id_laporan . ' — status ' . ucfirst($laporan->status),
            'icon' => 'fa-eye',
            'actionUrl' => route('selesai'),
            'actionLabel' => 'Kembali',
            'actionIcon' => 'fa-arrow-left',
            'actionClass' => 'btn-instansi-soft btn-pill',
        ])

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        {{-- INFORMASI LAPORAN --}}
                        <div class="form-section">
                            <h5 class="form-section-title">Informasi Laporan</h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="detail-item">
                                        <span class="detail-label">ID Laporan</span>
                                        <span class="detail-value">{{ $laporan->id_laporan }}</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="detail-item">
                                        <span class="detail-label">Kategori Laporan</span>
                                        <span
                                            class="detail-value">{{ $laporan->kategori != 'unset' ? $laporan->kategori : '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="detail-item">
                                        <span class="detail-label">Tanggal</span>
                                        <span class="detail-value">{{ $laporan->created_at->format('d-m-Y H:i') }}</span>
                                    </div>
                                </div>
                                @if ($laporan->layanan_pjsrk)
                                    <div class="col-md-4">
                                        <div class="detail-item">
                                            <span class="detail-label">Layanan PJSRK</span>
                                            <span
                                                class="detail-value">{{ \App\Models\Laporan::LAYANAN_PJSRK[$laporan->layanan_pjsrk] ?? $laporan->layanan_pjsrk }}</span>
                                        </div>
                                    </div>
                                @endif
                                @if ($laporan->judul)
                                    <div class="col-md-4">
                                        <div class="detail-item">
                                            <span class="detail-label">Judul Laporan</span>
                                            <span class="detail-value">{{ $laporan->judul }}</span>
                                        </div>
                                    </div>
                                @endif
                                <div class="col-md-4">
                                    <div class="detail-item">
                                        <span class="detail-label">Status</span>
                                        <span class="detail-value">
                                            @include('backend.components.status-pill', [
                                                'status' => $laporan->status,
                                            ])
                                        </span>
                                    </div>
                                </div>
                                @if ($laporan->status === 'ditolak' && ! empty($laporan->alasan_penolakan))
                                    <div class="col-12 mt-2">
                                        <div class="alert alert-danger mb-0" style="border-radius: 10px;">
                                            <strong class="d-block mb-1"><i class="fas fa-ban mr-1"></i> Alasan Penolakan</strong>
                                            <div style="white-space: pre-line;">{{ $laporan->alasan_penolakan }}</div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- IDENTITAS PELAPOR --}}
                        <div class="form-section">
                            <h5 class="form-section-title">Identitas Pelapor</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">NIK Pelapor</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_pelapor)->nik ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Nama Pelapor</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_pelapor)->nama ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Alamat Pelapor</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_pelapor)->alamat ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Hubungan dengan Korban</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_pelapor)->hubungan_dengan_korban ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Nomor Telepon Pelapor</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_pelapor)->no_telp ?: '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- PENERIMA MANFAAT --}}
                        <div class="form-section">
                            <h5 class="form-section-title">Penerima Manfaat</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">NIK Penerima Manfaat</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->nik ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Nama Penerima Manfaat</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->nama ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Tempat Lahir</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->tempat_lahir ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Tanggal Lahir</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->tanggal_lahir ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Umur</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->umur ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Jenis Kelamin</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->jenis_kelamin ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Pekerjaan</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->pekerjaan ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Agama</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->agama ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Pendidikan</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->pendidikan ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Alamat</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->alamat ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Hubungan dengan Terlapor</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->hubungan_dengan_terlapor ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Nomor Telepon</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->notelp ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="detail-item mb-0">
                                        <span class="detail-label">Informasi Tambahan</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_penerima_manfaat)->informasi_tambahan ?: '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- INFORMASI ANAK --}}
                        @if ($laporan->detail_penerima_manfaat && $laporan->detail_penerima_manfaat->informasi_anak->count() > 0)
                            <div class="form-section">
                                <h5 class="form-section-title">Informasi Anak</h5>
                                @foreach ($laporan->detail_penerima_manfaat->informasi_anak as $index => $anak)
                                    <h6 class="anak-block-title">Anak ke-{{ $index + 1 }}</h6>
                                    <div class="row mb-4 anak-block">
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Nama Anak</span>
                                                <span class="detail-value">{{ $anak->nama ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Tanggal Lahir</span>
                                                <span class="detail-value">{{ $anak->tanggal_lahir ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Umur</span>
                                                <span class="detail-value">{{ $anak->umur ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Jenis Kelamin</span>
                                                <span class="detail-value">{{ $anak->jenis_kelamin ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Pendidikan</span>
                                                <span class="detail-value">{{ $anak->pendidikan ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Agama</span>
                                                <span class="detail-value">{{ $anak->agama ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="detail-item mb-0">
                                                <span class="detail-label">Status</span>
                                                <span class="detail-value">{{ $anak->status ?: '-' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- TERLAPOR --}}
                        <div class="form-section">
                            <h5 class="form-section-title">Terlapor</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">NIK Terlapor</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_terlapor)->nik ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Nama Terlapor</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_terlapor)->nama ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Umur</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_terlapor)->umur ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Alamat</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_terlapor)->alamat ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Jenis Kelamin</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_terlapor)->jenis_kelamin ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">Hubungan dengan Korban</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_terlapor)->hubungan_dengan_korban ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="detail-item mb-0">
                                        <span class="detail-label">Informasi Tambahan</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_terlapor)->informasi_tambahan ?: '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- DETAIL KASUS --}}
                        <div class="form-section">
                            <h5 class="form-section-title">Detail Kasus</h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="detail-item">
                                        <span class="detail-label">Tanggal Kejadian</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_kasus)->tanggal ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="detail-item">
                                        <span class="detail-label">Waktu Kejadian</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_kasus)->waktu_kejadian ? \Illuminate\Support\Carbon::parse(optional($laporan->detail_kasus)->waktu_kejadian)->format('H:i') : '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="detail-item">
                                        <span class="detail-label">Tempat Kejadian</span>
                                        <span
                                            class="detail-value">{{ optional($laporan->detail_kasus)->tempat_kejadian ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="detail-item mb-0">
                                        <span class="detail-label">Kronologi Kejadian</span>
                                        <div class="detail-text">
                                            {!! nl2br(e(optional($laporan->detail_kasus)->kronologi)) ?: '<span class="text-muted">-</span>' !!}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- RIWAYAT RUJUKAN --}}
                        @if ($laporan->rujukan && $laporan->rujukan->count() > 0)
                            <div class="form-section">
                                <h5 class="form-section-title">Riwayat Rujukan ({{ $laporan->rujukan->count() }})</h5>
                                @foreach ($laporan->rujukan as $idx => $rujukan)
                                    <h6 class="anak-block-title">Rujukan ke-{{ $laporan->rujukan->count() - $idx }}</h6>
                                    <div class="row mb-4 anak-block">
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Instansi Tujuan</span>
                                                <span class="detail-value">{{ $rujukan->instansi_tujuan }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="detail-item">
                                                <span class="detail-label">Jenis Layanan</span>
                                                <span class="detail-value">{{ $rujukan->jenis_layanan }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="detail-item">
                                                <span class="detail-label">Waktu Rujukan</span>
                                                <span class="detail-value">{{ optional($rujukan->dirujuk_at)->format('d-m-Y H:i') ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="detail-item">
                                                <span class="detail-label">Nomor Surat</span>
                                                <span class="detail-value">{{ $rujukan->nomor_surat ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="detail-item">
                                                <span class="detail-label">Dirujuk Oleh</span>
                                                <span class="detail-value">{{ $rujukan->nama_petugas ?: '-' }}</span>
                                            </div>
                                        </div>
                                        @if ($rujukan->ringkasan_rujukan)
                                            <div class="col-12">
                                                <div class="detail-item">
                                                    <span class="detail-label">Ringkasan Kasus (Surat Rujukan)</span>
                                                    <div class="detail-text">{!! nl2br(e($rujukan->ringkasan_rujukan)) !!}</div>
                                                </div>
                                            </div>
                                        @endif
                                        @if ($rujukan->catatan_petugas)
                                            <div class="col-12">
                                                <div class="detail-item">
                                                    <span class="detail-label">Catatan Internal Petugas</span>
                                                    <div class="detail-text">{!! nl2br(e($rujukan->catatan_petugas)) !!}</div>
                                                </div>
                                            </div>
                                        @endif
                                        @if ($rujukan->pesan_pelapor)
                                            <div class="col-12">
                                                <div class="detail-item mb-0">
                                                    <span class="detail-label">Pesan untuk Pelapor</span>
                                                    <div class="detail-text">{!! nl2br(e($rujukan->pesan_pelapor)) !!}</div>
                                                </div>
                                            </div>
                                        @endif
                                        @unless (Auth::user()->isAdminDinsos())
                                            <div class="col-12 mt-3 pt-2" style="border-top: 1px dashed #cbd5e1;">
                                                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                                                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                                        <a href="{{ route('laporan.rujukan.surat', [$laporan->id_laporan, $rujukan->id]) }}"
                                                            target="_blank" rel="noopener"
                                                            class="btn btn-instansi-primary btn-pill btn-sm">
                                                            <i class="fas fa-print mr-1"></i> Cetak / PDF Surat Rujukan
                                                        </a>
                                                        @if ($rujukan->hasBukti())
                                                            <a href="{{ route('laporan.rujukan.bukti.show', [$laporan->id_laporan, $rujukan->id]) }}"
                                                                target="_blank" rel="noopener"
                                                                class="btn btn-hijau btn-pill btn-sm"
                                                                title="{{ $rujukan->bukti_nama_asli }}">
                                                                <i class="fas fa-paperclip mr-1"></i> Lihat Bukti
                                                            </a>
                                                            <small class="text-muted">
                                                                {{ \Illuminate\Support\Str::limit($rujukan->bukti_nama_asli ?: 'Bukti tersimpan', 30) }}
                                                            </small>
                                                        @else
                                                            <small class="text-muted">Belum ada lampiran bukti</small>
                                                        @endif
                                                    </div>

                                                    <form action="{{ route('laporan.rujukan.bukti.upload', [$laporan->id_laporan, $rujukan->id]) }}"
                                                        method="POST" enctype="multipart/form-data"
                                                        class="d-inline-flex align-items-center mb-0">
                                                        @csrf
                                                        <input type="file" name="file_bukti" accept=".pdf,.jpg,.jpeg,.png"
                                                            class="d-none" id="buktiInputPage-{{ $rujukan->id }}"
                                                            onchange="if (this.files.length) this.form.submit();">
                                                        <label for="buktiInputPage-{{ $rujukan->id }}"
                                                            class="btn btn-instansi-soft btn-pill btn-sm mb-0" style="cursor: pointer;">
                                                            <i class="fas fa-upload mr-1"></i> {{ $rujukan->hasBukti() ? 'Ganti Bukti' : 'Unggah Bukti' }}
                                                        </label>
                                                    </form>
                                                </div>
                                            </div>
                                        @endunless
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
