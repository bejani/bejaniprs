<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use PDO;

final class CommentRepository
{
    private const PUBLIC_PAGE_SIZE = 20;
    private const ADMIN_PAGE_SIZE = 25;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{comments: list<array<string, mixed>>, total: int, page: int, pages: int} */
    public function approvedForItem(int $itemId, int $page = 1): array
    {
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM item_comments
            WHERE item_id = :item_id AND status = 'approved'");
        $count->execute(['item_id' => $itemId]);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PUBLIC_PAGE_SIZE));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * self::PUBLIC_PAGE_SIZE;
        $statement = $this->pdo->prepare("SELECT id, author_name_snapshot, body, created_at
            FROM item_comments
            WHERE item_id = :item_id AND status = 'approved'
            ORDER BY created_at DESC, id DESC
            LIMIT " . self::PUBLIC_PAGE_SIZE . ' OFFSET ' . $offset);
        $statement->execute(['item_id' => $itemId]);
        return [
            'comments' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function create(int $itemId, ?int $userId, string $authorName, string $body): void
    {
        $statement = $this->pdo->prepare("INSERT INTO item_comments
            (item_id, user_id, author_name_snapshot, body, status)
            VALUES (:item_id, :user_id, :author_name, :body, 'pending')");
        $statement->execute([
            'item_id' => $itemId,
            'user_id' => $userId,
            'author_name' => $authorName,
            'body' => $body,
        ]);
    }

    /** @return array{comments: list<array<string, mixed>>, total: int, page: int, pages: int} */
    public function latestForAdmin(string $status = 'pending', int $page = 1): array
    {
        $allowedStatuses = ['pending', 'approved', 'rejected', 'all'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'pending';
        }

        $where = $status === 'all' ? '' : ' WHERE c.status = :status';
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM item_comments c' . $where);
        if ($status !== 'all') {
            $count->execute(['status' => $status]);
        } else {
            $count->execute();
        }
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::ADMIN_PAGE_SIZE));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * self::ADMIN_PAGE_SIZE;
        $statement = $this->pdo->prepare("SELECT c.id, c.item_id, c.author_name_snapshot, c.body, c.status,
                c.created_at, c.moderated_at, i.title AS item_title, i.slug AS item_slug
            FROM item_comments c
            INNER JOIN items i ON i.id = c.item_id" . $where . "
            ORDER BY (c.status = 'pending') DESC, c.created_at DESC, c.id DESC
            LIMIT " . self::ADMIN_PAGE_SIZE . ' OFFSET ' . $offset);
        if ($status !== 'all') {
            $statement->execute(['status' => $status]);
        } else {
            $statement->execute();
        }

        return [
            'comments' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function moderatePending(int $commentId, int $moderatorId, string $status): bool
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Unsupported moderation status.');
        }
        $statement = $this->pdo->prepare("UPDATE item_comments
            SET status = :status, moderated_at = CURRENT_TIMESTAMP, moderated_by = :moderator_id
            WHERE id = :id AND status = 'pending'");
        $statement->execute([
            'status' => $status,
            'moderator_id' => $moderatorId,
            'id' => $commentId,
        ]);
        return $statement->rowCount() === 1;
    }
}
