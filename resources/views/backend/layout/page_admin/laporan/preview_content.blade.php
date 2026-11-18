{{-- File: preview_content.blade.php (untuk response AJAX) --}}
<div class="preview-content">

    {{-- Info Laporan --}}
    <div class="section-card">
        <div class="section-header">
            <h6 class="section-title">
                <i class="fas fa-info-circle text-primary-custom"></i>
                INFORMASI LAPORAN
            </h6>
        </div>
        <div class="section-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="info-item">
                        <label class="info-label">ID Laporan</label>
                        <div class="info-value">
                            <span class="report-id">{{ $laporan->id_laporan }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-item">
                        <label class="info-label">Status Laporan</label>
                        <div class="info-value">
                            @include('backend.components.status-pill', ['status' => $laporan->status])
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-item">
                        <label class="info-label">Kategori Laporan</label>
                        <div class="info-value">
                            {{ $laporan->kategori != 'unset' ? $laporan->kategori : 'Belum diklasifikasi' }}
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-item">
                        <label class="info-label">Tanggal Masuk</label>
                        <div class="info-value">
                            {{ $laporan->created_at->format('d-m-Y H:i') }}
                        </div>
                    </div>
                </div>
                <div class="col-md-12 mt-2">
                    <div class="info-item mb-0">
                        <label class="info-label">Sumber Pelapor</label>
                        <div class="info-value">
                            @if ($laporan->isAnonim())
                                <span class="badge badge-warning">Pelapor Anonim (Laporan Cepat Tanpa Login)</span>
                                <small class="text-muted ml-2">Hubungi pelapor melalui Nomor Telepon; notifikasi akun tidak dikirim ke pelapor anonim.</small>
                            @else
                                <span class="badge badge-success">Akun Mobile Terdaftar</span>
                                <small class="text-muted ml-2">Perubahan status akan otomatis mengirim notifikasi ke aplikasi mobile pelapor.</small>
                            @endif
                        </div>
                    </div>
                </div>
                @if ($laporan->status === 'ditolak' && ! empty($laporan->alasan_penolakan))
                    <div class="col-md-12 mt-3">
                        <div class="alert alert-danger mb-0" style="border-radius: 10px;">
                            <strong class="d-block mb-1"><i class="fas fa-ban mr-1"></i> Alasan Penolakan</strong>
                            <div style="white-space: pre-line;">{{ $laporan->alasan_penolakan }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Identitas Pelapor --}}
    <div class="section-card">
        <div class="section-header">
            <h6 class="section-title">
                <i class="fas fa-user text-info-custom"></i>
                IDENTITAS PELAPOR
            </h6>
        </div>
        <div class="section-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">NIK Pelapor</label>
                        <div class="info-value">{{ optional($laporan->detail_pelapor)->nik }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Nama Pelapor</label>
                        <div class="info-value">{{ optional($laporan->detail_pelapor)->nama }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Alamat Pelapor</label>
                        <div class="info-value">{{ optional($laporan->detail_pelapor)->alamat }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Hubungan dengan Korban</label>
                        <div class="info-value">{{ optional($laporan->detail_pelapor)->hubungan_dengan_korban }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Nomor Telepon Pelapor</label>
                        <div class="info-value">{{ optional($laporan->detail_pelapor)->no_telp }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Penerima Manfaat --}}
    <div class="section-card">
        <div class="section-header">
            <h6 class="section-title">
                <i class="fas fa-heart text-success-custom"></i>
                PENERIMA MANFAAT
            </h6>
        </div>
        <div class="section-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">NIK Penerima Manfaat</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->nik }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Nama Penerima Manfaat</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->nama }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Tempat Lahir</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->tempat_lahir }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Tanggal Lahir</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->tanggal_lahir }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Umur</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->umur }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Jenis Kelamin</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->jenis_kelamin }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Pekerjaan</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->pekerjaan }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Agama</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->agama }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Pendidikan</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->pendidikan }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Alamat</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->alamat }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Hubungan dengan Terlapor</label>
                        <div class="info-value">
                            {{ optional($laporan->detail_penerima_manfaat)->hubungan_dengan_terlapor }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Nomor Telepon</label>
                        <div class="info-value">{{ optional($laporan->detail_penerima_manfaat)->notelp }}</div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="info-item">
                        <label class="info-label">Informasi Tambahan</label>
                        <div class="info-value large">
                            {{ optional($laporan->detail_penerima_manfaat)->informasi_tambahan }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Informasi Anak --}}
    @if ($laporan->detail_penerima_manfaat && $laporan->detail_penerima_manfaat->informasi_anak->count() > 0)
        <div class="section-card">
            <div class="section-header">
                <h6 class="section-title">
                    <i class="fas fa-child text-warning-custom"></i>
                    INFORMASI ANAK
                </h6>
            </div>
            <div class="section-body">
                @foreach ($laporan->detail_penerima_manfaat->informasi_anak as $index => $anak)
                    <div class="child-card">
                        <div class="child-number">ANAK KE-{{ $index + 1 }}</div>
                        <div class="row" style="margin-top: 1rem;">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Nama Anak</label>
                                    <div class="info-value">{{ $anak->nama }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Tanggal Lahir</label>
                                    <div class="info-value">{{ $anak->tanggal_lahir }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Umur</label>
                                    <div class="info-value">{{ $anak->umur }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Jenis Kelamin</label>
                                    <div class="info-value">{{ $anak->jenis_kelamin }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Pendidikan</label>
                                    <div class="info-value">{{ $anak->pendidikan }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Agama</label>
                                    <div class="info-value">{{ $anak->agama }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Status</label>
                                    <div class="info-value">
                                        <span class="status-badge">{{ $anak->status }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Terlapor --}}
    <div class="section-card">
        <div class="section-header">
            <h6 class="section-title">
                <i class="fas fa-user-times text-danger-custom"></i>
                TERLAPOR
            </h6>
        </div>
        <div class="section-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">NIK Terlapor</label>
                        <div class="info-value">{{ optional($laporan->detail_terlapor)->nik }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Nama Terlapor</label>
                        <div class="info-value">{{ optional($laporan->detail_terlapor)->nama }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Umur</label>
                        <div class="info-value">{{ optional($laporan->detail_terlapor)->umur }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Alamat</label>
                        <div class="info-value">{{ optional($laporan->detail_terlapor)->alamat }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Jenis Kelamin</label>
                        <div class="info-value">{{ optional($laporan->detail_terlapor)->jenis_kelamin }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label class="info-label">Hubungan dengan Korban</label>
                        <div class="info-value">{{ optional($laporan->detail_terlapor)->hubungan_dengan_korban }}
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="info-item">
                        <label class="info-label">Informasi Tambahan</label>
                        <div class="info-value large">{{ optional($laporan->detail_terlapor)->informasi_tambahan }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Kasus --}}
    <div class="section-card">
        <div class="section-header">
            <h6 class="section-title">
                <i class="fas fa-clipboard-list text-dark-custom"></i>
                DETAIL KASUS
            </h6>
        </div>
        <div class="section-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="info-item">
                        <label class="info-label">Tanggal Kejadian</label>
                        <div class="info-value">{{ optional($laporan->detail_kasus)->tanggal }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-item">
                        <label class="info-label">Waktu Kejadian</label>
                        <div class="info-value">
                            {{ optional($laporan->detail_kasus)->waktu_kejadian ? \Illuminate\Support\Carbon::parse(optional($laporan->detail_kasus)->waktu_kejadian)->format('H:i') : '-' }}
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-item">
                        <label class="info-label">Tempat Kejadian</label>
                        <div class="info-value">{{ optional($laporan->detail_kasus)->tempat_kejadian }}</div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="info-item">
                        <label class="info-label">Kronologi Kejadian</label>
                        <div class="info-value large">
                            {!! nl2br(e(optional($laporan->detail_kasus)->kronologi)) !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Rujukan Eksternal PPA (Permanen meski status sudah Selesai) --}}
    @if ($laporan->rujukan && $laporan->rujukan->count() > 0)
        <div class="section-card">
            <div class="section-header">
                <h6 class="section-title">
                    <i class="fas fa-share-square text-primary-custom"></i>
                    RIWAYAT RUJUKAN ({{ $laporan->rujukan->count() }})
                </h6>
            </div>
            <div class="section-body">
                @foreach ($laporan->rujukan as $idx => $rujukan)
                    <div class="child-card mb-3">
                        <div class="child-number">RUJUKAN KE-{{ $laporan->rujukan->count() - $idx }}</div>
                        <div class="row" style="margin-top: 1rem;">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Instansi Tujuan</label>
                                    <div class="info-value fw-semibold">{{ $rujukan->instansi_tujuan }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <label class="info-label">Jenis Layanan</label>
                                    <div class="info-value">{{ $rujukan->jenis_layanan }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-item">
                                    <label class="info-label">Waktu Rujukan</label>
                                    <div class="info-value">{{ optional($rujukan->dirujuk_at)->format('d-m-Y H:i') ?: '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-item">
                                    <label class="info-label">Nomor Surat</label>
                                    <div class="info-value">{{ $rujukan->nomor_surat ?: '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-item">
                                    <label class="info-label">Dirujuk Oleh</label>
                                    <div class="info-value">{{ $rujukan->nama_petugas ?: '-' }}</div>
                                </div>
                            </div>
                            @if ($rujukan->ringkasan_rujukan)
                                <div class="col-md-12">
                                    <div class="info-item">
                                        <label class="info-label">Ringkasan Kasus (Surat Rujukan)</label>
                                        <div class="info-value large">{!! nl2br(e($rujukan->ringkasan_rujukan)) !!}</div>
                                    </div>
                                </div>
                            @endif
                            @if ($rujukan->catatan_petugas)
                                <div class="col-md-12">
                                    <div class="info-item">
                                        <label class="info-label">Catatan Internal Petugas</label>
                                        <div class="info-value large">{!! nl2br(e($rujukan->catatan_petugas)) !!}</div>
                                    </div>
                                </div>
                            @endif
                            @if ($rujukan->pesan_pelapor)
                                <div class="col-md-12">
                                    <div class="info-item mb-0">
                                        <label class="info-label">Pesan untuk Pelapor (Mobile)</label>
                                        <div class="info-value large">{!! nl2br(e($rujukan->pesan_pelapor)) !!}</div>
                                    </div>
                                </div>
                            @endif

                            @unless (Auth::user()->isAdminDinsos())
                                <div class="col-md-12 mt-3 pt-2" style="border-top: 1px dashed #cbd5e1;">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;" data-rujukan-doc-bar="{{ $rujukan->id }}">
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                            <a href="{{ route('laporan.rujukan.surat', [$laporan->id_laporan, $rujukan->id]) }}"
                                                target="_blank" rel="noopener"
                                                class="btn btn-instansi-primary btn-pill btn-sm">
                                                <i class="fas fa-print mr-1"></i> Cetak / PDF Surat Rujukan
                                            </a>

                                            <span data-bukti-slot="{{ $rujukan->id }}" class="d-inline-flex align-items-center" style="gap: 6px;">
                                                @if ($rujukan->hasBukti())
                                                    <a href="{{ route('laporan.rujukan.bukti.show', [$laporan->id_laporan, $rujukan->id]) }}"
                                                        target="_blank" rel="noopener"
                                                        class="btn btn-hijau btn-pill btn-sm"
                                                        title="Lihat lampiran bukti ({{ $rujukan->bukti_nama_asli }})">
                                                        <i class="fas fa-paperclip mr-1"></i> Lihat Bukti
                                                    </a>
                                                    <small class="text-muted" style="font-size: .74rem;">
                                                        {{ \Illuminate\Support\Str::limit($rujukan->bukti_nama_asli ?: 'Bukti tersimpan', 28) }}
                                                    </small>
                                                @else
                                                    <small class="text-muted" style="font-size: .76rem;">
                                                        <i class="fas fa-info-circle mr-1"></i> Belum ada lampiran bukti bertanda tangan/tanda terima
                                                    </small>
                                                @endif
                                            </span>
                                        </div>

                                        <form action="{{ route('laporan.rujukan.bukti.upload', [$laporan->id_laporan, $rujukan->id]) }}"
                                            method="POST" enctype="multipart/form-data"
                                            class="d-inline-flex align-items-center mb-0 rujuk-bukti-upload-form"
                                            data-rujukan-id="{{ $rujukan->id }}">
                                            @csrf
                                            <input type="file" name="file_bukti" accept=".pdf,.jpg,.jpeg,.png"
                                                class="d-none rujuk-bukti-file-input"
                                                id="buktiInputModal-{{ $rujukan->id }}">
                                            <label for="buktiInputModal-{{ $rujukan->id }}"
                                                class="btn btn-instansi-soft btn-pill btn-sm mb-0" style="cursor: pointer;">
                                                <i class="fas fa-upload mr-1"></i>
                                                <span data-upload-label>{{ $rujukan->hasBukti() ? 'Ganti Bukti' : 'Unggah Bukti' }}</span>
                                            </label>
                                        </form>
                                    </div>
                                    <div class="small mt-1 d-none" data-bukti-feedback="{{ $rujukan->id }}"></div>
                                </div>
                            @endunless
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @unless (Auth::user()->isAdminDinsos())
            <script>
                (function() {
                    if (window.__sentraBuktiUploadBound) return;
                    window.__sentraBuktiUploadBound = true;

                    document.addEventListener('change', function(event) {
                        var input = event.target;
                        if (!input || !input.classList || !input.classList.contains('rujuk-bukti-file-input')) return;
                        if (!input.files || !input.files.length) return;

                        var form = input.closest('form.rujuk-bukti-upload-form');
                        if (!form) return;

                        var rujukanId = form.getAttribute('data-rujukan-id');
                        var labelSpan = form.querySelector('[data-upload-label]');
                        var feedbackEl = document.querySelector('[data-bukti-feedback="' + rujukanId + '"]');
                        var slotEl = document.querySelector('[data-bukti-slot="' + rujukanId + '"]');

                        if (labelSpan) labelSpan.textContent = 'Mengunggah...';
                        if (feedbackEl) {
                            feedbackEl.classList.add('d-none');
                            feedbackEl.textContent = '';
                        }

                        var fd = new FormData(form);
                        fetch(form.action, {
                            method: 'POST',
                            body: fd,
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                        })
                        .then(function(res) {
                            return res.json().then(function(data) { return { ok: res.ok, data: data }; });
                        })
                        .then(function(result) {
                            input.value = '';
                            if (result.ok && result.data && result.data.success) {
                                if (labelSpan) labelSpan.textContent = 'Ganti Bukti';
                                if (slotEl) {
                                    var link = document.createElement('a');
                                    link.href = result.data.bukti_url;
                                    link.target = '_blank';
                                    link.rel = 'noopener';
                                    link.className = 'btn btn-hijau btn-pill btn-sm';
                                    link.innerHTML = '<i class="fas fa-paperclip mr-1"></i> Lihat Bukti';

                                    var meta = document.createElement('small');
                                    meta.className = 'text-muted';
                                    meta.style.fontSize = '.74rem';
                                    var nama = result.data.bukti_nama_asli || 'Bukti tersimpan';
                                    meta.textContent = nama.length > 28 ? nama.slice(0, 28) + '...' : nama;

                                    slotEl.innerHTML = '';
                                    slotEl.appendChild(link);
                                    slotEl.appendChild(meta);
                                }
                                if (feedbackEl) {
                                    feedbackEl.className = 'small mt-1 text-success font-weight-bold';
                                    feedbackEl.textContent = result.data.message || 'Bukti rujukan berhasil diunggah.';
                                }
                            } else {
                                if (labelSpan) labelSpan.textContent = 'Unggah Bukti';
                                var msg = 'Gagal mengunggah bukti rujukan.';
                                if (result.data && result.data.errors && result.data.errors.file_bukti) {
                                    msg = result.data.errors.file_bukti[0];
                                } else if (result.data && result.data.message) {
                                    msg = result.data.message;
                                }
                                if (feedbackEl) {
                                    feedbackEl.className = 'small mt-1 text-danger';
                                    feedbackEl.textContent = msg;
                                }
                            }
                        })
                        .catch(function() {
                            input.value = '';
                            if (labelSpan) labelSpan.textContent = 'Unggah Bukti';
                            if (feedbackEl) {
                                feedbackEl.className = 'small mt-1 text-danger';
                                feedbackEl.textContent = 'Terjadi kesalahan jaringan saat mengunggah bukti.';
                            }
                        });
                    });
                })();
            </script>
        @endunless
    @endif

</div>
