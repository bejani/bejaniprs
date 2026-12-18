<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use PDO;

final class ContactMessageRepository
{
    private const ADMIN_PAGE_SIZE = 25;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(?int $userId, string $authorName, ?string $email, string $body): void
    {
        $statement = $this->pdo->prepare('INSERT INTO contact_messages
            (user_id, author_name, email, body, status)
            VALUES (:user_id, :author_name, :email, :body, \'pending\')');
        $statement->execute([
            'user_id' => $userId,
            'author_name' => $authorName,
            'email' => $email,
            'body' => $body,
        ]);
    }

    /** @return array{messages: list<array<string, mixed>>, total: int, page: int, pages: int} */
    public function latestForAdmin(string $status = 'pending', int $page = 1): array
    {
        $allowedStatuses = ['pending', 'read', 'rejected', 'all'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'pending';
        }
        $where = $status === 'all' ? '' : ' WHERE m.status = :status';
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM contact_messages m' . $where);
        $status === 'all' ? $count->execute() : $count->execute(['status' => $status]);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::ADMIN_PAGE_SIZE));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * self::ADMIN_PAGE_SIZE;
        $statement = $this->pdo->prepare('SELECT m.id, m.author_name, m.email, m.body, m.status,
                m.created_at, m.handled_at, u.username AS account_username
            FROM contact_messages m
            LEFT JOIN users u ON u.id = m.user_id' . $where . '
            ORDER BY (m.status = \'pending\') DESC, m.created_at DESC, m.id DESC
            LIMIT ' . self::ADMIN_PAGE_SIZE . ' OFFSET ' . $offset);
        $status === 'all' ? $statement->execute() : $statement->execute(['status' => $status]);

        return [
            'messages' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function updateStatus(int $messageId, int $handlerId, string $status): bool
    {
        if (!in_array($status, ['read', 'rejected'], true)) {
            throw new InvalidArgumentException('Unsupported contact message status.');
        }
        $statement = $this->pdo->prepare('UPDATE contact_messages
            SET status = :status, handled_at = CURRENT_TIMESTAMP, handled_by = :handler_id
            WHERE id = :id AND status = \'pending\'');
        $statement->execute(['status' => $status, 'handler_id' => $handlerId, 'id' => $messageId]);
        return $statement->rowCount() === 1;
    }
}
