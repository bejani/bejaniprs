<?php $pageTitle = 'اپ‌ها و محتوا'; ?>
<section class="catalog-hero page-shell">
    <span class="eyebrow-line"><span class="live-dot"></span>کتابخانهٔ شخصی</span>
    <div class="catalog-title-row"><h1>اپ‌ها و محتوا،<br><span>هر کدام جای خودشان.</span></h1><p>چیزهایی که ساخته یا آماده کرده‌ام؛ عمومی برای همه، یا خصوصی برای کسانی که دسترسی گرفته‌اند.</p></div>
    <div class="catalog-meta"><span><?= count($items) ?> مورد قابل مشاهده</span><span class="meta-divider"></span><span><?= $user ? 'سلام، ' . e($user['display_name']) : 'مرتب‌شده بر اساس تازگی' ?></span></div>
</section>
<section class="catalog-section page-shell catalog-page-section">
    <?php if ($items): ?>
        <div class="item-grid">
            <?php foreach ($items as $item): require APP_ROOT . '/app/Views/partials/item-card.php'; endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('grid') ?></span>
            <div><span class="eyebrow">قفسه در حال آماده‌شدن</span><h2>هنوز موردی برای نمایش نیست.</h2><p>وقتی آیتمی منتشر شود یا دسترسی خصوصی برای شما فعال شود، همین‌جا می‌بینیدش.</p></div>
            <?php if (!$user): ?><a class="button button-outline" href="<?= e(app_url('/login')) ?>">ورود دعوت‌شدگان</a><?php endif; ?>
        </div>
    <?php endif; ?>
</section>
