<?php $documentTitle = isset($pageTitle) ? $pageTitle . ' | مدیریت' : 'مدیریت | ' . $site['site_title']; ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#f7f5f0"><title><?= e($documentTitle) ?></title><link rel="stylesheet" href="/assets/site.css"></head>
<body class="admin-site">
<a class="skip-link" href="#admin-main">رفتن به محتوا</a>
<header class="admin-header">
    <a class="brand" href="/admin"><span class="brand-mark">b<span>.</span></span><span class="brand-copy"><strong>پنل مدیریت</strong><small><?= e($site['owner_name']) ?></small></span></a>
    <nav class="admin-top-nav" aria-label="ناوبری مدیریت"><a href="/admin">نمای کلی</a><a href="/admin/items">اپ‌ها و محتوا</a><a href="/admin/users">کاربران</a><a href="/admin/settings">معرفی سایت</a></nav>
    <div class="admin-head-actions"><a class="text-link" href="/">نمایش سایت <?= icon('arrow') ?></a><form action="/logout" method="post"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><button type="submit" class="admin-logout">خروج</button></form></div>
</header>
<main id="admin-main" class="admin-main">
    <?php if ($notice): ?><div class="flash flash-success" role="status"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($problem): ?><div class="flash flash-error" role="alert"><?= e($problem) ?></div><?php endif; ?>
    <?= $pageContent ?>
</main>
</body>
</html>
