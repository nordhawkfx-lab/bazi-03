<?php

declare(strict_types=1);

namespace App\Email;

use InvalidArgumentException;
use RuntimeException;

/**
 * SMTP email transport menggunakan PHP built-in socket (SMTPS / port 465 SSL).
 * Tidak bergantung pada library eksternal.
 */
final class SmtpTransport implements EmailTransportInterface
{
    private readonly string $from;

    public function __construct(
        private readonly string $host,
        private readonly int    $port,
        private readonly string $username,
        private readonly string $password,
        private readonly string $senderEmail,
        private readonly string $senderName,
        private readonly float  $timeout = 15.0
    ) {
        if (trim($host) === '') {
            throw new InvalidArgumentException('SMTP_HOST tidak boleh kosong.');
        }
        if (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('SENDER_EMAIL tidak valid.');
        }
        $this->from = trim($senderName) !== ''
            ? sprintf('%s <%s>', $senderName, $senderEmail)
            : $senderEmail;
    }

    public function send(
        string $to,
        string $subject,
        string $html,
        string $text,
        array  $tags,
        string $idempotencyKey
    ): string {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Alamat penerima email tidak valid.');
        }

        $messageId = '<' . bin2hex(random_bytes(16)) . '@' . $this->host . '>';
        $raw = $this->buildMime($to, $subject, $html, $text, $messageId, []);

        $this->smtpSend($to, $raw);

        return $messageId;
    }

    /**
     * Kirim email HTML dengan aset gambar inline yang direferensikan melalui cid:.
     *
     * @param array<string, array{path:string,mime:string,filename:string}> $inlineImages
     * @param array<string, string> $tags
     */
    public function sendWithInlineImages(
        string $to,
        string $subject,
        string $html,
        string $text,
        array $tags,
        string $idempotencyKey,
        array $inlineImages
    ): string {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Alamat penerima email tidak valid.');
        }

        $messageId = '<' . bin2hex(random_bytes(16)) . '@' . $this->host . '>';
        $raw = $this->buildMime($to, $subject, $html, $text, $messageId, $inlineImages);

        $this->smtpSend($to, $raw);

        return $messageId;
    }

    // -------------------------------------------------------------------------

    private function buildMime(
        string $to,
        string $subject,
        string $html,
        string $text,
        string $messageId,
        array $inlineImages = []
    ): string {
        $alternativeBoundary = '----=_Alternative_' . bin2hex(random_bytes(8));
        $relatedBoundary = '----=_Related_' . bin2hex(random_bytes(8));
        $date = date('r');

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFrom    = '=?UTF-8?B?' . base64_encode($this->senderName) . '?= <' . $this->senderEmail . '>';

        $lines   = [];
        $lines[] = "Date: {$date}";
        $lines[] = "From: {$encodedFrom}";
        $lines[] = "To: {$to}";
        $lines[] = "Message-ID: {$messageId}";
        $lines[] = "Subject: {$encodedSubject}";
        $lines[] = "MIME-Version: 1.0";
        $lines[] = "Content-Type: multipart/related; boundary=\"{$relatedBoundary}\"";
        $lines[] = "";
        $lines[] = "--{$relatedBoundary}";
        $lines[] = "Content-Type: multipart/alternative; boundary=\"{$alternativeBoundary}\"";
        $lines[] = "";
        $lines[] = "--{$alternativeBoundary}";
        $lines[] = "Content-Type: text/plain; charset=UTF-8";
        $lines[] = "Content-Transfer-Encoding: base64";
        $lines[] = "";
        $lines[] = chunk_split(base64_encode($text), 76, "\r\n");
        $lines[] = "--{$alternativeBoundary}";
        $lines[] = "Content-Type: text/html; charset=UTF-8";
        $lines[] = "Content-Transfer-Encoding: base64";
        $lines[] = "";
        $lines[] = chunk_split(base64_encode($html), 76, "\r\n");
        $lines[] = "--{$alternativeBoundary}--";

        foreach ($inlineImages as $contentId => $image) {
            if (preg_match('/^[A-Za-z0-9._-]+$/', (string)$contentId) !== 1) {
                throw new InvalidArgumentException('Content-ID gambar inline tidak valid.');
            }

            $path = (string)($image['path'] ?? '');
            $mime = strtolower((string)($image['mime'] ?? ''));
            $filename = basename((string)($image['filename'] ?? 'image'));
            if (!is_file($path) || !is_readable($path)) {
                throw new InvalidArgumentException("Gambar inline tidak dapat dibaca: {$filename}");
            }
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
                throw new InvalidArgumentException("Tipe gambar inline tidak didukung: {$mime}");
            }
            if (filesize($path) > 5 * 1024 * 1024) {
                throw new InvalidArgumentException("Gambar inline terlalu besar: {$filename}");
            }

            $content = file_get_contents($path);
            if ($content === false) {
                throw new RuntimeException("Gagal membaca gambar inline: {$filename}");
            }

            $lines[] = "--{$relatedBoundary}";
            $lines[] = "Content-Type: {$mime}; name=\"{$filename}\"";
            $lines[] = "Content-Transfer-Encoding: base64";
            $lines[] = "Content-ID: <{$contentId}>";
            $lines[] = "Content-Disposition: inline; filename=\"{$filename}\"";
            $lines[] = "";
            $lines[] = chunk_split(base64_encode($content), 76, "\r\n");
        }

        $lines[] = "--{$relatedBoundary}--";

        return implode("\r\n", $lines);
    }

    private function smtpSend(string $to, string $raw): void
    {
        $conn = @stream_socket_client(
            "ssl://{$this->host}:{$this->port}",
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT
        );
        if ($conn === false) {
            throw new RuntimeException("Gagal terhubung ke SMTP {$this->host}:{$this->port} — {$errstr} ({$errno}).");
        }

        stream_set_timeout($conn, (int)$this->timeout);

        try {
            $this->expect($conn, 220, 'CONNECT');

            $this->cmd($conn, "EHLO {$this->host}");
            $this->expect($conn, 250, 'EHLO');

            $this->cmd($conn, 'AUTH LOGIN');
            $this->expect($conn, 334, 'AUTH LOGIN');

            $this->cmd($conn, base64_encode($this->username));
            $this->expect($conn, 334, 'AUTH USERNAME');

            $this->cmd($conn, base64_encode($this->password));
            $this->expect($conn, 235, 'AUTH PASSWORD');

            $this->cmd($conn, "MAIL FROM:<{$this->senderEmail}>");
            $this->expect($conn, 250, 'MAIL FROM');

            $this->cmd($conn, "RCPT TO:<{$to}>");
            $this->expect($conn, 250, 'RCPT TO');

            $this->cmd($conn, 'DATA');
            $this->expect($conn, 354, 'DATA');

            fwrite($conn, $raw . "\r\n.\r\n");
            $this->expect($conn, 250, 'DATA END');

            $this->cmd($conn, 'QUIT');
        } finally {
            fclose($conn);
        }
    }

    /** @param resource $conn */
    private function cmd($conn, string $command): void
    {
        fwrite($conn, $command . "\r\n");
    }

    /** @param resource $conn */
    private function expect($conn, int $expectedCode, string $context): void
    {
        $response = '';
        while (($line = fgets($conn, 512)) !== false) {
            $response .= $line;
            // Baris terakhir multi-line SMTP tidak menggunakan tanda hubung setelah kode
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr(trim($response), 0, 3);
        if ($code !== $expectedCode) {
            throw new RuntimeException("SMTP {$context}: ekspektasi {$expectedCode}, diterima {$code}. Respons: " . trim($response));
        }
    }
}
