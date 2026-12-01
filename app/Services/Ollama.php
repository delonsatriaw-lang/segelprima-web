<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * «External Service» Ollama (class diagram): -endpoint, -model, +kirimPrompt(), +kembalikanJawaban()
 * Ollama adalah server LLM lokal (https://ollama.com). Aktifkan lewat .env: OLLAMA_ENABLED=true
 *
 * Penyedia model dapat dipilih lewat AI_PROVIDER:
 *  - ollama (bawaan): model (mis. qwen2.5:3b) dijalankan di server Ollama sendiri (OLLAMA_ENDPOINT, OLLAMA_MODEL).
 *  - groq: model Qwen dijalankan di GroqCloud (GROQ_API_KEY, GROQ_MODEL). Dipakai saat deployment karena jauh lebih
 *    cepat daripada Ollama di komputer tanpa GPU. Prompt, konteks FAQ/produk, dan alur chatbot tetap sama.
 */
class Ollama
{
    private string $endpoint;
    private string $model;
    private int $timeout;
    private string $provider;

    public function __construct()
    {
        $this->endpoint = rtrim((string) config('services.ollama.endpoint'), '/');
        $this->model = (string) config('services.ollama.model');
        // Dibatasi maks. 50 detik: PHP di server memutus permintaan pada 60 detik (error 500).
        // Bila AI lebih lambat dari ini, chatbot memakai jawaban cadangan (FAQ) alih-alih error.
        $this->timeout = max(5, min((int) config('services.ollama.timeout', 50), 50));

        $this->provider = strtolower(trim((string) config('services.ollama.provider', 'ollama')));
        if ($this->provider === 'groq') {
            $this->endpoint = rtrim((string) config('services.ollama.groq.endpoint'), '/');
            $this->model = (string) config('services.ollama.groq.model');
        }
    }

    public function aktif(): bool
    {
        if (! config('services.ollama.enabled')) {
            return false;
        }

        // Mode Groq butuh API key; tanpa key chatbot memakai jawaban cadangan (FAQ)
        return $this->provider !== 'groq' || filled(config('services.ollama.groq.key'));
    }

    public function penyedia(): string
    {
        return $this->provider === 'groq' ? 'groq' : 'ollama';
    }

    public function namaModel(): string
    {
        return $this->model;
    }

    /** Mengirim prompt ke model AI. Mengembalikan null bila gagal (server mati / timeout / kuota habis). */
    public function kirimPrompt(string $prompt, string $system = ''): ?string
    {
        if ($this->provider === 'groq') {
            return $this->kirimKeGroq($prompt, $system);
        }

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
            $kirim = fn (array $isi) => Http::withToken((string) config('services.ollama.groq.key'))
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

            $teks = (string) data_get($respon->json(), 'choices.0.message.content', '');
            // Buang bagian "berpikir" bila model tetap mengirimkannya
            $teks = trim(preg_replace('/<think>.*?<\/think>/s', '', $teks));

            return $teks !== '' ? $teks : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
