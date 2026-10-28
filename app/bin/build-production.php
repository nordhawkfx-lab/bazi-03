<?php

declare(strict_types=1);

/**
 * Membuat artifact production berbasis allowlist.
 * Usage: php app/bin/build-production.php --output=/absolute/path
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Builder hanya dapat dijalankan melalui CLI.\n");
    exit(2);
}

$options = getopt('', ['output:']);
$outputInput = (string)($options['output'] ?? '');
if ($outputInput === '' || !str_starts_with($outputInput, DIRECTORY_SEPARATOR)
    && preg_match('/^[A-Za-z]:[\\\\\/]/', $outputInput) !== 1
) {
    fwrite(STDERR, "Gunakan --output dengan path absolut baru.\n");
    exit(2);
}

$projectRoot = realpath(dirname(__DIR__, 2));
if ($projectRoot === false) {
    fwrite(STDERR, "Project root tidak dapat ditemukan.\n");
    exit(2);
}
$output = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $outputInput), DIRECTORY_SEPARATOR);
$normalize = static fn(string $path): string => strtolower(rtrim(str_replace('\\', '/', $path), '/'));
if (str_starts_with($normalize($output) . '/', $normalize($projectRoot) . '/')) {
    fwrite(STDERR, "Output harus berada di luar project root.\n");
    exit(2);
}
if (file_exists($output)) {
    fwrite(STDERR, "Output sudah ada; builder tidak akan menimpa: {$output}\n");
    exit(2);
}
if (!mkdir($output, 0750, true) && !is_dir($output)) {
    fwrite(STDERR, "Gagal membuat output.\n");
    exit(1);
}

$copyFile = static function (string $source, string $destination): void {
    if (is_link($source)) {
        throw new RuntimeException("Symlink ditolak dari artifact: {$source}");
    }
    $parent = dirname($destination);
    if (!is_dir($parent) && !mkdir($parent, 0750, true) && !is_dir($parent)) {
        throw new RuntimeException("Gagal membuat direktori: {$parent}");
    }
    if (!copy($source, $destination)) {
        throw new RuntimeException("Gagal menyalin: {$source}");
    }
};

$copyTree = static function (string $source, string $destination) use ($copyFile): void {
    if (!is_dir($source)) {
        throw new RuntimeException("Direktori allowlist tidak ditemukan: {$source}");
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $item) {
        if ($item->isLink()) {
            throw new RuntimeException("Symlink ditolak dari artifact: {$item->getPathname()}");
        }
        $relative = substr($item->getPathname(), strlen($source) + 1);
        $target = $destination . DIRECTORY_SEPARATOR . $relative;
        if ($item->isDir()) {
            if (!is_dir($target) && !mkdir($target, 0750, true) && !is_dir($target)) {
                throw new RuntimeException("Gagal membuat direktori: {$target}");
            }
        } else {
            $copyFile($item->getPathname(), $target);
        }
    }
};

try {
    $trees = [
        'app/src',
        'app/views',
        'app/content',
        'app/data/calendar',
        'app/data/fengshui',
        'public_html',
        'vendor',
    ];
    foreach ($trees as $relative) {
        $copyTree($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative),
            $output . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
    }

    // Artifact ini adalah overlay domain utama. Jangan membawa index.php/.htaccess
    // yang dapat menimpa homepage atau aturan website publik yang sudah ada.
    $artifactPublicDir = $output . DIRECTORY_SEPARATOR . 'public_html';
    $artifactIndex = $artifactPublicDir . DIRECTORY_SEPARATOR . 'index.php';
    $portalFrontController = $artifactPublicDir . DIRECTORY_SEPARATOR . 'bazi-portal.php';
    $copyFile($artifactIndex, $portalFrontController);
    if (!unlink($artifactIndex)) {
        throw new RuntimeException('Gagal menghapus index.php dari overlay domain utama.');
    }
    $artifactHtaccess = $artifactPublicDir . DIRECTORY_SEPARATOR . '.htaccess';
    if (is_file($artifactHtaccess) && !unlink($artifactHtaccess)) {
        throw new RuntimeException('Gagal menghapus .htaccess standalone dari overlay domain utama.');
    }
    $copyFile(
        $projectRoot . DIRECTORY_SEPARATOR . 'deployment' . DIRECTORY_SEPARATOR . 'main-domain-htaccess.txt',
        $output . DIRECTORY_SEPARATOR . 'BAZI-PORTAL-HTACCESS.txt'
    );

    $files = [
        'app/data/registry.json' => 'app/data/registry.json',
        'app/config/app.production.example.php' => 'app/config/app.production.example.php',
        'app/config/app.cpanel.example.php' => 'app/config/app.cpanel.example.php',
        'app/config/owner-bootstrap.example.php' => 'app/config/owner-bootstrap.example.php',
        'app/bin/audit-verify.php' => 'app/bin/audit-verify.php',
        'app/bin/create-owner.php' => 'app/bin/create-owner.php',
        'app/bin/preflight-check.php' => 'app/bin/preflight-check.php',
        'app/bin/purge.php' => 'app/bin/purge.php',
        'composer.json' => 'composer.json',
        'composer.lock' => 'composer.lock',
        'deployment/CPANEL-DEPLOY.md' => 'DEPLOYMENT.md',
        'deployment/EMAIL-FAILOVER-BIZNET-GIO.md' => 'EMAIL-FAILOVER-BIZNET-GIO.md',
        'deployment/GO-LIVE-BAZILIFEPATH.md' => 'GO-LIVE-CHECKLIST.md',
    ];
    foreach ($files as $source => $destination) {
        $copyFile(
            $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $source),
            $output . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $destination)
        );
    }

    $privateDirectories = [
        'locks', 'subjects/admins', 'subjects/members', 'index', 'transactions',
        'security/sessions', 'security/otp', 'security/throttle', 'security/secret-flash',
        'audit', 'email', 'member-content/documents', 'deletion-ledger',
    ];
    foreach ($privateDirectories as $relative) {
        $directory = $output . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException("Gagal membuat private storage: {$relative}");
        }
    }
    file_put_contents(
        $output . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'README-DO-NOT-PUBLISH.txt',
        "PRIVATE STORAGE - letakkan di luar document root. Jangan upload data development.\n",
        LOCK_EX
    );

    $forbiddenPathPatterns = [
        '#^(\.git|\.agent|\.agents|node_modules|tests|client-portal|docs|report|scratch|phase[^/]*)(/|$)#i',
        '#(^|/)(seed\.php|phpinfo\.php|kredensial\.html|app\.php)$#i',
        '#\.zip$#i',
    ];
    $forbiddenContentPatterns = [
        '/owner-password-123/i',
        '/asst-password-123/i',
        '/RahasiaMember#123/i',
        '/member\.beramal/i',
        '/member\.bisnis/i',
    ];

    $manifest = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($output, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($output) + 1));
        foreach ($forbiddenPathPatterns as $pattern) {
            if (preg_match($pattern, $relative) === 1) {
                throw new RuntimeException("Path terlarang masuk artifact: {$relative}");
            }
        }
        $contents = (string)file_get_contents($file->getPathname());
        foreach ($forbiddenContentPatterns as $pattern) {
            if (preg_match($pattern, $contents) === 1) {
                throw new RuntimeException("Marker data development ditemukan: {$relative}");
            }
        }
        $manifest[$relative] = [
            'bytes' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getPathname()),
        ];
    }
    ksort($manifest);
    $manifestPayload = [
        'schema_version' => 1,
        'built_at_utc' => gmdate('Y-m-d\TH:i:s\Z'),
        'source' => 'production-allowlist',
        'file_count' => count($manifest),
        'files' => $manifest,
    ];
    file_put_contents(
        $output . DIRECTORY_SEPARATOR . 'ARTIFACT-MANIFEST.json',
        json_encode($manifestPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL,
        LOCK_EX
    );
} catch (Throwable $error) {
    fwrite(STDERR, "Build artifact gagal: {$error->getMessage()}\n");
    fwrite(STDERR, "Output parsial tidak dihapus otomatis: {$output}\n");
    exit(1);
}

fwrite(STDOUT, "Artifact allowlist selesai: {$output}\n");
fwrite(STDOUT, "Jumlah file: " . count($manifest) . " + manifest\n");
