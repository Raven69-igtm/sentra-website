@extends('backend.superadmin.layout.superadmin_layout')

@section('admin')
<div class="container-fluid px-4">
    @include('backend.superadmin.components.page-header', [
        'title' => 'Keamanan & Akses Sistem',
        'subtitle' => 'Pantau dan kelola sesi login web aktif, token API aplikasi mobile, serta tindak lanjuti percobaan login gagal.',
        'icon' => 'fa-shield-halved',
        'actionUrl' => route('superadmin.settings.index', ['tab' => 'security']),
        'actionLabel' => 'Kebijakan Keamanan',
        'actionIcon' => 'fa-sliders',
        'actionClass' => 'btn-oripio-light',
    ])

    @include('backend.superadmin.components.alerts')

    {{-- RINGKASAN KEAMANAN --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-lg-6 col-md-6 col-12" data-reveal style="--d: 40ms;">
            <div class="card sa-card h-100">
                <div class="card-body d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="sa-label">Sesi Login Aktif</div>
                        <div class="sa-number" data-countup data-target="{{ (int) $summary['sessions_total'] }}">{{ number_format($summary['sessions_total']) }}</div>
                        <div class="sa-hint">{{ number_format($summary['sessions_online']) }} aktif 15 menit terakhir · batas {{ $summary['session_lifetime'] }}m</div>
                    </div>
                    <div class="sa-icon sa-icon-success">
                        <i class="fa fa-users" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-6 col-md-6 col-12" data-reveal style="--d: 90ms;">
            <div class="card sa-card h-100">
                <div class="card-body d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="sa-label">Token API Aktif</div>
                        <div class="sa-number" data-countup data-target="{{ (int) $summary['tokens_active'] }}">{{ number_format($summary['tokens_active']) }}</div>
                        <div class="sa-hint">{{ number_format($summary['tokens_total']) }} total token · {{ number_format($summary['tokens_expired']) }} kedaluwarsa</div>
                    </div>
                    <div class="sa-icon sa-icon-info">
                        <i class="fa fa-key" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-6 col-md-6 col-12" data-reveal style="--d: 140ms;">
            <div class="card sa-card h-100">
                <div class="card-body d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="sa-label">Token Segera Habis</div>
                        <div class="sa-number" data-countup data-target="{{ (int) $summary['tokens_expiring'] }}">{{ number_format($summary['tokens_expiring']) }}</div>
                        <div class="sa-hint {{ $summary['tokens_expiring'] > 0 ? 'text-warning' : '' }}">Kedaluwarsa dalam 7 hari ke depan</div>
                    </div>
                    <div class="sa-icon sa-icon-warning">
                        <i class="fa fa-hourglass-half" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-6 col-md-6 col-12" data-reveal style="--d: 190ms;">
            <div class="card sa-card h-100">
                <div class="card-body d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="sa-label">Login Gagal (24 Jam)</div>
                        <div class="sa-number" data-countup data-target="{{ (int) $summary['failed_24h'] }}">{{ number_format($summary['failed_24h']) }}</div>
                        <div class="sa-hint {{ $summary['failed_24h'] > 0 ? 'text-warning' : '' }}">
                            {{ $summary['blocked_ips_count'] > 0 ? $summary['blocked_ips_count'] . ' IP sedang diblokir sementara' : ($summary['failed_24h'] > 0 ? 'Perlu ditinjau di tab Failed Logins' : 'Tidak ada anomali 24 jam terakhir') }}
                        </div>
                    </div>
                    <div class="sa-icon {{ $summary['failed_24h'] > 0 ? 'sa-icon-warning' : 'sa-icon-primary' }}">
                        <i class="fa fa-shield-halved" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KONTEN UTAMA BERTAB --}}
    <div class="card p-2" data-reveal style="--d: 240ms;">
        <div class="card-body p-3">
            {{-- NAVIGASI TAB --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div class="d-flex flex-wrap align-items-center gap-2" role="tablist" aria-label="Tab pengelolaan keamanan">
                    <a href="{{ route('superadmin.security.index', ['tab' => 'sessions']) }}" wire:navigate
                        class="btn btn-sm {{ $activeTab === 'sessions' ? 'btn-oripio-primary' : 'btn-oripio-light' }}"
                        @if ($activeTab === 'sessions') aria-current="page" @endif>
                        <i class="fa fa-desktop me-1" aria-hidden="true"></i> Active Sessions
                        <span class="ms-1 sa-mono" style="font-size: 0.74rem; opacity: 0.85;">({{ $summary['sessions_total'] }})</span>
                    </a>
                    <a href="{{ route('superadmin.security.index', ['tab' => 'tokens']) }}" wire:navigate
                        class="btn btn-sm {{ $activeTab === 'tokens' ? 'btn-oripio-primary' : 'btn-oripio-light' }}"
                        @if ($activeTab === 'tokens') aria-current="page" @endif>
                        <i class="fa fa-key me-1" aria-hidden="true"></i> API Tokens
                        <span class="ms-1 sa-mono" style="font-size: 0.74rem; opacity: 0.85;">({{ $summary['tokens_total'] }})</span>
                    </a>
                    <a href="{{ route('superadmin.security.index', ['tab' => 'failed']) }}" wire:navigate
                        class="btn btn-sm {{ $activeTab === 'failed' ? 'btn-oripio-primary' : 'btn-oripio-light' }}"
                        @if ($activeTab === 'failed') aria-current="page" @endif>
                        <i class="fa fa-triangle-exclamation me-1" aria-hidden="true"></i> Failed Logins
                        <span class="ms-1 sa-mono" style="font-size: 0.74rem; opacity: 0.85;">({{ $summary['failed_24h'] }})</span>
                    </a>
                </div>

                @if ($activeTab === 'sessions' && $summary['other_sessions'] > 0)
                    <form method="POST" action="{{ route('superadmin.security.sessions.revoke-others') }}" id="sa-revoke-other-sessions-form" class="m-0">
                        @csrf
                        <button type="button" class="btn btn-sm btn-oripio-light text-danger"
                            onclick="confirmSecurityAction('sa-revoke-other-sessions-form', 'Putus Semua Sesi Lain?', 'Seluruh akun lain yang sedang login ke web ({{ $summary['other_sessions'] }} sesi) akan dikeluarkan secara paksa. Sesi Anda tetap aman.', 'Ya, Putus Semua')">
                            <i class="fa fa-power-off me-1" aria-hidden="true"></i> Putus Semua Sesi Lain ({{ $summary['other_sessions'] }})
                        </button>
                    </form>
                @elseif ($activeTab === 'tokens' && $summary['tokens_expired'] > 0)
                    <form method="POST" action="{{ route('superadmin.security.tokens.prune-expired') }}" id="sa-prune-tokens-form" class="m-0">
                        @csrf
                        <button type="button" class="btn btn-sm btn-oripio-light text-danger"
                            onclick="confirmSecurityAction('sa-prune-tokens-form', 'Bersihkan Token Kedaluwarsa?', 'Sebanyak {{ $summary['tokens_expired'] }} token API yang sudah kedaluwarsa akan dihapus permanen dari database.', 'Ya, Bersihkan')">
                            <i class="fa fa-broom me-1" aria-hidden="true"></i> Bersihkan Token Kedaluwarsa ({{ $summary['tokens_expired'] }})
                        </button>
                    </form>
                @elseif ($activeTab === 'failed')
                    <a href="{{ route('superadmin.audit.index', ['tab' => 'login', 'status' => 'gagal']) }}" wire:navigate class="btn btn-sm btn-oripio-light">
                        <i class="fa fa-external-link-alt me-1" aria-hidden="true"></i> Buka Filter Lengkap di Audit Activity
                    </a>
                @endif
            </div>

            {{-- TAB 1: ACTIVE SESSIONS --}}
            @if ($activeTab === 'sessions')
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h5 class="fw-bold text-dark mb-1" style="font-size: 1rem;">Daftar Sesi Login Web Aktif</h5>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">
                            Menampilkan sesi akun terautentikasi dalam {{ $summary['session_lifetime'] }} menit terakhir. Sesi pengunjung anonim tidak ditampilkan.
                        </p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-jigate">
                        <thead>
                            <tr>
                                <th>Pengguna</th>
                                <th>Peran</th>
                                <th>Perangkat &amp; Browser</th>
                                <th>Alamat IP</th>
                                <th>Aktivitas Terakhir</th>
                                <th class="text-center">Status</th>
                                <th class="text-end" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-stagger-rows>
                            @forelse ($sessions as $ses)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $ses['nama'] }}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">{{ $ses['email'] }}</div>
                                    </td>
                                    <td>
                                        <span class="jigate-tag jigate-tag-gray">{{ $ses['role_label'] }}</span>
                                    </td>
                                    <td>
                                        <span class="text-dark" style="font-size: 0.84rem;">{{ $ses['device'] }}</span>
                                    </td>
                                    <td class="sa-mono text-muted" style="font-size: 0.8rem;">{{ $ses['ip_address'] }}</td>
                                    <td>
                                        <div class="sa-mono text-dark" style="font-size: 0.8rem;">{{ $ses['last_activity_label'] }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $ses['last_activity_diff'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        @if ($ses['is_current'])
                                            <span class="jigate-tag jigate-tag-green">Sesi Saat Ini</span>
                                        @elseif ($ses['is_online'])
                                            <span class="jigate-tag jigate-tag-blue">Aktif</span>
                                        @else
                                            <span class="jigate-tag jigate-tag-gray">Idle</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if ($ses['is_current'])
                                            <span class="text-muted small">Terlindungi</span>
                                        @else
                                            <form method="POST" action="{{ route('superadmin.security.sessions.revoke', ['sessionId' => $ses['id']]) }}" id="revoke-ses-{{ $loop->index }}" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm btn-oripio-light text-danger"
                                                    style="padding: 4px 10px; font-size: 0.76rem;"
                                                    onclick="confirmSecurityAction('revoke-ses-{{ $loop->index }}', 'Putus Sesi Ini?', 'Pengguna {{ addslashes($ses['nama']) }} akan langsung keluar dari sesi web pada perangkat {{ addslashes($ses['device']) }}.', 'Ya, Putus Sesi')">
                                                    <i class="fa fa-sign-out-alt me-1" aria-hidden="true"></i> Putus Sesi
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
                                        <i class="fa fa-desktop fa-2x mb-2 opacity-50" aria-hidden="true"></i>
                                        <p class="mb-0">Belum ada sesi login web aktif tercatat.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            {{-- TAB 2: API TOKENS --}}
            @elseif ($activeTab === 'tokens')
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h5 class="fw-bold text-dark mb-1" style="font-size: 1rem;">Daftar Token API Aplikasi Mobile</h5>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">
                            Kelola token akses Sanctum untuk perangkat mobile. Token mentah tidak pernah ditampilkan.
                        </p>
                    </div>
                </div>

                <div class="p-3 mb-3 d-flex align-items-start gap-2"
                     style="background: var(--info-bg); border: 1px solid var(--info-bd); border-radius: 8px; color: var(--info-fg); font-size: 0.82rem;">
                    <i class="fa fa-circle-info mt-1" aria-hidden="true"></i>
                    <div>
                        <strong>Apa itu API Token?</strong> Setiap kali pengguna masuk melalui <strong>aplikasi mobile SENTRA</strong>, server menerbitkan kunci akses digital (Sanctum) yang berlaku selama <strong>30 hari</strong> agar pengguna tidak perlu login ulang di setiap layar. Cabut token jika perangkat pengguna hilang atau dicurigai disalahgunakan — token mentah tidak pernah ditampilkan di sini.
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('superadmin.security.index', array_filter(['tab' => 'tokens', 'filter' => 'all', 'q' => $tokenSearch])) }}" wire:navigate
                            class="btn btn-sm {{ $tokenFilter === 'all' ? 'btn-oripio-primary' : 'btn-oripio-light' }}">
                            Semua ({{ $summary['tokens_total'] }})
                        </a>
                        <a href="{{ route('superadmin.security.index', array_filter(['tab' => 'tokens', 'filter' => 'expiring', 'q' => $tokenSearch])) }}" wire:navigate
                            class="btn btn-sm {{ $tokenFilter === 'expiring' ? 'btn-oripio-primary' : 'btn-oripio-light' }}">
                            Segera Habis ({{ $summary['tokens_expiring'] }})
                        </a>
                        <a href="{{ route('superadmin.security.index', array_filter(['tab' => 'tokens', 'filter' => 'expired', 'q' => $tokenSearch])) }}" wire:navigate
                            class="btn btn-sm {{ $tokenFilter === 'expired' ? 'btn-oripio-primary' : 'btn-oripio-light' }}">
                            Kedaluwarsa ({{ $summary['tokens_expired'] }})
                        </a>
                    </div>

                    <form method="GET" action="{{ route('superadmin.security.index') }}" class="d-flex align-items-center gap-2 m-0">
                        <input type="hidden" name="tab" value="tokens">
                        @if ($tokenFilter !== 'all')
                            <input type="hidden" name="filter" value="{{ $tokenFilter }}">
                        @endif
                        <div class="search-pill-wrapper" style="height: 36px; min-width: 240px;">
                            <i class="fa fa-search text-muted" style="font-size: 0.8rem;"></i>
                            <input type="search" name="q" value="{{ $tokenSearch }}" placeholder="Cari nama, email, atau token..." style="font-size: 0.82rem;">
                        </div>
                        <button type="submit" class="btn btn-sm btn-oripio-light" style="height: 36px;">Cari</button>
                        @if ($tokenSearch !== '')
                            <a href="{{ route('superadmin.security.index', ['tab' => 'tokens', 'filter' => $tokenFilter]) }}" wire:navigate class="btn btn-sm btn-oripio-light" style="height: 36px; display: inline-flex; align-items: center;">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-jigate">
                        <thead>
                            <tr>
                                <th>Pemilik Akun</th>
                                <th>Nama Token</th>
                                <th>Terakhir Dipakai</th>
                                <th>Masa Berlaku</th>
                                <th class="text-center">Status</th>
                                <th class="text-end" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-stagger-rows>
                            @forelse ($tokens as $tok)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $tok['owner_name'] }}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">{{ $tok['owner_email'] }} · {{ $tok['role_label'] }}</div>
                                    </td>
                                    <td>
                                        <code class="text-dark" style="font-size: 0.78rem; background: var(--surface-muted); padding: 3px 8px; border-radius: 6px; border: 1px solid var(--border);">{{ $tok['token_name'] }}</code>
                                    </td>
                                    <td class="sa-mono text-muted" style="font-size: 0.8rem;">{{ $tok['last_used_label'] }}</td>
                                    <td>
                                        <div class="sa-mono text-dark" style="font-size: 0.8rem;">{{ $tok['expires_label'] }}</div>
                                        @if ($tok['expires_diff'])
                                            <div class="text-muted" style="font-size: 0.74rem;">{{ $tok['expires_diff'] }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="jigate-tag {{ $tok['status_class'] }}">{{ $tok['status_label'] }}</span>
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('superadmin.security.tokens.revoke', ['tokenId' => $tok['id']]) }}" id="revoke-tok-{{ $tok['id'] }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-oripio-light text-danger"
                                                style="padding: 4px 10px; font-size: 0.76rem;"
                                                onclick="confirmSecurityAction('revoke-tok-{{ $tok['id'] }}', 'Cabut Token API?', 'Token {{ addslashes($tok['token_name']) }} milik {{ addslashes($tok['owner_name']) }} akan langsung dicabut sehingga perangkat mobile harus login ulang.', 'Ya, Cabut Token')">
                                                <i class="fa fa-ban me-1" aria-hidden="true"></i> Cabut
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="fa fa-key fa-2x mb-2 opacity-50" aria-hidden="true"></i>
                                        <p class="mb-0">
                                            {{ $tokenSearch !== '' ? 'Tidak ada token API yang cocok dengan pencarian Anda.' : ($tokenFilter === 'expiring' ? 'Tidak ada token API yang akan kedaluwarsa dalam 7 hari ke depan.' : ($tokenFilter === 'expired' ? 'Tidak ada token API yang kedaluwarsa.' : 'Belum ada token API mobile terdaftar.')) }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($tokens->hasPages())
                    <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <small class="text-muted">Menampilkan {{ $tokens->firstItem() }}–{{ $tokens->lastItem() }} dari {{ $tokens->total() }} token</small>
                        <div>{{ $tokens->links() }}</div>
                    </div>
                @endif

            {{-- TAB 3: FAILED LOGINS --}}
            @else
                {{-- DAFTAR IP YANG SEDANG DIBLOKIR SEMENTARA --}}
                @if (! empty($blockedIps))
                    <div class="p-3 mb-3" style="background: var(--danger-bg); border: 1px solid var(--danger-bd); border-radius: 8px;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                            <div class="fw-bold" style="color: var(--danger-fg); font-size: 0.88rem;">
                                <i class="fa fa-ban me-1" aria-hidden="true"></i> Alamat IP Diblokir Sementara ({{ count($blockedIps) }})
                            </div>
                            <small style="color: var(--danger-fg);">Akses login dari IP di bawah ini ditolak otomatis hingga masa blokir berakhir.</small>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            @foreach ($blockedIps as $blk)
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2"
                                     style="background: #ffffff; border: 1px solid var(--danger-bd); border-radius: 6px;">
                                    <div>
                                        <span class="sa-mono fw-bold text-dark" style="font-size: 0.84rem;">{{ $blk['ip'] }}</span>
                                        <span class="text-muted ms-2" style="font-size: 0.78rem;">{{ $blk['reason'] }}</span>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            Diblokir oleh {{ $blk['blocked_by'] }} · Berakhir {{ $blk['expires_at_label'] }} ({{ $blk['expires_diff'] }})
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('superadmin.security.ip.unblock', ['ip' => $blk['ip']]) }}" id="unblock-ip-{{ $loop->index }}" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-oripio-light"
                                            style="padding: 4px 10px; font-size: 0.76rem;"
                                            onclick="confirmSecurityAction('unblock-ip-{{ $loop->index }}', 'Buka Blokir IP {{ $blk['ip'] }}?', 'Alamat IP {{ $blk['ip'] }} akan kembali diizinkan mencoba login.', 'Ya, Buka Blokir', '#059669')">
                                            <i class="fa fa-lock-open me-1" aria-hidden="true"></i> Buka Blokir
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1" style="font-size: 1rem;">Riwayat Percobaan Login Gagal &amp; Tindakan</h5>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">
                            Catatan audit bersifat permanen. Blokir sementara IP eksternal yang mencurigakan, atau buka kunci <em>rate-limit</em> saat akun staf sedang ditangguhkan akibat salah sandi.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('superadmin.security.ip.block') }}" class="d-flex flex-wrap align-items-center gap-2 m-0">
                        @csrf
                        <input type="text" name="ip" class="form-control form-control-sm sa-mono"
                            placeholder="Blokir IP (mis. 203.0.113.10)" required
                            style="width: 210px; height: 34px; font-size: 0.8rem;">
                        <select name="hours" class="form-select form-select-sm" style="width: 115px; height: 34px; font-size: 0.8rem;">
                            <option value="24" selected>24 Jam</option>
                            <option value="72">3 Hari</option>
                            <option value="168">7 Hari</option>
                        </select>
                        <input type="hidden" name="reason" value="Diblokir manual oleh Superadmin">
                        <button type="submit" class="btn btn-sm btn-oripio-light text-danger" style="height: 34px; font-size: 0.78rem; white-space: nowrap;">
                            <i class="fa fa-ban me-1" aria-hidden="true"></i> Blokir IP
                        </button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-jigate">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Aktor / Target</th>
                                <th>Alamat IP</th>
                                <th>Keterangan</th>
                                <th class="text-end" style="width: 270px;">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody data-stagger-rows>
                            @forelse ($failedLogins as $log)
                                <tr>
                                    <td class="sa-mono text-dark" style="font-size: 0.8rem; white-space: nowrap;">
                                        {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, H:i') : '-' }}
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $log->nama ?: 'Tidak Dikenal' }}</div>
                                        @if ($log->target_email)
                                            <div class="text-muted" style="font-size: 0.76rem;">
                                                {{ $log->target_email }}
                                                @if ($log->is_rate_limited)
                                                    <span class="jigate-tag jigate-tag-amber ms-1" style="font-size: 0.66rem;">Terkunci ({{ $log->rate_limit_seconds }}d)</span>
                                                @elseif ($log->rate_limit_attempts > 0)
                                                    <span class="jigate-tag jigate-tag-amber ms-1" style="font-size: 0.66rem;">Salah {{ $log->rate_limit_attempts }}/{{ $log->max_login_attempts }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="sa-mono" style="font-size: 0.8rem; white-space: nowrap;">
                                        <span>{{ $log->ip_address ?: '-' }}</span>
                                        @if ($log->is_ip_blocked)
                                            <span class="jigate-tag jigate-tag-rose ms-1" style="font-size: 0.68rem;">Diblokir</span>
                                        @elseif ($log->is_current_ip)
                                            <span class="jigate-tag jigate-tag-gray ms-1" style="font-size: 0.68rem;">IP Anda</span>
                                        @endif
                                    </td>
                                    <td class="text-muted" style="font-size: 0.82rem;">{{ $log->description ?: 'Percobaan login gagal' }}</td>
                                    <td class="text-end" style="white-space: nowrap;">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            @if ($log->ip_address)
                                                @if ($log->is_ip_blocked)
                                                    <form method="POST" action="{{ route('superadmin.security.ip.unblock', ['ip' => $log->ip_address]) }}" id="row-unblock-ip-{{ $log->id }}" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="btn btn-sm btn-oripio-light"
                                                            style="padding: 4px 9px; font-size: 0.75rem; color: var(--primary);"
                                                            title="Buka blokir akses login untuk IP ini"
                                                            onclick="confirmSecurityAction('row-unblock-ip-{{ $log->id }}', 'Buka Blokir IP {{ $log->ip_address }}?', 'Alamat IP {{ $log->ip_address }} akan kembali diizinkan mencoba login.', 'Ya, Buka Blokir', '#059669')">
                                                            <i class="fa fa-lock-open me-1" aria-hidden="true"></i> Buka Blokir
                                                        </button>
                                                    </form>
                                                @elseif ($log->is_current_ip)
                                                    <button type="button" class="btn btn-sm btn-oripio-light text-muted" disabled
                                                        style="padding: 4px 9px; font-size: 0.75rem; opacity: 0.65; cursor: not-allowed;"
                                                        title="IP yang sedang Anda gunakan ({{ $log->ip_address }}) dilindungi agar tidak terkunci dari sistem">
                                                        <i class="fa fa-shield-halved me-1" aria-hidden="true"></i> IP Anda
                                                    </button>
                                                @else
                                                    <form method="POST" action="{{ route('superadmin.security.ip.block') }}" id="block-ip-{{ $log->id }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="ip" value="{{ $log->ip_address }}">
                                                        <input type="hidden" name="hours" value="24">
                                                        <input type="hidden" name="reason" value="Percobaan login gagal ({{ $log->target_email ?: $log->nama }})">
                                                        <button type="button" class="btn btn-sm btn-oripio-light text-danger"
                                                            style="padding: 4px 9px; font-size: 0.75rem;"
                                                            title="Blokir akses login dari IP ini selama 24 jam"
                                                            onclick="confirmSecurityAction('block-ip-{{ $log->id }}', 'Blokir IP {{ $log->ip_address }}?', 'Seluruh percobaan login dari alamat IP {{ $log->ip_address }} akan ditolak sementara selama 24 jam.', 'Ya, Blokir 24 Jam')">
                                                            <i class="fa fa-ban me-1" aria-hidden="true"></i> Blokir IP
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif

                                            @if ($log->ip_address && $log->target_email && ($log->is_rate_limited || $log->rate_limit_attempts > 0))
                                                <form method="POST" action="{{ route('superadmin.security.ratelimit.clear') }}" id="unlock-rl-{{ $log->id }}" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="email" value="{{ $log->target_email }}">
                                                    <input type="hidden" name="ip" value="{{ $log->ip_address }}">
                                                    <button type="button" class="btn btn-sm btn-oripio-light"
                                                        style="padding: 4px 9px; font-size: 0.75rem; color: var(--primary);"
                                                        title="Reset kunci sementara percobaan login (rate-limit)"
                                                        onclick="confirmSecurityAction('unlock-rl-{{ $log->id }}', 'Buka Kunci Rate-Limit?', 'Penangguhan sementara akibat salah sandi untuk {{ addslashes($log->target_email) }} ({{ $log->ip_address }}) akan langsung direset.', 'Ya, Buka Kunci', '#059669')">
                                                        <i class="fa fa-unlock me-1" aria-hidden="true"></i> Buka Kunci
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($log->akun_id)
                                                <a href="{{ route('superadmin.akun.edit', $log->akun_id) }}" wire:navigate class="btn btn-sm btn-oripio-light" style="padding: 4px 9px; font-size: 0.75rem;" title="Tinjau / kelola akun">
                                                    <i class="fa fa-user-cog" aria-hidden="true"></i>
                                                </a>
                                            @endif

                                            <a href="{{ route('superadmin.audit.show', $log->id) }}" wire:navigate class="btn btn-sm btn-oripio-light" style="padding: 4px 9px; font-size: 0.75rem;" title="Lihat detail log audit">
                                                <i class="fa fa-eye" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="fa fa-shield-halved fa-2x mb-2 opacity-50" aria-hidden="true"></i>
                                        <p class="mb-0">Tidak ada percobaan login gagal tercatat.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($failedLogins->hasPages())
                    <div class="mt-3 d-flex justify-content-end">
                        {{ $failedLogins->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.confirmSecurityAction = function (formId, title, text, confirmText, confirmColor) {
        var form = document.getElementById(formId);
        if (!form) return;

        var isPositive = confirmColor && confirmColor.toLowerCase() === '#059669';

        window.sentraConfirm({
            title: title,
            text: text,
            variant: isPositive ? 'primary' : 'danger',
            confirmText: confirmText || 'Ya, Lanjutkan',
            cancelText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    };
</script>
@endpush
