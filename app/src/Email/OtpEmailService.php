<?php

declare(strict_types=1);

namespace App\Email;

use Throwable;

final class OtpEmailService
{
    public function __construct(
        private readonly EmailTransportInterface $transport,
        private readonly EmailLogRepository $logs,
        private readonly int $maxAttempts = 3
    ) {
    }

    public function sendAdminLoginOtp(
        string $recipient,
        string $recipientName,
        string $code,
        string $expiresAt,
        string $adminId
    ): string {
        return $this->sendOtp(
            $recipient,
            $recipientName,
            $code,
            $expiresAt,
            'admin_login_otp',
            'Kode login Life Path Private',
            'Kode OTP untuk login admin. Kode dirahasiakan dan berlaku selama 10 menit.',
            $adminId
        );
    }

    public function sendAdminStepUpOtp(
        string $recipient,
        string $recipientName,
        string $code,
        string $expiresAt,
        string $adminId
    ): string {
        return $this->sendOtp(
            $recipient,
            $recipientName,
            $code,
            $expiresAt,
            'admin_step_up_otp',
            'Kode konfirmasi tindakan sensitif',
            'Kode OTP untuk konfirmasi tindakan sensitif admin. Kode dirahasiakan dan berlaku selama 10 menit.',
            $adminId
        );
    }

    public function sendMemberInvitation(
        string $recipient,
        string $recipientName,
        string $username,
        string $initialPassword,
        string $loginUrl,
        string $memberId
    ): string {
        $subject = 'Akses portal Life Path Private Anda';
        $logId = $this->logs->begin(
            $recipient,
            'member_invitation',
            $subject,
            'Undangan akses portal member beserta kredensial awal. Password tidak disimpan di log.',
            ['member_id' => $memberId]
        );

        $safeName = htmlspecialchars(trim($recipientName) !== '' ? $recipientName : 'Klien', ENT_QUOTES, 'UTF-8');
        $safeUsername = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $safePassword = htmlspecialchars($initialPassword, ENT_QUOTES, 'UTF-8');
        $safeLoginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
        $html = <<<HTML
<!doctype html>
<html lang="id">
<body style="margin:0;background:#f4f0e8;color:#181714;font-family:Arial,sans-serif">
  <div style="max-width:560px;margin:0 auto;padding:40px 24px">
    <p style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#746b5c">Life Path Private</p>
    <h1 style="font-size:26px;line-height:1.25;margin:20px 0 12px">Ruang privat Anda sudah tersedia</h1>
    <p style="font-size:16px;line-height:1.6">Halo {$safeName}, akun portal pribadi Anda telah dibuat.</p>
    <div style="background:#fff;border:1px solid #d8d0c1;padding:20px;margin:24px 0">
      <p style="margin:0 0 10px"><strong>Username</strong><br>{$safeUsername}</p>
      <p style="margin:0"><strong>Password awal</strong><br><span style="font-family:monospace;font-size:18px">{$safePassword}</span></p>
    </div>
    <p style="font-size:15px;line-height:1.6"><a href="{$safeLoginUrl}">Masuk ke Life Path Private</a></p>
    <p style="font-size:14px;line-height:1.6;color:#746b5c">Simpan email ini secara privat. Jika Anda tidak mengenali undangan ini, jangan gunakan kredensial tersebut dan hubungi advisor Anda.</p>
  </div>
</body>
</html>
HTML;
        $text = "Life Path Private\n\nHalo {$recipientName},\n\nAkun portal pribadi Anda telah dibuat.\nUsername: {$username}\nPassword awal: {$initialPassword}\nLogin: {$loginUrl}\n\nSimpan email ini secara privat. Jika Anda tidak mengenali undangan ini, hubungi advisor Anda.";

        return $this->deliver(
            $logId,
            $recipient,
            $subject,
            $html,
            $text,
            ['category' => 'member_invitation']
        );
    }

    private function sendOtp(
        string $recipient,
        string $recipientName,
        string $code,
        string $expiresAt,
        string $purpose,
        string $subject,
        string $contentSummary,
        string $adminId
    ): string {
        $logId = $this->logs->begin($recipient, $purpose, $subject, $contentSummary, [
            'admin_id' => $adminId,
            'expires_at' => $expiresAt,
        ]);

        $safeName = htmlspecialchars(trim($recipientName) !== '' ? $recipientName : 'Administrator', ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        $html = <<<HTML
<!doctype html>
<html lang="id">
<body style="margin:0;background:#f4f0e8;color:#181714;font-family:Arial,sans-serif">
  <div style="max-width:560px;margin:0 auto;padding:40px 24px">
    <p style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#746b5c">Life Path Private</p>
    <h1 style="font-size:26px;line-height:1.25;margin:20px 0 12px">Kode verifikasi Anda</h1>
    <p style="font-size:16px;line-height:1.6">Halo {$safeName}, gunakan kode berikut untuk melanjutkan:</p>
    <div style="font-size:34px;font-weight:700;letter-spacing:.22em;background:#fff;border:1px solid #d8d0c1;padding:20px;text-align:center;margin:24px 0">{$safeCode}</div>
    <p style="font-size:15px;line-height:1.6">Kode berlaku 10 menit dan hanya dapat digunakan satu kali.</p>
    <p style="font-size:14px;line-height:1.6;color:#746b5c">Jika Anda tidak meminta kode ini, abaikan email dan segera ganti password admin.</p>
  </div>
</body>
</html>
HTML;
        $text = "Life Path Private\n\nHalo {$recipientName},\n\nKode verifikasi Anda: {$code}\nKode berlaku 10 menit dan hanya dapat digunakan satu kali.\n\nJika Anda tidak meminta kode ini, abaikan email dan segera ganti password admin.";

        return $this->deliver(
            $logId,
            $recipient,
            $subject,
            $html,
            $text,
            ['category' => $purpose]
        );
    }

    /** @param array<string,string> $tags */
    private function deliver(
        string $logId,
        string $recipient,
        string $subject,
        string $html,
        string $text,
        array $tags
    ): string {
        $lastError = null;
        for ($attempt = 1; $attempt <= max(1, min(3, $this->maxAttempts)); $attempt++) {
            try {
                $providerId = $this->transport->send(
                    $recipient,
                    $subject,
                    $html,
                    $text,
                    $tags,
                    $logId // idempotency key tetap sama pada seluruh retry
                );
                $this->logs->markAccepted($logId, $providerId);
                return $logId;
            } catch (Throwable $error) {
                $lastError = $error;
            }
        }

        $this->logs->markFailed($logId, 'Layanan email menolak atau gagal menerima permintaan setelah retry terbatas.');
        throw $lastError ?? new \RuntimeException('Pengiriman email gagal.');
    }
}
