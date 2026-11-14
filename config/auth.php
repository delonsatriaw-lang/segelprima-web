<?php

/*
| Dua jenis pengguna (sesuai class diagram):
|  - Klien : guard "klien" (tabel klien)
|  - Admin : guard "admin" (tabel admin)
| Keduanya login dari satu halaman yang sama.
*/

return [

    'defaults' => [
        'guard' => 'klien',
        'passwords' => 'klien',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'klien',
        ],
        'klien' => [
            'driver' => 'session',
            'provider' => 'klien',
        ],
        'admin' => [
            'driver' => 'session',
            'provider' => 'admin',
        ],
    ],

    'providers' => [
        'klien' => [
            'driver' => 'eloquent',
            'model' => App\Models\Klien::class,
        ],
        'admin' => [
            'driver' => 'eloquent',
            'model' => App\Models\Admin::class,
        ],
    ],

    'passwords' => [
        'klien' => [
            'provider' => 'klien',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];
