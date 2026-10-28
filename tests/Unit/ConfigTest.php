<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use InvalidArgumentException;
use RuntimeException;

final class ConfigTest
{
    /** @param callable():void $callback */
    private function assertInvalid(callable $callback, string $message): void
    {
        try {
            $callback();
        } catch (InvalidArgumentException) {
            return;
        }
        throw new RuntimeException($message);
    }

    /** @return array<string,mixed> */
    private function productionConfig(string $storageRoot): array
    {
        return [
            'APP_ENV' => 'production',
            'APP_BASE_URL' => 'https://portal.example.com',
            'PRIVATE_STORAGE_ROOT' => $storageRoot,
            'CLOCK_TIMEZONE_LOCAL' => 'Asia/Jakarta',
            'CALENDAR_TIMEZONE' => 'Asia/Shanghai',
            'SESSION_SECRET_VERSION' => 1,
            'OTP_HMAC_KEY' => bin2hex(random_bytes(32)),
            'EMAIL_DELIVERY_ENABLED' => true,
            'RESEND_API_KEY' => 're_unit_test_not_a_real_key',
            'RESEND_WEBHOOK_SECRET' => 'whsec_unit_test_not_a_real_secret',
            'SENDER_EMAIL' => 'login@example.com',
            'SENDER_NAME' => 'Life Path Private',
        ];
    }

    private function assertTrue(bool $condition, string $msg = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($msg);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($msg ? $msg . ': ' : '') . "Expected " . var_export($expected, true) . ", got " . var_export($actual, true)
            );
        }
    }

    public function testValidConfigLoading(): void
    {
        $config = Config::load(dirname(__DIR__, 2) . '/app/config/app.php');

        $this->assertEquals('test', $config->get('APP_ENV'));
        $this->assertTrue($config->isTest());
        $this->assertEquals('Asia/Jakarta', $config->get('CLOCK_TIMEZONE_LOCAL'));
        $this->assertEquals('Asia/Shanghai', $config->get('CALENDAR_TIMEZONE'));
    }

    public function testMissingRequiredKeyThrowsException(): void
    {
        $caught = false;
        try {
            new Config([
                'APP_ENV' => 'test',
                // missing other required keys
            ]);
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }

        $this->assertTrue($caught, 'Config wajib melempar InvalidArgumentException jika key penting kurang');
    }

    public function testSecretRedactionInDebug(): void
    {
        $config = Config::load(dirname(__DIR__, 2) . '/app/config/app.php');
        $debug = $config->__debugInfo();

        $this->assertEquals('***REDACTED***', $debug['OTP_HMAC_KEY'], 'OTP_HMAC_KEY harus di-redact di debug output');
        $this->assertEquals('***REDACTED***', $debug['RESEND_API_KEY'], 'RESEND_API_KEY harus di-redact di debug output');
        $this->assertEquals('***REDACTED***', $debug['RESEND_WEBHOOK_SECRET'], 'RESEND_WEBHOOK_SECRET harus di-redact di debug output');
    }

    public function testProductionRejectsHttpAndPlaceholderSecret(): void
    {
        $storage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_config_' . bin2hex(random_bytes(5));
        mkdir($storage, 0750, true);
        try {
            $http = $this->productionConfig($storage);
            $http['APP_BASE_URL'] = 'http://portal.example.com';
            $this->assertInvalid(fn() => new Config($http), 'Production HTTP harus ditolak');

            $placeholder = $this->productionConfig($storage);
            $placeholder['OTP_HMAC_KEY'] = 'test-secret-pepper-change-me-1234567890';
            $this->assertInvalid(fn() => new Config($placeholder), 'Secret placeholder harus ditolak');
        } finally {
            @rmdir($storage);
        }
    }

    public function testProductionRejectsMissingResendConfiguration(): void
    {
        $storage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bazi_config_' . bin2hex(random_bytes(5));
        mkdir($storage, 0750, true);
        try {
            $disabled = $this->productionConfig($storage);
            $disabled['EMAIL_DELIVERY_ENABLED'] = false;
            $this->assertInvalid(fn() => new Config($disabled), 'Email production yang nonaktif harus ditolak');

            $missing = $this->productionConfig($storage);
            $missing['RESEND_WEBHOOK_SECRET'] = '';
            $this->assertInvalid(fn() => new Config($missing), 'Webhook secret kosong harus ditolak');

            $placeholder = $this->productionConfig($storage);
            $placeholder['RESEND_API_KEY'] = 're_change_me';
            $this->assertInvalid(fn() => new Config($placeholder), 'API key placeholder harus ditolak');
        } finally {
            @rmdir($storage);
        }
    }

    public function testProductionRejectsStorageInsidePublicWebroot(): void
    {
        $storage = dirname(__DIR__, 2) . '/public_html/.config-test-' . bin2hex(random_bytes(5));
        mkdir($storage, 0750, true);
        try {
            $this->assertInvalid(
                fn() => new Config($this->productionConfig($storage)),
                'Private storage di dalam public_html harus ditolak'
            );
        } finally {
            @rmdir($storage);
        }
    }
}
