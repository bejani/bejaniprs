<?php $documentTitle = isset($pageTitle) ? $pageTitle . ' | مدیریت' : 'مدیریت | ' . $site['site_title']; ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0b8584"><title><?= e($documentTitle) ?></title><script src="<?= e(app_url('/assets/theme.js') . '?v=' . filemtime(APP_ROOT . '/public/assets/theme.js')) ?>"></script><link rel="stylesheet" href="<?= e(app_url('/assets/site.css') . '?v=' . filemtime(APP_ROOT . '/public/assets/site.css')) ?>"></head>
<body class="admin-site">
<a class="skip-link" href="#admin-main">رفتن به محتوا</a>
<header class="admin-header">
    <a class="brand" href="<?= e(app_url('/admin')) ?>"><span class="brand-mark">b<span>.</span></span><span class="brand-copy"><strong>پنل مدیریت</strong><small><?= e($site['owner_name']) ?></small></span></a>
    <nav class="admin-top-nav" aria-label="ناوبری مدیریت"><a href="<?= e(app_url('/admin')) ?>">نمای کلی</a><a href="<?= e(app_url('/admin/items')) ?>">اپ‌ها و محتوا</a><a href="<?= e(app_url('/admin/ai-tools')) ?>">ابزارهای هوش مصنوعی</a><a href="<?= e(app_url('/admin/comments')) ?>">دیدگاه‌ها</a><a href="<?= e(app_url('/admin/contact')) ?>">پیام‌های ارتباطی</a><a href="<?= e(app_url('/admin/users')) ?>">کاربران</a><a href="<?= e(app_url('/admin/activity')) ?>">گزارش بازدیدها</a><a href="<?= e(app_url('/admin/settings')) ?>">معرفی سایت</a></nav>
    <div class="admin-head-actions"><button type="button" class="theme-toggle" data-theme-toggle aria-label="فعال‌کردن حالت تاریک" aria-pressed="false"><span class="theme-toggle-icon" data-theme-icon aria-hidden="true">◐</span><span class="theme-toggle-label" data-theme-label>حالت تاریک</span></button><a class="text-link" href="<?= e(app_url('/')) ?>">نمایش سایت <?= icon('arrow') ?></a><form action="<?= e(app_url('/logout')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><button type="submit" class="admin-logout">خروج</button></form></div>
</header>
<main id="admin-main" class="admin-main">
    <?php if ($notice): ?><div class="flash flash-success" role="status"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($problem): ?><div class="flash flash-error" role="alert"><?= e($problem) ?></div><?php endif; ?>
    <?= $pageContent ?>
</main>
<script src="<?= e(app_url('/assets/upload-progress.js')) ?>" defer></script>
<script src="<?= e(app_url('/assets/confirm-actions.js')) ?>" defer></script>
</body>
</html>
