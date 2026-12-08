<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login standalone atau arahkan ke dashboard jika sudah masuk.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Route::has('dashboard')
                ? redirect()->route('dashboard')
                : redirect('/');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi sesi Laravel beserta pengecekan status aktif akun.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Password is required.',
        ]);

        $email = mb_strtolower(trim($credentials['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Invalid email or password. Please try again.',
                ]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'This account has been deactivated. Please contact the Owner.',
                ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $target = Route::has('dashboard') ? route('dashboard') : '/';

        return redirect()->intended($target);
    }

    /**
     * Akhiri sesi login pengguna dan arahkan kembali ke halaman login.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'You have signed out successfully.');
    }
}
