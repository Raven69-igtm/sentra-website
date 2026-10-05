<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Akun;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Pusat Pengelolaan Keamanan & Akses Superadmin.
 *
 * Memungkinkan Superadmin memantau dan mengelola:
 * - Sesi login web aktif (putus sesi / force logout)
 * - Token API mobile Sanctum (pencarian, pagination, cabut token & bersihkan kedaluwarsa)
 * - Percobaan login gagal (blokir/buka blokir IP sementara, reset rate-limit, tinjau akun)
 *
 * Tidak pernah menampilkan nilai mentah hash token maupun payload sesi.
 */
class SuperadminSecurityController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = (string) $request->query('tab', 'sessions');
        if (! in_array($activeTab, ['sessions', 'tokens', 'failed'], true)) {
            $activeTab = 'sessions';
        }

        $tokenFilter = (string) $request->query('filter', 'all');
        if (! in_array($tokenFilter, ['all', 'expiring', 'expired'], true)) {
            $tokenFilter = 'all';
        }

        $tokenSearch = trim((string) $request->query('q', ''));
        $now = Carbon::now();
        $sessionLifetimeMinutes = max(15, (int) (SystemSetting::get('session_lifetime_minutes') ?: config('session.lifetime', 120)));
        $sessionCutoff = $now->copy()->subMinutes($sessionLifetimeMinutes)->getTimestamp();
        $onlineCutoff = $now->copy()->subMinutes(15)->getTimestamp();
        $currentSessionId = $request->session()->getId();
        $currentIp = (string) $request->ip();

        // 1. Sesi login web aktif (hanya akun terautentikasi)
        $sessionRows = DB::table('sessions')
            ->leftJoin('akun', 'akun.id_akun', '=', 'sessions.user_id')
            ->whereNotNull('sessions.user_id')
            ->where('sessions.last_activity', '>=', $sessionCutoff)
            ->orderByDesc('sessions.last_activity')
            ->get([
                'sessions.id',
                'sessions.user_id',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.last_activity',
                'akun.nama',
                'akun.email',
                'akun.role',
            ])
            ->map(function ($row) use ($currentSessionId, $onlineCutoff) {
                $lastActivity = Carbon::createFromTimestamp((int) $row->last_activity);

                return [
                    'id' => (string) $row->id,
                    'user_id' => $row->user_id,
                    'nama' => $row->nama ?: 'Akun #' . $row->user_id,
                    'email' => $row->email ?: '-',
                    'role_label' => ActivityLog::roleLabel($row->role),
                    'ip_address' => $row->ip_address ?: '-',
                    'device' => $this->parseDeviceLabel((string) $row->user_agent),
                    'last_activity_label' => $lastActivity->translatedFormat('d M Y, H:i'),
                    'last_activity_diff' => $lastActivity->locale('id')->diffForHumans(),
                    'is_current' => (string) $row->id === (string) $currentSessionId,
                    'is_online' => (int) $row->last_activity >= $onlineCutoff,
                ];
            });

        $otherSessionsCount = $sessionRows->where('is_current', false)->count();

        // 2. Token API mobile Sanctum (tanpa kolom hash `token`)
        $sanctumExpiration = (int) config('sanctum.expiration', 0);
        $sevenDaysLater = $now->copy()->addDays(7);

        $allTokenRows = DB::table('personal_access_tokens')
            ->leftJoin('akun', function ($join) {
                $join->on('akun.id_akun', '=', 'personal_access_tokens.tokenable_id')
                    ->where('personal_access_tokens.tokenable_type', '=', Akun::class);
            })
            ->orderByDesc('personal_access_tokens.last_used_at')
            ->orderByDesc('personal_access_tokens.created_at')
            ->get([
                'personal_access_tokens.id',
                'personal_access_tokens.tokenable_id',
                'personal_access_tokens.name',
                'personal_access_tokens.last_used_at',
                'personal_access_tokens.expires_at',
                'personal_access_tokens.created_at',
                'akun.nama',
                'akun.email',
                'akun.role',
            ])
            ->map(function ($row) use ($now, $sevenDaysLater, $sanctumExpiration) {
                $createdAt = $row->created_at ? Carbon::parse($row->created_at) : null;
                $lastUsedAt = $row->last_used_at ? Carbon::parse($row->last_used_at) : null;

                $effectiveExpiresAt = null;
                if (! empty($row->expires_at)) {
                    $effectiveExpiresAt = Carbon::parse($row->expires_at);
                } elseif ($sanctumExpiration > 0 && $createdAt !== null) {
                    $effectiveExpiresAt = $createdAt->copy()->addMinutes($sanctumExpiration);
                }

                $statusKey = 'active';
                $statusLabel = 'Aktif';
                $statusClass = 'jigate-tag-green';

                if ($effectiveExpiresAt !== null) {
                    if ($effectiveExpiresAt->lessThan($now)) {
                        $statusKey = 'expired';
                        $statusLabel = 'Kedaluwarsa';
                        $statusClass = 'jigate-tag-rose';
                    } elseif ($effectiveExpiresAt->lessThanOrEqualTo($sevenDaysLater)) {
                        $statusKey = 'expiring';
                        $statusLabel = 'Segera Habis';
                        $statusClass = 'jigate-tag-amber';
                    }
                }

                return [
                    'id' => (int) $row->id,
                    'owner_name' => $row->nama ?: 'Akun #' . $row->tokenable_id,
                    'owner_email' => $row->email ?: '-',
                    'role_label' => ActivityLog::roleLabel($row->role),
                    'token_name' => $row->name ?: 'API Token',
                    'last_used_label' => $lastUsedAt
                        ? $lastUsedAt->translatedFormat('d M Y, H:i')
                        : 'Belum pernah dipakai',
                    'expires_label' => $effectiveExpiresAt
                        ? $effectiveExpiresAt->translatedFormat('d M Y, H:i')
                        : 'Tanpa batas',
                    'expires_diff' => $effectiveExpiresAt
                        ? $effectiveExpiresAt->locale('id')->diffForHumans()
                        : '',
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                    'status_class' => $statusClass,
                ];
            });

        $activeTokensCount = $allTokenRows->whereIn('status_key', ['active', 'expiring'])->count();
        $expiringTokensCount = $allTokenRows->where('status_key', 'expiring')->count();
        $expiredTokensCount = $allTokenRows->where('status_key', 'expired')->count();

        $filteredTokens = match ($tokenFilter) {
            'expiring' => $allTokenRows->where('status_key', 'expiring'),
            'expired' => $allTokenRows->where('status_key', 'expired'),
            default => $allTokenRows,
        };

        if ($tokenSearch !== '') {
            $needle = mb_strtolower($tokenSearch);
            $filteredTokens = $filteredTokens->filter(function (array $item) use ($needle) {
                return str_contains(mb_strtolower($item['owner_name']), $needle)
                    || str_contains(mb_strtolower($item['owner_email']), $needle)
                    || str_contains(mb_strtolower($item['token_name']), $needle)
                    || str_contains(mb_strtolower($item['role_label']), $needle);
            });
        }

        $filteredTokens = $filteredTokens->values();
        $perPage = 15;
        $tokenPage = max(1, (int) $request->query('token_page', 1));
        $paginatedTokens = new LengthAwarePaginator(
            $filteredTokens->forPage($tokenPage, $perPage)->values(),
            $filteredTokens->count(),
            $perPage,
            $tokenPage,
            [
                'path' => route('superadmin.security.index'),
                'pageName' => 'token_page',
                'query' => array_filter([
                    'tab' => 'tokens',
                    'filter' => $tokenFilter !== 'all' ? $tokenFilter : null,
                    'q' => $tokenSearch !== '' ? $tokenSearch : null,
                ]),
            ]
        );

        // 3. Percobaan login gagal + daftar IP terblokir aktif
        $blockedIps = $this->activeBlockedIps();
        $blockedIpSet = array_flip(array_column($blockedIps, 'ip'));

        $failedLogins24h = ActivityLog::where('activity_type', 'login')
            ->where('status', 'gagal')
            ->where('created_at', '>=', $now->copy()->subDay())
            ->count();

        $failedLogins = ActivityLog::with('akun:id_akun,email,nama')
            ->where('activity_type', 'login')
            ->where('status', 'gagal')
            ->latest('created_at')
            ->paginate(15)
            ->appends(['tab' => 'failed']);

        $maxLoginAttempts = max(1, (int) SystemSetting::get('max_login_attempts', 5));

        $failedLogins->getCollection()->transform(function (ActivityLog $log) use ($blockedIpSet, $currentIp, $maxLoginAttempts) {
            $ip = trim((string) ($log->ip_address ?? ''));
            $targetEmail = $log->akun?->email;
            if (! $targetEmail && preg_match('/email:\s*([^\s\)]+)/i', (string) $log->description, $m)) {
                $targetEmail = mb_strtolower(trim($m[1]));
            }

            $attempts = 0;
            $isRateLimited = false;
            $retryAfter = 0;
            if ($ip !== '' && $targetEmail) {
                $throttleKey = Str::transliterate(Str::lower($targetEmail) . '|' . $ip);
                $attempts = (int) RateLimiter::attempts($throttleKey);
                $isRateLimited = RateLimiter::tooManyAttempts($throttleKey, $maxLoginAttempts);
                $retryAfter = $isRateLimited ? (int) RateLimiter::availableIn($throttleKey) : 0;
            }

            $log->setAttribute('target_email', $targetEmail);
            $log->setAttribute('is_ip_blocked', $ip !== '' && isset($blockedIpSet[$ip]));
            $log->setAttribute('is_current_ip', $ip !== '' && $ip === $currentIp);
            $log->setAttribute('rate_limit_attempts', $attempts);
            $log->setAttribute('is_rate_limited', $isRateLimited);
            $log->setAttribute('rate_limit_seconds', $retryAfter);
            $log->setAttribute('max_login_attempts', $maxLoginAttempts);

            return $log;
        });

        $summary = [
            'sessions_total' => $sessionRows->count(),
            'sessions_online' => $sessionRows->where('is_online', true)->count(),
            'other_sessions' => $otherSessionsCount,
            'tokens_active' => $activeTokensCount,
            'tokens_expiring' => $expiringTokensCount,
            'tokens_expired' => $expiredTokensCount,
            'tokens_total' => $allTokenRows->count(),
            'failed_24h' => $failedLogins24h,
            'blocked_ips_count' => count($blockedIps),
            'session_lifetime' => $sessionLifetimeMinutes,
        ];

        return view('backend.superadmin.security.index', [
            'activeTab' => $activeTab,
            'tokenFilter' => $tokenFilter,
            'tokenSearch' => $tokenSearch,
            'summary' => $summary,
            'sessions' => $sessionRows,
            'tokens' => $paginatedTokens,
            'failedLogins' => $failedLogins,
            'blockedIps' => $blockedIps,
            'currentIp' => $currentIp,
        ]);
    }

    /**
     * Putus satu sesi login web aktif milik akun lain.
     */
    public function revokeSession(Request $request, string $sessionId)
    {
        if ($sessionId === $request->session()->getId()) {
            return redirect()
                ->route('superadmin.security.index', ['tab' => 'sessions'])
                ->with('error', 'Sesi yang sedang Anda gunakan tidak dapat diputus dari halaman ini. Gunakan menu Log out.');
        }

        $target = DB::table('sessions')
            ->leftJoin('akun', 'akun.id_akun', '=', 'sessions.user_id')
            ->where('sessions.id', $sessionId)
            ->first(['sessions.id', 'sessions.user_id', 'akun.nama']);

        if (! $target) {
            return redirect()
                ->route('superadmin.security.index', ['tab' => 'sessions'])
                ->with('error', 'Sesi tidak ditemukan atau sudah berakhir.');
        }

        DB::table('sessions')->where('id', $sessionId)->delete();

        $actorLabel = $target->nama ?: ('Akun #' . ($target->user_id ?? '-'));
        ActivityLog::record(
            'data',
            "Memutus sesi login aktif milik {$actorLabel}",
            'keamanan',
            'SESSION-' . substr($sessionId, 0, 8),
            'berhasil'
        );

        return redirect()
            ->route('superadmin.security.index', ['tab' => 'sessions'])
            ->with('success', "Sesi aktif milik {$actorLabel} berhasil diputus.");
    }

    /**
     * Putus seluruh sesi login web lain selain sesi Superadmin saat ini.
     */
    public function revokeOtherSessions(Request $request)
    {
        $currentId = $request->session()->getId();

        $deleted = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('id', '!=', $currentId)
            ->delete();

        if ($deleted > 0) {
            ActivityLog::record(
                'data',
                "Memutus {$deleted} sesi login aktif lain secara massal",
                'keamanan',
                "REVOKE-SESSIONS-{$deleted}",
                'berhasil'
            );
        }

        return redirect()
            ->route('superadmin.security.index', ['tab' => 'sessions'])
            ->with('success', $deleted > 0
                ? "{$deleted} sesi login lain berhasil diputus."
                : 'Tidak ada sesi aktif lain yang perlu diputus.');
    }

    /**
     * Cabut satu token API Sanctum.
     */
    public function revokeToken(int $tokenId)
    {
        $token = DB::table('personal_access_tokens')
            ->leftJoin('akun', function ($join) {
                $join->on('akun.id_akun', '=', 'personal_access_tokens.tokenable_id')
                    ->where('personal_access_tokens.tokenable_type', '=', Akun::class);
            })
            ->where('personal_access_tokens.id', $tokenId)
            ->first([
                'personal_access_tokens.id',
                'personal_access_tokens.name',
                'personal_access_tokens.tokenable_id',
                'akun.nama',
            ]);

        if (! $token) {
            return redirect()
                ->route('superadmin.security.index', ['tab' => 'tokens'])
                ->with('error', 'Token API tidak ditemukan atau sudah dicabut.');
        }

        DB::table('personal_access_tokens')->where('id', $tokenId)->delete();

        $ownerLabel = $token->nama ?: ('Akun #' . $token->tokenable_id);
        ActivityLog::record(
            'data',
            "Mencabut token API ({$token->name}) milik {$ownerLabel}",
            'keamanan',
            "TOKEN-{$tokenId}",
            'berhasil'
        );

        return redirect()
            ->route('superadmin.security.index', ['tab' => 'tokens'])
            ->with('success', "Token API milik {$ownerLabel} berhasil dicabut.");
    }

    /**
     * Hapus semua token API Sanctum yang sudah kedaluwarsa.
     */
    public function pruneExpiredTokens()
    {
        $now = Carbon::now();
        $sanctumExpiration = (int) config('sanctum.expiration', 0);

        $deleted = DB::table('personal_access_tokens')
            ->where(function ($query) use ($now, $sanctumExpiration) {
                $query->where(function ($explicit) use ($now) {
                    $explicit->whereNotNull('expires_at')
                        ->where('expires_at', '<', $now);
                });

                if ($sanctumExpiration > 0) {
                    $cutoff = $now->copy()->subMinutes($sanctumExpiration);
                    $query->orWhere(function ($implicit) use ($cutoff) {
                        $implicit->whereNull('expires_at')
                            ->where('created_at', '<', $cutoff);
                    });
                }
            })
            ->delete();

        if ($deleted > 0) {
            ActivityLog::record(
                'data',
                "Membersihkan {$deleted} token API kedaluwarsa",
                'keamanan',
                "PRUNE-TOKENS-{$deleted}",
                'berhasil'
            );
        }

        return redirect()
            ->route('superadmin.security.index', ['tab' => 'tokens'])
            ->with('success', $deleted > 0
                ? "{$deleted} token API kedaluwarsa berhasil dibersihkan."
                : 'Tidak ada token API kedaluwarsa yang perlu dibersihkan.');
    }

    /**
     * Blokir sementara alamat IP dari akses login (default 24 jam).
     */
    public function blockIp(Request $request)
    {
        $validated = $request->validate([
            'ip' => ['required', 'ip'],
            'hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'reason' => ['nullable', 'string', 'max:200'],
        ], [
            'ip.required' => 'Alamat IP wajib diisi.',
            'ip.ip' => 'Format alamat IP tidak valid.',
        ]);

        $ip = $validated['ip'];
        if ($ip === (string) $request->ip()) {
            return redirect()
                ->route('superadmin.security.index', ['tab' => 'failed'])
                ->with('error', 'Alamat IP yang sedang Anda gunakan tidak dapat diblokir untuk mencegah penguncian akses sendiri.');
        }

        $hours = (int) ($validated['hours'] ?? 24);
        $reason = trim((string) ($validated['reason'] ?? 'Percobaan login gagal mencurigakan'));
        $now = Carbon::now();
        $expiresAt = $now->copy()->addHours($hours);

        $entries = array_values(array_filter(
            $this->activeBlockedIps(raw: true),
            fn (array $entry) => ($entry['ip'] ?? '') !== $ip
        ));

        $entries[] = [
            'ip' => $ip,
            'reason' => $reason,
            'blocked_by' => Auth::user()?->nama ?? 'Superadmin',
            'blocked_at' => $now->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
        ];

        SystemSetting::set(
            'blocked_login_ips',
            json_encode($entries, JSON_UNESCAPED_UNICODE),
            'Daftar IP Login Terblokir Sementara',
            'security'
        );

        ActivityLog::record(
            'data',
            "Memblokir sementara akses login dari IP {$ip} selama {$hours} jam ({$reason})",
            'keamanan',
            'IPBLOCK-' . $ip,
            'berhasil'
        );

        return redirect()
            ->route('superadmin.security.index', ['tab' => 'failed'])
            ->with('success', "Alamat IP {$ip} berhasil diblokir sementara selama {$hours} jam.");
    }

    /**
     * Buka blokir alamat IP dari daftar blokir sementara.
     */
    public function unblockIp(string $ip)
    {
        $existing = $this->activeBlockedIps(raw: true);
        $remaining = array_values(array_filter(
            $existing,
            fn (array $entry) => ($entry['ip'] ?? '') !== $ip
        ));

        if (count($remaining) === count($existing)) {
            return redirect()
                ->route('superadmin.security.index', ['tab' => 'failed'])
                ->with('error', "Alamat IP {$ip} tidak ditemukan pada daftar blokir aktif.");
        }

        SystemSetting::set(
            'blocked_login_ips',
            json_encode($remaining, JSON_UNESCAPED_UNICODE),
            'Daftar IP Login Terblokir Sementara',
            'security'
        );

        ActivityLog::record(
            'data',
            "Membuka blokir akses login untuk IP {$ip}",
            'keamanan',
            'IPUNBLOCK-' . $ip,
            'berhasil'
        );

        return redirect()
            ->route('superadmin.security.index', ['tab' => 'failed'])
            ->with('success', "Blokir untuk alamat IP {$ip} berhasil dibuka.");
    }

    /**
     * Reset kunci sementara RateLimiter login untuk kombinasi email + IP.
     */
    public function clearRateLimit(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'ip' => ['required', 'ip'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $ip = trim($validated['ip']);
        $throttleKey = Str::transliterate($email . '|' . $ip);

        RateLimiter::clear($throttleKey);

        ActivityLog::record(
            'data',
            "Mereset batas percobaan login (rate-limit) untuk {$email} dari IP {$ip}",
            'keamanan',
            'UNLOCK-' . substr(sha1($throttleKey), 0, 8),
            'berhasil'
        );

        return redirect()
            ->route('superadmin.security.index', ['tab' => 'failed'])
            ->with('success', "Kunci rate-limit login untuk {$email} ({$ip}) berhasil direset.");
    }

    /**
     * Daftar IP yang saat ini masih berada dalam masa blokir aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    private function activeBlockedIps(bool $raw = false): array
    {
        $stored = SystemSetting::get('blocked_login_ips');
        if (empty($stored)) {
            return [];
        }

        $decoded = json_decode((string) $stored, true);
        if (! is_array($decoded)) {
            return [];
        }

        $active = [];
        foreach ($decoded as $entry) {
            if (! is_array($entry) || empty($entry['ip']) || empty($entry['expires_at'])) {
                continue;
            }

            try {
                $expires = Carbon::parse($entry['expires_at']);
                if (! $expires->isFuture()) {
                    continue;
                }

                if ($raw) {
                    $active[] = $entry;
                } else {
                    $blockedAt = ! empty($entry['blocked_at']) ? Carbon::parse($entry['blocked_at']) : null;
                    $active[] = [
                        'ip' => (string) $entry['ip'],
                        'reason' => (string) ($entry['reason'] ?? 'Percobaan login gagal mencurigakan'),
                        'blocked_by' => (string) ($entry['blocked_by'] ?? 'Superadmin'),
                        'blocked_at_label' => $blockedAt ? $blockedAt->translatedFormat('d M Y, H:i') : '-',
                        'expires_at_label' => $expires->translatedFormat('d M Y, H:i'),
                        'expires_diff' => $expires->locale('id')->diffForHumans(),
                    ];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $active;
    }

    /**
     * Ringkas user-agent menjadi label perangkat & browser yang mudah dibaca.
     */
    private function parseDeviceLabel(string $ua): string
    {
        if (trim($ua) === '') {
            return 'Perangkat tidak diketahui';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Microsoft Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Chromium') => 'Google Chrome',
            str_contains($ua, 'Firefox/') => 'Mozilla Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Browser Lainnya',
        };

        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'OS Lainnya',
        };

        return "{$browser} · {$os}";
    }
}
