<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use PDO;

final class AiToolRepository
{
    public const SECTION_LABELS = [
        'shared' => 'مشترک برای هر دو رشته',
        'software' => 'رشتهٔ نرم‌افزار',
        'network' => 'رشتهٔ شبکه',
    ];

    public const ACCENTS = ['violet', 'blue', 'coral', 'lime'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $rows = $this->pdo->query("SELECT * FROM ai_tools
            ORDER BY FIELD(section_key, 'shared', 'software', 'network'), sort_order, id")->fetchAll();
        return array_map(self::hydrate(...), $rows);
    }

    /** @return array<string, list<array<string, mixed>>> */
    public function activeGroupedBySection(): array
    {
        $grouped = array_fill_keys(array_keys(self::SECTION_LABELS), []);
        $statement = $this->pdo->query("SELECT * FROM ai_tools WHERE is_active = 1
            ORDER BY FIELD(section_key, 'shared', 'software', 'network'), sort_order, id");
        foreach ($statement->fetchAll() as $row) {
            $tool = self::hydrate($row);
            $grouped[$tool['section_key']][] = $tool;
        }
        return $grouped;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM ai_tools WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ? self::hydrate($row) : null;
    }

    /** @param array<string, mixed> $tool */
    public function save(array $tool): int
    {
        $linksJson = json_encode($tool['links'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $values = [
            'section_key' => $tool['section_key'],
            'category' => $tool['category'],
            'title' => $tool['title'],
            'description' => $tool['description'],
            'tip_label' => $tool['tip_label'] !== '' ? $tool['tip_label'] : null,
            'tip' => $tool['tip'] !== '' ? $tool['tip'] : null,
            'note_label' => $tool['note_label'] !== '' ? $tool['note_label'] : null,
            'note' => $tool['note'] !== '' ? $tool['note'] : null,
            'details' => $tool['details'] !== '' ? $tool['details'] : null,
            'prompt_heading' => $tool['prompt_heading'] !== '' ? $tool['prompt_heading'] : null,
            'prompt_hint' => $tool['prompt_hint'] !== '' ? $tool['prompt_hint'] : null,
            'prompt' => $tool['prompt'] !== '' ? $tool['prompt'] : null,
            'links_json' => $linksJson,
            'accent' => $tool['accent'],
            'sort_order' => $tool['sort_order'],
            'is_active' => $tool['is_active'],
        ];

        if ((int) ($tool['id'] ?? 0) > 0) {
            $values['id'] = (int) $tool['id'];
            $statement = $this->pdo->prepare('UPDATE ai_tools SET
                section_key=:section_key,category=:category,title=:title,description=:description,
                tip_label=:tip_label,tip=:tip,note_label=:note_label,note=:note,details=:details,
                prompt_heading=:prompt_heading,prompt_hint=:prompt_hint,prompt=:prompt,links_json=:links_json,
                accent=:accent,sort_order=:sort_order,is_active=:is_active,updated_at=CURRENT_TIMESTAMP
                WHERE id=:id');
            $statement->execute($values);
            return (int) $tool['id'];
        }

        $statement = $this->pdo->prepare('INSERT INTO ai_tools
            (section_key,category,title,description,tip_label,tip,note_label,note,details,
            prompt_heading,prompt_hint,prompt,links_json,accent,sort_order,is_active)
            VALUES (:section_key,:category,:title,:description,:tip_label,:tip,:note_label,:note,:details,
            :prompt_heading,:prompt_hint,:prompt,:links_json,:accent,:sort_order,:is_active)');
        $statement->execute($values);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM ai_tools WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    /** @return list<array{label:string,url:string}> */
    public static function parseLinksInput(string $input): array
    {
        $links = [];
        foreach (preg_split('/\R/u', trim($input)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $separator = strpos($line, '|');
            if ($separator === false) {
                throw new InvalidArgumentException('هر پیوند را در یک خط و به‌شکل «عنوان | نشانی» وارد کنید.');
            }
            $label = trim(substr($line, 0, $separator));
            $url = trim(substr($line, $separator + 1));
            if ($label === '' || mb_strlen($label) > 80 || strlen($url) > 2048 || !self::isAllowedLinkUrl($url)) {
                throw new InvalidArgumentException('عنوان یا نشانی یکی از پیوندها معتبر نیست؛ فقط HTTPS یا مسیر داخلی سایت مجاز است.');
            }
            $links[] = ['label' => $label, 'url' => $url];
            if (count($links) > 12) {
                throw new InvalidArgumentException('برای هر ابزار حداکثر ۱۲ پیوند ثبت کنید.');
            }
        }
        return $links;
    }

    public static function isAllowedLinkUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\\\\]/', $url)) {
            return false;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return parse_url($url, PHP_URL_SCHEME) === null;
        }
        $parts = parse_url($url);
        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && !empty($parts['host'])
            && !isset($parts['user'])
            && !isset($parts['pass']);
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private static function hydrate(array $row): array
    {
        $decoded = json_decode((string) ($row['links_json'] ?? '[]'), true);
        $links = [];
        if (is_array($decoded)) {
            foreach ($decoded as $link) {
                if (!is_array($link)) {
                    continue;
                }
                $label = trim((string) ($link['label'] ?? ''));
                $url = trim((string) ($link['url'] ?? ''));
                if ($label !== '' && mb_strlen($label) <= 80 && self::isAllowedLinkUrl($url)) {
                    $links[] = ['label' => $label, 'url' => $url];
                }
            }
        }
        $row['links'] = $links;
        foreach (['tip_label', 'tip', 'note_label', 'note', 'details', 'prompt_heading', 'prompt_hint', 'prompt'] as $field) {
            $row[$field] = (string) ($row[$field] ?? '');
        }
        return $row;
    }
}
