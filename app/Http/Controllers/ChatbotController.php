<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Services\Chatbot\ChatActionResolver;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;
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

            // Riwayat hanya disimpan di sesi (maksimal 6 giliran), tidak masuk database.
            $history[] = ['role' => 'user', 'text' => $hasil['meta']['clean']];
            $history[] = ['role' => 'model', 'text' => $hasil['message']];
            session(['chatbot_history' => array_slice($history, -((int) config('chatbot.history_turns', 6)) * 2)]);

            return response()
                ->json([
                    'success' => true,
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
}