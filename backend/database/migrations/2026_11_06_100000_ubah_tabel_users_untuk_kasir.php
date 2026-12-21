<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dipecah beberapa Schema::table agar aman di MySQL maupun SQLite (uji).
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email', 'email_verified_at']);
            $table->renameColumn('name', 'nama');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('nama');
            $table->enum('role', ['owner', 'karyawan'])->default('karyawan')->after('password');
            $table->enum('status_aktif', ['aktif', 'nonaktif'])->default('aktif')->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'role', 'status_aktif']);
            $table->renameColumn('nama', 'name');
        });

        Schema::table('users', function (Blueprint $table) {
            // nullable supaya rollback tidak gagal bila tabel sudah berisi baris
            $table->string('email')->nullable()->unique()->after('name');
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });
    }
};
