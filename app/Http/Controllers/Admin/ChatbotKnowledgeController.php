<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChatbotKnowledgeRequest;
use App\Models\ChatbotKnowledgeItem;
use App\Models\ChatbotLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class ChatbotKnowledgeController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', '');
        $status = (string) $request->query('status', '');

        $query = ChatbotKnowledgeItem::query();

        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $query->where(function ($w) use ($like) {
                $w->where('title', 'like', $like)
                    ->orWhere('question', 'like', $like)
                    ->orWhere('keywords', 'like', $like)
                    ->orWhere('answer', 'like', $like);
            });
        }

        if (array_key_exists($kategori, ChatbotKnowledgeItem::CATEGORIES)) {
            $query->where('category', $kategori);
        } else {
            $kategori = '';
        }

        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        } else {
            $status = '';
        }

        // Ambil pertanyaan pelanggan yang gagal terjawab atau dinilai kurang tepat
        $unansweredLogs = ChatbotLog::where(function ($w) {
            $w->where('is_matched', false)
                ->orWhere('is_helpful', false);
        })
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.chatbot.index', [
            'items' => $query->orderBy('category')->orderBy('title')->paginate(self::PER_PAGE)->withQueryString(),
            'q' => $q,
            'kategori' => $kategori,
            'status' => $status,
            'categories' => ChatbotKnowledgeItem::CATEGORIES,
            'total' => ChatbotKnowledgeItem::count(),
            'totalAktif' => ChatbotKnowledgeItem::active()->count(),
            'unansweredLogs' => $unansweredLogs,
        ]);
    }

    public function create(Request $request)
    {
        $item = new ChatbotKnowledgeItem();
        $item->is_active = true;

        // Jika berasal dari tombol "+ Jadikan FAQ" di log pertanyaan, isi otomatis kolom pertanyaan
        if ($request->filled('question')) {
            $item->question = mb_substr(trim((string) $request->query('question')), 0, 255);
        }

        return view('admin.chatbot.create', [
            'item' => $item,
            'categories' => ChatbotKnowledgeItem::CATEGORIES,
            'fromLogId' => $request->query('from_log_id'),
        ]);
    }

    public function store(ChatbotKnowledgeRequest $request): RedirectResponse
    {
        try {
            $item = ChatbotKnowledgeItem::create($request->payload());

            // Tandai log pertanyaan selesai ditinjau jika FAQ dibuat dari log pelanggan
            if ($request->filled('from_log_id')) {
                ChatbotLog::whereKey((int) $request->input('from_log_id'))->update([
                    'is_matched' => true,
                    'is_helpful' => true,
                ]);
            }
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'Informasi belum berhasil disimpan. Data kamu masih ada di form, coba lagi.');
        }

        return $this->withNotes(
            redirect()->route('admin.chatbot.show', $item)->with('success', 'Informasi baru berhasil ditambahkan.'),
            $item->answer
        );
    }

    public function show(ChatbotKnowledgeItem $knowledgeItem)
    {
        return view('admin.chatbot.show', ['item' => $knowledgeItem]);
    }

    public function edit(ChatbotKnowledgeItem $knowledgeItem)
    {
        return view('admin.chatbot.edit', [
            'item' => $knowledgeItem,
            'categories' => ChatbotKnowledgeItem::CATEGORIES,
        ]);
    }

    public function update(ChatbotKnowledgeRequest $request, ChatbotKnowledgeItem $knowledgeItem): RedirectResponse
    {
        try {
            $knowledgeItem->update($request->payload());
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'Perubahan belum berhasil disimpan. Data kamu masih ada di form, coba lagi.');
        }

        return $this->withNotes(
            redirect()->route('admin.chatbot.show', $knowledgeItem)->with('success', 'Perubahan berhasil disimpan.'),
            $knowledgeItem->answer
        );
    }

    /** Aktifkan atau nonaktifkan tanpa membuka form. */
    public function toggle(ChatbotKnowledgeItem $knowledgeItem): RedirectResponse
    {
        $knowledgeItem->update(['is_active' => ! $knowledgeItem->is_active]);

        return back()->with(
            'success',
            'Informasi "' . $knowledgeItem->title . '" sekarang ' . ($knowledgeItem->is_active ? 'aktif' : 'nonaktif') . '.'
        );
    }

    public function destroy(ChatbotKnowledgeItem $knowledgeItem): RedirectResponse
    {
        $judul = $knowledgeItem->title;
        $bawaan = filled($knowledgeItem->seed_key);

        try {
            $knowledgeItem->delete();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Informasi belum berhasil dihapus. Coba lagi.');
        }

        $balasan = redirect()->route('admin.chatbot.index')->with('success', 'Informasi "' . $judul . '" sudah dihapus.');

        if ($bawaan) {
            $balasan->with('info', 'Ini item bawaan seeder. Kalau seeder dijalankan lagi, item ini dibuat ulang. Untuk menyembunyikannya selamanya, gunakan Nonaktifkan.');
        }

        return $balasan;
    }

    /** Menghapus log pertanyaan pelanggan yang tidak perlu dijadikan FAQ. */
    public function dismissLog(ChatbotLog $log): RedirectResponse
    {
        $log->delete();

        return back()->with('success', 'Log pertanyaan dihapus dari daftar tinjauan.');
    }

    /** Catatan non-blokir kalau jawaban memuat angka yang mirip harga atau nomor telepon. */
    private function withNotes(RedirectResponse $balasan, string $jawaban): RedirectResponse
    {
        if (preg_match('/\bRp\.?\s?\d|\b\d{1,3}(?:\.\d{3})+\b|\b\d{5,}\b/i', $jawaban)) {
            $balasan->with(
                'info',
                'Jawaban ini memuat angka (misalnya harga atau nomor). Chatbot otomatis memakai harga dari data layanan dan nomor dari pengaturan, jadi angka yang berbeda di sini bisa membuat jawaban bertentangan. Sebaiknya hapus angkanya.'
            );
        }

        return $balasan;
    }
}