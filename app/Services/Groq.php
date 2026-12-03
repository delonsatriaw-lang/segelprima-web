<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * «External Service» Groq (class diagram): -endpoint, -model, -timeout, +aktif(), +kirimPrompt(), +kembalikanJawaban()
 * Model bahasa Qwen dijalankan di GroqCloud (https://console.groq.com) melalui API yang kompatibel dengan OpenAI.
 * Pengaturan di .env: GROQ_API_KEY, GROQ_MODEL, GROQ_ENDPOINT (dan AI_ENABLED untuk mematikan AI).
 * Bila Groq tidak dapat dihubungi, kuota habis, atau API key kosong, chatbot memakai jawaban cadangan (FAQ & produk).
 */
class Groq
{
    private string $endpoint;
    private string $model;
    private int $timeout;

    public function __construct()
    {
        $this->endpoint = rtrim((string) config('services.groq.endpoint'), '/');
        $this->model = (string) config('services.groq.model');
        // Dibatasi maks. 30 detik agar permintaan tidak diputus server (batas PHP 60 detik).
        $this->timeout = max(5, min((int) config('services.groq.timeout', 30), 30));
    }

    public function aktif(): bool
    {
        // Butuh API key; tanpa key chatbot memakai jawaban cadangan (FAQ)
        return (bool) config('services.groq.enabled') && filled(config('services.groq.key'));
    }

    public function penyedia(): string
    {
        return 'groq';
    }

    public function namaModel(): string
    {
        return $this->model;
    }

    /** Mengirim prompt ke model Qwen di Groq. Mengembalikan null bila gagal (galat / batas waktu / kuota habis). */
    public function kirimPrompt(string $prompt, string $system = ''): ?string
    {
        return $this->kirimKeGroq($prompt, $system);
    }

    /** Mengambil teks jawaban dari respons Groq (format OpenAI chat/completions). */
    public function kembalikanJawaban(?array $data): ?string
    {
        $teks = trim((string) data_get($data, 'choices.0.message.content', ''));
        $teks = trim(preg_replace('/<think>.*?<\/think>/s', '', $teks));

        return $teks !== '' ? $teks : null;
    }

    /**
     * GroqCloud (API kompatibel OpenAI). Qwen di Groq bisa "berpikir" dulu sebelum menjawab;
     * reasoning_effort=none mematikannya agar jawaban cepat. Bila model yang dipilih tidak mendukung
     * parameter itu, permintaan diulang tanpa parameter tersebut.
     */
    private function kirimKeGroq(string $prompt, string $system): ?string
    {
        $pesan = array_values(array_filter([
            $system !== '' ? ['role' => 'system', 'content' => $system] : null,
            ['role' => 'user', 'content' => $prompt],
        ]));
        $data = ['model' => $this->model, 'messages' => $pesan, 'temperature' => 0.3, 'max_tokens' => 400];

        try {
            $kirim = fn (array $isi) => Http::withToken((string) config('services.groq.key'))
                ->acceptJson()->timeout(min($this->timeout, 30))->connectTimeout(10)
                ->post($this->endpoint.'/chat/completions', $isi);

            $respon = $kirim($data + ['reasoning_effort' => 'none']);
            if ($respon->status() === 400 && str_contains(strtolower($respon->body()), 'reasoning')) {
                $respon = $kirim($data);
            }

            if (! $respon->successful()) {
                $petunjuk = match ($respon->status()) {
                    401 => ' (GROQ_API_KEY salah atau sudah dicabut)',
                    404 => ' (GROQ_MODEL tidak ditemukan; cek daftar model di console.groq.com/docs/models)',
                    429 => ' (kuota gratis Groq habis untuk sementara)',
                    default => '',
                };
                report(new \RuntimeException('Groq HTTP '.$respon->status().': '.mb_substr($respon->body(), 0, 500).$petunjuk));

                return null;
            }

            return $this->kembalikanJawaban($respon->json());
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
