<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * «External Service» Ollama (class diagram): -endpoint, -model, +kirimPrompt(), +kembalikanJawaban()
 * Ollama adalah server LLM lokal (https://ollama.com). Aktifkan lewat .env: OLLAMA_ENABLED=true
 */
class Ollama
{
    private string $endpoint;
    private string $model;
    private int $timeout;

    public function __construct()
    {
        $this->endpoint = rtrim((string) config('services.ollama.endpoint'), '/');
        $this->model = (string) config('services.ollama.model');
        // Dibatasi maks. 50 detik: PHP di server memutus permintaan pada 60 detik (error 500).
        // Bila AI lebih lambat dari ini, chatbot memakai jawaban cadangan (FAQ) alih-alih error.
        $this->timeout = max(5, min((int) config('services.ollama.timeout', 50), 50));
    }

    public function aktif(): bool
    {
        return (bool) config('services.ollama.enabled');
    }

    /** Mengirim prompt ke Ollama. Mengembalikan null bila gagal (server mati / timeout). */
    public function kirimPrompt(string $prompt, string $system = ''): ?string
    {
        try {
            $respon = Http::timeout($this->timeout)->connectTimeout(10)
                // Lewati halaman peringatan ngrok bila Ollama dibuka lewat tunnel ngrok
                ->withHeaders(['ngrok-skip-browser-warning' => '1'])
                ->post($this->endpoint.'/api/generate', [
                'model' => $this->model,
                'system' => $system,
                'prompt' => $prompt,
                'stream' => false,
                'keep_alive' => '30m',
                'options' => ['temperature' => 0.3, 'num_ctx' => 2048, 'num_predict' => 300],
            ]);

            if (! $respon->successful()) {
                $petunjuk = $respon->status() === 404 ? ' (model belum diunduh? jalankan: ollama pull '.$this->model.')' : '';
                report(new \RuntimeException('Ollama HTTP '.$respon->status().': '.$respon->body().$petunjuk));

                return null;
            }

            return $this->kembalikanJawaban($respon->json());
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public function kembalikanJawaban(?array $data): ?string
    {
        $teks = trim((string) ($data['response'] ?? ''));

        return $teks !== '' ? $teks : null;
    }
}
