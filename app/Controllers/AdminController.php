<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Repositories\ActivityRepository;
use App\Repositories\AiToolRepository;
use App\Repositories\CommentRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\ItemRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Security\Csrf;
use App\Support\ActivitySpreadsheet;
use App\Support\Backup;
use App\Support\ProfileImage;
use App\Support\Slug;
use App\Support\Storage;
use App\Support\AparatVideo;
use PDO;
use RuntimeException;
use Throwable;

final class AdminController extends BaseController
{
    private PDO $pdo;

    public function __construct(?array $user)
    {
        parent::__construct($user);
        $this->pdo = Database::connection();
    }

    public function dashboard(): void
    {
        $items = new ItemRepository($this->pdo);
        $users = (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND is_active = 1")->fetchColumn();
        $drafts = (int) $this->pdo->query("SELECT COUNT(*) FROM items WHERE status = 'draft'")->fetchColumn();
        $this->page('admin/dashboard', [
            'publishedCount' => $items->countPublished(),
            'privateCount' => $items->countPrivate(),
            'userCount' => $users,
            'draftCount' => $drafts,
        ], 'admin');
    }

    public function databaseBackup(string $method): void
    {
        if ($method !== 'POST') {
            $this->methodNotAllowed();
            return;
        }
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
            redirect_to('/admin');
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $sqlPath = Backup::createDatabaseSqlDump($this->pdo);
        try {
            $size = filesize($sqlPath);
            if ($size === false || $size < 1) {
                throw new RuntimeException('فایل پشتیبان پایگاه‌داده خالی یا غیرقابل‌خواندن است.');
            }
            $filename = 'bejaniprs-database-' . date('Ymd-His') . '.sql';
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: no-referrer');
            if (readfile($sqlPath) === false) {
                error_log('Database backup download stream failed.');
            }
        } finally {
            if (is_file($sqlPath)) {
                @unlink($sqlPath);
            }
        }
    }

    public function databaseRestore(string $method): void
    {
        if ($method !== 'POST') {
            $this->methodNotAllowed();
            return;
        }
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
            redirect_to('/admin');
        }

        $upload = $_FILES['database_backup'] ?? null;
        $temporaryPath = null;
        try {
            if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('یک فایل SQL معتبر برای بازیابی انتخاب کنید.');
            }
            $originalName = basename(str_replace('\\', '/', (string) ($upload['name'] ?? '')));
            $lowerName = strtolower($originalName);
            if (!str_ends_with($lowerName, '.sql') && !str_ends_with($lowerName, '.sql.gz')) {
                throw new RuntimeException('فقط فایل‌های .sql یا .sql.gz برای بازیابی پذیرفته می‌شوند.');
            }
            $temporarySize = (int) ($upload['size'] ?? 0);
            $maxBytes = max(1, (int) app_env('APP_MAX_BACKUP_MB', '100')) * 1024 * 1024;
            if ($temporarySize < 1 || $temporarySize > $maxBytes) {
                throw new RuntimeException('حجم فایل بکاپ از حد مجاز بیشتر است.');
            }
            $temporaryDirectory = APP_ROOT . '/storage/tmp/database-restores';
            if (!is_dir($temporaryDirectory) && !mkdir($temporaryDirectory, 0700, true) && !is_dir($temporaryDirectory)) {
                throw new RuntimeException('پوشهٔ موقت بازیابی ساخته نشد.');
            }
            @chmod($temporaryDirectory, 0700);
            $extension = str_ends_with($lowerName, '.sql.gz') ? 'sql.gz' : 'sql';
            $temporaryPath = $temporaryDirectory . '/restore-' . bin2hex(random_bytes(16)) . '.' . $extension;
            if (!move_uploaded_file((string) ($upload['tmp_name'] ?? ''), $temporaryPath)) {
                throw new RuntimeException('ذخیرهٔ موقت فایل بکاپ انجام نشد.');
            }
            @chmod($temporaryPath, 0600);
            $statementCount = Backup::restoreDatabaseSql($this->pdo, $temporaryPath);
            flash('success', 'بازیابی دیتابیس انجام شد؛ ' . number_format($statementCount) . ' دستور SQL اجرا شد.');
        } catch (Throwable $exception) {
            error_log('Admin database restore failed: ' . $exception::class . ': ' . $exception->getMessage());
            flash('error', 'بازیابی دیتابیس انجام نشد: ' . $exception->getMessage());
        } finally {
            if ($temporaryPath !== null && is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }
        redirect_to('/admin');
    }

    public function items(string $method): void
    {
        if ($method === 'POST') {
            $this->saveItem();
            return;
        }
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $editing = $id > 0 ? (new ItemRepository($this->pdo))->findById($id) : null;
        if ($id > 0 && $editing === null) {
            $this->notFound();
            return;
        }
        $search = trim((string) ($_GET['q'] ?? ''));
        $search = mb_substr($search, 0, 100);
        $kind = in_array($_GET['kind'] ?? '', ['app', 'content'], true) ? (string) $_GET['kind'] : '';
        $status = in_array($_GET['status'] ?? '', ['draft', 'published'], true) ? (string) $_GET['status'] : '';
        $visibility = in_array($_GET['visibility'] ?? '', ['public', 'private'], true) ? (string) $_GET['visibility'] : '';
        $category = trim((string) ($_GET['category'] ?? ''));
        $category = mb_substr($category, 0, 80);
        $requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
        $page = $requestedPage !== false && $requestedPage !== null && $requestedPage > 0 ? $requestedPage : 1;
        $repository = new ItemRepository($this->pdo);
        $listing = $repository->adminList($search, $kind, $status, $visibility, $category, $page);
        $categories = $this->pdo->query("SELECT DISTINCT category FROM items WHERE kind = 'content' AND category <> '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
        $this->page('admin/items', [
            'items' => $listing['items'],
            'total' => $listing['total'],
            'page' => $listing['page'],
            'pages' => $listing['pages'],
            'filters' => compact('search', 'kind', 'status', 'visibility', 'category'),
            'editing' => $editing,
            'categories' => $categories,
        ], 'admin');
    }

    public function aiTools(string $method): void
    {
        if ($method === 'POST') {
            $this->saveAiTool();
            return;
        }
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $rawId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $id = $rawId !== false && $rawId !== null && $rawId > 0 ? (int) $rawId : 0;
        $repository = new AiToolRepository($this->pdo);
        $editing = $id > 0 ? $repository->findById($id) : null;
        if ($id > 0 && $editing === null) {
            $this->notFound();
            return;
        }
        $this->page('admin/ai-tools', [
            'tools' => $repository->all(),
            'editing' => $editing,
            'sectionLabels' => AiToolRepository::SECTION_LABELS,
            'accents' => AiToolRepository::ACCENTS,
        ], 'admin');
    }

    private function saveAiTool(): void
    {
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
            redirect_to('/admin/ai-tools');
        }

        $rawId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $id = $rawId !== false && $rawId !== null && $rawId > 0 ? (int) $rawId : 0;
        $redirectPath = $id > 0 ? '/admin/ai-tools?id=' . $id : '/admin/ai-tools';
        $repository = new AiToolRepository($this->pdo);
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'save';

        if ($action === 'delete') {
            if ($id < 1 || !$repository->delete($id)) {
                flash('error', 'ابزار پیدا نشد یا قبلاً حذف شده است.');
                redirect_to('/admin/ai-tools');
            }
            flash('success', 'ابزار از راهنمای عمومی حذف شد.');
            redirect_to('/admin/ai-tools');
        }

        $read = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $tool = [
            'id' => $id,
            'section_key' => $read('section_key'),
            'category' => $read('category'),
            'title' => $read('title'),
            'description' => $read('description'),
            'tip_label' => $read('tip_label'),
            'tip' => $read('tip'),
            'note_label' => $read('note_label'),
            'note' => $read('note'),
            'details' => $read('details'),
            'prompt_heading' => $read('prompt_heading'),
            'prompt_hint' => $read('prompt_hint'),
            'prompt' => $read('prompt'),
            'accent' => $read('accent'),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        $order = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $tool['sort_order'] = $order !== false && $order !== null && $order >= 0 && $order <= 9999 ? $order : -1;
        $lengths = [
            'category' => 120, 'title' => 180, 'description' => 6000,
            'tip_label' => 80, 'tip' => 3000, 'note_label' => 80, 'note' => 3000,
            'details' => 6000, 'prompt_heading' => 160, 'prompt_hint' => 240, 'prompt' => 20000,
        ];
        foreach ($lengths as $field => $maximum) {
            if (mb_strlen($tool[$field], 'UTF-8') > $maximum) {
                flash('error', 'یکی از فیلدها از حد مجاز طولانی‌تر است.');
                redirect_to($redirectPath);
            }
        }
        if (!array_key_exists($tool['section_key'], AiToolRepository::SECTION_LABELS)
            || !in_array($tool['accent'], AiToolRepository::ACCENTS, true)
            || $tool['category'] === '' || $tool['title'] === '' || $tool['description'] === ''
            || $tool['sort_order'] < 0) {
            flash('error', 'گروه، عنوان، توضیح، رنگ و ترتیب نمایش را بررسی کنید.');
            redirect_to($redirectPath);
        }
        try {
            $tool['links'] = AiToolRepository::parseLinksInput($read('links_text'));
            $savedId = $repository->save($tool);
        } catch (\InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());
            redirect_to($redirectPath);
        } catch (Throwable $exception) {
            error_log('Admin AI tool save failed: ' . $exception::class);
            flash('error', 'ذخیرهٔ ابزار انجام نشد؛ ورودی‌ها را بررسی و دوباره تلاش کنید.');
            redirect_to($redirectPath);
        }

        flash('success', $id > 0 ? 'تغییرات ابزار ذخیره شد.' : 'ابزار تازه به فهرست مدیریت اضافه شد.');
        redirect_to('/admin/ai-tools?id=' . $savedId);
    }

    public function activity(string $method): void
    {
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $eventType = in_array($_GET['type'] ?? '', ['view', 'download'], true) ? (string) $_GET['type'] : '';
        $itemId = filter_var($_GET['item'] ?? null, FILTER_VALIDATE_INT);
        $itemId = $itemId !== false && $itemId !== null && $itemId > 0 ? (int) $itemId : 0;
        $requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
        $page = $requestedPage !== false && $requestedPage !== null && $requestedPage > 0 ? (int) $requestedPage : 1;
        $items = $this->pdo->query('SELECT id, title FROM items ORDER BY title')->fetchAll();
        $activity = (new ActivityRepository($this->pdo))->latest($eventType, $itemId, $page);

        $this->page('admin/activity', array_merge($activity, [
            'items' => $items,
            'eventType' => $eventType,
            'itemId' => $itemId,
        ]), 'admin');
    }

    public function activityExport(string $method): void
    {
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $eventType = in_array($_GET['type'] ?? '', ['view', 'download'], true) ? (string) $_GET['type'] : '';
        $itemId = filter_var($_GET['item'] ?? null, FILTER_VALIDATE_INT);
        $itemId = $itemId !== false && $itemId !== null && $itemId > 0 ? (int) $itemId : 0;
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $events = (new ActivityRepository($this->pdo))->export($eventType, $itemId);
        ActivitySpreadsheet::download($events);
    }

    public function comments(string $method): void
    {
        if ($method === 'POST') {
            $this->moderateComment();
            return;
        }
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $requestedStatus = is_string($_GET['status'] ?? null) ? $_GET['status'] : 'pending';
        $statusFilter = in_array($requestedStatus, ['pending', 'approved', 'rejected', 'all'], true)
            ? $requestedStatus
            : 'pending';
        $requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
        $page = $requestedPage !== false && $requestedPage !== null && $requestedPage > 0
            ? (int) $requestedPage
            : 1;
        $listing = (new CommentRepository($this->pdo))->latestForAdmin($statusFilter, $page);
        $this->page('admin/comments', array_merge($listing, ['statusFilter' => $statusFilter]), 'admin');
    }

    private function moderateComment(): void
    {
        $returnStatus = is_string($_POST['return_status'] ?? null) ? $_POST['return_status'] : 'pending';
        if (!in_array($returnStatus, ['pending', 'approved', 'rejected', 'all'], true)) {
            $returnStatus = 'pending';
        }
        $redirectPath = '/admin/comments?status=' . rawurlencode($returnStatus);
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
            redirect_to($redirectPath);
        }

        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $status = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            default => '',
        };
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($status === '' || $id === false || $id === null || $id < 1) {
            flash('error', 'عملیات یا شناسهٔ دیدگاه معتبر نیست.');
            redirect_to($redirectPath);
        }

        $changed = (new CommentRepository($this->pdo))->moderatePending(
            (int) $id,
            (int) ($this->user['id'] ?? 0),
            $status,
        );
        if ($changed) {
            flash('success', $status === 'approved' ? 'دیدگاه تأیید شد و نمایش داده می‌شود.' : 'دیدگاه رد شد.');
        } else {
            flash('error', 'دیدگاه در انتظار بررسی پیدا نشد؛ شاید قبلاً بررسی شده باشد.');
        }
        redirect_to($redirectPath);
    }

    public function contact(string $method): void
    {
        if ($method === 'POST') {
            $this->updateContactMessage();
            return;
        }
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : 'pending';
        $status = in_array($status, ['pending', 'read', 'rejected', 'all'], true) ? $status : 'pending';
        $requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
        $page = $requestedPage !== false && $requestedPage !== null && $requestedPage > 0 ? (int) $requestedPage : 1;
        $listing = (new ContactMessageRepository($this->pdo))->latestForAdmin($status, $page);
        $this->page('admin/contact', array_merge($listing, ['statusFilter' => $status]), 'admin');
    }

    private function updateContactMessage(): void
    {
        $statusFilter = is_string($_POST['return_status'] ?? null) ? $_POST['return_status'] : 'pending';
        $statusFilter = in_array($statusFilter, ['pending', 'read', 'rejected', 'all'], true) ? $statusFilter : 'pending';
        $redirectPath = '/admin/contact?status=' . rawurlencode($statusFilter);
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
            redirect_to($redirectPath);
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $status = match ($action) {
            'read' => 'read',
            'reject' => 'rejected',
            default => '',
        };
        if ($id === false || $id === null || $id < 1 || $status === '') {
            flash('error', 'عملیات یا شناسهٔ پیام معتبر نیست.');
            redirect_to($redirectPath);
        }
        $changed = (new ContactMessageRepository($this->pdo))->updateStatus(
            (int) $id,
            (int) ($this->user['id'] ?? 0),
            $status,
        );
        flash($changed ? 'success' : 'error', $changed ? 'وضعیت پیام به‌روزرسانی شد.' : 'پیام در انتظار بررسی پیدا نشد.');
        redirect_to($redirectPath);
    }

    private function saveItem(): void
    {
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
            redirect_to('/admin/items');
        }
        $action = (string) ($_POST['action'] ?? 'save');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $repository = new ItemRepository($this->pdo);

        if ($action === 'delete') {
            $existing = $id > 0 ? $repository->findById($id) : null;
            if (!$existing) {
                flash('error', 'آیتم پیدا نشد.');
                redirect_to('/admin/items');
            }
            $delete = $this->pdo->prepare('DELETE FROM items WHERE id = :id');
            $delete->execute(['id' => $id]);
            (new Storage())->delete($existing['file_key'] ?? null);
            flash('success', 'آیتم حذف شد.');
            redirect_to('/admin/items');
        }

        $existing = $id > 0 ? $repository->findById($id) : null;
        if ($id > 0 && !$existing) {
            flash('error', 'آیتم پیدا نشد.');
            redirect_to('/admin/items');
        }
        $title = trim((string) ($_POST['title'] ?? ''));
        $summary = trim((string) ($_POST['summary'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($title === '' || mb_strlen($title) > 140 || mb_strlen($summary) > 280 || mb_strlen($body) > 20000) {
            flash('error', 'عنوان الزامی است؛ طول متن یا خلاصه از حد مجاز بیشتر است.');
            redirect_to($id ? '/admin/items?id=' . $id : '/admin/items');
        }
        $kind = in_array($_POST['kind'] ?? '', ['app', 'content'], true) ? (string) $_POST['kind'] : 'app';
        $visibility = in_array($_POST['visibility'] ?? '', ['public', 'private'], true) ? (string) $_POST['visibility'] : 'public';
        $status = in_array($_POST['status'] ?? '', ['draft', 'published'], true) ? (string) $_POST['status'] : 'draft';
        $accent = in_array($_POST['accent'] ?? '', ['violet', 'coral', 'lime', 'blue', 'teal', 'orange', 'pink', 'emerald', 'amber', 'slate'], true) ? (string) $_POST['accent'] : 'violet';
        $cardBadge = trim((string) ($_POST['card_badge'] ?? ''));
        if (mb_strlen($cardBadge) > 40) {
            flash('error', 'نشان کارت نباید بیشتر از ۴۰ نویسه باشد.');
            redirect_to($id ? '/admin/items?id=' . $id : '/admin/items');
        }
        $slug = Slug::make((string) ($_POST['slug'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        if (mb_strlen($category) > 80) {
            flash('error', 'دسته‌بندی بیش از حد طولانی است.');
            redirect_to($id ? '/admin/items?id=' . $id : '/admin/items');
        }
        $aparatUrl = trim((string) ($_POST['aparat_url'] ?? ''));
        $aparatVideoId = null;
        if ($aparatUrl !== '') {
            $aparatVideoId = AparatVideo::videoIdFromUrl($aparatUrl);
            if ($kind !== 'content' || $aparatVideoId === null) {
                flash('error', 'برای ویدئو، نوع آیتم را «محتوا» انتخاب و یک لینک معتبر از آپارات وارد کنید.');
                redirect_to($id ? '/admin/items?id=' . $id : '/admin/items');
            }
        }

        $storage = new Storage();
        $newFile = null;
        $fileKey = $existing['file_key'] ?? null;
        $originalName = $existing['original_name'] ?? null;
        $mime = $existing['mime_type'] ?? null;
        $fileSize = $existing['file_size'] ?? null;
        $upload = $_FILES['attachment'] ?? null;
        if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $newFile = $storage->store($upload);
                $fileKey = $newFile['key'];
                $originalName = $newFile['name'];
                $mime = $newFile['mime'];
                $fileSize = $newFile['size'];
            } catch (Throwable $exception) {
                flash('error', $exception->getMessage());
                redirect_to($id ? '/admin/items?id=' . $id : '/admin/items');
            }
        }

        try {
            if ($id > 0) {
                $statement = $this->pdo->prepare('UPDATE items SET kind=:kind,title=:title,slug=:slug,summary=:summary,body=:body,category=:category,aparat_video_id=:aparat_video_id,accent=:accent,card_badge=:card_badge,visibility=:visibility,status=:status,featured=:featured,file_key=:file_key,original_name=:original_name,mime_type=:mime_type,file_size=:file_size WHERE id=:id');
                $statement->execute([
                    'kind' => $kind, 'title' => $title, 'slug' => $slug, 'summary' => $summary, 'body' => $body,
                    'category' => $category, 'aparat_video_id' => $aparatVideoId, 'accent' => $accent, 'card_badge' => $cardBadge !== '' ? $cardBadge : null, 'visibility' => $visibility, 'status' => $status,
                    'featured' => isset($_POST['featured']) ? 1 : 0, 'file_key' => $fileKey,
                    'original_name' => $originalName, 'mime_type' => $mime, 'file_size' => $fileSize, 'id' => $id,
                ]);
            } else {
                $statement = $this->pdo->prepare('INSERT INTO items (kind,title,slug,summary,body,category,aparat_video_id,accent,card_badge,visibility,status,featured,file_key,original_name,mime_type,file_size) VALUES (:kind,:title,:slug,:summary,:body,:category,:aparat_video_id,:accent,:card_badge,:visibility,:status,:featured,:file_key,:original_name,:mime_type,:file_size)');
                $statement->execute([
                    'kind' => $kind, 'title' => $title, 'slug' => $slug, 'summary' => $summary, 'body' => $body,
                    'category' => $category, 'aparat_video_id' => $aparatVideoId, 'accent' => $accent, 'card_badge' => $cardBadge !== '' ? $cardBadge : null, 'visibility' => $visibility, 'status' => $status,
                    'featured' => isset($_POST['featured']) ? 1 : 0, 'file_key' => $fileKey,
                    'original_name' => $originalName, 'mime_type' => $mime, 'file_size' => $fileSize,
                ]);
                $id = (int) $this->pdo->lastInsertId();
            }
            if ($newFile !== null && !empty($existing['file_key'])) {
                $storage->delete((string) $existing['file_key']);
            }
            flash('success', 'آیتم ذخیره شد.');
            redirect_to('/admin/items?id=' . $id);
        } catch (Throwable $exception) {
            if ($newFile !== null) {
                $storage->delete($newFile['key']);
            }
            error_log('Admin item save failed: ' . $exception::class);
            flash('error', 'ذخیره انجام نشد؛ نشانی آیتم باید یکتا باشد و ورودی‌ها را بررسی کنید.');
            redirect_to($id ? '/admin/items?id=' . $id : '/admin/items');
        }
    }

    public function users(string $method): void
    {
        if ($method === 'POST') {
            $this->saveUser();
            return;
        }
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $repo = new UserRepository($this->pdo);
        $editing = $id > 0 ? $repo->find($id) : null;
        if ($id > 0 && $editing === null) {
            $this->notFound();
            return;
        }
        $privateItems = $this->pdo->query("SELECT id, title, kind, status FROM items WHERE visibility = 'private' ORDER BY title")->fetchAll();
        $assignedIds = $editing ? $repo->assignedItemIds((int) $editing['id']) : [];
        $this->page('admin/users', [
            'users' => $repo->members(),
            'privateItems' => $privateItems,
            'editing' => $editing,
            'assignedIds' => $assignedIds,
        ], 'admin');
    }

    private function saveUser(): void
    {
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
            redirect_to('/admin/users');
        }
        $action = (string) ($_POST['action'] ?? 'save');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        if ($action === 'deactivate') {
            $target = (new UserRepository($this->pdo))->find($id);
            if (!$target || $id === (int) ($this->user['id'] ?? 0)) {
                flash('error', 'این حساب قابل غیرفعال‌کردن نیست.');
                redirect_to('/admin/users');
            }
            $statement = $this->pdo->prepare("UPDATE users SET is_active = 0 WHERE id = :id AND role = 'member'");
            $statement->execute(['id' => $id]);
            flash('success', 'حساب کاربر غیرفعال شد.');
            redirect_to('/admin/users');
        }

        $existing = $id > 0 ? (new UserRepository($this->pdo))->find($id) : null;
        if ($id > 0 && !$existing) {
            flash('error', 'کاربر پیدا نشد.');
            redirect_to('/admin/users');
        }
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (!preg_match('/\A[a-z0-9][a-z0-9._-]{2,39}\z/', $username) || $displayName === '' || mb_strlen($displayName) > 120) {
            flash('error', 'نام کاربری یا نام نمایشی معتبر نیست.');
            redirect_to($id ? '/admin/users?id=' . $id : '/admin/users');
        }
        if (!$existing && (strlen($password) < 12 || strlen($password) > 200)) {
            flash('error', 'رمز کاربر جدید باید دست‌کم ۱۲ نویسه باشد.');
            redirect_to('/admin/users');
        }
        if ($password !== '' && (strlen($password) < 12 || strlen($password) > 200)) {
            flash('error', 'رمز جدید باید دست‌کم ۱۲ نویسه و حداکثر ۲۰۰ نویسه باشد.');
            redirect_to($id ? '/admin/users?id=' . $id : '/admin/users');
        }

        $selected = $_POST['item_ids'] ?? [];
        if (!is_array($selected)) {
            $selected = [];
        }
        $selected = array_values(array_unique(array_filter(array_map('intval', $selected), static fn (int $value): bool => $value > 0)));
        $allowedIds = [];
        if ($selected !== []) {
            $placeholders = implode(',', array_fill(0, count($selected), '?'));
            $query = $this->pdo->prepare("SELECT id FROM items WHERE visibility = 'private' AND id IN ({$placeholders})");
            $query->execute($selected);
            $allowedIds = array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
        }

        try {
            $this->pdo->beginTransaction();
            if ($existing) {
                $active = isset($_POST['is_active']) ? 1 : 0;
                if ($password !== '') {
                    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
                    $hash = password_hash($password, $algo);
                    $statement = $this->pdo->prepare("UPDATE users SET username=:username,display_name=:display_name,is_active=:is_active,password_hash=:password_hash WHERE id=:id AND role='member'");
                    $statement->execute(['username' => $username, 'display_name' => $displayName, 'is_active' => $active, 'password_hash' => $hash, 'id' => $id]);
                } else {
                    $statement = $this->pdo->prepare("UPDATE users SET username=:username,display_name=:display_name,is_active=:is_active WHERE id=:id AND role='member'");
                    $statement->execute(['username' => $username, 'display_name' => $displayName, 'is_active' => $active, 'id' => $id]);
                }
                $userId = $id;
                $clear = $this->pdo->prepare('DELETE FROM user_item_access WHERE user_id = :id');
                $clear->execute(['id' => $userId]);
            } else {
                $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
                $hash = password_hash($password, $algo);
                $statement = $this->pdo->prepare("INSERT INTO users (username,display_name,password_hash,role,is_active) VALUES (:username,:display_name,:password_hash,'member',1)");
                $statement->execute(['username' => $username, 'display_name' => $displayName, 'password_hash' => $hash]);
                $userId = (int) $this->pdo->lastInsertId();
            }
            if ($allowedIds !== []) {
                $grant = $this->pdo->prepare('INSERT INTO user_item_access (user_id,item_id) VALUES (:user_id,:item_id)');
                foreach ($allowedIds as $itemId) {
                    $grant->execute(['user_id' => $userId, 'item_id' => $itemId]);
                }
            }
            $this->pdo->commit();
            flash('success', $existing ? 'مشخصات کاربر و مجوزها ذخیره شد.' : 'کاربر ساخته شد. نام کاربری و رمز را امن در اختیار او بگذارید.');
            redirect_to('/admin/users?id=' . $userId);
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Admin user save failed: ' . $exception::class);
            flash('error', 'ذخیرهٔ کاربر انجام نشد؛ نام کاربری باید یکتا باشد.');
            redirect_to($id ? '/admin/users?id=' . $id : '/admin/users');
        }
    }

    public function settings(string $method): void
    {
        if ($method === 'POST') {
            if (!Csrf::valid($_POST['_csrf'] ?? null)) {
                flash('error', 'درخواست معتبر نیست؛ صفحه را دوباره بارگذاری کنید.');
                redirect_to('/admin/settings');
            }
            $values = [];
            foreach (SettingsRepository::EDITABLE as $key) {
                $values[$key] = trim((string) ($_POST[$key] ?? ''));
                if (mb_strlen($values[$key]) > 3000) {
                    flash('error', 'یکی از فیلدها بیش از حد طولانی است.');
                    redirect_to('/admin/settings');
                }
            }
            if ($values['site_title'] === '' || $values['owner_name'] === '' || $values['headline'] === '') {
                flash('error', 'عنوان سایت، نام و تیتر اصلی نمی‌توانند خالی باشند.');
                redirect_to('/admin/settings');
            }
            if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                flash('error', 'نشانی ایمیل معتبر نیست.');
                redirect_to('/admin/settings');
            }
            foreach (['github', 'linkedin', 'website'] as $key) {
                if ($values[$key] !== '') {
                    $url = filter_var($values[$key], FILTER_VALIDATE_URL);
                    if (!$url || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
                        flash('error', 'پیوندهای سایت باید URL معتبر HTTPS باشند.');
                        redirect_to('/admin/settings');
                    }
                }
            }

            $currentImage = (string) (app_settings()['profile_image'] ?? '');
            $upload = $_FILES['profile_image'] ?? null;
            $hasNewImage = is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            $removeImage = isset($_POST['remove_profile_image']);
            $storage = new Storage();
            $newImage = null;
            if ($hasNewImage) {
                try {
                    ProfileImage::validateUpload($upload);
                    $newImage = $storage->store($upload);
                } catch (Throwable $exception) {
                    flash('error', $exception->getMessage());
                    redirect_to('/admin/settings');
                }
                $values['profile_image'] = $newImage['key'];
            } elseif ($removeImage) {
                $values['profile_image'] = '';
            }

            try {
                (new SettingsRepository($this->pdo))->save($values);
            } catch (Throwable $exception) {
                if ($newImage !== null) {
                    $storage->delete($newImage['key']);
                }
                error_log('Admin site settings save failed: ' . $exception::class);
                flash('error', 'ذخیرهٔ مشخصات انجام نشد؛ دوباره تلاش کنید.');
                redirect_to('/admin/settings');
            }
            if (($newImage !== null || $removeImage) && $currentImage !== (string) ($values['profile_image'] ?? '')) {
                $storage->delete($currentImage);
            }
            flash('success', 'مشخصات سایت ذخیره شد.');
            redirect_to('/admin/settings');
        }
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }
        $this->page('admin/settings', ['settings' => app_settings()], 'admin');
    }
}
