<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            // unique: satu pesanan hanya boleh punya satu receipt.
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->string('receipt_number', 30)->unique();
            // Token acak untuk akses receipt (bukan ID berurutan).
            $table->string('access_token', 64)->unique();
            $table->timestamp('paid_at');

            // Snapshot data saat pembayaran dikonfirmasi.
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20);
            $table->text('address');
            $table->string('technician_name', 100)->nullable();
            $table->string('service_name', 100);
            $table->unsignedSmallInteger('quantity');
            $table->string('ac_type', 20);
            $table->decimal('ac_capacity', 3, 1);

            $table->unsignedBigInteger('service_total');
            $table->unsignedBigInteger('extra_total')->default(0);
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('grand_total');

            $table->string('payment_method', 30)->default('Tunai (COD)');
            $table->unsignedSmallInteger('warranty_days')->default(0);
            $table->text('warranty_terms')->nullable();

            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};