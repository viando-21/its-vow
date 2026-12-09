<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman admin.');
        }

        $user = Auth::user();

        if ($user->role !== 'admin' || !$user->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak. Anda tidak memiliki izin administrator.'], 403);
            }
            abort(403, 'Akses ditolak. Halaman ini hanya dapat diakses oleh Administrator It\'s Vow.');
        }

        return $next($request);
    }
}
