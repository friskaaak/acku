<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        // Nama model dibaca dari .env supaya mudah diganti tanpa mengubah kode.
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 20),
        // Model "berpikir" bisa memakai sebagian token untuk berpikir, jadi jangan dibuat terlalu kecil.
        'max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 1024),
        'temperature' => (float) env('GEMINI_TEMPERATURE', 0.3),
        // Batas panggilan ke Gemini untuk SELURUH pengunjung (kuota free tier kecil).
        'max_calls_per_minute' => (int) env('GEMINI_MAX_CALLS_PER_MINUTE', 8),
        // Lama Gemini "diistirahatkan" setelah membalas 429 (kuota habis).
        'cooldown_seconds' => (int) env('GEMINI_COOLDOWN_SECONDS', 60),
    ],

    'max_message_length' => 300,
    'history_turns' => 6,
    'knowledge_top' => 3,
    'min_score' => 4,
    'answer_max_chars' => 1200,
    // Batas pesan per pengunjung (per alamat IP) per menit.
    'rate_per_minute' => (int) env('CHATBOT_RATE_PER_MINUTE', 8),

    // Kata yang diabaikan saat mencari pengetahuan.
    // Kata penyangkal (tidak, belum, bukan) sengaja TIDAK dibuang karena mengubah arti.
    'stopwords' => [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'itu', 'ini', 'saya', 'aku', 'kamu', 'anda',
        'mau', 'ingin', 'dong', 'deh', 'nih', 'sih', 'ya', 'yg', 'dgn', 'dengan', 'atau', 'adalah',
        'apakah', 'apa', 'ada', 'saja', 'aja', 'bisa', 'boleh', 'nanti', 'tolong', 'mohon', 'kak',
        'min', 'gimana', 'bagaimana', 'kenapa', 'kok', 'lagi', 'juga', 'sama', 'pada', 'akan',
        'sudah', 'udah', 'kalau', 'kalo', 'jika', 'agar', 'supaya', 'biar', 'ac', 'nya', 'lah', 'kah',
    ],

    // Kamus sinonim sederhana: bentuk lain => bentuk baku. Dipakai pada pertanyaan DAN isi pengetahuan.
    'synonyms' => [
        'memesan' => 'pesan', 'pemesanan' => 'pesan', 'dipesan' => 'pesan', 'pesen' => 'pesan',
        'order' => 'pesan', 'booking' => 'pesan', 'ngorder' => 'pesan',
        'biaya' => 'harga', 'tarif' => 'harga', 'ongkos' => 'harga',
        'memperbaiki' => 'perbaiki', 'perbaikan' => 'perbaiki', 'servis' => 'perbaiki',
        'service' => 'perbaiki', 'repair' => 'perbaiki',
        'memasang' => 'pasang', 'pemasangan' => 'pasang', 'dipasang' => 'pasang',
        'instal' => 'pasang', 'install' => 'pasang', 'instalasi' => 'pasang',
        'mencuci' => 'cuci', 'pencucian' => 'cuci', 'dicuci' => 'cuci', 'membersihkan' => 'cuci',
        'bersihkan' => 'cuci', 'pembersihan' => 'cuci', 'cleaning' => 'cuci', 'cucian' => 'cuci',
        'membayar' => 'bayar', 'pembayaran' => 'bayar', 'dibayar' => 'bayar', 'transaksi' => 'bayar',
        'cash' => 'bayar', 'tunai' => 'bayar', 'cod' => 'bayar',
        'penjadwalan' => 'jadwal', 'dijadwalkan' => 'jadwal', 'reschedule' => 'jadwal',
        'jaminan' => 'garansi', 'bergaransi' => 'garansi',
        'wilayah' => 'area', 'daerah' => 'area', 'kecamatan' => 'area', 'jangkauan' => 'area',
        'terjangkau' => 'area', 'lokasi' => 'area', 'kota' => 'area',
        'menghubungi' => 'kontak', 'hubungi' => 'kontak', 'telepon' => 'kontak', 'telpon' => 'kontak',
        'telp' => 'kontak', 'whatsapp' => 'kontak', 'wa' => 'kontak', 'cs' => 'kontak',
        'lacak' => 'cek', 'melacak' => 'cek', 'tracking' => 'cek', 'memeriksa' => 'cek', 'periksa' => 'cek',
        'nota' => 'receipt', 'struk' => 'receipt', 'kwitansi' => 'receipt', 'bukti' => 'receipt',
        'terlambat' => 'telat', 'molor' => 'telat',
        'menetes' => 'bocor', 'netes' => 'bocor', 'tetes' => 'bocor', 'ngocor' => 'bocor',
        'sejuk' => 'dingin',
    ],
];