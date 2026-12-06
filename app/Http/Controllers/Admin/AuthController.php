<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 300;

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.bookings.index');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'required' => ':attribute wajib diisi.',
        ], [
            'username' => 'Username',
            'password' => 'Password',
        ]);

        $username = strtolower(trim($credentials['username']));
        $key = 'admin-login:' . $username . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            return back()->withInput($request->only('username'))->withErrors([
                'login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam ' . $minutes . ' menit.',
            ]);
        }

        if (Auth::attempt(['username' => $username, 'password' => $credentials['password']])) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            return redirect()->route('admin.bookings.index');
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        return back()->withInput($request->only('username'))->withErrors([
            'login' => 'Username atau password salah.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('info', 'Kamu sudah keluar.');
    }
}