<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_records', function (Blueprint $table) {
            $table->id();
            // Bahan tidak pernah dihapus permanen (soft delete), jadi riwayat tidak boleh yatim: restrict.
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            // Keputusan T12: akun dihapus permanen, catatan tetap ada dengan nama sebagai salinan.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_user', 100);
            $table->enum('jenis', ['opening', 'closing']);
            $table->decimal('jumlah', 15, 2);
            $table->timestamp('waktu_input')->useCurrent();
            $table->timestamps();

            // Stok terakhir = catatan terbaru per bahan.
            $table->index(['ingredient_id', 'waktu_input']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_records');
    }
};
