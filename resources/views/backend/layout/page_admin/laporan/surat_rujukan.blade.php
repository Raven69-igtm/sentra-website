<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Pengantar Rujukan - {{ $rujukan->nomor_surat ?: $laporan->id_laporan }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 18mm 16mm 20mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: #e9eef3;
            color: #111827;
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 11.5pt;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Toolbar pratinjau (hilang otomatis saat dicetak / simpan PDF) */
        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.2);
        }

        .toolbar-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .toolbar-chip {
            background: rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .toolbar-chip.has-bukti {
            background: rgba(16, 185, 129, 0.22);
            color: #6ee7b7;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .tb-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s ease;
        }

        .tb-btn-primary {
            background: #059652;
            color: #ffffff;
        }

        .tb-btn-primary:hover {
            background: #047842;
        }

        .tb-btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: #f8fafc;
            border-color: rgba(255, 255, 255, 0.2);
        }

        .tb-btn-secondary:hover {
            background: rgba(255, 255, 255, 0.18);
        }

        /* Kertas A4 di layar */
        .paper-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 24px auto 40px;
            padding: 16mm 20mm 18mm 22mm;
            background: #ffffff;
            box-shadow: 0 10px 32px rgba(15, 23, 42, 0.12);
            position: relative;
        }

        /* Kop Surat Dinas */
        .kop-surat {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 8px;
            border-bottom: 3px solid #111111;
            position: relative;
        }

        .kop-surat::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: -6px;
            border-bottom: 1px solid #111111;
        }

        .kop-logo {
            width: 68px;
            height: 68px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .kop-text {
            flex: 1;
            text-align: center;
            padding-right: 28px;
        }

        .kop-pemkab {
            font-size: 12pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.25;
        }

        .kop-dinas {
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0;
            line-height: 1.25;
        }

        .kop-unit {
            font-size: 11.5pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0 3px;
            line-height: 1.25;
        }

        .kop-alamat {
            font-size: 9pt;
            margin: 0;
            line-height: 1.3;
        }

        /* Blok Kepala Surat (Nomor & Tujuan) */
        .surat-meta {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            margin-top: 18px;
            margin-bottom: 14px;
        }

        .meta-left {
            width: 56%;
        }

        .meta-right {
            width: 42%;
            padding-left: 8px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            vertical-align: top;
            padding: 1.5px 0;
        }

        .meta-table td.label {
            width: 78px;
        }

        .meta-table td.sep {
            width: 12px;
            text-align: center;
        }

        .sifat-rahasia {
            font-weight: 700;
            letter-spacing: 0.4px;
            text-decoration: underline;
        }

        .tujuan-block {
            margin-top: 8px;
        }

        .tujuan-block p {
            margin: 0;
        }

        .tujuan-indent {
            padding-left: 24px;
        }

        /* Isi Surat */
        .surat-body p {
            margin: 0 0 10px;
            text-align: justify;
        }

        .section-heading {
            font-weight: 700;
            margin: 12px 0 6px;
            font-size: 11.5pt;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 10px 12px;
        }

        .data-table td {
            vertical-align: top;
            padding: 2px 4px;
        }

        .data-table td.col-label {
            width: 175px;
        }

        .data-table td.col-sep {
            width: 14px;
            text-align: center;
        }

        .ringkasan-box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px 12px;
            margin: 6px 0 12px 12px;
            text-align: justify;
            white-space: pre-line;
        }

        /* Blok Tanda Tangan */
        .ttd-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-top: 22px;
            page-break-inside: avoid;
        }

        .ttd-box {
            width: 265px;
            text-align: left;
        }

        .ttd-box p {
            margin: 0;
            line-height: 1.35;
        }

        .ttd-space {
            height: 66px;
        }

        .ttd-nama {
            font-weight: 700;
            text-decoration: underline;
        }

        .ttd-placeholder {
            display: inline-block;
            width: 220px;
            border-bottom: 1px dotted #111827;
            height: 16px;
        }

        /* Catatan Kaki Sistem */
        .surat-footer {
            margin-top: 26px;
            padding-top: 6px;
            border-top: 1px dashed #94a3b8;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 8pt;
            color: #475569;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        @media screen and (max-width: 840px) {
            .print-toolbar {
                padding: 10px 14px;
            }

            .toolbar-actions {
                width: 100%;
            }

            .toolbar-actions .tb-btn {
                flex: 1 1 auto;
                justify-content: center;
                padding: 8px 12px;
                font-size: 12px;
            }

            .paper-sheet {
                width: calc(100% - 20px);
                min-height: auto;
                margin: 14px auto 28px;
                padding: 18px 16px;
                font-size: 10.5pt;
            }

            .kop-surat {
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }

            .kop-text {
                padding-right: 0;
            }

            .kop-logo {
                width: 56px;
                height: 56px;
            }

            .data-table {
                margin-left: 0;
            }

            .data-table td.col-label {
                width: 125px;
            }

            .ringkasan-box {
                margin-left: 0;
            }

            .ttd-wrapper {
                justify-content: flex-start;
            }

            .ttd-box {
                width: 100%;
                max-width: 265px;
            }

            .surat-footer {
                flex-direction: column;
                gap: 4px;
            }
        }

        @media print {
            body {
                background: #ffffff;
            }

            .no-print {
                display: none !important;
            }

            .paper-sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .ringkasan-box {
                background: #ffffff;
                border-color: #94a3b8;
            }
        }
    </style>
</head>

<body>
    @php
        $penerima = $laporan->detail_penerima_manfaat;
        $pelapor = $laporan->detail_pelapor;
        $kasus = $laporan->detail_kasus;

        $pakaiDataPelapor = ! $penerima || empty($penerima->nama);
        $namaKorban = $pakaiDataPelapor ? ($pelapor->nama ?? '-') : ($penerima->nama ?? '-');
        $nikKorban = $pakaiDataPelapor ? ($pelapor->nik ?? '-') : ($penerima->nik ?? '-');
        $alamatKorban = $pakaiDataPelapor ? ($pelapor->alamat ?? '-') : ($penerima->alamat ?? '-');
        $telpKorban = $pakaiDataPelapor ? ($pelapor->no_telp ?? '-') : ($penerima->notelp ?? '-');
        $jkKorban = $pakaiDataPelapor ? '-' : ($penerima->jenis_kelamin ?? '-');
        $ttlParts = [];
        if (! $pakaiDataPelapor) {
            if (! empty($penerima->tempat_lahir)) {
                $ttlParts[] = $penerima->tempat_lahir;
            }
            if (! empty($penerima->tanggal_lahir)) {
                $ttlParts[] = $penerima->tanggal_lahir;
            }
        }
        $ttlKorban = ! empty($ttlParts) ? implode(', ', $ttlParts) : '-';
        if (! $pakaiDataPelapor && ! empty($penerima->umur)) {
            $ttlKorban = $ttlKorban !== '-' ? "{$ttlKorban} ({$penerima->umur} tahun)" : "{$penerima->umur} tahun";
        }

        $anakList = ($penerima && $penerima->informasi_anak) ? $penerima->informasi_anak : collect();
        $tanggalSurat = optional($rujukan->dirujuk_at)->locale('id')->translatedFormat('d F Y')
            ?: now()->locale('id')->translatedFormat('d F Y');
        $ringkasanSurat = trim((string) ($rujukan->ringkasan_rujukan ?: optional($kasus)->kronologi ?: ''));
        $waktuKejadian = '-';
        if ($kasus && (! empty($kasus->tanggal) || ! empty($kasus->waktu_kejadian))) {
            $waktuParts = [];
            if (! empty($kasus->tanggal)) {
                $waktuParts[] = $kasus->tanggal;
            }
            if (! empty($kasus->waktu_kejadian)) {
                $waktuParts[] = \Illuminate\Support\Carbon::parse($kasus->waktu_kejadian)->format('H:i') . ' WIB';
            }
            $waktuKejadian = implode(' pukul ', $waktuParts);
        }
    @endphp

    {{-- Toolbar Pratinjau (hanya tampil di browser, tidak ikut tercetak) --}}
    <div class="print-toolbar no-print">
        <div class="toolbar-meta">
            <strong><i class="fas fa-file-contract"></i> Surat Pengantar Rujukan Resmi</strong>
            <span class="toolbar-chip">No. {{ $rujukan->nomor_surat ?: '-' }}</span>
            <span class="toolbar-chip">Tiket {{ $laporan->id_laporan }}</span>
            @if ($rujukan->hasBukti())
                <span class="toolbar-chip has-bukti"><i class="fas fa-paperclip"></i> Bukti Terlampir</span>
            @endif
        </div>
        <div class="toolbar-actions">
            @if ($rujukan->hasBukti())
                <a href="{{ route('laporan.rujukan.bukti.show', [$laporan->id_laporan, $rujukan->id]) }}"
                    target="_blank" rel="noopener" class="tb-btn tb-btn-secondary">
                    <i class="fas fa-file-shield"></i> Lihat Bukti Tersimpan
                </a>
            @endif
            <button type="button" class="tb-btn tb-btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak / Simpan PDF
            </button>
            <a href="{{ route('laporan.preview', $laporan->id_laporan) }}" class="tb-btn tb-btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <main class="paper-sheet">
        {{-- KOP SURAT RESMI --}}
        <header class="kop-surat">
            <img src="{{ asset($kopLogo) }}" alt="Logo Instansi" class="kop-logo">
            <div class="kop-text">
                <p class="kop-pemkab">PEMERINTAH KABUPATEN NGANJUK</p>
                <p class="kop-dinas">{{ $instansiName }}</p>
                <p class="kop-unit">{{ $ppaUnitName }}</p>
                <p class="kop-alamat">
                    {{ $officeAddress }}
                    @if ($hotlineNumber)
                        &nbsp;|&nbsp; Telp/Hotline: {{ $hotlineNumber }}
                    @endif
                    @if ($officeEmail)
                        <br>Email: {{ $officeEmail }}
                    @endif
                </p>
            </div>
        </header>

        {{-- KEPALA SURAT --}}
        <section class="surat-meta">
            <div class="meta-left">
                <table class="meta-table">
                    <tr>
                        <td class="label">Nomor</td>
                        <td class="sep">:</td>
                        <td><strong>{{ $rujukan->nomor_surat ?: '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td class="label">Sifat</td>
                        <td class="sep">:</td>
                        <td><span class="sifat-rahasia">RAHASIA / PENTING</span></td>
                    </tr>
                    <tr>
                        <td class="label">Lampiran</td>
                        <td class="sep">:</td>
                        <td>{{ $rujukan->hasBukti() ? '1 (Satu) Berkas' : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Perihal</td>
                        <td class="sep">:</td>
                        <td><strong>Rujukan Layanan {{ $rujukan->jenis_layanan }}</strong></td>
                    </tr>
                </table>
            </div>

            <div class="meta-right">
                <p style="margin: 0;">Nganjuk, {{ $tanggalSurat }}</p>
                <div class="tujuan-block">
                    <p>Kepada Yth.</p>
                    <p><strong>Pimpinan / Kepala {{ $rujukan->instansi_tujuan }}</strong></p>
                    <p>di &ndash;</p>
                    <p class="tujuan-indent"><strong>Tempat</strong></p>
                </div>
            </div>
        </section>

        {{-- BATANG TUBUH SURAT --}}
        <section class="surat-body">
            <p>Dengan hormat,</p>
            <p>
                Dalam rangka penyelenggaraan layanan perlindungan dan pendampingan terpadu bagi perempuan dan anak
                korban kekerasan sesuai standar layanan UPTD Perlindungan Perempuan dan Anak (PPA), bersama ini kami
                merujuk klien/penerima manfaat berdasarkan laporan pengaduan nomor tiket
                <strong>{{ $laporan->id_laporan }}</strong> untuk mendapatkan fasilitasi
                <strong>{{ $rujukan->jenis_layanan }}</strong> pada instansi yang Bapak/Ibu pimpin.
            </p>

            <div class="section-heading">I. Identitas Penerima Manfaat / Korban</div>
            <table class="data-table">
                <tr>
                    <td class="col-label">Nama Lengkap</td>
                    <td class="col-sep">:</td>
                    <td>
                        <strong>{{ $namaKorban }}</strong>
                        @if ($pakaiDataPelapor)
                            <span style="font-size: 9.5pt; color: #475569;">(Data Pelapor / Laporan Cepat)</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="col-label">NIK</td>
                    <td class="col-sep">:</td>
                    <td>{{ $nikKorban ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="col-label">Tempat, Tgl Lahir / Umur</td>
                    <td class="col-sep">:</td>
                    <td>{{ $ttlKorban }}</td>
                </tr>
                <tr>
                    <td class="col-label">Jenis Kelamin</td>
                    <td class="col-sep">:</td>
                    <td>{{ $jkKorban ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="col-label">Alamat</td>
                    <td class="col-sep">:</td>
                    <td>{{ $alamatKorban ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="col-label">No. Telepon / Kontak</td>
                    <td class="col-sep">:</td>
                    <td>{{ $telpKorban ?: '-' }}</td>
                </tr>
                @if ($pelapor && ! empty($pelapor->nama) && ! $pakaiDataPelapor)
                    <tr>
                        <td class="col-label">Pelapor / Pendamping</td>
                        <td class="col-sep">:</td>
                        <td>
                            {{ $pelapor->nama }}
                            @if (! empty($pelapor->hubungan_dengan_korban))
                                ({{ $pelapor->hubungan_dengan_korban }})
                            @endif
                            @if (! empty($pelapor->no_telp))
                                &ndash; {{ $pelapor->no_telp }}
                            @endif
                        </td>
                    </tr>
                @endif
                @if ($anakList->count() > 0)
                    <tr>
                        <td class="col-label">Anak Terkait ({{ $anakList->count() }})</td>
                        <td class="col-sep">:</td>
                        <td>
                            {{ $anakList->map(fn ($a) => trim($a->nama . ($a->umur ? " ({$a->umur} th)" : '')))->filter()->implode(', ') ?: '-' }}
                        </td>
                    </tr>
                @endif
            </table>

            <div class="section-heading">II. Informasi Kasus &amp; Layanan yang Dimohonkan</div>
            <table class="data-table">
                <tr>
                    <td class="col-label">Nomor Tiket SENTRA</td>
                    <td class="col-sep">:</td>
                    <td><strong>{{ $laporan->id_laporan }}</strong></td>
                </tr>
                <tr>
                    <td class="col-label">Kategori Kasus</td>
                    <td class="col-sep">:</td>
                    <td>{{ $laporan->kategori && $laporan->kategori !== 'unset' ? $laporan->kategori : 'Dalam Asesmen' }}</td>
                </tr>
                <tr>
                    <td class="col-label">Waktu Kejadian</td>
                    <td class="col-sep">:</td>
                    <td>{{ $waktuKejadian }}</td>
                </tr>
                <tr>
                    <td class="col-label">Tempat Kejadian</td>
                    <td class="col-sep">:</td>
                    <td>{{ optional($kasus)->tempat_kejadian ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="col-label">Layanan Dimohonkan</td>
                    <td class="col-sep">:</td>
                    <td><strong>{{ $rujukan->jenis_layanan }}</strong></td>
                </tr>
            </table>

            @if ($ringkasanSurat !== '')
                <div class="section-heading" style="margin-top: 8px;">Ringkasan Kasus / Asesmen Singkat:</div>
                <div class="ringkasan-box">{{ $ringkasanSurat }}</div>
            @endif

            <p style="margin-top: 10px;">
                Mengingat sifat kasus yang memerlukan perlindungan kerahasiaan identitas korban/saksi, kami mohon agar
                seluruh informasi dalam surat rujukan ini dijaga kerahasiaannya dan hanya dipergunakan untuk kepentingan
                penanganan layanan. Besar harapan kami atas kerja sama dan tindak lanjut Bapak/Ibu. Atas perhatian dan
                bantuannya, kami ucapkan terima kasih.
            </p>
        </section>

        {{-- BLOK PENGESAHAN / TANDA TANGAN --}}
        <section class="ttd-wrapper">
            <div class="ttd-box">
                <p>Nganjuk, {{ $tanggalSurat }}</p>
                <p><strong>{{ $jabatanPenandatangan }}</strong></p>
                <div class="ttd-space"></div>
                @if (! empty($namaPenandatangan))
                    <p class="ttd-nama">{{ $namaPenandatangan }}</p>
                    @if (! empty($nipPenandatangan))
                        <p>NIP. {{ $nipPenandatangan }}</p>
                    @endif
                @else
                    <p><span class="ttd-placeholder"></span></p>
                    <p style="font-size: 9.5pt; color: #475569;">NIP. ...........................................</p>
                @endif
            </div>
        </section>

        {{-- FOOTER REFERENSI SISTEM --}}
        <footer class="surat-footer">
            <span>Dokumen resmi diterbitkan melalui sistem SENTRA · Ref. Tiket {{ $laporan->id_laporan }} · Rujukan #{{ $rujukan->id }}</span>
            <span>Petugas: {{ $rujukan->nama_petugas ?: '-' }}</span>
        </footer>
    </main>
</body>

</html>
