
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            // Item ikut terhapus bersama order-nya.
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            // Menu boleh dihapus tanpa menghapus riwayat order.
            $table->foreignId('menu_id')
                ->nullable()
                ->constrained('menus')
                ->nullOnDelete();

            // Snapshot informasi menu saat order dibuat.
            $table->string('nama_menu', 150);
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_jual_satuan', 15, 2);
            $table->decimal('hpp_satuan', 15, 2);
            $table->decimal('subtotal_item', 15, 2);

            // Preferensi setiap item.
            $table->enum('tingkat_gula', ['normal', 'less'])->nullable();
            $table->enum('tingkat_es', ['normal', 'less'])->nullable();
            $table->unsignedTinyInteger('jumlah_shot')->nullable();
            $table->string('catatan_tambahan', 200)->nullable();

            $table->timestamps();

            $table->index('menu_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
