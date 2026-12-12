<?php
$pageTitle = $item['title'];
$isPrivate = ($item['visibility'] ?? '') === 'private';
?>
<section class="detail-shell page-shell">
    <a class="back-link" href="<?= e(app_url('/apps')) ?>"><?= icon('chevron') ?> بازگشت به قفسه</a>
    <article class="detail-card accent-<?= e(in_array($item['accent'] ?? '', ['violet', 'coral', 'lime', 'blue'], true) ? $item['accent'] : 'violet') ?>">
        <div class="detail-head">
            <div class="detail-labels"><span class="kind-pill"><?= ($item['kind'] ?? '') === 'content' ? 'محتوا' : 'اپلیکیشن' ?></span><span class="access-pill <?= $isPrivate ? 'access-private' : 'access-public' ?>"><?= $isPrivate ? icon('lock') . ' خصوصی' : icon('spark') . ' عمومی' ?></span><?php if (($item['status'] ?? '') === 'draft'): ?><span class="kind-pill">پیش‌نویس</span><?php endif; ?></div>
            <?php if (!empty($item['category'])): ?><span class="eyebrow"><?= e($item['category']) ?></span><?php endif; ?>
            <h1><?= e($item['title']) ?></h1>
            <p class="detail-summary"><?= e($item['summary']) ?></p>
            <span class="detail-date">به‌روزرسانی <?= e(format_date($item['updated_at'] ?? $item['created_at'] ?? null)) ?></span>
        </div>
        <div class="detail-body"><?= nl2br(e($item['body'])) ?></div>
        <?php if (!empty($item['file_key'])): ?>
            <div class="download-panel"><div><strong><?= e($item['original_name']) ?></strong><small><?= number_format(((int) $item['file_size']) / 1048576, 2) ?> مگابایت · دریافت کنترل‌شده</small></div><a class="button button-primary" href="<?= e(app_url('/download/' . (int) $item['id'])) ?>"><?= icon('download') ?> دریافت فایل</a></div>
        <?php endif; ?>
    </article>
</section>
