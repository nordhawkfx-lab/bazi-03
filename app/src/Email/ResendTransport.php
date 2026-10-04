<?php

declare(strict_types=1);

namespace App\Email;

use InvalidArgumentException;
use Resend;
use RuntimeException;

final class ResendTransport implements EmailTransportInterface
{
    private \Resend\Client $client;

    public function __construct(
        string $apiKey,
        private readonly string $senderEmail,
        private readonly string $senderName
    ) {
        if (!str_starts_with($apiKey, 're_')) {
            throw new InvalidArgumentException('RESEND_API_KEY tidak valid atau belum diisi.');
        }
        if (!filter_var($this->senderEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('SENDER_EMAIL tidak valid.');
        }
        if (trim($this->senderName) === '' || strlen($this->senderName) > 80
            || preg_match('/[\r\n]/', $this->senderName) === 1) {
            throw new InvalidArgumentException('SENDER_NAME tidak valid.');
        }

        $this->client = Resend::client($apiKey);
    }

    public function send(
        string $to,
        string $subject,
        string $html,
        string $text,
        array $tags,
        string $idempotencyKey
    ): string {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Alamat penerima email tidak valid.');
        }

        $providerTags = [];
        foreach ($tags as $name => $value) {
            $providerTags[] = ['name' => $name, 'value' => $value];
        }

        $email = $this->client->emails->send([
            'from' => sprintf('%s <%s>', $this->senderName, $this->senderEmail),
            'to' => [$to],
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
            'tags' => $providerTags,
        ], [
            'idempotency_key' => $idempotencyKey,
        ]);

        $providerId = trim((string)($email->id ?? ''));
        if ($providerId === '') {
            throw new RuntimeException('Resend tidak mengembalikan ID email.');
        }

        return $providerId;
    }
}
