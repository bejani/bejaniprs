<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function members(): array
    {
        return $this->pdo->query("SELECT id, username, display_name, is_active, created_at, last_login FROM users WHERE role = 'member' ORDER BY created_at DESC")->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare("SELECT id, username, display_name, is_active, created_at, last_login FROM users WHERE id = :id AND role = 'member' LIMIT 1");
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    /** @return list<int> */
    public function assignedItemIds(int $userId): array
    {
        $statement = $this->pdo->prepare('SELECT item_id FROM user_item_access WHERE user_id = :id ORDER BY item_id');
        $statement->execute(['id' => $userId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }
}
