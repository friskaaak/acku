<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EdgeCachePublicPages
{
    public function handle(Request $request, Closure $next, int $seconds = 300): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Hanya simpan di Vercel Edge CDN jika GET sukses dan bukan halaman admin
        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && ! $request->is('admin*')) {
            $response->headers->remove('Set-Cookie');
            $response->headers->set(
                'Cache-Control',
                "public, s-maxage={$seconds}, stale-while-revalidate=" . ($seconds * 2)
            );
        }

        return $response;
    }
}