<?php

declare(strict_types=1);

/**
 * Bootstrap satu kali akun Owner produksi.
 *
 * Required environment variables:
 * OWNER_USERNAME, OWNER_NAME, OWNER_EMAIL, OWNER_PASSWORD
 */

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Config;
use App\Core\SystemClock;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Bootstrap Owner hanya boleh dijalankan melalui CLI.\n");
    exit(2);
}

$config = Config::load(dirname(__DIR__) . '/config/app.php');
if (!$config->isProduction()) {
    fwrite(STDERR, "Bootstrap Owner ditolak: APP_ENV wajib production.\n");
    exit(2);
}

$username = strtolower(trim((string)getenv('OWNER_USERNAME')));
$name = trim((string)getenv('OWNER_NAME'));
$email = strtolower(trim((string)getenv('OWNER_EMAIL')));
$password = (string)getenv('OWNER_PASSWORD');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "OWNER_NAME dan OWNER_EMAIL yang valid wajib diisi.\n");
    exit(2);
}
if (strlen($password) < 16
    || preg_match('/[a-z]/', $password) !== 1
    || preg_match('/[A-Z]/', $password) !== 1
    || preg_match('/\d/', $password) !== 1
    || preg_match('/[^a-zA-Z0-9]/', $password) !== 1
) {
    fwrite(STDERR, "OWNER_PASSWORD minimal 16 karakter dan wajib berisi huruf besar, kecil, angka, serta simbol.\n");
    exit(2);
}

$storageRoot = $config->storageRoot();
$clock = new SystemClock();
$mutex = new FlockMutex($storageRoot . DIRECTORY_SEPARATOR . 'locks');
$transactions = new TransactionManager($storageRoot, $mutex, $clock);
$admins = new AdminRepository($storageRoot, $clock);
$authIndex = new AuthIndexRepository($storageRoot, $clock);

try {
    $createdId = $transactions->transactional(function (TransactionContext $ctx) use (
        $admins,
        $authIndex,
        $username,
        $name,
        $email,
        $password
    ): string {
        $index = $authIndex->getIndex();
        foreach (($index['subjects'] ?? []) as $subject) {
            if (($subject['subject_kind'] ?? '') === 'admin'
                && ($subject['role'] ?? '') === 'owner'
                && empty($subject['deleted'])
            ) {
                throw new RuntimeException('Bootstrap ditolak: akun Owner sudah ada.');
            }
        }
        if (!$authIndex->isUsernameAvailable($username)) {
            throw new RuntimeException('Bootstrap ditolak: username sudah digunakan.');
        }

        $id = 'admin-' . bin2hex(random_bytes(16));
        $admins->create($ctx, [
            'id' => $id,
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'role' => 'owner',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'active' => true,
        ]);
        $authIndex->registerSubject($ctx, $id, 'admin', $username, 1, true, 'owner');
        return $id;
    });
} catch (Throwable $error) {
    fwrite(STDERR, "Bootstrap Owner gagal: " . $error->getMessage() . "\n");
    exit(1);
} finally {
    // Kurangi masa hidup password plaintext di memori proses.
    $password = str_repeat("\0", strlen($password));
    unset($password);
}

fwrite(STDOUT, "Owner produksi berhasil dibuat. ID: {$createdId}\n");
fwrite(STDOUT, "Hapus OWNER_PASSWORD dari environment/shell history sekarang. Script otomatis menolak Owner kedua.\n");
