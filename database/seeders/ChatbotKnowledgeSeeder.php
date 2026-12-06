<?php

namespace Database\Seeders;

use App\Models\ChatbotKnowledgeItem;
use Illuminate\Database\Seeder;

/**
 * Pengetahuan awal chatbot. Hanya memuat hal yang memang berlaku di sistem ACKU.
 * TIDAK memuat harga, nomor telepon, jam operasional, atau daftar area:
 * semua itu diambil dari database dan config saat chatbot menjawab.
 *
 * Aman dijalankan berulang: item yang sudah ada (berdasarkan seed_key) dilewati,
 * sehingga perubahan admin tidak pernah ditimpa.
 * Jalankan: php artisan db:seed --class=ChatbotKnowledgeSeeder
 */
class ChatbotKnowledgeSeeder extends Seeder
{
    public function run(): void
    {
        $baru = 0;
        $dilewati = 0;

        foreach ($this->items() as $item) {
            if (ChatbotKnowledgeItem::where('seed_key', $item['seed_key'])->exists()) {
                $dilewati++;
                continue;
            }

            (new ChatbotKnowledgeItem())->forceFill($item + ['is_active' => true])->save();
            $baru++;
        }

        $this->command?->info("Pengetahuan chatbot: {$baru} item baru, {$dilewati} sudah ada (dilewati).");
    }

    private function items(): array
    {
        return [
            [
                'seed_key' => 'tentang-acku',
                'category' => 'umum',
                'title' => 'Tentang ACKU',
                'question' => 'Apa itu ACKU?',
                'answer' => 'ACKU adalah layanan pemesanan teknisi AC panggilan ke rumah. Kamu pilih layanan, atur jadwal kunjungan, lalu teknisi datang ke alamatmu. Kamu tidak perlu membuat akun untuk memesan.',
                'keywords' => 'acku, apa itu acku, tentang, teknisi ac, panggilan, layanan ac',
            ],
            [
                'seed_key' => 'tentang-asisten',
                'category' => 'umum',
                'title' => 'Tentang asisten ACKU',
                'question' => 'Apakah kamu manusia atau AI?',
                'answer' => 'Aku asisten otomatis ACKU. Sebagian jawabanku dibuat oleh AI dari informasi resmi ACKU, jadi bisa saja keliru. Untuk hal penting seperti harga final, jadwal, atau garansi, pastikan lagi ke admin ACKU lewat WhatsApp. Aku tidak bisa membuat pesanan, mengubah jadwal, atau mengecek status pesanan.',
                'keywords' => 'asisten, bot, ai, robot, manusia, admin, chatbot',
            ],
            [
                'seed_key' => 'layanan-utama',
                'category' => 'layanan',
                'title' => 'Layanan ACKU',
                'question' => 'Apa saja layanan ACKU?',
                'answer' => 'Layanan utama ACKU adalah Cuci AC, Perbaikan AC, dan Pasang AC. Ada juga layanan lain yang daftar lengkapnya mengikuti halaman Layanan. Semua layanan dipesan lewat form pemesanan dan dikerjakan teknisi yang datang ke rumahmu.',
                'keywords' => 'layanan, jasa, cuci ac, perbaikan ac, pasang ac, servis, apa saja',
            ],
            [
                'seed_key' => 'harga-estimasi',
                'category' => 'harga',
                'title' => 'Cara membaca harga',
                'question' => 'Berapa harga layanan ACKU?',
                'answer' => 'Harga yang tampil adalah harga awal per unit sebagai estimasi. Harga final dikonfirmasi sebelum teknisi datang atau sebelum pekerjaan tambahan dilakukan, karena kondisi AC bisa berbeda-beda. Beberapa layanan berharga menyesuaikan setelah pemeriksaan. Angka harga terbaru ada di halaman Layanan dan di form pemesanan.',
                'keywords' => 'harga, biaya, tarif, berapa, estimasi, mahal, murah, bayar berapa',
            ],
            [
                'seed_key' => 'harga-final',
                'category' => 'harga',
                'title' => 'Harga final dan biaya tambahan',
                'question' => 'Apakah ada biaya tambahan?',
                'answer' => 'Bisa ada, misalnya freon, tergantung kondisi AC. Rinciannya dicatat admin saat pekerjaan selesai dan tercantum di receipt. Harga final dikonfirmasi ke pelanggan sebelum pekerjaan tambahan dilakukan.',
                'keywords' => 'biaya tambahan, freon, tambahan, harga final, diskon, total',
            ],
            [
                'seed_key' => 'daftar-tarif-layanan',
                'category' => 'harga',
                'title' => 'Patokan tarif layanan ACKU',
                'question' => 'Berapa patokan harga cuci AC, perbaikan, pasang, dan bongkar pasang AC?',
                'answer' => 'Patokan harga awal layanan ACKU: Cuci AC mulai dari Rp.75.000,- per unit (0,5–1 PK; kapasitas 1,5–2 PK menyesuaikan), Perbaikan AC mulai dari Rp.75.000,- (pengecekan dan servis ringan, di luar sparepart), Pasang AC mulai dari Rp.250.000,- per unit (jasa pasang 0,5–1 PK, di luar material), Bongkar AC mulai dari Rp.100.000,- per unit, dan Bongkar Pasang AC mulai dari Rp.300.000,- per unit. Harga final dikonfirmasi teknisi sebelum pengerjaan dimulai.',
                'keywords' => 'cuci ac, pasang ac, perbaikan ac, bongkar ac, bongkar pasang, tarif, daftar harga, patokan, 75000, 250000',
            ],
            [
                'seed_key' => 'patokan-biaya-freon-sparepart',
                'category' => 'harga',
                'title' => 'Patokan biaya freon dan sparepart',
                'question' => 'Berapa biaya tambah freon, isi freon, atau ganti kapasitor?',
                'answer' => 'Patokan biaya tambahan di lapangan (0,5–1 PK): Tambah freon R32/R410A sekitar Rp.150.000,- sampai Rp.225.000,-, tambah freon R22 sekitar Rp.125.000,- sampai Rp.175.000,-, isi freon full dari kosong Rp.250.000,- sampai Rp.350.000,-, vakum instalasi Rp.75.000,- sampai Rp.100.000,-, dan ganti kapasitor Rp.120.000,- sampai Rp.200.000,-. Semua biaya tambahan dikonfirmasi ke pelanggan lebih dulu sebelum dikerjakan.',
                'keywords' => 'freon, r32, r410a, r22, isi freon, tambah freon, kapasitor, vakum, sparepart, komponen',
            ],
            [
                'seed_key' => 'patokan-material-instalasi',
                'category' => 'harga',
                'title' => 'Patokan biaya material pemasangan AC',
                'question' => 'Berapa harga pipa tembaga, bracket outdoor, kabel, dan selang pembuangan?',
                'answer' => 'Jika pemasangan membutuhkan material tambahan, patokan harganya: pipa tembaga standar (0,5–1 PK) sekitar Rp.75.000,- sampai Rp.110.000,- per meter, bracket outdoor Rp.50.000,- sampai Rp.85.000,- per set, serta kabel listrik dan selang pembuangan air sekitar Rp.15.000,- sampai Rp.25.000,- per meter. Rincian material dicatat admin di receipt saat pelunasan.',
                'keywords' => 'pipa, pipa tembaga, bracket, breket, kabel, selang, material, instalasi, meter',
            ],
            [
                'seed_key' => 'cara-memesan',
                'category' => 'pemesanan',
                'title' => 'Cara memesan teknisi',
                'question' => 'Bagaimana cara memesan teknisi?',
                'answer' => 'Caranya: (1) pilih layanan lewat tombol Pesan Sekarang atau Pesan Layanan Ini. (2) Isi form: jumlah unit, jenis dan kapasitas AC, nama, nomor WhatsApp, area, alamat, tanggal, dan jam kunjungan. (3) Kirim pesanan dan simpan kode pesanan yang muncul. (4) ACKU mengonfirmasi lewat WhatsApp. (5) Teknisi datang sesuai jadwal. (6) Bayar tunai setelah pekerjaan selesai.',
                'keywords' => 'pesan, memesan, booking, order, cara pesan, daftar, panggil teknisi, langkah',
            ],
            [
                'seed_key' => 'jadwal-kunjungan',
                'category' => 'jadwal',
                'title' => 'Jadwal kunjungan',
                'question' => 'Kapan teknisi bisa datang?',
                'answer' => 'Kamu memilih tanggal dan jam kunjungan di form pemesanan. Jam yang sudah penuh atau sudah lewat tampil sebagai Tidak tersedia dan tidak bisa dipilih. Setelah pesanan masuk, ACKU mengonfirmasi jadwal lewat WhatsApp, lalu teknisi datang sesuai jadwal yang dikonfirmasi.',
                'keywords' => 'jadwal, jam, tanggal, kapan, datang, kunjungan, slot, tersedia',
            ],
            [
                'seed_key' => 'ubah-jadwal',
                'category' => 'jadwal',
                'title' => 'Mengubah jadwal',
                'question' => 'Apakah jadwal kunjungan bisa diubah?',
                'answer' => 'Bisa dicoba. Hubungi ACKU lewat WhatsApp dan sebutkan kode pesananmu. Perubahan jadwal bergantung pada ketersediaan jadwal.',
                'keywords' => 'ubah jadwal, ganti jadwal, reschedule, mundur, pindah jadwal',
            ],
            [
                'seed_key' => 'lama-pengerjaan',
                'category' => 'jadwal',
                'title' => 'Lama pengerjaan',
                'question' => 'Berapa lama pengerjaan AC?',
                'answer' => 'Lama pengerjaan tergantung jenis layanan, jumlah unit, dan kondisi AC. Teknisi akan menyampaikan perkiraan waktu setelah memeriksa AC kamu. ACKU tidak menetapkan durasi pasti di awal.',
                'keywords' => 'lama, durasi, berapa jam, pengerjaan, selesai, waktu',
            ],
            [
                'seed_key' => 'teknisi-telat',
                'category' => 'faq',
                'title' => 'Teknisi belum datang',
                'question' => 'Bagaimana jika teknisi belum datang sesuai jadwal?',
                'answer' => 'Cek dulu statusnya di halaman Cek Pesanan. Kalau masih belum jelas, hubungi ACKU lewat WhatsApp dan sebutkan kode pesananmu supaya bisa diperiksa.',
                'keywords' => 'telat, terlambat, belum datang, teknisi belum, menunggu, lama datang',
            ],
            [
                'seed_key' => 'ac-tidak-dingin',
                'category' => 'faq',
                'title' => 'AC tidak dingin',
                'question' => 'AC saya tidak dingin, kenapa?',
                'answer' => 'Penyebab umumnya antara lain filter atau unit yang kotor, freon kurang, atau komponen yang bermasalah. Penyebab pastinya baru diketahui setelah AC diperiksa teknisi. Sebelum memesan, cek dulu apakah mode AC sudah cool, suhu diatur rendah, dan filter tidak penuh debu. Kalau masih tidak dingin, kamu bisa memesan teknisi.',
                'keywords' => 'tidak dingin, kurang dingin, panas, ac panas, tidak sejuk, freon, dingin',
            ],
            [
                'seed_key' => 'ac-bocor',
                'category' => 'faq',
                'title' => 'AC bocor air',
                'question' => 'AC saya bocor air, kenapa?',
                'answer' => 'Biasanya terkait saluran pembuangan yang tersumbat, filter atau evaporator yang kotor, atau pemasangan unit yang kurang pas. Penyebab pastinya perlu diperiksa langsung oleh teknisi. Untuk sementara, matikan AC kalau air menetes cukup banyak. Kalau ada bau gosong atau percikan listrik, jangan nyalakan AC lagi sebelum diperiksa.',
                'keywords' => 'bocor, menetes, netes, air menetes, ac bocor, tetes, ngocor',
            ],
            [
                'seed_key' => 'pembayaran-cod',
                'category' => 'pembayaran',
                'title' => 'Metode pembayaran',
                'question' => 'Bayar pakai apa?',
                'answer' => 'Pembayaran dilakukan secara tunai langsung ke teknisi setelah pekerjaan selesai (COD). Saat ini tidak ada pembayaran lewat QRIS, transfer bank, kartu kredit, atau e-wallet.',
                'keywords' => 'bayar, pembayaran, cod, tunai, cash, transfer, qris, gopay, ovo, dana, kartu, ewallet',
            ],
            [
                'seed_key' => 'pelunasan-admin',
                'category' => 'pembayaran',
                'title' => 'Konfirmasi pembayaran',
                'question' => 'Kapan pesanan dianggap lunas?',
                'answer' => 'Pesanan dianggap lunas setelah admin ACKU mengonfirmasi bahwa teknisi sudah menerima uang tunai. Hanya admin yang bisa menandai pesanan lunas. Setelah itu receipt diterbitkan.',
                'keywords' => 'lunas, pelunasan, konfirmasi bayar, sudah bayar, uang tunai',
            ],
            [
                'seed_key' => 'garansi',
                'category' => 'garansi',
                'title' => 'Garansi pengerjaan',
                'question' => 'Apakah layanan ACKU memiliki garansi?',
                'answer' => 'Garansi pengerjaan mengikuti ketentuan yang berlaku di ACKU. Lama garansi dan ketentuannya ada di halaman Layanan, FAQ, dan receipt. Garansi tidak berlaku untuk kondisi yang tidak tercakup dalam ketentuan tersebut.',
                'keywords' => 'garansi, jaminan, klaim, berlaku, hari',
            ],
            [
                'seed_key' => 'area-layanan',
                'category' => 'area',
                'title' => 'Area layanan',
                'question' => 'Apakah rumah saya masuk area layanan?',
                'answer' => 'Layanan tersedia untuk area tertentu. Daftar area terbaru ada di halaman FAQ dan Kontak, dan dipilih di form pemesanan. Kalau areamu belum ada di daftar, tanyakan ke admin ACKU lewat WhatsApp untuk memastikan alamatmu terjangkau.',
                'keywords' => 'area, wilayah, daerah, kecamatan, jangkau, lokasi, masuk area, kota',
            ],
            [
                'seed_key' => 'cek-status',
                'category' => 'status',
                'title' => 'Cara cek status pesanan',
                'question' => 'Bagaimana cara cek pesanan?',
                'answer' => 'Buka halaman Cek Pesanan, lalu masukkan kode pesanan dan nomor WhatsApp yang kamu pakai saat memesan. Keduanya harus cocok. Kamu tidak perlu membuat akun. Asisten ini tidak bisa mengecek status pesanan secara langsung.',
                'keywords' => 'cek pesanan, status, lacak, kode pesanan, pesanan saya, tracking, cek status',
            ],
            [
                'seed_key' => 'arti-status',
                'category' => 'status',
                'title' => 'Arti tahapan status',
                'question' => 'Apa arti status pesanan?',
                'answer' => 'Ada empat tahap. Pesanan Diterima: pesananmu sudah masuk. Dikonfirmasi: jadwal sudah dikonfirmasi admin. Teknisi Menuju Lokasi: teknisi sedang berangkat ke alamatmu. Selesai & Lunas: pekerjaan selesai dan pembayaran tunai sudah dikonfirmasi admin.',
                'keywords' => 'arti status, tahap, diterima, dikonfirmasi, menuju lokasi, selesai, stepper',
            ],
            [
                'seed_key' => 'receipt',
                'category' => 'receipt',
                'title' => 'Receipt',
                'question' => 'Kapan receipt terbit?',
                'answer' => 'Receipt diterbitkan setelah pembayaran dikonfirmasi lunas oleh admin. Receipt dapat dikirim melalui WhatsApp dan diakses melalui halaman Cek Pesanan. Receipt bisa diunduh sebagai PDF atau dicetak.',
                'keywords' => 'receipt, nota, bukti bayar, struk, kwitansi, pdf, unduh, cetak',
            ],
            [
                'seed_key' => 'kontak-admin',
                'category' => 'kontak',
                'title' => 'Menghubungi admin',
                'question' => 'Bagaimana menghubungi ACKU?',
                'answer' => 'Kamu bisa chat admin ACKU lewat WhatsApp. Nomor dan jam operasional terbaru ada di halaman Kontak.',
                'keywords' => 'kontak, hubungi, whatsapp, wa, admin, cs, nomor, telepon, jam buka, operasional',
            ],
        ];
    }
}