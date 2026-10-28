<?php

declare(strict_types=1);

/**
 * Bootstrap satu kali akun Owner produksi.
 *
 * Kredensial dibaca dari environment. Untuk cPanel tanpa shell, fallback aman
 * tersedia melalui app/config/owner-bootstrap.php di luar public_html.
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

$bootstrap = [];
$bootstrapPath = dirname(__DIR__) . '/config/owner-bootstrap.php';
if (is_file($bootstrapPath)) {
    if (is_link($bootstrapPath)) {
        fwrite(STDERR, "Bootstrap Owner ditolak: owner-bootstrap.php tidak boleh symlink.\n");
        exit(2);
    }
    $permissions = fileperms($bootstrapPath);
    if (DIRECTORY_SEPARATOR === '/' && $permissions !== false && ($permissions & 0007) !== 0) {
        fwrite(STDERR, "Bootstrap Owner ditolak: permission owner-bootstrap.php harus 0640 atau lebih ketat.\n");
        exit(2);
    }
    $loadedBootstrap = require $bootstrapPath;
    if (!is_array($loadedBootstrap)) {
        fwrite(STDERR, "Bootstrap Owner ditolak: owner-bootstrap.php tidak valid.\n");
        exit(2);
    }
    $bootstrap = $loadedBootstrap;
}

$credential = static function (string $key) use ($bootstrap): string {
    $environment = getenv($key);
    if (is_string($environment) && $environment !== '') {
        return $environment;
    }
    return (string)($bootstrap[$key] ?? '');
};

$username = strtolower(trim($credential('OWNER_USERNAME')));
$name = trim($credential('OWNER_NAME'));
$email = strtolower(trim($credential('OWNER_EMAIL')));
$password = $credential('OWNER_PASSWORD');

if (preg_match('/^[a-z0-9][a-z0-9._-]{2,63}$/D', $username) !== 1) {
    fwrite(STDERR, "OWNER_USERNAME wajib 3-64 karakter: huruf kecil, angka, titik, underscore, atau strip.\n");
    exit(2);
}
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
fwrite(STDOUT, "Hapus OWNER_PASSWORD dari environment atau hapus app/config/owner-bootstrap.php sekarang. Script otomatis menolak Owner kedua.\n");
