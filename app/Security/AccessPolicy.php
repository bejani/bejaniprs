<?php

declare(strict_types=1);

namespace App\Security;

final class AccessPolicy
{
    /** @param array<string, mixed> $item @param array<string, mixed>|null $user */
    public static function canView(array $item, ?array $user, bool $assigned): bool
    {
        if ($user !== null && !empty($user['is_active']) && ($user['role'] ?? '') === 'admin') {
            return true;
        }
        if (($item['status'] ?? '') !== 'published') {
            return false;
        }
        if (($item['visibility'] ?? '') === 'public') {
            return true;
        }
        return ($item['visibility'] ?? '') === 'private'
            && $user !== null
            && !empty($user['is_active'])
            && $assigned;
    }

    /** @param array<string, mixed>|null $user */
    public static function canManage(?array $user): bool
    {
        return $user !== null && !empty($user['is_active']) && ($user['role'] ?? '') === 'admin';
    }
}
