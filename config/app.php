<?php

/*
| Konfigurasi ini digabung (merge) dengan konfigurasi bawaan Laravel.
| Hanya nilai yang perlu diubah yang dituliskan di sini.
*/

return [
    'name' => env('APP_NAME', 'Segel Prima'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => 'Asia/Jakarta',
    'locale' => 'id',
    'fallback_locale' => 'en',
    'faker_locale' => 'id_ID',
];
