<?php

declare(strict_types=1);

namespace App\Support;

final class ItemAccent
{
    /** @var array<string, string> */
    public const OPTIONS = [
        'violet' => 'بنفش',
        'coral' => 'مرجانی',
        'lime' => 'لیمویی',
        'blue' => 'آبی',
        'teal' => 'فیروزه‌ای',
        'orange' => 'نارنجی',
        'pink' => 'صورتی',
        'emerald' => 'سبز زمردی',
        'amber' => 'کهربایی',
        'slate' => 'خاکستری آبی',
    ];

    public static function isValid(mixed $value): bool
    {
        return is_string($value) && array_key_exists($value, self::OPTIONS);
    }

    public static function normalize(mixed $value): string
    {
        return self::isValid($value) ? (string) $value : 'violet';
    }
}
***
