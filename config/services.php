<?php

/*
| Layanan eksternal & pengaturan usaha.
| - "ollama"   dipakai oleh ManajerChatbot (class diagram: «External Service» Ollama).
| - "bank"     rekening tujuan transfer yang dicetak pada faktur dan ditampilkan di halaman pembayaran Klien.
| - "whatsapp" nomor WhatsApp PT Segel Prima untuk tombol "Tanya info lebih lanjut via WhatsApp".
*/

return [
    'ollama' => [
        'enabled' => (bool) env('OLLAMA_ENABLED', true),
        'endpoint' => env('OLLAMA_ENDPOINT', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'llama3.2'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 50),

        // Penyedia model: "ollama" (server Ollama sendiri, bawaan) atau "groq" (model Qwen lewat GroqCloud, cepat & ada kuota gratis).
        // Dipakai untuk deployment (mis. Railway) bila server Ollama terlalu lambat; kode chatbot lain tidak berubah.
        'provider' => env('AI_PROVIDER', 'ollama'),
        'groq' => [
            'key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL', 'qwen/qwen3.8-27b'),
            'endpoint' => env('GROQ_ENDPOINT', 'https://api.groq.com/openai/v1'),
        ],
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
