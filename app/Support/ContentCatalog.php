<?php

declare(strict_types=1);

namespace App\Support;

final class ContentCatalog
{
    public const ANNOUNCEMENTS_CATEGORY = 'اطلاعیه‌های آموزشی';

    /** @param list<array<string, mixed>> $items @return list<string> */
    public static function categoriesForContent(array $items): array
    {
        $categories = [];
        foreach ($items as $item) {
            if (($item['kind'] ?? '') !== 'content') {
                continue;
            }
            $category = trim((string) ($item['category'] ?? ''));
            if ($category !== '') {
                $categories[$category] = $category;
            }
        }

        $categories = array_values($categories);
        sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
        return $categories;
    }

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    public static function filter(array $items, string $kind, string $category): array
    {
        if (!in_array($kind, ['all', 'app', 'content'], true)) {
            $kind = 'all';
        }
        $category = trim($category);
        if ($category !== '') {
            $kind = 'content';
        }

        return array_values(array_filter($items, static function (array $item) use ($kind, $category): bool {
            $itemKind = (string) ($item['kind'] ?? '');
            if ($kind !== 'all' && $itemKind !== $kind) {
                return false;
            }
            if ($category !== '' && ($itemKind !== 'content' || trim((string) ($item['category'] ?? '')) !== $category)) {
                return false;
            }
            return true;
        }));
    }
}
