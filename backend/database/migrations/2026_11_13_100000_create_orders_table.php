
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Nomor order diisi setelah baris tersimpan.
            $table->string('nomor_order', 20)->nullable()->unique();

            // Relasi kasir ke users.
            $table->foreignId('kasir_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Snapshot nama kasir.
            $table->string('nama_kasir', 100);

            // Informasi pelanggan.
            $table->string('nama_pelanggan', 100)->nullable();
            $table->text('catatan')->nullable();

            // Jenis pesanan.
            $table->enum('tipe_order', ['dine_in', 'take_away']);

            // Perhitungan pembayaran.
            $table->decimal('subtotal', 15, 2);
            $table->decimal('diskon', 15, 2)->default(0);
            $table->decimal('total_bayar', 15, 2);

            // Metode pembayaran.
            $table->enum('metode_pembayaran', ['cash', 'qris']);
            $table->decimal('jumlah_dibayar', 15, 2);
            $table->decimal('kembalian', 15, 2)->default(0);

            // Tidak ada kolom status.
            $table->timestamps();

            $table->index('created_at');
            $table->index('kasir_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
