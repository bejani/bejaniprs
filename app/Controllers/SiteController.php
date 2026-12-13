<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Repositories\ActivityRepository;
use App\Repositories\ItemRepository;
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
        $items = (new ItemRepository(Database::connection()))->visibleTo($this->user);
        $this->page('pages/apps', ['items' => $items]);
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
        } catch (Throwable $exception) {
            error_log('Item view activity log failed: ' . $exception::class);
        }
        $this->page('pages/item', ['item' => $item]);
    }
}
