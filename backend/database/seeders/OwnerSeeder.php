<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('alfath.owner.password');

        if (! $password) {
            if (app()->isProduction()) {
                throw new RuntimeException('OWNER_PASSWORD wajib diisi di produksi.');
            }
            $password = 'owner12345'; // hanya untuk pengembangan lokal
        }

        // updateOrCreate: aman dijalankan berulang. Menjalankannya lagi
        // mengembalikan nama, kata sandi, dan peran akun ini ke nilai .env.
        User::updateOrCreate(
            ['username' => config('alfath.owner.username')],
            [
                'nama' => config('alfath.owner.nama'),
                'password' => $password,
                'role' => User::ROLE_OWNER,
                'status_aktif' => User::STATUS_AKTIF,
            ],
        );
    }
}
