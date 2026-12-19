<?php
$documentTitle = isset($pageTitle) ? $pageTitle . ' | مدیریت' : 'مدیریت | ' . $site['site_title'];
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin'), PHP_URL_PATH);
$currentPath = is_string($currentPath) ? $currentPath : '/admin';
$isCurrent = static function (string $path) use ($currentPath): bool {
    return $currentPath === $path || ($path !== '/admin' && str_starts_with($currentPath, $path . '/'));
};
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0b8584"><title><?= e($documentTitle) ?></title><script src="<?= e(app_url('/assets/theme.js') . '?v=' . filemtime(APP_ROOT . '/public/assets/theme.js')) ?>"></script><link rel="stylesheet" href="<?= e(app_url('/assets/site.css') . '?v=' . filemtime(APP_ROOT . '/public/assets/site.css')) ?>"></head>
<body class="admin-site">
<a class="skip-link" href="#admin-main">رفتن به محتوا</a>
<header class="admin-header">
    <a class="brand" href="<?= e(app_url('/admin')) ?>"><span class="brand-mark">b<span>.</span></span><span class="brand-copy"><strong>پنل مدیریت</strong><small><?= e($site['owner_name']) ?></small></span></a>
    <div class="admin-head-actions">
        <button type="button" class="admin-menu-toggle" data-admin-menu-toggle aria-controls="admin-sidebar" aria-expanded="false"><span aria-hidden="true">☰</span><span>منو</span></button>
        <button type="button" class="theme-toggle" data-theme-toggle aria-label="فعال‌کردن حالت تاریک" aria-pressed="false"><span class="theme-toggle-icon" data-theme-icon aria-hidden="true">◐</span><span class="theme-toggle-label" data-theme-label>حالت تاریک</span></button>
        <a class="text-link" href="<?= e(app_url('/')) ?>">نمایش سایت <?= icon('arrow') ?></a>
        <form action="<?= e(app_url('/logout')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><button type="submit" class="admin-logout">خروج</button></form>
    </div>
</header>
<div class="admin-layout">
    <main id="admin-main" class="admin-main">
        <?php if ($notice): ?><div class="flash flash-success" role="status"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($problem): ?><div class="flash flash-error" role="alert"><?= e($problem) ?></div><?php endif; ?>
        <?= $pageContent ?>
    </main>
    <aside id="admin-sidebar" class="admin-sidebar" aria-label="ناوبری پنل مدیریت">
        <div class="admin-sidebar-heading"><span class="eyebrow">مدیریت سایت</span><button type="button" class="admin-sidebar-close" data-admin-menu-close aria-label="بستن منو">×</button></div>
        <nav class="admin-sidebar-nav">
            <a class="admin-nav-link<?= $isCurrent('/admin') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin')) ?>" title="نمای کلی"<?= $isCurrent('/admin') ? ' aria-current="page"' : '' ?>><?= icon('grid') ?><span>نمای کلی</span></a>
            <p class="admin-nav-label">محتوا</p>
            <a class="admin-nav-link<?= $isCurrent('/admin/items') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin/items')) ?>" title="اپ‌ها و محتوا"<?= $isCurrent('/admin/items') ? ' aria-current="page"' : '' ?>><?= icon('spark') ?><span>اپ‌ها و محتوا</span></a>
            <a class="admin-nav-link<?= $isCurrent('/admin/ai-tools') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin/ai-tools')) ?>" title="ابزارهای هوش مصنوعی"<?= $isCurrent('/admin/ai-tools') ? ' aria-current="page"' : '' ?>><?= icon('spark') ?><span>ابزارهای هوش مصنوعی</span></a>
            <p class="admin-nav-label">ارتباطات</p>
            <a class="admin-nav-link<?= $isCurrent('/admin/comments') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin/comments')) ?>" title="دیدگاه‌ها"<?= $isCurrent('/admin/comments') ? ' aria-current="page"' : '' ?>><?= icon('user') ?><span>دیدگاه‌ها</span></a>
            <a class="admin-nav-link<?= $isCurrent('/admin/contact') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin/contact')) ?>" title="پیام‌های ارتباطی"<?= $isCurrent('/admin/contact') ? ' aria-current="page"' : '' ?>><?= icon('arrow') ?><span>پیام‌های ارتباطی</span></a>
            <p class="admin-nav-label">حساب و گزارش</p>
            <a class="admin-nav-link<?= $isCurrent('/admin/users') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin/users')) ?>" title="کاربران"<?= $isCurrent('/admin/users') ? ' aria-current="page"' : '' ?>><?= icon('user') ?><span>کاربران</span></a>
            <a class="admin-nav-link<?= $isCurrent('/admin/activity') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin/activity')) ?>" title="گزارش بازدیدها"<?= $isCurrent('/admin/activity') ? ' aria-current="page"' : '' ?>><?= icon('eye') ?><span>گزارش بازدیدها</span></a>
            <a class="admin-nav-link<?= $isCurrent('/admin/settings') ? ' is-active' : '' ?>" href="<?= e(app_url('/admin/settings')) ?>" title="معرفی سایت"<?= $isCurrent('/admin/settings') ? ' aria-current="page"' : '' ?>><?= icon('grid') ?><span>معرفی سایت</span></a>
        </nav>
    </aside>
</div>
<div class="admin-sidebar-backdrop" data-admin-menu-close></div>
<script src="<?= e(app_url('/assets/upload-progress.js')) ?>" defer></script>
<script src="<?= e(app_url('/assets/confirm-actions.js')) ?>" defer></script>
</body>
</html>
