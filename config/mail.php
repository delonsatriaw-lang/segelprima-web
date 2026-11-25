<?php

/*
| Pengaturan email.
| - Lokal      : MAIL_MAILER=log  -> email tidak dikirim, isinya ditulis ke storage/logs/laravel.log
| - Railway    : MAIL_MAILER=brevo -> email dikirim lewat API Brevo (HTTPS).
|                Railway paket Hobby memblokir SMTP, jadi mailer "smtp" tidak akan jalan di sana.
| Pengirim (MAIL_FROM_ADDRESS) harus alamat yang sudah diverifikasi di Brevo (Senders, domains & dedicated IPs).
*/

return [

    'default' => env('MAIL_MAILER', 'log'),

    'mailers' => [

        'brevo' => [
            'transport' => 'brevo',
            'key' => env('BREVO_API_KEY'),
            'timeout' => (int) env('BREVO_TIMEOUT', 15),
        ],

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

    ],

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'noreply@elid.test'),
        'name' => env('MAIL_FROM_NAME', 'ELID - PT Elid Inti Kemasan'),
    ],

];
