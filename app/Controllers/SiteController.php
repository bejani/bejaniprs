<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Repositories\ActivityRepository;
use App\Repositories\AiToolRepository;
use App\Repositories\CommentRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\ItemRepository;
use App\Security\Csrf;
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

    public function contact(string $method): void
    {
        if ($method === 'GET') {
            $this->page('pages/contact');
            return;
        }
        if ($method !== 'POST') {
            $this->methodNotAllowed();
            return;
        }
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'نشست فرم معتبر نیست؛ دوباره تلاش کنید.');
            redirect_to('/contact#contact-form');
        }
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            flash('success', 'پیام شما دریافت شد و پس از بررسی پیگیری می‌شود.');
            redirect_to('/contact#contact-form');
        }
        $lastSubmission = $_SESSION['_last_contact_submission'] ?? 0;
        if (is_numeric($lastSubmission) && (int) $lastSubmission > time() - 30) {
            flash('error', 'لطفاً برای ارسال پیام بعدی کمی صبر کنید.');
            redirect_to('/contact#contact-form');
        }
        $name = is_string($_POST['author_name'] ?? null) ? trim($_POST['author_name']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            flash('error', 'نام را وارد کنید؛ حداکثر طول آن ۱۲۰ نویسه است.');
            redirect_to('/contact#contact-form');
        }
        if ($email !== '' && (mb_strlen($email, 'UTF-8') > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            flash('error', 'نشانی ایمیل معتبر نیست.');
            redirect_to('/contact#contact-form');
        }
        if ($body === '' || mb_strlen($body, 'UTF-8') > 3000) {
            flash('error', 'متن پیام را وارد کنید؛ حداکثر طول آن ۳۰۰۰ نویسه است.');
            redirect_to('/contact#contact-form');
        }
        try {
            (new ContactMessageRepository(Database::connection()))->create(
                $this->user !== null ? (int) $this->user['id'] : null,
                mb_substr($name, 0, 120, 'UTF-8'),
                $email !== '' ? $email : null,
                $body,
            );
            $_SESSION['_last_contact_submission'] = time();
            flash('success', 'پیام شما دریافت شد و پس از بررسی پیگیری می‌شود.');
        } catch (Throwable $exception) {
            error_log('Contact message submission failed: ' . $exception::class);
            flash('error', 'ارسال پیام انجام نشد؛ لطفاً دوباره تلاش کنید.');
        }
        redirect_to('/contact#contact-form');
    }

    public function aiTools(): void
    {
        $this->page('pages/ai-tools', [
            'pageTitle' => 'معرفی ابزارهای هوش مصنوعی در حوزهٔ هنرستان',
            'toolsBySection' => (new AiToolRepository(Database::connection()))->activeGroupedBySection(),
        ]);
    }

    public function apps(): void
    {
        $visibleItems = (new ItemRepository(Database::connection()))->visibleTo($this->user);
        $categories = ContentCatalog::categoriesForContent($visibleItems);
        if (!in_array(ContentCatalog::ANNOUNCEMENTS_CATEGORY, $categories, true)) {
            $categories[] = ContentCatalog::ANNOUNCEMENTS_CATEGORY;
            sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
        }
        $requestedKind = is_string($_GET['kind'] ?? null) ? (string) $_GET['kind'] : 'all';
        $kindFilter = in_array($requestedKind, ['all', 'app', 'content'], true) ? $requestedKind : 'all';
        $requestedCategory = is_string($_GET['category'] ?? null) ? trim((string) $_GET['category']) : '';
        $categoryFilter = $requestedCategory === ContentCatalog::ANNOUNCEMENTS_CATEGORY
            || in_array($requestedCategory, $categories, true)
            ? $requestedCategory
            : '';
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
        $pdo = Database::connection();
        $item = (new ItemRepository($pdo))->findVisibleBySlug($slug, $this->user);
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
        $commentListing = ['comments' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
        if (($item['kind'] ?? '') === 'content') {
            $requestedCommentPage = filter_var($_GET['comment_page'] ?? null, FILTER_VALIDATE_INT);
            $commentPage = $requestedCommentPage !== false && $requestedCommentPage !== null && $requestedCommentPage > 0
                ? (int) $requestedCommentPage
                : 1;
            $commentListing = (new CommentRepository($pdo))->approvedForItem((int) $item['id'], $commentPage);
        }
        $this->page('pages/item', [
            'item' => $item,
            'comments' => $commentListing['comments'],
            'commentsCount' => $commentListing['total'],
            'commentPage' => $commentListing['page'],
            'commentPages' => $commentListing['pages'],
        ]);
    }

    public function submitComment(string $slug, string $method): void
    {
        if ($method !== 'POST') {
            $this->methodNotAllowed();
            return;
        }
        $detailPath = '/apps/' . $slug;
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'نشست فرم معتبر نیست؛ دوباره تلاش کنید.');
            redirect_to($detailPath . '#comments');
        }

        // Invisible to real visitors; rejects the simplest automated submissions.
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            flash('success', 'دیدگاه شما ثبت شد و پس از تأیید مدیر نمایش داده می‌شود.');
            redirect_to($detailPath . '#comments');
        }

        $lastSubmission = $_SESSION['_last_comment_submission'] ?? 0;
        if (is_numeric($lastSubmission) && (int) $lastSubmission > time() - 30) {
            flash('error', 'لطفاً برای ارسال دیدگاه بعدی کمی صبر کنید.');
            redirect_to($detailPath . '#comments');
        }

        $pdo = Database::connection();
        $item = (new ItemRepository($pdo))->findVisibleBySlug($slug, $this->user);
        if ($item === null || ($item['kind'] ?? '') !== 'content') {
            $this->notFound();
            return;
        }

        $body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
        if ($body === '' || mb_strlen($body, 'UTF-8') > 2000) {
            flash('error', 'متن دیدگاه را وارد کنید؛ حداکثر طول آن ۲۰۰۰ نویسه است.');
            redirect_to($detailPath . '#comments');
        }

        $displayName = $this->user !== null
            ? trim((string) ($this->user['display_name'] ?? $this->user['username'] ?? 'کاربر'))
            : (is_string($_POST['author_name'] ?? null) ? trim($_POST['author_name']) : '');
        if ($this->user === null && ($displayName === '' || mb_strlen($displayName, 'UTF-8') > 120)) {
            flash('error', 'نام نمایشی را وارد کنید؛ حداکثر طول آن ۱۲۰ نویسه است.');
            redirect_to($detailPath . '#comments');
        }
        $authorName = mb_substr($displayName !== '' ? $displayName : 'کاربر', 0, 120, 'UTF-8');
        try {
            (new CommentRepository($pdo))->create(
                (int) $item['id'],
                $this->user !== null ? (int) $this->user['id'] : null,
                $authorName,
                $body,
            );
            $_SESSION['_last_comment_submission'] = time();
            flash('success', 'دیدگاه شما ثبت شد و پس از تأیید مدیر نمایش داده می‌شود.');
        } catch (Throwable $exception) {
            error_log('Item comment submission failed: ' . $exception::class);
            flash('error', 'ثبت دیدگاه انجام نشد؛ لطفاً دوباره تلاش کنید.');
        }
        redirect_to($detailPath . '#comments');
    }
}
