<?php

declare(strict_types=1);

/**
 * CLI Tool: Expired Soft-Delete Purge Worker
 * Menghapus fisik data member yang telah melewati batas 30 hari soft-delete dan mencatat ke Deletion Ledger.
 *
 * Penggunaan: php app/bin/purge.php
 */

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Audit\AuditLogger;
use App\Core\Config;
use App\Core\SystemClock;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\PurgeService;
use App\Storage\TransactionManager;

$configPath = dirname(__DIR__) . '/config/app.php';
$config = Config::load($configPath);
$storageRoot = (string)$config->get('PRIVATE_STORAGE_ROOT');
$clock = new SystemClock();

$mutex = new FlockMutex($storageRoot . DIRECTORY_SEPARATOR . 'locks');
$txManager = new TransactionManager($storageRoot, $mutex, $clock);
$memberRepo = new MemberRepository($storageRoot, $clock);
$authIndex = new AuthIndexRepository($storageRoot, $clock);
$auditLogger = new AuditLogger($storageRoot, $clock);

$purgeService = new PurgeService(
    $storageRoot,
    $txManager,
    $memberRepo,
    $authIndex,
    $auditLogger,
    $clock
);

echo "========================================================\n";
echo "   BAZI LIFE PATH - SOFT-DELETE PURGE WORKER\n";
echo "========================================================\n";
echo "Waktu Eksekusi   : " . $clock->utcIso() . "\n";
echo "Menjalankan pembersihan record kadaluwarsa...\n";

$result = $purgeService->purgeExpiredRecords();

echo "Jumlah Dihapus   : {$result['purged_count']} akun member\n";
if (!empty($result['purged_members'])) {
    echo "ID yang Dihapus  : " . implode(', ', $result['purged_members']) . "\n";
    echo "Deletion Ledger  : Tercatat di " . PurgeService::LEDGER_PATH . "\n";
} else {
    echo "Keterangan       : Tidak ada record soft-delete yang kadaluwarsa saat ini.\n";
}
echo "========================================================\n";
exit(0);
