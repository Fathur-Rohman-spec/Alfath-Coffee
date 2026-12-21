<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bahan', 100);
            $table->enum('satuan', ['gr', 'kg', 'ml', 'liter', 'pcs']);
            $table->decimal('stok_minimum', 15, 2)->default(0);   // "menipis" bila stok terakhir <= nilai ini (T16)
            $table->string('gambar')->nullable();                 // jalur berkas di disk "public"
            $table->softDeletes();                                // keputusan T8: riwayat stok tetap utuh
            $table->timestamps();

            $table->index('nama_bahan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
