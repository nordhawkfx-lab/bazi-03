<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\ClockInterface;
use App\RuleEngine\RuleEvaluator;

final class AccessPolicy
{
    /**
     * Memeriksa apakah member memiliki izin atas section konten tertentu.
     */
    public static function canAccessSection(array $member, string $sectionKey): bool
    {
        if (!($member['active'] ?? false) || !empty($member['deleted_at'])) {
            return false;
        }

        $sections = $member['sections'] ?? [];
        return in_array($sectionKey, $sections, true);
    }

    /**
     * Memeriksa apakah bulan yang diminta berada dalam horizon izin 3 bulan (Asia/Jakarta).
     */
    public static function canAccessHorizon(ClockInterface $clock, string $requestedMonth): bool
    {
        $allowedMonths = RuleEvaluator::accessMonths($clock->utcIso());
        return in_array($requestedMonth, $allowedMonths, true);
    }

    /**
     * Memeriksa apakah admin memiliki wewenang atas tindakan tertentu.
     */
    public static function canPerformAdminAction(array $adminSession, string $action): bool
    {
        $role = $adminSession['role'] ?? 'assistant';

        // Tindakan yang diizinkan untuk semua admin (Owner & Asisten)
        $assistantAllowedActions = [
            'view_members',
            'create_member',
            'edit_member',
            'toggle_activation',
            'preview_member',
        ];

        if (in_array($action, $assistantAllowedActions, true)) {
            return true;
        }

        // Tindakan sensitif HANYA untuk Owner:
        // 'reset_password', 'delete_member', 'restore_member', 'manage_admins', 'audit_operations', 'publish_manifest'
        return $role === 'owner';
    }

    /**
     * Memeriksa apakah bukti otentikasi fresh (≤ 5 menit) masih berlaku untuk aksi step-up Owner.
     */
    public static function hasFreshStepUpEvidence(ClockInterface $clock, array $adminSession): bool
    {
        if (($adminSession['role'] ?? '') !== 'owner') {
            return false;
        }

        $freshUntil = $adminSession['fresh_evidence_until'] ?? null;
        if (!$freshUntil) {
            return false;
        }

        $now = $clock->nowUtc();
        $evidenceLimit = new \DateTimeImmutable($freshUntil);
        return $now <= $evidenceLimit;
    }
}
