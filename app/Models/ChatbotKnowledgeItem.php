<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ChatbotKnowledgeItem extends Model
{
    /** Kategori yang tersedia di form admin (slug => nama tampil). */
    public const CATEGORIES = [
        'layanan' => 'Layanan',
        'harga' => 'Harga',
        'area' => 'Area Pelayanan',
        'pemesanan' => 'Pemesanan',
        'jadwal' => 'Jadwal Kunjungan',
        'pembayaran' => 'Pembayaran',
        'garansi' => 'Garansi',
        'status' => 'Status Pesanan',
        'receipt' => 'Receipt',
        'kontak' => 'Kontak',
        'faq' => 'FAQ',
        'umum' => 'Informasi Umum',
    ];

    // seed_key sengaja TIDAK boleh diisi dari form admin.
    protected $fillable = [
        'category',
        'title',
        'question',
        'answer',
        'keywords',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Hanya informasi aktif yang boleh dipakai chatbot. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    /** Kata kunci sebagai daftar (dipisah koma, spasi dirapikan). */
    public function keywordList(): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', (string) $this->keywords)),
            fn ($k) => $k !== ''
        ));
    }
}