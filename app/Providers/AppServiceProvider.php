<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paksa skema HTTPS saat berjalan di Vercel production
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Batas chatbot: 6 pesan/menit & 25 pesan/jam per sesi, serta plafon 20/menit per IP
        RateLimiter::for('chatbot-pesan', function (Request $request) {
            $sessionKey = $request->ip() . '|' . $request->session()->getId();

            return [
                Limit::perMinute(6)->by($sessionKey),
                Limit::perHour(25)->by($sessionKey),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Batas kirim formulir pesanan: maksimal 5 pesanan/10 menit per IP
        RateLimiter::for('pesan-kirim', function (Request $request) {
            return Limit::perMinutes(10, 5)->by($request->ip());
        });
    }
}