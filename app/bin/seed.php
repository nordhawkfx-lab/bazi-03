<?php

declare(strict_types=1);

/**
 * CLI Tool: Seed Akun Default (Admin & Member) untuk Pengujian & Pengembangan
 * Usage: php app/bin/seed.php
 */

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Config;
use App\Core\SystemClock;
use App\Storage\AdminRepository;
use App\Storage\AuthIndexRepository;
use App\Storage\FlockMutex;
use App\Storage\MemberRepository;
use App\Storage\TransactionContext;
use App\Storage\TransactionManager;

$config = Config::load(dirname(__DIR__) . '/config/app.php');
if ($config->isProduction() || getenv('ALLOW_DEV_SEED') !== 'I_UNDERSTAND_DEV_ONLY') {
    fwrite(STDERR, "Seeder ditolak. Hanya dev/test dengan ALLOW_DEV_SEED=I_UNDERSTAND_DEV_ONLY.\n");
    exit(2);
}
$storageRoot = (string)$config->get('PRIVATE_STORAGE_ROOT');
$clock = new SystemClock();

$mutex = new FlockMutex($storageRoot . DIRECTORY_SEPARATOR . 'locks');
$txManager = new TransactionManager($storageRoot, $mutex, $clock);
$adminRepo = new AdminRepository($storageRoot, $clock);
$memberRepo = new MemberRepository($storageRoot, $clock);
$authIndex = new AuthIndexRepository($storageRoot, $clock);

// Pastikan folder-folder dasar private ada
$dirs = [
    $storageRoot . '/locks',
    $storageRoot . '/subjects/admins',
    $storageRoot . '/subjects/members',
    $storageRoot . '/index',
    $storageRoot . '/transactions',
    $storageRoot . '/security/sessions',
    $storageRoot . '/security/otp',
    $storageRoot . '/audit',
    $storageRoot . '/member-content/documents',
];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
}

echo "========================================================\n";
echo "   BAZI LIFE PATH - DATABASE SEEDER (DEV/TEST)\n";
echo "========================================================\n";
echo "Storage Root: {$storageRoot}\n\n";

$randomPassword = static fn(): string => bin2hex(random_bytes(12)) . 'Aa1!';
$ownerPass = getenv('SEED_OWNER_PASSWORD') ?: $randomPassword();
$asstPass = getenv('SEED_ASSISTANT_PASSWORD') ?: $randomPassword();
$mBeramalPass = getenv('SEED_MEMBER_BERAMAL_PASSWORD') ?: $randomPassword();
$mBisnisPass = getenv('SEED_MEMBER_BISNIS_PASSWORD') ?: $randomPassword();

$txManager->transactional(function (TransactionContext $ctx) use (
    $adminRepo,
    $memberRepo,
    $authIndex,
    $ownerPass,
    $asstPass,
    $mBeramalPass,
    $mBisnisPass
) {
    // 1. Akun Owner Admin
    $ownerUsername = 'dj.nordhawk';
    if ($authIndex->isUsernameAvailable($ownerUsername)) {
        $ownerId = 'admin-owner-001';
        $adminRepo->create($ctx, [
            'id' => $ownerId,
            'username' => $ownerUsername,
            'name' => 'DJ Nordhawk',
            'email' => 'advisory@bazilifepath.com',
            'role' => 'owner',
            'password_hash' => password_hash($ownerPass, PASSWORD_DEFAULT),
        ]);
        $authIndex->registerSubject($ctx, $ownerId, 'admin', $ownerUsername, 1, true);
        echo "[CREATED] Admin Owner     : {$ownerUsername} / {$ownerPass}\n";
    } else {
        echo "[EXISTS]  Admin Owner     : {$ownerUsername}\n";
    }

    // 2. Akun Asisten Admin
    $asstUsername = 'asisten.bazi';
    if ($authIndex->isUsernameAvailable($asstUsername)) {
        $asstId = 'admin-asst-001';
        $adminRepo->create($ctx, [
            'id' => $asstId,
            'username' => $asstUsername,
            'name' => 'Asisten BaZi',
            'email' => 'asisten@bazilifepath.com',
            'role' => 'assistant',
            'password_hash' => password_hash($asstPass, PASSWORD_DEFAULT),
        ]);
        $authIndex->registerSubject($ctx, $asstId, 'admin', $asstUsername, 1, true);
        echo "[CREATED] Admin Asisten   : {$asstUsername} / {$asstPass}\n";
    } else {
        echo "[EXISTS]  Admin Asisten   : {$asstUsername}\n";
    }

    // 3. Akun Member: Beramal
    $mBeramalUser = 'member.beramal';
    if ($authIndex->isUsernameAvailable($mBeramalUser)) {
        $mBeramalId = 'member-beramal-001';
        $created = $memberRepo->create($ctx, [
            'id' => $mBeramalId,
            'username' => $mBeramalUser,
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
            'password_hash' => password_hash($mBeramalPass, PASSWORD_DEFAULT),
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'sections' => ['beramal'],
        ]);
        $authIndex->registerSubject($ctx, $mBeramalId, 'member', $mBeramalUser, $created['auth_version'], true);
        echo "[CREATED] Member Beramal  : {$mBeramalUser} / {$mBeramalPass}\n";
    } else {
        echo "[EXISTS]  Member Beramal  : {$mBeramalUser}\n";
    }

    // 4. Akun Member: Bisnis & Panduan Eksklusif
    $mBisnisUser = 'member.bisnis';
    if ($authIndex->isUsernameAvailable($mBisnisUser)) {
        $mBisnisId = 'member-bisnis-001';
        $created = $memberRepo->create($ctx, [
            'id' => $mBisnisId,
            'username' => $mBisnisUser,
            'name' => 'Siti Rahma',
            'email' => 'siti.rahma@example.com',
            'password_hash' => password_hash($mBisnisPass, PASSWORD_DEFAULT),
            'natal_day_pillar' => '甲子',
            'yong_shen' => ['fire'],
            'ji_shen' => ['water'],
            'ming_gua' => 1,
            'sections' => ['hari_bisnis', 'beramal', 'remedy_bisnis', 'investasi_karir', 'feng_shui_kerja'],
        ]);
        $authIndex->registerSubject($ctx, $mBisnisId, 'member', $mBisnisUser, $created['auth_version'], true);
        echo "[CREATED] Member Bisnis   : {$mBisnisUser} / {$mBisnisPass}\n";
    } else {
        echo "[EXISTS]  Member Bisnis   : {$mBisnisUser}\n";
    }

    // 5. Metadata dokumen contoh (data privat, di luar public webroot).
    $beramalDocumentsPath = 'member-content/documents/member-beramal-001.json';
    if ($ctx->readJson($beramalDocumentsPath) === null) {
        $ctx->writeJson($beramalDocumentsPath, [
            'schema_version' => '1.0.0',
            'member_id' => 'member-beramal-001',
            'documents' => [[
                'id' => 'summary-beramal-2026-10',
                'type' => 'summary',
                'format' => 'LIVE',
                'title' => 'Ringkasan Hari Baik untuk Beramal · Oktober 2026',
                'description' => 'Daftar hari berstatus Sangat Baik atau Baik beserta interval WIB.',
                'updated_at_label' => 'Oktober 2026',
                'size_label' => 'Generated live',
                'href' => '/kalender/ringkasan?mode=beramal&bulan=2026-10',
            ]],
        ]);
    }

    $bisnisDocumentsPath = 'member-content/documents/member-bisnis-001.json';
    if ($ctx->readJson($bisnisDocumentsPath) === null) {
        $ctx->writeJson($bisnisDocumentsPath, [
            'schema_version' => '1.0.0',
            'member_id' => 'member-bisnis-001',
            'documents' => [
                [
                    'id' => 'summary-beramal-2026-10',
                    'type' => 'summary',
                    'format' => 'LIVE',
                    'title' => 'Ringkasan Hari Baik untuk Beramal · Oktober 2026',
                    'description' => 'Daftar hari berstatus Sangat Baik atau Baik beserta interval WIB.',
                    'updated_at_label' => 'Oktober 2026',
                    'size_label' => 'Generated live',
                    'href' => '/kalender/ringkasan?mode=beramal&bulan=2026-10',
                ],
                [
                    'id' => 'summary-bisnis-2026-10',
                    'type' => 'summary',
                    'format' => 'LIVE',
                    'title' => 'Ringkasan Hari Baik untuk Buka Bisnis · Oktober 2026',
                    'description' => 'Tanggal yang lolos seluruh empat syarat bisnis untuk profil Anda.',
                    'updated_at_label' => 'Oktober 2026',
                    'size_label' => 'Generated live',
                    'href' => '/kalender/ringkasan?mode=bisnis&bulan=2026-10',
                ],
            ],
        ]);
    }
});

echo "========================================================\n";
echo "Seed selesai! Akun siap digunakan untuk login.\n";
