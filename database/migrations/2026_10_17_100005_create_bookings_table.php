<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();

            // Pelanggan tanpa akun: datanya disimpan di pesanan.
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->index(); // format 62812...

            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('ac_type', 20);
            $table->decimal('ac_capacity', 3, 1);

            $table->date('visit_date');
            $table->string('visit_time', 5); // contoh: 09.00
            $table->foreignId('service_area_id')->constrained()->restrictOnDelete();
            $table->text('address');
            $table->text('complaint')->nullable();

            // Snapshot harga dasar per unit saat dipesan. NULL = harga menyesuaikan.
            $table->unsignedBigInteger('unit_price')->nullable();
            $table->unsignedBigInteger('estimated_price')->nullable();

            $table->foreignId('technician_id')->nullable()->constrained()->nullOnDelete();

            // Status operasional dan status pembayaran dipisah.
            $table->string('status', 30)->default('diterima')->index();
            $table->string('payment_status', 20)->default('belum_lunas')->index();

            // Diisi lewat form penyelesaian (Fase 7).
            $table->unsignedBigInteger('final_service_price')->nullable();
            $table->unsignedBigInteger('final_discount')->default(0);
            $table->unsignedBigInteger('final_total')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->index(['visit_date', 'visit_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};