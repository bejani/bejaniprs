<?php
$documentTitle = isset($pageTitle) ? $pageTitle . ' | ' . $site['site_title'] : $site['site_title'];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b8584">
    <meta name="description" content="<?= e($site['intro']) ?>">
    <title><?= e($documentTitle) ?></title>
    <script src="<?= e(app_url('/assets/theme.js') . '?v=' . filemtime(APP_ROOT . '/public/assets/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(app_url('/assets/site.css') . '?v=' . filemtime(APP_ROOT . '/public/assets/site.css')) ?>">
</head>
<body class="public-site">
<a class="skip-link" href="#main-content">رفتن به محتوا</a>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= e(app_url('/')) ?>" aria-label="صفحهٔ اصلی <?= e($site['owner_name']) ?>">
            <span class="brand-mark">b<span>.</span></span>
            <span class="brand-copy"><strong><?= e($site['owner_name']) ?></strong><small>فضای دیجیتال شخصی</small></span>
        </a>
        <button type="button" class="public-menu-toggle" data-public-menu-toggle aria-controls="public-main-nav" aria-expanded="false"><span aria-hidden="true">☰</span><span>منو</span></button>
        <nav id="public-main-nav" class="main-nav" aria-label="ناوبری اصلی">
            <a href="<?= e(app_url('/apps?kind=content')) ?>">آموزش‌ها و ویدئوها</a>
            <a href="<?= e(app_url('/apps') . '?' . http_build_query(['kind' => 'content', 'category' => \App\Support\ContentCatalog::ANNOUNCEMENTS_CATEGORY])) ?>">اطلاعیه‌های آموزشی</a>
            <a href="<?= e(app_url('/apps?kind=app')) ?>">اپلیکیشن‌ها</a>
            <a href="<?= e(app_url('/ai-tools')) ?>">راهنمای هوش مصنوعی</a>
            <a href="<?= e(app_url('/about')) ?>">دربارهٔ من</a>
            <a href="<?= e(app_url('/contact')) ?>">ارتباط با مدیر</a>
        </nav>
        <div class="header-actions">
            <?php if ($user): ?>
                <?php if (($user['role'] ?? '') === 'admin'): ?><a class="admin-shortcut" href="<?= e(app_url('/admin')) ?>">مدیریت</a><?php endif; ?>
                <form action="<?= e(app_url('/logout')) ?>" method="post" class="inline-form"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><button class="icon-button" type="submit" aria-label="خروج"><?= icon('logout') ?></button></form>
            <?php else: ?>
                <a class="login-link" href="<?= e(app_url('/login')) ?>"><?= icon('lock') ?><span>ورود خصوصی</span></a>
            <?php endif; ?>
        </div>
    </div>
</header>
<div class="header-utility-bar" aria-label="تنظیمات نمایش و حساب کاربری">
    <div class="header-utility-inner">
        <div class="utility-controls">
            <?php if ($user): ?><span class="user-chip"><?= icon('user', 'icon') ?><span><?= e($user['display_name']) ?></span></span><?php endif; ?>
            <button type="button" class="theme-toggle" data-theme-toggle aria-label="فعال‌کردن حالت تاریک" aria-pressed="false"><span class="theme-toggle-icon" data-theme-icon aria-hidden="true">◐</span><span class="theme-toggle-label" data-theme-label>حالت تاریک</span></button>
        </div>
    </div>
</div>
<main id="main-content">
    <div class="flash-stack" aria-live="polite">
        <?php if ($notice): ?><div class="flash flash-success" role="status"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($problem): ?><div class="flash flash-error" role="alert"><?= e($problem) ?></div><?php endif; ?>
    </div>
    <?= $pageContent ?>
</main>
<footer class="site-footer">
    <div class="footer-inner">
        <a class="brand brand-footer" href="<?= e(app_url('/')) ?>"><span class="brand-mark">b<span>.</span></span><span class="brand-copy"><strong><?= e($site['owner_name']) ?></strong><small>ساخته‌شده برای استفادهٔ واقعی</small></span></a>
        <p>ابزارها و ایده‌هایی که اینجا جای خودشان را پیدا می‌کنند.<small class="footer-privacy">برای گزارش داخلی، زمان بازدید از صفحهٔ اپ/محتوا و درخواست دریافت فایل همراه با IP و اطلاعات مرورگر ثبت می‌شود.</small></p>
        <div class="footer-links">
            <?php if (!empty($site['github'])): ?><a href="<?= e($site['github']) ?>" target="_blank" rel="noopener noreferrer">GitHub</a><?php endif; ?>
            <?php if (!empty($site['email'])): ?><a href="mailto:<?= e($site['email']) ?>">ارتباط</a><?php endif; ?>
            <span>© <?= date('Y') ?> <?= e($site['owner_name']) ?></span>
        </div>
    </div>
</footer>
</body>
</html>
