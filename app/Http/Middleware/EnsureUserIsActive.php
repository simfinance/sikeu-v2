<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengeluarkan user yang dinonaktifkan saat sedang login.
 * Berlaku untuk semua driver sesi. User yang dihapus lunak tidak perlu dicek di sini:
 * model User memakai SoftDeletes, sehingga sesinya otomatis dianggap tamu.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->is_active) {
            return $next($request);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // AJAX: 401 membuat core/ajax.js mengarahkan browser ke halaman login
        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 401,
                'message' => 'Akun Anda telah dinonaktifkan.',
                'hint'    => 'Hubungi administrator.',
            ], 401);
        }

        return redirect()
            ->route('login')
            ->withErrors(['username' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.']);
    }
}