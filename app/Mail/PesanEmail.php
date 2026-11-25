<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Satu template email untuk semua pemberitahuan ke Klien (lihat App\Services\EmailKlien).
 * Isi: judul, paragraf, rincian (label => nilai), tombol tautan, dan lampiran PDF (opsional).
 */
class PesanEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $paragraf
     * @param  array<string, string>  $rincian
     * @param  array{label: string, url: string}|null  $tombol
     * @param  array<int, array{path: string, nama: string}>  $lampiran  path pada disk "public"
     */
    public function __construct(
        public string $subjek,
        public string $judul,
        public string $sapaan,
        public array $paragraf = [],
        public array $rincian = [],
        public ?array $tombol = null,
        public array $lampiran = [],
        public ?string $kotak = null,
        public string $catatanBawah = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjek);
    }

    public function content(): Content
    {
        return new Content(html: 'emails.pesan', text: 'emails.pesan-teks');
    }

    public function attachments(): array
    {
        return array_map(
            fn (array $l) => Attachment::fromStorageDisk('public', $l['path'])->as($l['nama'])->withMime('application/pdf'),
            $this->lampiran
        );
    }
}
