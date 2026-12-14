<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Repositories\ActivityRepository;
use App\Repositories\ItemRepository;
use App\Support\ContentCatalog;
use Throwable;

final class SiteController extends BaseController
{
    public function home(): void
    {
        $items = (new ItemRepository(Database::connection()))->publicItems(6);
        $this->page('pages/home', ['items' => $items]);
    }

    public function about(): void
    {
        $this->page('pages/about');
    }

    public function apps(): void
    {
        $visibleItems = (new ItemRepository(Database::connection()))->visibleTo($this->user);
        $categories = ContentCatalog::categoriesForContent($visibleItems);
        $requestedKind = is_string($_GET['kind'] ?? null) ? (string) $_GET['kind'] : 'all';
        $kindFilter = in_array($requestedKind, ['all', 'app', 'content'], true) ? $requestedKind : 'all';
        $requestedCategory = is_string($_GET['category'] ?? null) ? trim((string) $_GET['category']) : '';
        $categoryFilter = in_array($requestedCategory, $categories, true) ? $requestedCategory : '';
        if ($categoryFilter !== '') {
            $kindFilter = 'content';
        }
        $items = ContentCatalog::filter($visibleItems, $kindFilter, $categoryFilter);
        $this->page('pages/apps', [
            'items' => $items,
            'categories' => $categories,
            'kindFilter' => $kindFilter,
            'categoryFilter' => $categoryFilter,
        ]);
    }

    public function item(string $slug): void
    {
        $item = (new ItemRepository(Database::connection()))->findVisibleBySlug($slug, $this->user);
        if ($item === null) {
            $this->notFound();
            return;
        }
        try {
            (new ActivityRepository(Database::connection()))->record($item, $this->user, 'view');
            $item['view_count'] = (int) ($item['view_count'] ?? 0) + 1;
        } catch (Throwable $exception) {
            error_log('Item view activity log failed: ' . $exception::class);
        }
        $this->page('pages/item', ['item' => $item]);
    }
}
