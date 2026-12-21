<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            // Wajib diisi. Kategori yang masih dipakai menu tidak bisa dihapus (restrict, FR-14).
            $table->foreignId('category_id')->constrained('menu_categories')->restrictOnDelete();
            $table->string('nama_menu', 150);
            $table->string('gambar')->nullable();                    // jalur berkas di disk "public"
            $table->decimal('harga_beli_hpp', 15, 2);                // keputusan T4
            $table->decimal('harga_jual', 15, 2);
            $table->boolean('status_aktif')->default(true);          // aktif/nonaktif sementara
            $table->softDeletes();                                   // keputusan T5: hapus = soft delete
            $table->timestamps();

            $table->index('nama_menu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
