<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatbotLog;
use App\Services\Chatbot\ChatActionResolver;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ChatbotController extends Controller
{
    /** Menerima pesan pelanggan dan mengembalikan jawaban (JSON). */
    public function message(ChatMessageRequest $request, ChatbotService $chatbot, ChatActionResolver $actions): JsonResponse
    {
        try {
            $history = session('chatbot_history', []);

            if ($request->boolean('new_conversation') || ! is_array($history)) {
                $history = [];
            }

            $hasil = $chatbot->answer((string) $request->validated('message'), $history);
            $cleanMessage = $hasil['meta']['clean'] ?? (string) $request->validated('message');

            // Riwayat percakapan tetap disimpan di sesi (maksimal 6 giliran)
            $history[] = ['role' => 'user', 'text' => $cleanMessage];
            $history[] = ['role' => 'model', 'text' => $hasil['message']];
            session(['chatbot_history' => array_slice($history, -((int) config('chatbot.history_turns', 6)) * 2)]);

            // Simpan log percakapan untuk evaluasi admin (aman: jika log gagal, chat tetap jalan)
            $logId = null;
            try {
                $source = (string) ($hasil['source'] ?? 'unknown');
                $isMatched = ! ($hasil['needs_admin'] ?? false) && ! in_array($source, ['fallback', 'error', 'unmatched'], true);

                $log = ChatbotLog::create([
                    'session_id' => $request->session()->getId(),
                    'user_message_masked' => $cleanMessage,
                    'bot_reply' => $hasil['message'],
                    'is_matched' => $isMatched,
                    'matched_knowledge_ids' => $hasil['meta']['knowledge_ids'] ?? null,
                ]);

                $logId = $log->id;
            } catch (Throwable $logError) {
                report($logError);
            }

            return response()
                ->json([
                    'success' => true,
                    'log_id' => $logId,
                    'message' => $hasil['message'],
                    'actions' => $hasil['actions'],
                    'needs_admin' => $hasil['needs_admin'],
                    'source' => $hasil['source'],
                ])
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            report($e);

            // Pelanggan tidak pernah melihat pesan exception atau detail internal.
            return response()->json([
                'success' => false,
                'message' => 'Maaf, asisten sedang bermasalah. Hubungi kami via WhatsApp.',
                'actions' => $actions->build(['wa']),
                'needs_admin' => true,
                'source' => 'error',
            ], 500)->header('Cache-Control', 'no-store');
        }
    }

    /** Menyimpan penilaian pengguna (jempol atas/bawah) terhadap jawaban bot. */
    public function feedback(Request $request, ChatbotLog $log): JsonResponse
    {
        $validated = $request->validate([
            'is_helpful' => ['required', 'boolean'],
        ]);

        $log->update(['is_helpful' => $validated['is_helpful']]);

        return response()->json(['success' => true]);
    }
}