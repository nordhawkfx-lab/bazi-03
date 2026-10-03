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

$txManager->transactional(function (TransactionContext $ctx) use ($adminRepo, $memberRepo, $authIndex) {
    // 1. Akun Owner Admin
    $ownerUsername = 'dj.nordhawk';
    $ownerPass = 'Nordhawk#Admin2026!';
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
    $asstPass = 'Asisten#Bazi2026!';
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
    $mBeramalPass = 'Member#Beramal2026!';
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
        // Set verification verified
        $mFile = "subjects/members/{$mBeramalId}.json";
        $mData = $ctx->readJson($mFile);
        $mData['verification']['status'] = 'verified';
        $ctx->writeJson($mFile, $mData);

        $authIndex->registerSubject($ctx, $mBeramalId, 'member', $mBeramalUser, $created['auth_version'], true);
        echo "[CREATED] Member Beramal  : {$mBeramalUser} / {$mBeramalPass}\n";
    } else {
        echo "[EXISTS]  Member Beramal  : {$mBeramalUser}\n";
    }

    // 4. Akun Member: Bisnis & Panduan Eksklusif
    $mBisnisUser = 'member.bisnis';
    $mBisnisPass = 'Member#Bisnis2026!';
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
            'sections' => ['hari_bisnis', 'beramal', 'remedy_bisnis', 'investasi_karir'],
        ]);
        // Set verification verified
        $mFile = "subjects/members/{$mBisnisId}.json";
        $mData = $ctx->readJson($mFile);
        $mData['verification']['status'] = 'verified';
        $ctx->writeJson($mFile, $mData);

        $authIndex->registerSubject($ctx, $mBisnisId, 'member', $mBisnisUser, $created['auth_version'], true);
        echo "[CREATED] Member Bisnis   : {$mBisnisUser} / {$mBisnisPass}\n";
    } else {
        echo "[EXISTS]  Member Bisnis   : {$mBisnisUser}\n";
    }
});

echo "========================================================\n";
echo "Seed selesai! Akun siap digunakan untuk login.\n";
