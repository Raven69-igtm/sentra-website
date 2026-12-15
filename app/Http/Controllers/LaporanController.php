<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\ActivityLog;
use App\Models\Laporan;
use App\Models\RujukanLaporan;
use App\Models\SystemSetting;
use App\Services\LaporanStatusNotifier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Support\SearchHelper;
use App\Support\SettingSchema;
use App\Support\LaporanSearchParser;

class LaporanController extends Controller
{
    private function applyParsedDate($query, array $parsed): void
    {
        switch ($parsed['type']) {
            case 'date':
                $query->orWhereDate('created_at', $parsed['date']);
                break;

            case 'month':
                $query->orWhere(function ($monthQuery) use ($parsed) {
                    $monthQuery->whereMonth('created_at', $parsed['month']);

                    if ($parsed['year']) {
                        $monthQuery->whereYear('created_at', $parsed['year']);
                    }
                });
                break;

            case 'year':
                $query->orWhereYear('created_at', $parsed['year']);
                break;

            case 'day':
                $query->orWhereRaw('DAY(created_at) = ?', [$parsed['day']]);
                break;
        }
    }

    public function laporan_selesai(Request $request)
    {
        if (Auth::user()->isAdminDinsos()) {
            return redirect()->route('dinsos.laporan.index', ['status' => 'selesai']);
        }

        $statusFilter = strtolower(trim((string) $request->input('status', 'selesai')));
        if (! in_array($statusFilter, ['selesai', 'ditolak', 'semua'], true)) {
            $statusFilter = 'selesai';
        }

        $query = Laporan::with(['detail_pelapor', 'detail_penerima_manfaat', 'detail_terlapor', 'rujukan'])
            ->forUser(Auth::user());

        if ($statusFilter === 'semua') {
            $query->whereIn('status', ['selesai', 'ditolak']);
        } else {
            $query->where('status', $statusFilter);
        }

        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $like = '%' . SearchHelper::escapeLike($search) . '%';
            $parsedDate = LaporanSearchParser::parse($search);

            $query->where(function ($q) use ($like, $parsedDate) {
                $q->where('id_laporan', 'like', $like)
                    ->orWhere('judul', 'like', $like)
                    ->orWhereHas('detail_pelapor', function ($pelapor) use ($like) {
                        $pelapor->where('nama', 'like', $like);
                    });

                if ($parsedDate) {
                    $this->applyParsedDate($q, $parsedDate);
                }
            });
        }

        $kategori = trim((string) $request->input('kategori', ''));

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        $laporan = $query->latest('created_at')->get();

        return view('backend.layout.page_admin.laporan.selesai_laporan', compact('laporan', 'statusFilter'));
    }

// Method untuk menampilkan preview laporan dalam modal
public function laporan_preview($id)
{
    $laporan = Laporan::with([
        'akun',
        'detail_pelapor',
        'detail_penerima_manfaat',
        'detail_penerima_manfaat.informasi_anak',
        'detail_terlapor',
        'detail_kasus',
        'rujukan',
    ])->forUser(Auth::user())->where('id_laporan', $id)->firstOrFail();

    // Return hanya content untuk modal (tanpa layout)
    return view('backend.layout.page_admin.laporan.preview_content', compact('laporan'));
}

// Method lama tetap ada untuk keperluan lain jika diperlukan
public function laporan_show($id)
{
    if (Auth::user()->isAdminDinsos()) {
        return redirect()->route('dinsos.laporan.show', $id);
    }

    $laporan = Laporan::with([
        'akun',
        'detail_pelapor',
        'detail_penerima_manfaat',
        'detail_penerima_manfaat.informasi_anak',
        'detail_terlapor',
        'detail_kasus',
        'rujukan',
    ])->forUser(Auth::user())->where('id_laporan', $id)->firstOrFail();

    return view('backend.layout.page_admin.laporan.preview_laporan', compact('laporan'));
}

    public function proses(Request $request)
    {
        if (Auth::user()->isAdminDinsos()) {
            return redirect()->route('dinsos.laporan.index');
        }

        $query = Laporan::with(['akun', 'detail_pelapor', 'detail_penerima_manfaat', 'detail_terlapor', 'rujukan'])
            ->forUser(Auth::user())
            ->whereIn('status', ['dikirim', 'diterima', 'diproses', 'dirujuk']);

        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $like = '%' . SearchHelper::escapeLike($search) . '%';
            $parsedDate = LaporanSearchParser::parse($search);

            $query->where(function ($q) use ($like, $parsedDate) {
                $q->where('id_laporan', 'like', $like)
                    ->orWhere('judul', 'like', $like)
                    ->orWhereHas('detail_pelapor', function ($pelapor) use ($like) {
                        $pelapor->where('nama', 'like', $like);
                    });

                if ($parsedDate) {
                    $this->applyParsedDate($q, $parsedDate);
                }
            });
        }

        $status = strtolower(trim((string) $request->input('status', '')));

        if (in_array($status, ['dikirim', 'diterima', 'diproses', 'dirujuk'], true)) {
            $query->where('status', $status);
        }

        $laporan = $query->latest('created_at')->get();

        return view('backend.layout.page_admin.laporan.proses_laporan', compact('laporan'));
    }

    /**
     * Menerima laporan baru (dikirim -> diterima) langsung dari tabel /laporan
     * atau halaman detail /laporan-cepat/{id}.
     */
    public function terima($id)
    {
        abort_if(Auth::user()->isAdminDinsos(), 403, 'Admin Dinsos tidak dapat menerima laporan PPA.');

        try {
            $laporan = Laporan::with('akun')->forUser(Auth::user())->where('id_laporan', $id)->firstOrFail();

            if ($laporan->status !== 'dikirim') {
                if (request()->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Hanya laporan berstatus Dikirim yang dapat diterima.',
                    ], 422);
                }

                return redirect()->back()->with('error', 'Hanya laporan berstatus Dikirim yang dapat diterima.');
            }

            $statusLama = $laporan->status;
            $laporan->status = 'diterima';
            $laporan->save();

            ActivityLog::record('laporan_status', "Menerima laporan #{$laporan->id_laporan} ({$statusLama} → diterima).", 'laporan', $laporan->id_laporan);
            LaporanStatusNotifier::notifyStatusChanged($laporan, $statusLama, 'diterima');

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Laporan berhasil diterima.',
                    'status' => 'diterima',
                ]);
            }

            return redirect()->back()->with('success', 'Laporan berhasil diterima.');
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menerima laporan: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal menerima laporan.');
        }
    }

public function selesai($id)
    {
        // Penyelesaian laporan operasional memakai endpoint Dinsos sendiri.
        abort_if(Auth::user()->isAdminDinsos(), 403, 'Admin Dinsos tidak dapat menyelesaikan laporan PPA.');

        try {
            $laporan = Laporan::with('akun')->forUser(Auth::user())->where('id_laporan', $id)->firstOrFail();
            
            // Pastikan laporan sudah diproses atau dirujuk sebelum diselesaikan
            if (! in_array($laporan->status, ['diproses', 'dirujuk'], true)) {
                if (request()->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Laporan harus diproses atau dirujuk terlebih dahulu sebelum diselesaikan.'
                    ], 422);
                }
                
                return redirect()->route('laporan_proses')->with('error', 'Laporan harus diproses atau dirujuk terlebih dahulu.');
            }
            
            // Update status menjadi selesai
            $statusLama = $laporan->status;
            $laporan->status = 'selesai';
            $laporan->save();

            ActivityLog::record('laporan_status', "Menyelesaikan laporan #{$laporan->id_laporan} ({$statusLama} → selesai).", 'laporan', $laporan->id_laporan);
            LaporanStatusNotifier::notifyStatusChanged($laporan, $statusLama, 'selesai');

            // Cek apakah request AJAX
            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Laporan berhasil diselesaikan.'
                ]);
            }
            
            return redirect()->route('laporan_proses')->with('success', 'Laporan diselesaikan!');
            
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyelesaikan laporan: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->route('laporan_proses')->with('error', 'Gagal menyelesaikan laporan.');
        }
    }

    /**
     * Menolak laporan PPA yang tidak valid / spam / duplikat / di luar kewenangan
     * dengan alasan penolakan yang wajib dicatat (pengganti hapus permanen agar
     * jejak audit & nomor tiket pelapor tetap terjaga).
     */
    public function tolak(Request $request, $id)
    {
        if (Auth::user()->isAdminDinsos()) {
            abort(403, 'Admin Dinsos tidak memiliki kewenangan menolak laporan PPA.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        try {
            $laporan = Laporan::with('akun')
                ->forUser(Auth::user())
                ->where('id_laporan', $id)
                ->firstOrFail();

            if (! in_array($laporan->status, ['dikirim', 'diterima', 'diproses'], true)) {
                $message = 'Laporan dengan status saat ini tidak dapat ditolak.';
                if ($request->ajax() || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return back()->with('error', $message);
            }

            $statusLama = $laporan->status;
            $laporan->status = 'ditolak';
            $laporan->alasan_penolakan = trim((string) $validated['alasan_penolakan']);
            $laporan->save();

            // Alasan penolakan tidak ditulis ke audit log (potensi memuat detail sensitif)
            ActivityLog::record(
                'laporan_status',
                "Menolak laporan #{$laporan->id_laporan} ({$statusLama} → ditolak).",
                'laporan',
                $laporan->id_laporan
            );
            LaporanStatusNotifier::notifyStatusChanged($laporan, $statusLama, 'ditolak');

            if ($request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Laporan berhasil ditolak dengan alasan yang tercatat.',
                    'status' => 'ditolak',
                ]);
            }

            return back()->with('success', 'Laporan berhasil ditolak dengan alasan yang tercatat.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menolak laporan: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Gagal menolak laporan.');
        }
    }


public function rujuk(Request $request, $id)
    {
        if (Auth::user()->isAdminDinsos()) {
            abort(403, 'Admin Dinsos tidak memiliki kewenangan merujuk laporan.');
        }

        $validated = $request->validate([
            'instansi_tujuan' => ['required', 'string', Rule::in(RujukanLaporan::INSTANSI_TUJUAN_OPTIONS)],
            'instansi_lainnya' => ['nullable', 'string', 'max:150', 'required_if:instansi_tujuan,Instansi Lainnya'],
            'jenis_layanan' => ['required', 'string', Rule::in(RujukanLaporan::JENIS_LAYANAN_OPTIONS)],
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'ringkasan_rujukan' => ['nullable', 'string', 'max:3000'],
            'catatan_petugas' => ['nullable', 'string', 'max:2000'],
            'pesan_pelapor' => ['nullable', 'string', 'max:1000'],
            'file_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'instansi_tujuan.required' => 'Instansi tujuan rujukan wajib dipilih.',
            'instansi_tujuan.in' => 'Instansi tujuan rujukan tidak valid.',
            'instansi_lainnya.required_if' => 'Nama instansi tujuan wajib diisi bila memilih Instansi Lainnya.',
            'jenis_layanan.required' => 'Jenis layanan rujukan wajib dipilih.',
            'jenis_layanan.in' => 'Jenis layanan rujukan tidak valid.',
            'file_bukti.mimes' => 'Lampiran bukti rujukan harus berformat PDF, JPG, atau PNG.',
            'file_bukti.max' => 'Ukuran lampiran bukti rujukan maksimal 5 MB.',
        ]);

        try {
            $laporan = Laporan::with(['akun', 'detail_kasus'])
                ->forUser(Auth::user())
                ->where('id_laporan', $id)
                ->firstOrFail();

            // Laporan harus sudah diproses (atau sudah dirujuk untuk menambah rujukan paralel)
            if (! in_array($laporan->status, ['diproses', 'dirujuk'], true)) {
                if ($request->ajax() || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Laporan harus diproses terlebih dahulu sebelum dirujuk.',
                    ], 422);
                }

                return redirect()->route('laporan_proses')->with('error', 'Laporan harus diproses terlebih dahulu.');
            }

            $instansiFinal = $validated['instansi_tujuan'] === 'Instansi Lainnya'
                ? trim((string) $validated['instansi_lainnya'])
                : $validated['instansi_tujuan'];

            $now = now();
            $nomorSurat = ! empty($validated['nomor_surat'])
                ? trim((string) $validated['nomor_surat'])
                : RujukanLaporan::generateNomorSuratDraft($now);

            $ringkasanRujukan = ! empty($validated['ringkasan_rujukan'])
                ? trim((string) $validated['ringkasan_rujukan'])
                : (trim((string) optional($laporan->detail_kasus)->kronologi) ?: null);

            $buktiPath = null;
            $buktiNamaAsli = null;
            $buktiUploadedAt = null;
            if ($request->hasFile('file_bukti') && $request->file('file_bukti')->isValid()) {
                $uploaded = $request->file('file_bukti');
                $buktiPath = Storage::disk('local')->putFile('rujukan_bukti', $uploaded);
                $buktiNamaAsli = $uploaded->getClientOriginalName();
                $buktiUploadedAt = $now;
            }

            $namaPenandatangan = trim((string) SystemSetting::get('ppa_signer_name', SettingSchema::default('ppa_signer_name', ''))) ?: null;
            $jabatanPenandatangan = trim((string) SystemSetting::get('ppa_signer_title', SettingSchema::default('ppa_signer_title', 'Kepala UPTD Perlindungan Perempuan dan Anak'))) ?: null;
            $nipPenandatangan = trim((string) SystemSetting::get('ppa_signer_nip', SettingSchema::default('ppa_signer_nip', ''))) ?: null;

            $rujukan = $laporan->rujukan()->create([
                'dirujuk_oleh' => Auth::user()->id_akun ?? null,
                'nama_petugas' => Auth::user()->nama ?? 'Admin PPA',
                'instansi_tujuan' => $instansiFinal,
                'jenis_layanan' => $validated['jenis_layanan'],
                'nomor_surat' => $nomorSurat,
                'ringkasan_rujukan' => $ringkasanRujukan,
                'catatan_petugas' => ! empty($validated['catatan_petugas']) ? trim((string) $validated['catatan_petugas']) : null,
                'pesan_pelapor' => ! empty($validated['pesan_pelapor']) ? trim((string) $validated['pesan_pelapor']) : null,
                'nama_penandatangan' => $namaPenandatangan,
                'jabatan_penandatangan' => $jabatanPenandatangan,
                'nip_penandatangan' => $nipPenandatangan,
                'bukti_path' => $buktiPath,
                'bukti_nama_asli' => $buktiNamaAsli,
                'bukti_uploaded_at' => $buktiUploadedAt,
                'dirujuk_at' => $now,
            ]);

            $statusLama = $laporan->status;
            if ($laporan->status !== 'dirujuk') {
                $laporan->status = 'dirujuk';
                $laporan->save();
            }

            ActivityLog::record(
                'laporan_status',
                "Merujuk laporan #{$laporan->id_laporan} ke {$instansiFinal} ({$validated['jenis_layanan']}, No. {$nomorSurat}) [{$statusLama} → dirujuk].",
                'laporan',
                $laporan->id_laporan
            );
            LaporanStatusNotifier::notifyRujukan($laporan, $rujukan);

            $suratUrl = route('laporan.rujukan.surat', [$laporan->id_laporan, $rujukan->id]);

            if ($request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Laporan berhasil dirujuk ke {$instansiFinal} (No. Surat: {$nomorSurat}).",
                    'status' => 'dirujuk',
                    'rujukan_id' => $rujukan->id,
                    'nomor_surat' => $nomorSurat,
                    'surat_url' => $suratUrl,
                    'has_bukti' => $rujukan->hasBukti(),
                    'rujukan_count' => $laporan->rujukan()->count(),
                ]);
            }

            return back()
                ->with('success', "Laporan berhasil dirujuk ke {$instansiFinal} (No. Surat: {$nomorSurat})!")
                ->with('rujukan_surat_url', $suratUrl);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal merujuk laporan: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->route('laporan_proses')->with('error', 'Gagal merujuk laporan.');
        }
    }

    /**
     * Halaman pratinjau & cetak (A4 / Simpan PDF) Surat Pengantar Rujukan Resmi
     * UPTD PPA ke instansi mitra eksternal.
     */
    public function suratRujukan($id, $rujukanId)
    {
        if (Auth::user()->isAdminDinsos()) {
            abort(403, 'Admin Dinsos tidak memiliki akses ke surat rujukan PPA.');
        }

        $laporan = Laporan::with([
            'detail_pelapor',
            'detail_penerima_manfaat.informasi_anak',
            'detail_terlapor',
            'detail_kasus',
        ])->forUser(Auth::user())->where('id_laporan', $id)->firstOrFail();

        $rujukan = RujukanLaporan::where('id', $rujukanId)
            ->where('id_laporan', $laporan->id_laporan)
            ->firstOrFail();

        $instansiName = SystemSetting::get('instansi_name', SettingSchema::default('instansi_name', 'Dinas Sosial, Pemberdayaan Perempuan dan Perlindungan Anak'));
        $ppaUnitName = SystemSetting::get('ppa_unit_name', SettingSchema::default('ppa_unit_name', 'UPTD Perlindungan Perempuan dan Anak (PPA)'));
        $officeAddress = SystemSetting::get('office_address', 'Jl. Pemuda No. 45, Kabupaten Nganjuk');
        $hotlineNumber = SystemSetting::get('hotline_number', '');
        $officeEmail = SystemSetting::get('office_email', '');
        $appLogo = SystemSetting::get('app_logo');
        $kopLogo = ($appLogo && is_file(public_path($appLogo)))
            ? $appLogo
            : 'admin/assets_2/images/logo_nganjuk.png';

        $jabatanPenandatangan = $rujukan->jabatan_penandatangan
            ?: SystemSetting::get('ppa_signer_title', SettingSchema::default('ppa_signer_title', 'Kepala UPTD Perlindungan Perempuan dan Anak'));
        $namaPenandatangan = $rujukan->nama_penandatangan
            ?: SystemSetting::get('ppa_signer_name', SettingSchema::default('ppa_signer_name', ''));
        $nipPenandatangan = $rujukan->nip_penandatangan
            ?: SystemSetting::get('ppa_signer_nip', SettingSchema::default('ppa_signer_nip', ''));

        return view('backend.layout.page_admin.laporan.surat_rujukan', compact(
            'laporan',
            'rujukan',
            'instansiName',
            'ppaUnitName',
            'officeAddress',
            'hotlineNumber',
            'officeEmail',
            'kopLogo',
            'jabatanPenandatangan',
            'namaPenandatangan',
            'nipPenandatangan'
        ));
    }

    /**
     * Unggah atau ganti lampiran bukti rujukan (scan surat bertanda tangan/stempel
     * atau tanda terima instansi tujuan) ke storage privat (di luar public/).
     */
    public function uploadBuktiRujukan(Request $request, $id, $rujukanId)
    {
        if (Auth::user()->isAdminDinsos()) {
            abort(403, 'Admin Dinsos tidak memiliki kewenangan mengunggah bukti rujukan PPA.');
        }

        $request->validate([
            'file_bukti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file_bukti.required' => 'Pilih berkas bukti rujukan terlebih dahulu.',
            'file_bukti.mimes' => 'Lampiran bukti rujukan harus berformat PDF, JPG, atau PNG.',
            'file_bukti.max' => 'Ukuran lampiran bukti rujukan maksimal 5 MB.',
        ]);

        $laporan = Laporan::forUser(Auth::user())
            ->where('id_laporan', $id)
            ->firstOrFail();

        $rujukan = RujukanLaporan::where('id', $rujukanId)
            ->where('id_laporan', $laporan->id_laporan)
            ->firstOrFail();

        $file = $request->file('file_bukti');
        $oldPath = $rujukan->bukti_path;

        $newPath = Storage::disk('local')->putFile('rujukan_bukti', $file);
        $rujukan->update([
            'bukti_path' => $newPath,
            'bukti_nama_asli' => $file->getClientOriginalName(),
            'bukti_uploaded_at' => now(),
        ]);

        if ($oldPath && $oldPath !== $newPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        ActivityLog::record(
            'dokumen',
            "Mengunggah bukti rujukan #{$rujukan->id} untuk laporan #{$laporan->id_laporan} ({$rujukan->instansi_tujuan}).",
            'laporan',
            $laporan->id_laporan
        );

        $buktiUrl = route('laporan.rujukan.bukti.show', [$laporan->id_laporan, $rujukan->id]);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Bukti rujukan berhasil diunggah.',
                'bukti_url' => $buktiUrl,
                'bukti_nama_asli' => $rujukan->bukti_nama_asli,
                'bukti_uploaded_at' => optional($rujukan->bukti_uploaded_at)->format('d-m-Y H:i'),
            ]);
        }

        return back()->with('success', 'Bukti rujukan berhasil diunggah.');
    }

    /**
     * Tampilkan/unduh file bukti rujukan dari storage privat khusus Admin PPA.
     */
    public function lihatBuktiRujukan($id, $rujukanId)
    {
        if (Auth::user()->isAdminDinsos()) {
            abort(403, 'Admin Dinsos tidak memiliki akses ke bukti rujukan PPA.');
        }

        $laporan = Laporan::forUser(Auth::user())
            ->where('id_laporan', $id)
            ->firstOrFail();

        $rujukan = RujukanLaporan::where('id', $rujukanId)
            ->where('id_laporan', $laporan->id_laporan)
            ->firstOrFail();

        if (! $rujukan->hasBukti() || ! Storage::disk('local')->exists($rujukan->bukti_path)) {
            abort(404, 'Berkas bukti rujukan tidak ditemukan.');
        }

        $fullPath = Storage::disk('local')->path($rujukan->bukti_path);
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($rujukan->bukti_nama_asli ?: basename($fullPath)));

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
public function proseskan($id)
    {
        try {
            $laporan = Laporan::forUser(Auth::user())->where('id_laporan', $id)->firstOrFail();
            
            
            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Proses Laporan...',
                    'redirect_url' => route('laporan.edit', $id)
                ]);
            }

            return redirect()->route('laporan.edit', $id);
            
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan tidak ditemukan: ' . $e->getMessage()
                ], 404);
            }
            
            return redirect()->route('laporan_proses')->with('error', 'Laporan tidak ditemukan.');
        }
    }

    
    public function edit($id)
    {
        if (Auth::user()->isAdminDinsos()) {
            return redirect()->route('dinsos.laporan.show', $id);
        }

        try {
            $laporan = Laporan::with([
                'detail_pelapor',
                'detail_penerima_manfaat.informasi_anak',
                'detail_terlapor',
                'detail_kasus'
            ])->forUser(Auth::user())->where('id_laporan', $id)->firstOrFail();

            return view('backend.layout.page_admin.laporan.edit_laporan', compact('laporan'));
            
        } catch (\Exception $e) {
            return redirect()->route('laporan_proses')->with('error', 'Laporan tidak ditemukan.');
        }
    }

public function update(Request $request, $id_laporan)
{
    // Edit data laporan operasional adalah wilayah Admin PPA. Admin Dinsos
    // sudah dialihkan ke halaman detail Dinsos untuk edit(), jadi endpoint
    // mutasi ini juga harus ditutup (termasuk laporan berstatus "dirujuk"
    // yang sengaja terlihat di daftar Dinsos).
    abort_if(Auth::user()->isAdminDinsos(), 403, 'Admin Dinsos tidak dapat mengubah laporan PPA.');

    try {
        $validatedData = $request->validate([
            'kategori' => ['required', Rule::in(Laporan::PPA_CATEGORIES)],
            'judul' => 'nullable|string|max:150',
            'kecamatan' => 'nullable|string|max:100',
            'layanan_pjsrk' => 'nullable|in:rehabilitasi_sosial,pengaduan_bencana,permasalahan_sosial',
            'pelapor.nama' => 'required',
            'pelapor.nik' => 'required',
            'pelapor.telepon' => 'required',
            'pelapor.alamat' => 'required',
            'kasus.kronologi' => 'required',
            'kasus.waktu' => 'nullable|date_format:H:i',
        ], [
            'kategori.required' => 'Kategori laporan harus diisi',
            'kategori.in' => 'Kategori laporan harus termasuk kategori resmi PPA',
            'pelapor.nama.required' => 'Nama pelapor harus diisi',
            'pelapor.nik.required' => 'NIK pelapor harus diisi',
            'pelapor.telepon.required' => 'Nomor telepon pelapor harus diisi',
            'pelapor.alamat.required' => 'Alamat pelapor harus diisi',
            'kasus.kronologi.required' => 'Kronologi kejadian harus diisi',
        ]);

        $laporan = Laporan::with([
            'akun',
            'detail_pelapor',
            'detail_penerima_manfaat.informasi_anak',
            'detail_terlapor',
            'detail_kasus',
        ])->forUser(Auth::user())->findOrFail($id_laporan);

        $statusLama = $laporan->status;

        $laporan->kategori = $request->kategori;

        if ($request->filled('judul')) {
            $laporan->judul = $request->judul;
        }

        if ($request->filled('kecamatan')) {
            $laporan->kecamatan = $request->kecamatan;
        }

        if ($request->filled('layanan_pjsrk') && array_key_exists($request->layanan_pjsrk, Laporan::LAYANAN_PJSRK)) {
            $laporan->layanan_pjsrk = $request->layanan_pjsrk;
        }

        if (in_array($laporan->status, ['dikirim', 'diterima'], true)) {
            $laporan->status = 'diproses';
        }
        $laporan->save();

        $pelaporData = [
            'nik' => $request->input('pelapor.nik'),
            'nama' => $request->input('pelapor.nama'),
            'alamat' => $request->input('pelapor.alamat'),
            'hubungan_dengan_korban' => $request->input('pelapor.hubungan') ?: '-',
            'no_telp' => $request->input('pelapor.telepon'),
        ];

        if ($laporan->detail_pelapor) {
            $laporan->detail_pelapor->update($pelaporData);
        } else {
            $laporan->detail_pelapor()->create($pelaporData);
        }

        $penerima = $laporan->detail_penerima_manfaat;
        $penerimaNama = trim((string) $request->input('penerima.nama', ''));
        if ($request->has('penerima') && $penerimaNama !== '') {
            $penerimaData = [
                'nik' => $request->input('penerima.nik') ?: null,
                'nama' => $penerimaNama,
                'tempat_lahir' => $request->input('penerima.ttl') ?: null,
                'tanggal_lahir' => $request->input('penerima.tanggal') ?: null,
                'umur' => $request->input('penerima.umur') !== null && $request->input('penerima.umur') !== ''
                    ? (int) $request->input('penerima.umur')
                    : null,
                'jenis_kelamin' => $request->input('penerima.jk') ?: null,
                'pekerjaan' => $request->input('penerima.pekerjaan') ?: null,
                'agama' => $request->input('penerima.agama') ?: null,
                'pendidikan' => $request->input('penerima.pendidikan') ?: null,
                'alamat' => $request->input('penerima.alamat') ?: null,
                'hubungan_dengan_terlapor' => $request->input('penerima.hubungan_terlapor') ?: null,
                'notelp' => $request->input('penerima.telepon') ?: null,
                'informasi_tambahan' => $request->input('penerima.informasi_tambahan') ?: null,
            ];

            if ($penerima) {
                $penerima->update($penerimaData);
            } else {
                $penerima = $laporan->detail_penerima_manfaat()->create($penerimaData);
            }
        }

        $terlaporNama = trim((string) $request->input('terlapor.nama', ''));
        if ($request->has('terlapor') && $terlaporNama !== '') {
            $terlaporData = [
                'nik' => $request->input('terlapor.nik') ?: null,
                'nama' => $terlaporNama,
                'umur' => $request->input('terlapor.umur') !== null && $request->input('terlapor.umur') !== ''
                    ? (int) $request->input('terlapor.umur')
                    : null,
                'alamat' => $request->input('terlapor.alamat') ?: null,
                'jenis_kelamin' => $request->input('terlapor.jk') ?: null,
                'hubungan_dengan_korban' => $request->input('terlapor.hubungan') ?: null,
                'informasi_tambahan' => $request->input('terlapor.informasi_tambahan') ?: null,
            ];

            if ($laporan->detail_terlapor) {
                $laporan->detail_terlapor->update($terlaporData);
            } else {
                $laporan->detail_terlapor()->create($terlaporData);
            }
        }

        if ($request->has('kasus') && $request->input('kasus.kronologi')) {
            $kasusData = [
                'tanggal' => $request->input('kasus.tanggal') ?: null,
                'waktu_kejadian' => $request->input('kasus.waktu') ?: null,
                'tempat_kejadian' => $request->input('kasus.tempat') ?: '-',
                'kronologi' => $request->input('kasus.kronologi'),
            ];

            if ($laporan->detail_kasus) {
                $laporan->detail_kasus->update($kasusData);
            } else {
                $laporan->detail_kasus()->create($kasusData);
            }
        }

        // Sinkron dengan Mobile: hanya `nama` anak yang wajib, 6 field lainnya opsional (boleh null)
        // sehingga data anak parsial yang dikirim dari Mobile tidak pernah terhapus saat diedit admin.
        if ($penerima && ($request->has('anak') || $request->input('anak_sync') === '1')) {
            $existingAnakIds = [];
            $anakInput = $request->input('anak', []);

            if (is_array($anakInput)) {
                foreach ($anakInput as $dataAnak) {
                    $namaAnak = trim((string) ($dataAnak['nama'] ?? ''));
                    if ($namaAnak === '') {
                        continue;
                    }

                    $anakPayload = [
                        'nama' => $namaAnak,
                        'tanggal_lahir' => !empty($dataAnak['tanggal']) ? $dataAnak['tanggal'] : null,
                        'umur' => isset($dataAnak['umur']) && $dataAnak['umur'] !== '' ? (int) $dataAnak['umur'] : null,
                        'jenis_kelamin' => !empty($dataAnak['jenis_kelamin']) ? $dataAnak['jenis_kelamin'] : null,
                        'pendidikan' => !empty($dataAnak['pendidikan']) ? $dataAnak['pendidikan'] : null,
                        'agama' => !empty($dataAnak['agama']) ? $dataAnak['agama'] : null,
                        'status' => !empty($dataAnak['status']) ? $dataAnak['status'] : null,
                    ];

                    if (!empty($dataAnak['id'])) {
                        $anak = $penerima->informasi_anak()->find($dataAnak['id']);
                        if ($anak) {
                            $anak->update($anakPayload);
                            $existingAnakIds[] = $anak->id_anak;
                        }
                    } else {
                        $anakBaru = $penerima->informasi_anak()->create($anakPayload);
                        $existingAnakIds[] = $anakBaru->id_anak;
                    }
                }

                if (count($existingAnakIds) > 0) {
                    $penerima->informasi_anak()->whereNotIn('id_anak', $existingAnakIds)->delete();
                } elseif ($request->input('anak_sync') === '1') {
                    $penerima->informasi_anak()->delete();
                }
            }
        }

        // Audit & Notifikasi Mobile: status berubah (dikirim/diterima → diproses) atau pembaruan data.
        if ($statusLama !== $laporan->status) {
            ActivityLog::record('laporan_status', "Memproses laporan #{$laporan->id_laporan} ({$statusLama} → {$laporan->status}).", 'laporan', $laporan->id_laporan);
            LaporanStatusNotifier::notifyStatusChanged($laporan, $statusLama, $laporan->status);
        } else {
            ActivityLog::record('data', "Memperbarui data laporan #{$laporan->id_laporan}.", 'laporan', $laporan->id_laporan);
        }

        return redirect()->route('laporan_proses')
            ->with('success', 'Laporan berhasil diproses.');

    } catch (\Illuminate\Validation\ValidationException $e) {
        throw $e;
    } catch (\Exception $e) {
        return redirect()->route('laporan_proses')
            ->with('error', 'Gagal mengupdate laporan.');
    }
}



public function destroy($id)
{
    // Laporan pengaduan merupakan arsip publik & potensi alat bukti hukum
    // (UU Kearsipan & SOP UPTD PPA) sehingga tidak diperbolehkan dihapus
    // permanen oleh role mana pun. Laporan tidak valid/spam ditangani lewat
    // aksi Tolak (status = ditolak + alasan_penolakan).
    abort(403, 'Laporan pengaduan bersifat arsip permanen dan tidak dapat dihapus. Gunakan aksi Tolak untuk laporan tidak valid.');
}



}
