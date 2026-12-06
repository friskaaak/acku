<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_knowledge_items', function (Blueprint $table) {
            $table->id();
            // Penanda item bawaan seeder (kosong untuk item buatan admin).
            // Unik agar seeder aman dijalankan berulang tanpa duplikasi.
            $table->string('seed_key', 60)->nullable()->unique();
            $table->string('category', 40);
            $table->string('title', 150);
            $table->string('question', 255)->nullable();
            $table->text('answer');
            // Kata kunci atau sinonim, dipisah koma.
            $table->string('keywords', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_knowledge_items');
    }
};