<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Satu-satunya tempat yang memanggil Gemini.
 * API key dikirim lewat header (bukan URL) dan tidak pernah dicatat di log.
 */
class GeminiClient
{
    private const COOLDOWN_KEY = 'chatbot:gemini:cooldown';
    private const LIMIT_KEY = 'chatbot:gemini:global';

    /**
     * @param  array  $contents  Giliran percakapan format Gemini.
     * @throws GeminiUnavailableException
     */
    public function generate(string $systemInstruction, array $contents): string
    {
        $cfg = (array) config('chatbot.gemini');

        if (blank($cfg['api_key'] ?? null)) {
            throw new GeminiUnavailableException('no_key');
        }

        $model = preg_replace('#^models/#', '', trim((string) ($cfg['model'] ?? '')));
        if ($model === '' || $model === null) {
            throw new GeminiUnavailableException('no_model');
        }

        // Gemini sedang "istirahat" setelah 429: jangan membuang waktu dan kuota.
        if (Cache::has(self::COOLDOWN_KEY)) {
            throw new GeminiUnavailableException('cooldown');
        }

        // Batas panggilan untuk seluruh pengunjung (kuota free tier kecil).
        if (RateLimiter::tooManyAttempts(self::LIMIT_KEY, max(1, (int) $cfg['max_calls_per_minute']))) {
            throw new GeminiUnavailableException('local_limit');
        }
        RateLimiter::hit(self::LIMIT_KEY, 60);

        $url = rtrim((string) $cfg['base_url'], '/') . '/models/' . rawurlencode($model) . ':generateContent';

        try {
            $response = Http::withHeaders(['x-goog-api-key' => (string) $cfg['api_key']])
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(max(5, (int) $cfg['timeout']))
                ->post($url, [
                    'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => (float) $cfg['temperature'],
                        'maxOutputTokens' => (int) $cfg['max_output_tokens'],
                    ],
                ]);
        } catch (ConnectionException $e) {
            $pesan = strtolower($e->getMessage());
            $timeout = str_contains($pesan, 'timed out') || str_contains($pesan, 'curl error 28');

            Log::warning('Chatbot: koneksi ke Gemini gagal', ['alasan' => $timeout ? 'timeout' : 'jaringan']);

            throw new GeminiUnavailableException($timeout ? 'timeout' : 'network');
        }

        $this->ensureSuccessful($response, (int) $cfg['cooldown_seconds']);

        return $this->extractText($response);
    }

    private function ensureSuccessful(Response $response, int $cooldown): void
    {
        if ($response->successful()) {
            return;
        }

        $status = $response->status();
        $alasan = match (true) {
            $status === 429 => 'rate_limited',
            $status === 401, $status === 403 => 'auth',
            $status === 404 => 'model_not_found',
            $status === 400 => 'bad_request',
            $status >= 500 => 'server_error',
            default => 'http_' . $status,
        };

        if ($status === 429) {
            Cache::put(self::COOLDOWN_KEY, true, max(10, $cooldown));
        }

        Log::warning('Chatbot: Gemini menolak permintaan', [
            'http' => $status,
            'alasan' => $alasan,
            'status_google' => data_get($response->json(), 'error.status'),
            'pesan_google' => Str::limit((string) data_get($response->json(), 'error.message'), 200),
        ]);

        throw new GeminiUnavailableException($alasan);
    }

    private function extractText(Response $response): string
    {
        $json = $response->json();

        if (! is_array($json)) {
            throw new GeminiUnavailableException('invalid');
        }

        if (data_get($json, 'promptFeedback.blockReason')) {
            throw new GeminiUnavailableException('blocked');
        }

        $bagian = data_get($json, 'candidates.0.content.parts', []);

        $teks = collect(is_array($bagian) ? $bagian : [])
            ->filter(fn ($b) => is_array($b) && isset($b['text']) && empty($b['thought']))
            ->pluck('text')
            ->implode('');

        $teks = trim($teks);

        if ($teks === '') {
            $selesai = data_get($json, 'candidates.0.finishReason');

            throw new GeminiUnavailableException(match ($selesai) {
                'SAFETY' => 'blocked',
                'MAX_TOKENS' => 'empty_max_tokens',
                default => 'empty',
            });
        }

        return $teks;
    }
}