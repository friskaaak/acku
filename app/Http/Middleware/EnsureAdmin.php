<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Melindungi semua route admin. Pelanggan tidak punya akun, jadi login = admin. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login')->with('info', 'Silakan masuk dulu.');
        }

        $response = $next($request);

        // Cegah halaman admin tersimpan di cache browser (tombol Back setelah keluar).
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}