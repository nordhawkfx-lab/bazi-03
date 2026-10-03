<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use InvalidArgumentException;
use RuntimeException;

final class ConfigTest
{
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
        $this->assertEquals('***REDACTED***', $debug['SMTP_SECRET'], 'SMTP_SECRET harus di-redact di debug output');
    }
}
