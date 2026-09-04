<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan izin modul berbasis tabel `role_permission`.
 *
 * Contoh pemakaian: `->middleware('permission:laporan.view_ppa')`
 * atau logika OR: `->middleware('permission:laporan.view_ppa,laporan.view')`.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if ($user->hasAnyPermission($permissions)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses untuk fitur ini. Hubungi Superadmin jika diperlukan.',
            ], 403);
        }

        abort(403, 'Anda tidak memiliki hak akses untuk modul ini. Hubungi Superadmin jika diperlukan.');
    }
}
