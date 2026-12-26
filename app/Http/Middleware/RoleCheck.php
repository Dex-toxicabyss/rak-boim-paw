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
                abort(403, 'Please sign in first.');
            }

            return redirect()->to(Route::has('login') ? route('login') : '/');
        }

        if (! $user->is_active) {
            if ($request->is('api/*') && method_exists($user, 'currentAccessToken')) {
                $token = $user->currentAccessToken();
                if ($token && method_exists($token, 'delete')) {
                    $token->delete();
                }
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                abort(403, 'Your account is inactive.');
            }

            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $message = 'This account has been deactivated. Please contact the Owner.';

            return redirect()
                ->to(Route::has('login') ? route('login') : '/')
                ->withErrors(['email' => $message])
                ->with('error', $message);
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            abort(403, 'You do not have permission to access this page.');
        }

        return $next($request);
    }
}
