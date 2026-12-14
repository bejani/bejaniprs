<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use PDO;

final class ActivityRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @param array<string, mixed> $item @param array<string, mixed>|null $user */
    public function record(array $item, ?array $user, string $eventType): void
    {
        if (!in_array($eventType, ['view', 'download'], true)) {
            throw new InvalidArgumentException('نوع رویداد فعالیت معتبر نیست.');
        }

        $itemId = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$itemId || empty($item['title']) || empty($item['slug'])) {
            return;
        }

        $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $ipAddress = filter_var($remoteAddress, FILTER_VALIDATE_IP) !== false ? $remoteAddress : null;
        $userAgent = preg_replace('/[\x00-\x1F\x7F]/u', '', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) ?? '';
        $userAgent = mb_substr($userAgent, 0, 512);

        $statement = $this->pdo->prepare(
            'INSERT INTO item_activity '
            . '(item_id, item_title_snapshot, item_slug_snapshot, event_type, user_id, account_username, account_display_name, account_role, ip_address, user_agent, created_at) '
            . 'VALUES (:item_id, :item_title, :item_slug, :event_type, :user_id, :username, :display_name, :role, :ip_address, :user_agent, :created_at)'
        );
        $statement->execute([
            'item_id' => (int) $itemId,
            'item_title' => mb_substr((string) $item['title'], 0, 140),
            'item_slug' => mb_substr((string) $item['slug'], 0, 110),
            'event_type' => $eventType,
            'user_id' => isset($user['id']) ? (int) $user['id'] : null,
            'username' => isset($user['username']) ? mb_substr((string) $user['username'], 0, 40) : null,
            'display_name' => isset($user['display_name']) ? mb_substr((string) $user['display_name'], 0, 120) : null,
            'role' => isset($user['role']) ? mb_substr((string) $user['role'], 0, 16) : null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return array{events:list<array<string, mixed>>,total:int,page:int,pages:int} */
    public function latest(string $eventType = '', int $itemId = 0, int $page = 1, int $pageSize = 50): array
    {
        $conditions = [];
        $parameters = [];
        if (in_array($eventType, ['view', 'download'], true)) {
            $conditions[] = 'event_type = :event_type';
            $parameters['event_type'] = $eventType;
        }
        if ($itemId > 0) {
            $conditions[] = 'item_id = :item_id';
            $parameters['item_id'] = $itemId;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM item_activity' . $where);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();

        $pageSize = max(1, min(100, $pageSize));
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $pageSize;

        $statement = $this->pdo->prepare(
            'SELECT id, item_id, item_title_snapshot, item_slug_snapshot, event_type, user_id, '
            . 'account_username, account_display_name, account_role, ip_address, user_agent, created_at '
            . 'FROM item_activity' . $where . ' ORDER BY created_at DESC, id DESC '
            . 'LIMIT ' . $pageSize . ' OFFSET ' . $offset
        );
        $statement->execute($parameters);

        return [
            'events' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function export(string $eventType = '', int $itemId = 0): array
    {
        $conditions = [];
        $parameters = [];
        if (in_array($eventType, ['view', 'download'], true)) {
            $conditions[] = 'event_type = :event_type';
            $parameters['event_type'] = $eventType;
        }
        if ($itemId > 0) {
            $conditions[] = 'item_id = :item_id';
            $parameters['item_id'] = $itemId;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $statement = $this->pdo->prepare(
            'SELECT id, item_id, item_title_snapshot, item_slug_snapshot, event_type, user_id, '
            . 'account_username, account_display_name, account_role, ip_address, user_agent, created_at '
            . 'FROM item_activity' . $where . ' ORDER BY created_at DESC, id DESC'
        );
        $statement->execute($parameters);
        return $statement->fetchAll();
    }
}
