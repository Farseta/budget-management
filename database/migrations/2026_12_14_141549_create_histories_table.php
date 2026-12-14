<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('histories', function (Blueprint $table) {
            $table->id();

            // Pemilik utama riwayat (ID Parent / Kepala Keluarga).
            // Jika akun Parent dihapus permanen, seluruh history keluarga ikut terhapus.
            $table->foreignId('family_id')
                ->nullable()
                ->constrained('families')
                ->cascadeOnDelete();

            // Pelaku aksi (Parent atau Child).
            // Jika akun anggota dihapus, history TIDAK terhapus (kolom ini hanya berubah jadi NULL).
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Menyimpan nama pelaku saat kejadian agar tetap terbaca meski akunnya sudah dihapus.
            $table->string('actor_name');

            $table->string('action', 20); // 'created', 'updated', 'deleted'
            $table->string('module', 50); // 'Transaction', 'Account', 'Category', 'MonthlyExpectation', 'Family'
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description');
            $table->timestamps();

            $table->index(['family_id', 'created_at']);
            $table->index(['module', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('histories');
    }
};
