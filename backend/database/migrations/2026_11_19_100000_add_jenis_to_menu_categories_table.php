<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->enum('jenis', ['kopi', 'non_kopi', 'lainnya'])
                ->default('lainnya')
                ->after('nama_kategori');
        });

        // Mengenali kategori bawaan yang sudah ada di database.
        DB::table('menu_categories')
            ->whereRaw('LOWER(nama_kategori) = ?', ['coffee'])
            ->update(['jenis' => 'kopi']);

        DB::table('menu_categories')
            ->whereRaw('LOWER(nama_kategori) = ?', ['non-coffee'])
            ->update(['jenis' => 'non_kopi']);
    }

    public function down(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->dropColumn('jenis');
        });
    }
};
