<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class RoleCheck
{
    /**
     * Pastikan pengguna terautentikasi, aktif, dan memiliki salah satu peran yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                abort(403, 'Silakan login terlebih dahulu.');
            }

            return redirect()->to(Route::has('login') ? route('login') : '/');
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'Akun Anda sedang nonaktif.');
            }

            $message = 'Akun Anda sedang nonaktif. Hubungi Pemilik untuk aktivasi kembali.';

            return redirect()
                ->to(Route::has('login') ? route('login') : '/')
                ->withErrors(['email' => $message])
                ->with('error', $message);
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
