<?php

/*
| Layanan eksternal & pengaturan usaha.
| - "ollama"   dipakai oleh ManajerChatbot (class diagram: «External Service» Ollama).
| - "bank"     rekening tujuan transfer yang dicetak pada faktur dan ditampilkan di halaman pembayaran Klien.
| - "whatsapp" nomor WhatsApp PT Elid Inti Kemasan untuk tombol "Tanya info lebih lanjut via WhatsApp".
*/

return [
    'ollama' => [
        'enabled' => (bool) env('OLLAMA_ENABLED', true),
        'endpoint' => env('OLLAMA_ENDPOINT', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'llama3.2'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 120),
    ],

    'bank' => [
        'nama' => env('BANK_NAMA', '[NAMA BANK]'),
        'nomor_rekening' => env('BANK_NOMOR_REKENING', '[NOMOR REKENING]'),
        'atas_nama' => env('BANK_ATAS_NAMA', '[ATAS NAMA]'),
    ],

    'whatsapp' => [
        // Format 62xxxxxxxxxx (tanpa tanda +, spasi, atau strip)
        'nomor' => env('WHATSAPP_NUMBER'),
    ],
];
