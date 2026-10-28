<?php

declare(strict_types=1);

use App\Email\PrayerGuideEmail;
use App\Email\SmtpTransport;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$options = getopt('', [
    'test-to::',
    'name::',
    'recipients::',
    'recipients-env',
    'send',
    'confirm-bulk',
    'delay-ms::',
    'preview::',
    'help',
]);

if (isset($options['help'])) {
    echo <<<HELP
DJNordhawk Prayer Guide Email Engine

Preview:
  php app/bin/send-prayer-guide-email.php --preview=output/email/prayer-guide-preview.html

Kirim satu email uji:
  php app/bin/send-prayer-guide-email.php --test-to=nama@example.com --name="Nama" --send

Kirim daftar CSV (header wajib: email,name):
  php app/bin/send-prayer-guide-email.php --recipients=recipients.csv --send --confirm-bulk

Kirim daftar dari environment CAMPAIGN_RECIPIENTS_JSON:
  php app/bin/send-prayer-guide-email.php --recipients-env --send --confirm-bulk

Tanpa --send, engine hanya memvalidasi penerima dan membuat preview.
HELP;
    exit(0);
}

$projectRoot = dirname(__DIR__, 2);
$template = new PrayerGuideEmail();
$previewPath = resolvePath(
    $projectRoot,
    is_string($options['preview'] ?? null) && trim((string)$options['preview']) !== ''
        ? (string)$options['preview']
        : 'output/email/prayer-guide-preview.html'
);
$inlineImages = [
    'djnordhawk-logo' => [
        'path' => $projectRoot . '/email-assets/djnordhawk-logo.jpg',
        'mime' => 'image/jpeg',
        'filename' => 'djnordhawk-logo.jpg',
    ],
    'prayer-guide-hero' => [
        'path' => $projectRoot . '/email-assets/prayer-guide-hero.jpg',
        'mime' => 'image/jpeg',
        'filename' => 'prayer-guide-hero.jpg',
    ],
    'social-instagram' => [
        'path' => $projectRoot . '/email-assets/social-instagram.png',
        'mime' => 'image/png',
        'filename' => 'social-instagram.png',
    ],
    'social-threads' => [
        'path' => $projectRoot . '/email-assets/social-threads.png',
        'mime' => 'image/png',
        'filename' => 'social-threads.png',
    ],
    'social-youtube' => [
        'path' => $projectRoot . '/email-assets/social-youtube.png',
        'mime' => 'image/png',
        'filename' => 'social-youtube.png',
    ],
    'venus-love-teaser' => [
        'path' => $projectRoot . '/email-assets/venus-love-teaser.jpg',
        'mime' => 'image/jpeg',
        'filename' => 'venus-love-teaser.jpg',
    ],
];

$testTo = trim((string)($options['test-to'] ?? ''));
$recipientsPath = trim((string)($options['recipients'] ?? ''));
$recipientsFromEnvironment = isset($options['recipients-env']);
$recipientModes = ($testTo !== '' ? 1 : 0) + ($recipientsPath !== '' ? 1 : 0) + ($recipientsFromEnvironment ? 1 : 0);
if ($recipientModes > 1) {
    fail('Gunakan salah satu: --test-to, --recipients, atau --recipients-env.');
}

$recipients = [];
if ($testTo !== '') {
    $recipients[] = [
        'email' => normalizeEmail($testTo),
        'name' => trim((string)($options['name'] ?? '')),
    ];
} elseif ($recipientsPath !== '') {
    $recipients = loadRecipients(resolvePath($projectRoot, $recipientsPath));
} elseif ($recipientsFromEnvironment) {
    $recipients = loadRecipientsFromEnvironment();
}

writePreview(
    $previewPath,
    inlinePreviewImages($template->html((string)($recipients[0]['name'] ?? '')), $inlineImages)
);
echo "Preview: {$previewPath}\n";

if (!isset($options['send'])) {
    echo 'Mode validasi selesai. Tidak ada email yang dikirim.' . PHP_EOL;
    if ($recipients !== []) {
        echo 'Penerima valid: ' . count($recipients) . PHP_EOL;
    }
    exit(0);
}

if ($recipients === []) {
    fail('Tentukan --test-to atau --recipients sebelum memakai --send.');
}
if (($recipientsPath !== '' || $recipientsFromEnvironment) && !isset($options['confirm-bulk'])) {
    fail('Pengiriman daftar memerlukan --confirm-bulk.');
}

$config = require $projectRoot . '/app/config/app.php';
$transport = new SmtpTransport(
    envOrConfig('CAMPAIGN_SMTP_HOST', $config, 'SMTP_HOST'),
    (int)envOrConfig('CAMPAIGN_SMTP_PORT', $config, 'SMTP_PORT', '465'),
    envOrConfig('CAMPAIGN_SMTP_USERNAME', $config, 'SMTP_USERNAME'),
    envOrConfig('CAMPAIGN_SMTP_PASSWORD', $config, 'SMTP_PASSWORD'),
    envOrConfig('CAMPAIGN_SENDER_EMAIL', $config, 'SENDER_EMAIL'),
    envOrConfig('CAMPAIGN_SENDER_NAME', $config, 'SENDER_NAME', 'DJNordhawk')
);

$delayMs = max(0, min(5000, (int)($options['delay-ms'] ?? 600)));
$jakartaNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$logPath = $projectRoot . '/private/email/campaigns/prayer-guide-' . $jakartaNow->format('Y-m-d') . '.jsonl';
if (!is_dir(dirname($logPath)) && !mkdir(dirname($logPath), 0750, true) && !is_dir(dirname($logPath))) {
    fail('Tidak dapat membuat direktori log campaign.');
}

$success = 0;
$failed = 0;
$subject = $testTo !== '' ? '[TEST] ' . PrayerGuideEmail::SUBJECT : PrayerGuideEmail::SUBJECT;
foreach ($recipients as $index => $recipient) {
    $idempotencyKey = 'prayer-guide-' . hash('sha256', strtolower($recipient['email']));
    try {
        $providerId = $transport->sendWithInlineImages(
            $recipient['email'],
            $subject,
            $template->html($recipient['name']),
            $template->text($recipient['name']),
            ['category' => 'prayer_guide'],
            $idempotencyKey,
            $inlineImages
        );
        $success++;
        writeLog($logPath, $recipient['email'], 'accepted', $providerId);
        echo '[TERKIRIM] ' . maskEmail($recipient['email']) . PHP_EOL;
    } catch (Throwable $error) {
        $failed++;
        writeLog($logPath, $recipient['email'], 'failed', null, safeError($error->getMessage()));
        fwrite(STDERR, '[GAGAL] ' . maskEmail($recipient['email']) . ': ' . safeError($error->getMessage()) . PHP_EOL);
    }

    if ($index < count($recipients) - 1 && $delayMs > 0) {
        usleep($delayMs * 1000);
    }
}

echo "Selesai. Terkirim: {$success}; gagal: {$failed}; log: {$logPath}\n";
exit($failed > 0 ? 1 : 0);

/** @return list<array{email:string,name:string}> */
function loadRecipients(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        fail("File penerima tidak dapat dibaca: {$path}");
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        fail('Gagal membuka file penerima.');
    }

    try {
        $header = fgetcsv($handle);
        if (!is_array($header)) {
            fail('CSV penerima kosong.');
        }
        $header = array_map(static fn(string $value): string => strtolower(trim($value)), $header);
        $emailIndex = array_search('email', $header, true);
        $nameIndex = array_search('name', $header, true);
        if ($emailIndex === false || $nameIndex === false) {
            fail('Header CSV wajib memuat kolom email dan name.');
        }

        $rows = [];
        $seen = [];
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            $rawEmail = trim((string)($row[$emailIndex] ?? ''));
            $name = trim((string)($row[$nameIndex] ?? ''));
            if ($rawEmail === '' && $name === '') {
                continue;
            }

            $email = normalizeEmail($rawEmail, $line);
            if (isset($seen[$email])) {
                continue;
            }
            $seen[$email] = true;
            $rows[] = ['email' => $email, 'name' => $name];
        }
    } finally {
        fclose($handle);
    }

    if ($rows === []) {
        fail('CSV tidak memiliki penerima valid.');
    }
    if (count($rows) > 2000) {
        fail('Maksimal 2.000 penerima per eksekusi. Pecah daftar menjadi beberapa batch.');
    }

    return $rows;
}

/** @return list<array{email:string,name:string}> */
function loadRecipientsFromEnvironment(): array
{
    $json = getenv('CAMPAIGN_RECIPIENTS_JSON');
    if (!is_string($json) || trim($json) === '') {
        fail('CAMPAIGN_RECIPIENTS_JSON kosong.');
    }

    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        fail('CAMPAIGN_RECIPIENTS_JSON bukan JSON yang valid.');
    }

    $rows = [];
    $seen = [];
    foreach ($decoded as $index => $item) {
        $rawEmail = is_string($item) ? $item : (string)($item['email'] ?? '');
        $name = is_array($item) ? trim((string)($item['name'] ?? '')) : '';
        $email = normalizeEmail($rawEmail, $index + 1);
        if (isset($seen[$email])) {
            continue;
        }
        $seen[$email] = true;
        $rows[] = ['email' => $email, 'name' => $name];
    }

    if ($rows === []) {
        fail('Daftar environment tidak memiliki penerima valid.');
    }
    if (count($rows) > 2000) {
        fail('Maksimal 2.000 penerima per eksekusi.');
    }

    return $rows;
}

function normalizeEmail(string $email, ?int $line = null): string
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $context = $line === null ? '' : " pada baris {$line}";
        fail("Alamat email tidak valid{$context}.");
    }
    return $email;
}

function resolvePath(string $root, string $path): string
{
    if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path) === 1) {
        return $path;
    }
    return $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
}

function writePreview(string $path, string $html): void
{
    if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0755, true) && !is_dir(dirname($path))) {
        fail('Tidak dapat membuat direktori preview.');
    }
    if (file_put_contents($path, $html) === false) {
        fail('Gagal menulis file preview.');
    }
}

/**
 * @param array<string, array{path:string,mime:string,filename:string}> $inlineImages
 */
function inlinePreviewImages(string $html, array $inlineImages): string
{
    foreach ($inlineImages as $contentId => $image) {
        $content = file_get_contents($image['path']);
        if ($content === false) {
            fail('Gagal membaca aset preview: ' . $image['filename']);
        }
        $dataUri = 'data:' . $image['mime'] . ';base64,' . base64_encode($content);
        $html = str_replace('cid:' . $contentId, $dataUri, $html);
    }
    return $html;
}

function writeLog(string $path, string $email, string $status, ?string $providerId, ?string $error = null): void
{
    $entry = [
        'at' => gmdate('c'),
        'campaign' => 'prayer-guide',
        'recipient_hash' => hash('sha256', strtolower($email)),
        'status' => $status,
        'provider_id' => $providerId,
        'error' => $error,
    ];
    file_put_contents($path, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function maskEmail(string $email): string
{
    [$local, $domain] = explode('@', $email, 2);
    $visible = mb_substr($local, 0, min(2, mb_strlen($local)));
    return $visible . str_repeat('*', max(2, mb_strlen($local) - mb_strlen($visible))) . '@' . $domain;
}

function safeError(string $message): string
{
    $message = preg_replace('/(?:re_|whsec_)[A-Za-z0-9._-]+/', '[REDACTED]', $message) ?? 'Pengiriman gagal.';
    return mb_substr(trim($message), 0, 240);
}

function fail(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

/** @param array<string,mixed> $config */
function envOrConfig(string $environmentKey, array $config, string $configKey, string $default = ''): string
{
    $environmentValue = getenv($environmentKey);
    if (is_string($environmentValue) && trim($environmentValue) !== '') {
        return $environmentValue;
    }

    return (string)($config[$configKey] ?? $default);
}
