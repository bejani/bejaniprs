<?php

declare(strict_types=1);

namespace App\Support;

final class Slug
{
    public static function make(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug !== '' ? substr($slug, 0, 100) : 'item-' . bin2hex(random_bytes(4));
    }
}
