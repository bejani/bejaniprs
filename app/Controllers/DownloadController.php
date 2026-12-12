<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Repositories\ItemRepository;
use App\Support\Storage;
use Throwable;

final class DownloadController extends BaseController
{
    public function download(int $id): void
    {
        $pdo = Database::connection();
        $items = new ItemRepository($pdo);
        $item = $items->findById($id);
        if (!$item) {
            $this->notFound();
            return;
        }
        $assigned = false;
        if ($this->user !== null) {
            $grant = $pdo->prepare('SELECT 1 FROM user_item_access WHERE user_id = :user_id AND item_id = :item_id LIMIT 1');
            $grant->execute(['user_id' => (int) $this->user['id'], 'item_id' => $id]);
            $assigned = (bool) $grant->fetchColumn();
        }
        if (!\App\Security\AccessPolicy::canView($item, $this->user, $assigned) || empty($item['file_key'])) {
            $this->notFound();
            return;
        }

        $storage = new Storage();
        $fileKey = (string) $item['file_key'];
        if (Storage::isSupabaseKey($fileKey)) {
            try {
                $url = $storage->createSignedDownloadUrl($fileKey, (string) ($item['original_name'] ?: 'download'));
            } catch (Throwable $exception) {
                error_log('Cloud download signing failed: ' . $exception::class);
                render_view('errors/unavailable', ['message' => 'فضای دریافت فایل موقتاً در دسترس نیست.'], 'public', 503);
                return;
            }
            if ($url === null) {
                $this->notFound();
                return;
            }
            header('Cache-Control: no-store, private');
            header('Referrer-Policy: no-referrer');
            header('Location: ' . $url, true, 302);
            return;
        }

        $path = $storage->path($fileKey);
        if ($path === null) {
            $this->notFound();
            return;
        }
        $name = str_replace(["\r", "\n", '"', '\\'], '', (string) ($item['original_name'] ?: 'download'));
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, private');
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="download"; filename*=UTF-8\'\'' . rawurlencode($name));
        readfile($path);
        exit;
    }
}
