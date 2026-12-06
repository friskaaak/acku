# ACKU — Platform Pemesanan Layanan AC Rumah

Aplikasi web berbasis **Laravel** untuk pemesanan teknisi AC panggilan ke rumah (cuci, perbaikan, dan pemasangan AC) dengan sistem pembayaran tunai (COD), penerbitan struk PDF otomatis, panel manajemen admin, serta asisten virtual berbasis **Google Gemini AI**.

## Fitur Utama
- **Pelanggan (Tanpa Login):** Pemesanan layanan dengan cek ketersediaan slot teknisi per jam, anti-duplikat pengiriman, serta pelacakan status pesanan menggunakan kode pesanan dan nomor WhatsApp.
- **Pelunasan COD & Struk PDF:** Perhitungan biaya jasa, biaya tambahan, dan diskon oleh admin yang menerbitkan struk digital dan unduhan PDF (`DomPDF`) melalui token acak.
- **Asisten Chatbot AI:** Terintegrasi dengan Gemini API (`gemini-3.5-flash-lite`) dilengkapi penyaringan data pribadi (*input sanitizer*), riwayat percakapan berbasis sesi, serta *fallback* otomatis ke tabel `chatbot_knowledge_items` di MySQL saat API tidak tersedia.
- **Panel Admin:** Manajemen pesanan, penugasan teknisi, template pesan WhatsApp, dan pengelolaan *knowledge base* chatbot.

## Instalasi & Menjalankan Lokal
1. Pasang dependensi PHP:
   ```bash
   composer install
