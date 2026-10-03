<?php

declare(strict_types=1);

/**
 * CLI Tool: Audit Chain Integrity Verifier
 * Memeriksa validitas rantai hash SHA-256 dan mendeteksi tampering pada berkas audit.
 *
 * Penggunaan: php app/bin/audit-verify.php
 */

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Audit\AuditVerifier;
use App\Core\Config;

$configPath = dirname(__DIR__) . '/config/app.php';
$config = Config::load($configPath);
$storageRoot = (string)$config->get('PRIVATE_STORAGE_ROOT');

$verifier = new AuditVerifier($storageRoot);
$report = $verifier->verify();

echo "========================================================\n";
echo "   BAZI LIFE PATH - AUDIT HASH CHAIN VERIFIER\n";
echo "========================================================\n";
echo "Direktori Storage : {$storageRoot}\n";
echo "Total Event Audit : {$report['total_events']}\n";

if ($report['date_range']['start'] !== null) {
    echo "Rentang Waktu     : {$report['date_range']['start']} s/d {$report['date_range']['end']}\n";
}
if ($report['head_hash'] !== null) {
    echo "Head SHA-256 Hash : {$report['head_hash']}\n";
}
echo "--------------------------------------------------------\n";

if ($report['valid']) {
    echo "Status Rantai     : [OK] Rantai audit utuh & terverifikasi 100%.\n";
    echo "========================================================\n";
    exit(0);
} else {
    echo "Status Rantai     : [GAGAL] DITEMUKAN PELANGGARAN INTEGRITAS:\n";
    foreach ($report['errors'] as $err) {
        echo "  - {$err}\n";
    }
    echo "========================================================\n";
    exit(1);
}
