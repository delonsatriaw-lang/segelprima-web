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
        $this->timeout = (int) config('services.ollama.timeout', 120);
    }

    public function aktif(): bool
    {
        return (bool) config('services.ollama.enabled');
    }

    /** Mengirim prompt ke Ollama. Mengembalikan null bila gagal (server mati / timeout). */
    public function kirimPrompt(string $prompt, string $system = ''): ?string
    {
        try {
            $respon = Http::timeout($this->timeout)->post($this->endpoint.'/api/generate', [
                'model' => $this->model,
                'system' => $system,
                'prompt' => $prompt,
                'stream' => false,
                'keep_alive' => '30m',
                'options' => ['temperature' => 0.3, 'num_ctx' => 4096, 'num_predict' => 400],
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
