<?php

namespace App\Http\Middleware;

use App\Services\MenuService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureMenuAccess
{
    public function __construct(private readonly MenuService $menus)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        // Aturan Sakti: semua route di group ini wajib bernama.
        // 'generated::...' adalah nama bentukan Laravel untuk route yang sebenarnya tidak bernama.
        if (blank($routeName) || Str::startsWith($routeName, 'generated::')) {
            Log::warning("Route tanpa nama di group akses: {$request->method()} /{$request->path()}. Beri nama berawalan prefix menu pemiliknya.");

            abort_unless($user->isSuperAdmin(), 403, 'Anda tidak memiliki akses ke halaman ini.');

            return $next($request);
        }

        // Endpoint pendukung BKM mengikuti akses halaman Cashflow yang sudah diberikan.
        // Autentikasi dan status aktif user tetap diperiksa oleh middleware sebelumnya.
        if (in_array($routeName, [
            'cashflow.data',
            'cashflow.customer.data',
            'cashflow.customer.store',
            'cashflow.submit',
            'cashflow.detail',
            'cashflow.delete',
            'cashflow.auto-sort-bkm',
            'cashflow.print',
        ], true)) {
            return $next($request);
        }

        if (! $this->menus->canAccess($user, $routeName)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}