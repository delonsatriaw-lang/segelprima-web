<?php

/*
| Layanan eksternal & pengaturan usaha.
| - "groq"     dipakai oleh ManajerChatbot (class diagram: «External Service» Groq).
| - "bank"     rekening tujuan transfer yang dicetak pada faktur dan ditampilkan di halaman pembayaran Klien.
| - "whatsapp" nomor WhatsApp PT Segel Prima untuk tombol "Tanya info lebih lanjut via WhatsApp".
*/

return [
    'groq' => [
        // Model bahasa Qwen di GroqCloud (API kompatibel OpenAI). Kunci API wajib diisi di .env.
        'enabled' => (bool) env('AI_ENABLED', env('OLLAMA_ENABLED', true)),
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'qwen/qwen3.8-27b'),
        'endpoint' => env('GROQ_ENDPOINT', 'https://api.groq.com/openai/v1'),
        'timeout' => (int) env('GROQ_TIMEOUT', 30),
    ],

    'bank' => [
        'nama' => env('BANK_NAMA', 'BCA'),
        'nomor_rekening' => env('BANK_NOMOR_REKENING', '1234567890'),
        'atas_nama' => env('BANK_ATAS_NAMA', 'Delon Satria Wongsodirejo'),
    ],

    'whatsapp' => [
        // Format 62xxxxxxxxxx (tanpa tanda +, spasi, atau strip)
        'nomor' => env('WHATSAPP_NUMBER', '62895336922091'),
    ],
];
