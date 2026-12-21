<?php

return [
    /*
    | Akun Owner awal (dipakai OwnerSeeder).
    | Di produksi, OWNER_PASSWORD WAJIB diisi.
    */
    'owner' => [
        'nama' => env('OWNER_NAMA', 'Owner Al-Fath'),
        'username' => env('OWNER_USERNAME', 'owner'),
        'password' => env('OWNER_PASSWORD'),
    ],
];
