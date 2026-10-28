<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Email\PrayerGuideEmail;
use App\Email\SmtpTransport;
use ReflectionMethod;
use RuntimeException;

final class PrayerGuideEmailTest
{
    public function testTemplateContainsRequiredCallsToActionAndInlineAssets(): void
    {
        $template = new PrayerGuideEmail();
        $html = $template->html('Budi & Keluarga');
        $text = $template->text('Budi & Keluarga');

        $this->assertContains('Budi &amp; Keluarga', $html);
        $this->assertContains(PrayerGuideEmail::DRIVE_URL, $html);
        $this->assertContains(PrayerGuideEmail::SITE_URL, $html);
        $this->assertContains(PrayerGuideEmail::WHATSAPP_URL, $html);
        $this->assertContains(PrayerGuideEmail::INSTAGRAM_URL, $html);
        $this->assertContains(PrayerGuideEmail::THREADS_URL, $html);
        $this->assertContains(PrayerGuideEmail::YOUTUBE_URL, $html);
        $this->assertContains(PrayerGuideEmail::VENUS_ARTICLE_URL, $html);
        $this->assertContains('08 999 388 000', $html);
        $this->assertContains('Chat Admin di WhatsApp', $html);
        $this->assertContains('cid:djnordhawk-logo', $html);
        $this->assertContains('cid:prayer-guide-hero', $html);
        $this->assertContains('cid:social-instagram', $html);
        $this->assertContains('cid:social-threads', $html);
        $this->assertContains('cid:social-youtube', $html);
        $this->assertContains('cid:venus-love-teaser', $html);
        $this->assertContains('@media only screen and (max-width:640px)', $html);
        $this->assertContains(PrayerGuideEmail::DRIVE_URL, $text);
        $this->assertContains(PrayerGuideEmail::WHATSAPP_URL, $text);
        $this->assertContains(PrayerGuideEmail::INSTAGRAM_URL, $text);
        $this->assertContains(PrayerGuideEmail::THREADS_URL, $text);
        $this->assertContains(PrayerGuideEmail::YOUTUBE_URL, $text);
        $this->assertContains(PrayerGuideEmail::VENUS_ARTICLE_URL, $text);
        $this->assertTrue(!str_contains($html, 'C:\\'), 'Template tidak boleh membocorkan path Windows.');
    }

    public function testSmtpMimeEmbedsInlineImageWithContentId(): void
    {
        $imagePath = tempnam(sys_get_temp_dir(), 'email-inline-');
        if ($imagePath === false) {
            throw new RuntimeException('Gagal membuat file sementara.');
        }
        file_put_contents($imagePath, 'fake-jpeg-bytes');

        try {
            $transport = new SmtpTransport(
                'mail.example.com',
                465,
                'sender@example.com',
                'secret',
                'sender@example.com',
                'DJNordhawk'
            );
            $method = new ReflectionMethod($transport, 'buildMime');
            $raw = $method->invoke(
                $transport,
                'recipient@example.com',
                'Subjek',
                '<img src="cid:test-image" alt="Test">',
                'Teks',
                '<message@example.com>',
                [
                    'test-image' => [
                        'path' => $imagePath,
                        'mime' => 'image/jpeg',
                        'filename' => 'test.jpg',
                    ],
                ]
            );

            $this->assertContains('multipart/related', $raw);
            $this->assertContains('multipart/alternative', $raw);
            $this->assertContains('Content-ID: <test-image>', $raw);
            $this->assertContains('Content-Disposition: inline; filename="test.jpg"', $raw);
        } finally {
            @unlink($imagePath);
        }
    }

    private function assertContains(string $needle, string $haystack): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException("Expected output to contain: {$needle}");
        }
    }

    private function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }
}
