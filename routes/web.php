<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\ChatbotKnowledgeController as AdminChatbotKnowledgeController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MasterDataController as AdminMasterDataController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\WhatsAppController as AdminWhatsAppController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TrackingController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// ---------- Pelanggan (Halaman Publik Di-cache Vercel Edge 5 Menit) ----------
Route::middleware('edge.cache:300')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/faq', [PageController::class, 'faq'])->name('pages.faq');
    Route::get('/kontak', [PageController::class, 'contact'])->name('pages.contact');
    Route::get('/tentang', [PageController::class, 'about'])->name('pages.about');
});

// Pemesanan Tanpa Login Pelanggan
Route::get('/pesan', [BookingController::class, 'create'])->name('bookings.create');
Route::post('/pesan', [BookingController::class, 'store'])->middleware('throttle:pesan-kirim')->name('bookings.store');
Route::get('/pesan/slot', [BookingController::class, 'slots'])
    ->middleware(['throttle:60,1,pesan-slot', 'edge.cache:30'])
    ->name('bookings.slots');
Route::get('/pesanan-berhasil', [BookingController::class, 'success'])->name('bookings.success');
Route::get('/pesanan-berhasil/pdf', [BookingController::class, 'receiptPdf'])->name('bookings.receipt.pdf');

// Cek Pesanan & Ulasan
Route::get('/cek-pesanan', [TrackingController::class, 'form'])->name('tracking.form');
Route::post('/cek-pesanan', [TrackingController::class, 'check'])->middleware('throttle:20,1,cek-pesanan')->name('tracking.check');
Route::get('/cek-pesanan/hasil', [TrackingController::class, 'result'])->name('tracking.result');
Route::post('/cek-pesanan/ulasan', [TrackingController::class, 'storeReview'])->middleware('throttle:10,1,cek-pesanan-ulasan')->name('tracking.review');
Route::post('/cek-pesanan/ulang', [TrackingController::class, 'reset'])->name('tracking.reset');

// Receipt: diakses lewat token acak (bukan ID berurutan)
Route::get('/receipt/{token}', [ReceiptController::class, 'show'])->middleware('throttle:30,1,receipt-lihat')->name('receipts.show');
Route::get('/receipt/{token}/pdf', [ReceiptController::class, 'pdf'])->middleware('throttle:30,1,receipt-pdf')->name('receipts.pdf');

// Chatbot AI (Dilindungi Rate Limiter Berlapis)
Route::post('/chatbot/pesan', [ChatbotController::class, 'message'])
    ->middleware('throttle:chatbot-pesan')
    ->name('chatbot.message');
Route::post('/chatbot/logs/{log}/feedback', [ChatbotController::class, 'feedback'])
    ->middleware('throttle:60,1')
    ->name('chatbot.feedback');

// ---------- Admin (Login Eksklusif Hanya untuk Administrator) ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:20,1,admin-login')->name('login.submit');

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::redirect('/beranda', '/admin')->name('home');

        Route::get('pesanan', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('pesanan/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::patch('pesanan/{booking}', [AdminBookingController::class, 'update'])->name('bookings.update');
        Route::post('pesanan/{booking}/lunas', [AdminBookingController::class, 'settle'])->middleware('throttle:10,1,admin-lunas')->name('bookings.settle');
        Route::get('pesanan/{booking}/receipt', [AdminBookingController::class, 'receipt'])->name('bookings.receipt');

        Route::post('pesanan/{booking}/whatsapp', [AdminWhatsAppController::class, 'log'])->middleware('throttle:30,1,admin-wa')->name('bookings.whatsapp.log');
        Route::get('template-whatsapp', [AdminWhatsAppController::class, 'templates'])->name('whatsapp.templates');

        // Pengetahuan chatbot (knowledge base)
        Route::get('chatbot', [AdminChatbotKnowledgeController::class, 'index'])->name('chatbot.index');
        Route::get('chatbot/tambah', [AdminChatbotKnowledgeController::class, 'create'])->name('chatbot.create');
        Route::post('chatbot', [AdminChatbotKnowledgeController::class, 'store'])->name('chatbot.store');
        Route::get('chatbot/{knowledgeItem}', [AdminChatbotKnowledgeController::class, 'show'])->whereNumber('knowledgeItem')->name('chatbot.show');
        Route::get('chatbot/{knowledgeItem}/ubah', [AdminChatbotKnowledgeController::class, 'edit'])->whereNumber('knowledgeItem')->name('chatbot.edit');
        Route::put('chatbot/{knowledgeItem}', [AdminChatbotKnowledgeController::class, 'update'])->whereNumber('knowledgeItem')->name('chatbot.update');
        Route::patch('chatbot/{knowledgeItem}/aktif', [AdminChatbotKnowledgeController::class, 'toggle'])->whereNumber('knowledgeItem')->name('chatbot.toggle');
        Route::delete('chatbot/{knowledgeItem}', [AdminChatbotKnowledgeController::class, 'destroy'])->whereNumber('knowledgeItem')->name('chatbot.destroy');
        Route::delete('chatbot-logs/{log}', [AdminChatbotKnowledgeController::class, 'dismissLog'])->whereNumber('log')->name('chatbot.logs.dismiss');

        // Moderasi Ulasan Pelanggan
        Route::get('ulasan', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::patch('ulasan/{review}/tampil', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('ulasan/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

        // Master Data (Layanan, Area, Teknisi)
        Route::get('master', [AdminMasterDataController::class, 'index'])->name('master.index');
        Route::post('master/layanan', [AdminMasterDataController::class, 'storeService'])->name('master.services.store');
        Route::put('master/layanan/{service}', [AdminMasterDataController::class, 'updateService'])->name('master.services.update');
        Route::patch('master/layanan/{service}/aktif', [AdminMasterDataController::class, 'toggleService'])->name('master.services.toggle');

        Route::post('master/area', [AdminMasterDataController::class, 'storeArea'])->name('master.areas.store');
        Route::put('master/area/{area}', [AdminMasterDataController::class, 'updateArea'])->name('master.areas.update');
        Route::patch('master/area/{area}/aktif', [AdminMasterDataController::class, 'toggleArea'])->name('master.areas.toggle');

        Route::post('master/teknisi', [AdminMasterDataController::class, 'storeTechnician'])->name('master.technicians.store');
        Route::put('master/teknisi/{technician}', [AdminMasterDataController::class, 'updateTechnician'])->name('master.technicians.update');
        Route::patch('master/teknisi/{technician}/aktif', [AdminMasterDataController::class, 'toggleTechnician'])->name('master.technicians.toggle');
    });
});