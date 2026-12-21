<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            // Owner yang terakhir mengubah. Akun terhapus -> NULL (keputusan T12).
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_toko', 100)->default('Al-Fath Coffee');
            $table->string('alamat')->nullable();
            $table->string('kontak', 50)->nullable();
            $table->string('nama_wifi', 100)->nullable();
            $table->string('sandi_wifi', 100)->nullable();
            $table->string('teks_ucapan', 150)->nullable();
            $table->string('informasi_tambahan')->nullable();
            $table->string('logo')->nullable();        // jalur berkas di disk "public"
            $table->string('qris_gambar')->nullable(); // gambar QRIS toko (keputusan T2)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
