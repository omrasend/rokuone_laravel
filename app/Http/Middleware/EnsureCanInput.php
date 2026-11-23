<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanInput
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->canInput()) {
            abort(403, 'Akses ditolak: Anda hanya memiliki hak akses sebagai Viewer (hanya melihat data). Hubungi Administrator untuk akses input.');
        }

        return $next($request);
    }
}
