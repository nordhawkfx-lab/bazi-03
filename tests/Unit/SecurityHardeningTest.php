<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\FrozenClock;
use App\Security\CsrfService;
use App\Security\LoginThrottleService;
use App\Security\SecretFlashService;
use RuntimeException;

final class SecurityHardeningTest
{
    private string $tempStorage;
    private FrozenClock $clock;

    private function assertTrue(bool $condition, string $message = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(($message !== '' ? $message . ': ' : '')
                . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    public function setUp(): void
    {
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_security_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempStorage, 0750, true);
        $this->clock = new FrozenClock('2026-10-04T00:00:00Z');
    }

    public function tearDown(): void
    {
        if (!is_dir($this->tempStorage)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->tempStorage, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        @rmdir($this->tempStorage);
    }

    public function testCsrfTokenIsSessionBoundAndDoubleSubmitIsExact(): void
    {
        $csrf = new CsrfService('unit-test-master-secret-at-least-32-chars');
        $preAuth = $csrf->newToken();

        $this->assertTrue($csrf->verifyDoubleSubmit($preAuth, $preAuth));
        $this->assertTrue(!$csrf->verifyDoubleSubmit($preAuth, $csrf->newToken()));

        $sessionA = 'session-a-' . bin2hex(random_bytes(16));
        $sessionB = 'session-b-' . bin2hex(random_bytes(16));
        $tokenA = $csrf->forSession($sessionA, 'admin');
        $this->assertTrue($csrf->verifySession($tokenA, $sessionA, 'admin'));
        $this->assertTrue(!$csrf->verifySession($tokenA, $sessionB, 'admin'));
        $this->assertTrue(!$csrf->verifySession($tokenA, $sessionA, 'member'));
    }

    public function testSecretFlashIsEncryptedSessionBoundAndSingleUse(): void
    {
        $service = new SecretFlashService(
            $this->tempStorage,
            'unit-test-master-secret-at-least-32-chars',
            $this->clock
        );
        $password = 'VerySecretMemberPassword#938';
        $reference = $service->issue('admin-session-a', 'member-001', $password, 60);

        $this->assertTrue((bool)preg_match('/^[a-f0-9]{64}$/', $reference));
        $records = glob($this->tempStorage . '/security/secret-flash/*.json') ?: [];
        $this->assertEquals(1, count($records));
        $this->assertTrue(!str_contains((string)file_get_contents($records[0]), $password));

        // Salah sesi tetap menghabiskan referensi agar brute-force terhadap binding tidak mungkin.
        $this->assertEquals(null, $service->consume($reference, 'admin-session-b'));
        $this->assertEquals(null, $service->consume($reference, 'admin-session-a'));

        $reference = $service->issue('admin-session-a', 'member-001', $password, 60);
        $consumed = $service->consume($reference, 'admin-session-a');
        $this->assertEquals($password, $consumed['secret'] ?? null);
        $this->assertEquals('member-001', $consumed['member_id'] ?? null);
        $this->assertEquals(null, $service->consume($reference, 'admin-session-a'));
    }

    public function testLoginThrottleLocksAndUnlocksAfterBackoff(): void
    {
        $throttle = new LoginThrottleService($this->tempStorage, $this->clock);
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->assertEquals(0, $throttle->recordFailure('owner', '203.0.113.10'));
        }
        $this->assertEquals(30, $throttle->recordFailure('owner', '203.0.113.10'));
        $this->assertEquals(30, $throttle->retryAfter('owner', '203.0.113.10'));

        // Akun atau IP berbeda tidak ikut terkunci.
        $this->assertEquals(0, $throttle->retryAfter('owner', '203.0.113.11'));
        $this->assertEquals(0, $throttle->retryAfter('assistant', '203.0.113.10'));

        $this->clock->setTime('2026-10-04T00:00:31Z');
        $this->assertEquals(0, $throttle->retryAfter('owner', '203.0.113.10'));
        $throttle->clear('owner', '203.0.113.10');
        $this->assertEquals(0, $throttle->retryAfter('owner', '203.0.113.10'));
    }
}
