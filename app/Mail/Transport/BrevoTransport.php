<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Pengiriman email lewat API Brevo (HTTPS, port 443).
 *
 * Railway paket Free/Trial/Hobby memblokir SMTP (port 25, 465, 587), sehingga email dikirim lewat
 * HTTP API Brevo: https://developers.brevo.com/reference/sendtransacemail
 * Tidak memakai package tambahan: cukup HTTP client bawaan Laravel (Guzzle).
 */
class BrevoTransport extends AbstractTransport
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(private string $apiKey, private int $timeout = 15)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->apiKey === '') {
            throw new TransportException('BREVO_API_KEY belum diisi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])->timeout($this->timeout)->post(self::ENDPOINT, $this->payload($email, $envelope));

        if ($response->failed()) {
            throw new TransportException('Brevo menolak email ('.$response->status().'): '.$response->body());
        }

        if ($id = $response->json('messageId')) {
            $message->setMessageId((string) $id);
        }
    }

    private function payload(Email $email, Envelope $envelope): array
    {
        $data = [
            'sender' => $this->alamat($envelope->getSender()),
            'to' => array_map(fn (Address $a) => $this->alamat($a), $this->penerima($email, $envelope)),
            'subject' => (string) $email->getSubject(),
        ];

        if ($cc = $email->getCc()) {
            $data['cc'] = array_map(fn (Address $a) => $this->alamat($a), $cc);
        }
        if ($bcc = $email->getBcc()) {
            $data['bcc'] = array_map(fn (Address $a) => $this->alamat($a), $bcc);
        }
        if ($replyTo = $email->getReplyTo()) {
            $data['replyTo'] = $this->alamat($replyTo[0]);
        }

        $html = $email->getHtmlBody();
        $teks = $email->getTextBody();
        if ($html !== null) {
            $data['htmlContent'] = is_resource($html) ? stream_get_contents($html) : (string) $html;
        }
        if ($teks !== null) {
            $data['textContent'] = is_resource($teks) ? stream_get_contents($teks) : (string) $teks;
        }

        $lampiran = [];
        foreach ($email->getAttachments() as $part) {
            $lampiran[] = [
                'name' => $part->getFilename() ?: 'lampiran',
                'content' => base64_encode($part->getBody()),
            ];
        }
        if ($lampiran) {
            $data['attachment'] = $lampiran;
        }

        return $data;
    }

    /** Penerima utama ("to"); alamat cc/bcc dikirim di kolom masing-masing */
    private function penerima(Email $email, Envelope $envelope): array
    {
        $copy = array_map(fn (Address $a) => $a->getAddress(), array_merge($email->getCc(), $email->getBcc()));

        return array_values(array_filter(
            $envelope->getRecipients(),
            fn (Address $a) => ! in_array($a->getAddress(), $copy, true)
        ));
    }

    private function alamat(Address $a): array
    {
        return array_filter(['email' => $a->getAddress(), 'name' => $a->getName() ?: null]);
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
