<?php
$pageTitle = 'اپ‌ها و محتوا';
$kindFilter = $kindFilter ?? 'all';
$categoryFilter = $categoryFilter ?? '';
$categories = $categories ?? [];
$kindOptions = ['all' => 'همه', 'app' => 'اپلیکیشن‌ها', 'content' => 'محتوا'];
$hasActiveFilter = $kindFilter !== 'all' || $categoryFilter !== '';
?>
<section class="catalog-hero page-shell">
    <span class="eyebrow-line"><span class="live-dot"></span>کتابخانهٔ شخصی</span>
    <div class="catalog-title-row"><h1>اپ‌ها و محتوا،<br><span>هر کدام جای خودشان.</span></h1><p>چیزهایی که ساخته یا آماده کرده‌ام؛ عمومی برای همه، یا خصوصی برای کسانی که دسترسی گرفته‌اند.</p></div>
    <div class="catalog-meta"><span><?= count($items) ?> مورد قابل مشاهده</span><span class="meta-divider"></span><span><?= $user ? 'سلام، ' . e($user['display_name']) : 'مرتب‌شده بر اساس تازگی' ?></span></div>
</section>
<section class="catalog-section page-shell catalog-page-section">
    <div class="catalog-controls">
        <nav class="catalog-kind-filters" aria-label="فیلتر نوع آیتم">
            <?php foreach ($kindOptions as $kindValue => $kindLabel): ?>
                <?php $kindUrl = app_url('/apps') . ($kindValue === 'all' ? '' : '?kind=' . rawurlencode($kindValue)); ?>
                <a class="catalog-kind-filter <?= $kindFilter === $kindValue ? 'is-active' : '' ?>" href="<?= e($kindUrl) ?>" <?= $kindFilter === $kindValue ? 'aria-current="page"' : '' ?>><?= e($kindLabel) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($categories && $kindFilter !== 'app'): ?>
            <form class="catalog-category-form" action="<?= e(app_url('/apps')) ?>" method="get">
                <input type="hidden" name="kind" value="content">
                <label for="category-filter">دسته‌بندی محتوا</label>
                <select id="category-filter" name="category">
                    <option value="">همهٔ دسته‌ها</option>
                    <?php foreach ($categories as $categoryOption): ?>
                        <option value="<?= e($categoryOption) ?>" <?= $categoryFilter === $categoryOption ? 'selected' : '' ?>><?= e($categoryOption) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="button button-outline" type="submit">نمایش</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if ($items): ?>
        <div class="item-grid">
            <?php foreach ($items as $item): require APP_ROOT . '/app/Views/partials/item-card.php'; endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('grid') ?></span>
            <div>
                <span class="eyebrow"><?= $hasActiveFilter ? 'بدون نتیجه' : 'قفسه در حال آماده‌شدن' ?></span>
                <h2><?= $hasActiveFilter ? 'موردی با این فیلتر پیدا نشد.' : 'هنوز موردی برای نمایش نیست.' ?></h2>
                <p><?= $hasActiveFilter ? 'دسته یا نوع دیگری را انتخاب کنید.' : 'وقتی آیتمی منتشر شود یا دسترسی خصوصی برای شما فعال شود، همین‌جا می‌بینیدش.' ?></p>
            </div>
            <?php if ($hasActiveFilter): ?><a class="button button-outline" href="<?= e(app_url('/apps')) ?>">پاک‌کردن فیلتر</a><?php elseif (!$user): ?><a class="button button-outline" href="<?= e(app_url('/login')) ?>">ورود دعوت‌شدگان</a><?php endif; ?>
        </div>
    <?php endif; ?>
</section>
