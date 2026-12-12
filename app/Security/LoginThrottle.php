<?php

declare(strict_types=1);

namespace App\Security;

use PDO;

final class LoginThrottle
{
    private string $identifier;
    private string $ip;
    private string $accountScope;

    public function __construct(private readonly PDO $pdo, string $username)
    {
        $this->identifier = hash('sha256', strtolower(trim($username)));
        $this->ip = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        // A second bucket prevents attackers from evading limits by rotating IPs.
        $this->accountScope = hash('sha256', 'account-wide-login-scope-v1');
    }

    public function blocked(): bool
    {
        return $this->scopeBlocked($this->ip) || $this->scopeBlocked($this->accountScope);
    }

    public function fail(): void
    {
        $this->recordFailure($this->ip, 5);
        $this->recordFailure($this->accountScope, 12);
    }

    public function clear(): void
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = :identifier AND ip_hash IN (:ip, :account_scope)');
        $statement->execute([
            'identifier' => $this->identifier,
            'ip' => $this->ip,
            'account_scope' => $this->accountScope,
        ]);
    }

    private function scopeBlocked(string $scope): bool
    {
        $statement = $this->pdo->prepare('SELECT
            (locked_until IS NOT NULL AND locked_until > NOW()) AS active_lock,
            (window_started < DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AS expired
            FROM login_attempts WHERE identifier_hash = :identifier AND ip_hash = :scope LIMIT 1');
        $statement->execute(['identifier' => $this->identifier, 'scope' => $scope]);
        $row = $statement->fetch();
        if (!$row) {
            return false;
        }
        if ((bool) $row['active_lock']) {
            return true;
        }
        if ((bool) $row['expired']) {
            $delete = $this->pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = :identifier AND ip_hash = :scope');
            $delete->execute(['identifier' => $this->identifier, 'scope' => $scope]);
        }
        return false;
    }

    private function recordFailure(string $scope, int $threshold): void
    {
        $statement = $this->pdo->prepare('INSERT INTO login_attempts (identifier_hash, ip_hash, attempts, window_started, locked_until)
            VALUES (:identifier, :scope, 1, NOW(), NULL)
            ON DUPLICATE KEY UPDATE
                locked_until = IF(window_started < DATE_SUB(NOW(), INTERVAL 15 MINUTE), NULL,
                    IF(attempts + 1 >= :threshold, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until)),
                attempts = IF(window_started < DATE_SUB(NOW(), INTERVAL 15 MINUTE), 1, attempts + 1),
                window_started = IF(window_started < DATE_SUB(NOW(), INTERVAL 15 MINUTE), NOW(), window_started)');
        $statement->execute([
            'identifier' => $this->identifier,
            'scope' => $scope,
            'threshold' => $threshold,
        ]);
    }
}
