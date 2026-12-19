<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database;
use PDO;

final class ItemRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function publicItems(int $limit = 9): array
    {
        $limit = max(1, min($limit, 30));
        $statement = $this->pdo->query("SELECT i.*,
            (SELECT COUNT(*) FROM item_activity a WHERE a.item_id = i.id AND a.event_type = 'view') AS view_count
            FROM items i
            WHERE i.status = 'published' AND i.visibility = 'public'
            ORDER BY i.featured DESC, i.created_at DESC LIMIT {$limit}");
        return $statement->fetchAll();
    }

    /** @param array<string, mixed>|null $user @return list<array<string, mixed>> */
    public function visibleTo(?array $user): array
    {
        if ($user !== null && ($user['role'] ?? '') === 'admin' && !empty($user['is_active'])) {
            return $this->pdo->query("SELECT i.*,
                (SELECT COUNT(*) FROM item_activity a WHERE a.item_id = i.id AND a.event_type = 'view') AS view_count,
                1 AS is_assigned
                FROM items i ORDER BY i.updated_at DESC")->fetchAll();
        }
        $userId = $user !== null ? (int) $user['id'] : 0;
        $statement = $this->pdo->prepare("SELECT DISTINCT i.*,
            (SELECT COUNT(*) FROM item_activity v WHERE v.item_id = i.id AND v.event_type = 'view') AS view_count,
            (a.item_id IS NOT NULL) AS is_assigned
            FROM items i
            LEFT JOIN user_item_access a ON a.item_id = i.id AND a.user_id = :user_id
            WHERE i.status = 'published'
              AND (i.visibility = 'public' OR a.item_id IS NOT NULL)
            ORDER BY i.featured DESC, i.created_at DESC");
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    /** @param array<string, mixed>|null $user @return array<string, mixed>|null */
    public function findVisibleBySlug(string $slug, ?array $user): ?array
    {
        $isAdmin = $user !== null && ($user['role'] ?? '') === 'admin' && !empty($user['is_active']);
        $userId = $user !== null ? (int) $user['id'] : 0;
        $statement = $this->pdo->prepare("SELECT i.*,
            (SELECT COUNT(*) FROM item_activity v WHERE v.item_id = i.id AND v.event_type = 'view') AS view_count,
            (a.item_id IS NOT NULL) AS is_assigned
            FROM items i
            LEFT JOIN user_item_access a ON a.item_id = i.id AND a.user_id = :user_id
            WHERE i.slug = :slug LIMIT 1");
        $statement->execute(['user_id' => $userId, 'slug' => $slug]);
        $item = $statement->fetch();
        if (!$item) {
            return null;
        }
        return \App\Security\AccessPolicy::canView($item, $user, (bool) $item['is_assigned']) ? $item : null;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM items WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    /** @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int} */
    public function adminList(
        string $search = '',
        string $kind = '',
        string $status = '',
        string $visibility = '',
        string $category = '',
        int $page = 1,
        int $pageSize = 20,
    ): array {
        $pageSize = max(1, min(100, $pageSize));
        $conditions = [];
        $parameters = [];

        if ($search !== '') {
            $conditions[] = '(i.title LIKE :search_title OR i.slug LIKE :search_slug OR i.summary LIKE :search_summary OR i.category LIKE :search_category OR i.card_badge LIKE :search_badge)';
            $searchTerm = '%' . $search . '%';
            $parameters['search_title'] = $searchTerm;
            $parameters['search_slug'] = $searchTerm;
            $parameters['search_summary'] = $searchTerm;
            $parameters['search_category'] = $searchTerm;
            $parameters['search_badge'] = $searchTerm;
        }
        if ($kind !== '') {
            $conditions[] = 'i.kind = :kind';
            $parameters['kind'] = $kind;
        }
        if ($status !== '') {
            $conditions[] = 'i.status = :status';
            $parameters['status'] = $status;
        }
        if ($visibility !== '') {
            $conditions[] = 'i.visibility = :visibility';
            $parameters['visibility'] = $visibility;
        }
        if ($category !== '') {
            $conditions[] = 'i.category = :category';
            $parameters['category'] = $category;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $countStatement = $this->pdo->prepare('SELECT COUNT(*) FROM items i' . $where);
        $countStatement->execute($parameters);
        $total = (int) $countStatement->fetchColumn();
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $pageSize;

        $statement = $this->pdo->prepare("SELECT i.*,
            (SELECT COUNT(*) FROM user_item_access a WHERE a.item_id = i.id) AS grant_count,
            (SELECT COUNT(*) FROM item_activity a WHERE a.item_id = i.id AND a.event_type = 'view') AS view_count
            FROM items i{$where} ORDER BY i.updated_at DESC LIMIT {$pageSize} OFFSET {$offset}");
        $statement->execute($parameters);

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function countPublished(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM items WHERE status = 'published'")->fetchColumn();
    }

    public function countPrivate(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM items WHERE visibility = 'private'")->fetchColumn();
    }
}
