<?php

declare(strict_types=1);

/**
 * CLI Tool: Hosting Environment Preflight Check
 * Menguji kestabilan flock, atomic rename, ekstensi PHP, dan izin direktori pada lingkungan hosting cPanel.
 *
 * Penggunaan: php app/bin/preflight-check.php
 */

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Config;

$configPath = dirname(__DIR__) . '/config/app.php';
$config = Config::load($configPath);
$storageRoot = (string)$config->get('PRIVATE_STORAGE_ROOT');

echo "========================================================\n";
echo "   BAZI LIFE PATH - HOSTING PREFLIGHT CHECK (cPanel)\n";
echo "========================================================\n";
echo "Waktu Pemeriksaan : " . gmdate('Y-m-d\TH:i:s\Z') . "\n";
echo "PHP Version       : " . PHP_VERSION . "\n";
echo "Storage Root      : {$storageRoot}\n";
echo "--------------------------------------------------------\n";

$checks = [];
$allPassed = true;

// 1. PHP Version >= 8.3
$phpOk = version_compare(PHP_VERSION, '8.3.0', '>=');
$checks[] = [
    'name' => 'PHP Version (>= 8.3)',
    'passed' => $phpOk,
    'detail' => PHP_VERSION,
];

// 2. Ekstensi PHP Wajib
$requiredExtensions = ['json', 'mbstring', 'openssl', 'fileinfo', 'curl', 'dom'];
foreach ($requiredExtensions as $ext) {
    $loaded = extension_loaded($ext);
    $checks[] = [
        'name' => "Ekstensi '{$ext}'",
        'passed' => $loaded,
        'detail' => $loaded ? 'Aktif' : 'TIDAK TERPASANG',
    ];
    if (!$loaded) {
        $allPassed = false;
    }
}

// 3. Izin Tulis & Baca Storage Root
$testDir = $storageRoot . DIRECTORY_SEPARATOR . 'test_preflight_' . bin2hex(random_bytes(4));
$writeOk = false;
try {
    if (!is_dir($testDir)) {
        mkdir($testDir, 0750, true);
    }
    $testFile = $testDir . DIRECTORY_SEPARATOR . 'test.txt';
    file_put_contents($testFile, 'bazi-storage-test');
    $readContent = file_get_contents($testFile);
    $writeOk = ($readContent === 'bazi-storage-test');
    unlink($testFile);
    rmdir($testDir);
} catch (Throwable $e) {
    $writeOk = false;
}
$checks[] = [
    'name' => 'Storage Read/Write (0750)',
    'passed' => $writeOk,
    'detail' => $writeOk ? 'Izin OK' : 'GAGAL menulis ke storage root',
];
if (!$writeOk) {
    $allPassed = false;
}

// 4. Kestabilan flock() Exclusive Lock pada Filesystem Target
$flockOk = false;
$flockDetail = '';
try {
    $lockFile = $storageRoot . DIRECTORY_SEPARATOR . 'locks' . DIRECTORY_SEPARATOR . 'preflight.lock';
    if (!is_dir(dirname($lockFile))) {
        mkdir(dirname($lockFile), 0750, true);
    }

    $fp1 = fopen($lockFile, 'c+');
    $fp2 = fopen($lockFile, 'c+');

    if ($fp1 && $fp2) {
        // Ambil lock eksklusif di handle 1
        $locked1 = flock($fp1, LOCK_EX | LOCK_NB);
        // Handle 2 harus gagal karena sedang di-lock eksklusif oleh handle 1
        $locked2 = flock($fp2, LOCK_EX | LOCK_NB);

        if ($locked1 && !$locked2) {
            // Lepas lock 1
            flock($fp1, LOCK_UN);
            // Sekarang handle 2 harus bisa ambil lock
            $locked2After = flock($fp2, LOCK_EX | LOCK_NB);
            if ($locked2After) {
                flock($fp2, LOCK_UN);
                $flockOk = true;
                $flockDetail = 'flock LOCK_EX & LOCK_NB stabil';
            } else {
                $flockDetail = 'flock gagal release/reacquire';
            }
        } else {
            $flockDetail = 'flock conflict detection gagal';
        }

        fclose($fp1);
        fclose($fp2);
        @unlink($lockFile);
    }
} catch (Throwable $e) {
    $flockOk = false;
    $flockDetail = $e->getMessage();
}
$checks[] = [
    'name' => 'Uji flock() Mutex Concurrency',
    'passed' => $flockOk,
    'detail' => $flockDetail,
];
if (!$flockOk) {
    $allPassed = false;
}

// 5. Uji Atomic Rename (Journal Simulation)
$renameOk = false;
try {
    $tmpDir = $storageRoot . DIRECTORY_SEPARATOR . 'transactions' . DIRECTORY_SEPARATOR . 'preflight_tmp';
    if (!is_dir($tmpDir)) {
        mkdir($tmpDir, 0750, true);
    }
    $fileA = $tmpDir . DIRECTORY_SEPARATOR . 'stage.tmp';
    $fileB = $tmpDir . DIRECTORY_SEPARATOR . 'final.json';

    file_put_contents($fileA, '{"atomic":true}');
    $renamed = rename($fileA, $fileB);
    $renameOk = $renamed && file_exists($fileB) && !file_exists($fileA);

    @unlink($fileB);
    @rmdir($tmpDir);
} catch (Throwable $e) {
    $renameOk = false;
}
$checks[] = [
    'name' => 'Uji rename() Atomic Switch',
    'passed' => $renameOk,
    'detail' => $renameOk ? 'rename() atomik didukung' : 'rename() gagal',
];
if (!$renameOk) {
    $allPassed = false;
}

// Tampilkan Tabel Hasil
foreach ($checks as $c) {
    $status = $c['passed'] ? '[PASS]' : '[FAIL]';
    printf("  %-7s %-32s : %s\n", $status, $c['name'], $c['detail']);
}

echo "--------------------------------------------------------\n";
if ($allPassed) {
    echo "Hasil Akhir : SELURUH PENGUJIAN PREFLIGHT LULUS (Siap Hosting cPanel)\n";
    echo "========================================================\n";
    exit(0);
} else {
    echo "Hasil Akhir : DITEMUKAN MASALAH PADA LINGKUNGAN HOSTING\n";
    echo "========================================================\n";
    exit(1);
}
