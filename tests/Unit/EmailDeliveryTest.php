<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\FrozenClock;
use App\Email\EmailLogRepository;
use App\Email\EmailTransportInterface;
use App\Email\OtpEmailService;
use App\Email\ResendWebhookController;
use RuntimeException;

final class FakeEmailTransport implements EmailTransportInterface
{
    public bool $fail = false;
    public int $failuresRemaining = 0;
    public int $calls = 0;
    /** @var list<string> */
    public array $idempotencyKeys = [];
    /** @var array<string, mixed> */
    public array $lastMessage = [];

    public function send(
        string $to,
        string $subject,
        string $html,
        string $text,
        array $tags,
        string $idempotencyKey
    ): string {
        $this->calls++;
        $this->idempotencyKeys[] = $idempotencyKey;
        $this->lastMessage = compact('to', 'subject', 'html', 'text', 'tags', 'idempotencyKey');
        if ($this->fail || $this->failuresRemaining-- > 0) {
            throw new RuntimeException('Simulated provider failure with secret re_should_not_be_logged');
        }
        return 'provider-email-001';
    }
}

final class EmailDeliveryTest
{
    private string $storage;
    private FrozenClock $clock;
    private EmailLogRepository $logs;
    private FakeEmailTransport $transport;
    private OtpEmailService $service;

    public function setUp(): void
    {
        $this->storage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_email_test_' . bin2hex(random_bytes(6));
        mkdir($this->storage, 0750, true);
        $this->clock = new FrozenClock('2026-10-04T10:15:00Z');
        $this->logs = new EmailLogRepository($this->storage, $this->clock);
        $this->transport = new FakeEmailTransport();
        $this->service = new OtpEmailService($this->transport, $this->logs);
    }

    public function tearDown(): void
    {
        if (!is_dir($this->storage)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->storage, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $file) {
            $file->isDir() ? @rmdir($file->getRealPath()) : @unlink($file->getRealPath());
        }
        @rmdir($this->storage);
    }

    public function testOtpIsSentButNeverStoredInTrackingLog(): void
    {
        $this->service->sendAdminLoginOtp(
            'owner@example.com',
            'Owner',
            '438921',
            '2026-10-04T10:25:00Z',
            'admin-owner-001'
        );

        $this->assertTrue(str_contains((string)$this->transport->lastMessage['html'], '438921'));
        $records = $this->logs->listRecent();
        $this->assertSame(1, count($records));
        $this->assertSame('accepted', $records[0]['status']);
        $this->assertSame('provider-email-001', $records[0]['provider_id']);

        $serializedLog = json_encode($records, JSON_UNESCAPED_SLASHES);
        $this->assertTrue(!str_contains((string)$serializedLog, '438921'), 'OTP tidak boleh tersimpan di log.');
    }

    public function testFailedProviderIsTrackedWithoutLeakingProviderSecret(): void
    {
        $this->transport->fail = true;
        try {
            $this->service->sendAdminLoginOtp(
                'owner@example.com',
                'Owner',
                '123456',
                '2026-10-04T10:25:00Z',
                'admin-owner-001'
            );
            throw new RuntimeException('Pengiriman seharusnya gagal.');
        } catch (RuntimeException $e) {
            $this->assertTrue(str_contains($e->getMessage(), 'Simulated provider failure'));
        }

        $records = $this->logs->listRecent();
        $this->assertSame('failed', $records[0]['status']);
        $this->assertTrue(!str_contains((string)$records[0]['error'], 're_should_not_be_logged'));
        $this->assertSame(3, $this->transport->calls);
        $this->assertSame(1, count(array_unique($this->transport->idempotencyKeys)));
    }

    public function testTransientFailureRetriesSameOtpWithSameIdempotencyKey(): void
    {
        $this->transport->failuresRemaining = 1;
        $this->service->sendAdminLoginOtp(
            'owner@example.com',
            'Owner',
            '773311',
            '2026-10-04T10:25:00Z',
            'admin-owner-001'
        );

        $this->assertSame(2, $this->transport->calls);
        $this->assertSame(1, count(array_unique($this->transport->idempotencyKeys)));
        $this->assertSame('accepted', $this->logs->listRecent()[0]['status']);
        $this->assertTrue(!str_contains(
            (string)json_encode($this->logs->listRecent(), JSON_UNESCAPED_SLASHES),
            '773311'
        ));
    }

    public function testMemberInvitationSendsCredentialsButNeverStoresPasswordInLog(): void
    {
        $password = 'InitialMember#7391';
        $this->service->sendMemberInvitation(
            'member@example.com',
            'Budi & Keluarga',
            'budi.member',
            $password,
            'https://portal.example.com/login',
            'member-001'
        );

        $message = $this->transport->lastMessage;
        $this->assertSame('member@example.com', $message['to']);
        $this->assertTrue(str_contains((string)$message['html'], 'budi.member'));
        $this->assertTrue(str_contains((string)$message['html'], $password));
        $this->assertTrue(str_contains((string)$message['html'], 'Budi &amp; Keluarga'));
        $this->assertTrue(str_contains((string)$message['text'], 'https://portal.example.com/login'));

        $records = $this->logs->listRecent();
        $this->assertSame('member_invitation', $records[0]['purpose']);
        $this->assertSame('accepted', $records[0]['status']);
        $serialized = (string)json_encode($records, JSON_UNESCAPED_SLASHES);
        $this->assertTrue(!str_contains($serialized, $password), 'Password awal tidak boleh masuk log email.');
    }

    public function testSignedWebhookUpdatesDeliveryStatusAndRejectsBadSignature(): void
    {
        $this->service->sendAdminLoginOtp(
            'owner@example.com',
            'Owner',
            '654321',
            '2026-10-04T10:25:00Z',
            'admin-owner-001'
        );

        $rawSecret = random_bytes(32);
        $secret = 'whsec_' . base64_encode($rawSecret);
        $controller = new ResendWebhookController($this->logs, $secret);
        $payload = json_encode([
            'type' => 'email.delivered',
            'created_at' => '2026-10-04T10:16:00Z',
            'data' => ['email_id' => 'provider-email-001'],
        ], JSON_UNESCAPED_SLASHES);
        $messageId = 'msg_webhook_001';
        $timestamp = (string)time();
        $signature = base64_encode(hash_hmac(
            'sha256',
            $messageId . '.' . $timestamp . '.' . $payload,
            $rawSecret,
            true
        ));

        $response = $controller->handle('POST', (string)$payload, [
            'svix-id' => $messageId,
            'svix-timestamp' => $timestamp,
            'svix-signature' => 'v1,' . $signature,
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('delivered', $this->logs->listRecent()[0]['status']);

        $bad = $controller->handle('POST', (string)$payload, [
            'svix-id' => $messageId,
            'svix-timestamp' => $timestamp,
            'svix-signature' => 'v1,invalid',
        ]);
        $this->assertSame(401, $bad->getStatusCode());
    }

    private function assertTrue(bool $condition, string $message = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }
}
