<?php
$kindFilter = $kindFilter ?? 'all';
$categoryFilter = $categoryFilter ?? '';
$categories = $categories ?? [];
$isAnnouncementList = $categoryFilter === \App\Support\ContentCatalog::ANNOUNCEMENTS_CATEGORY;
$kindOptions = ['all' => 'همهٔ بخش‌ها', 'app' => 'اپلیکیشن‌ها', 'content' => 'آموزش‌ها و محتوا'];
$hasActiveFilter = $kindFilter !== 'all' || $categoryFilter !== '';
if ($isAnnouncementList) {
    $pageTitle = 'اطلاعیه‌های آموزشی';
    $catalogTagline = 'نتایج و فایل‌های کلاس، یک‌جا.';
    $catalogDescription = 'اطلاعیه‌ها و فایل‌های مربوط به کلاس‌ها را اینجا پیدا کنید. بعضی موارد عمومی‌اند و بعضی فقط برای افراد دارای دسترسی نمایش داده می‌شوند.';
} elseif ($kindFilter === 'content') {
    $pageTitle = 'آموزش‌ها و ویدئوها';
    $catalogTagline = 'یادگیری، مرتب‌شده بر اساس موضوع.';
    $catalogDescription = 'ویدئوهای آپارات و مطالب آموزشی را بر اساس موضوع‌هایی مثل Word و Excel پیدا کنید.';
} elseif ($kindFilter === 'app') {
    $pageTitle = 'اپلیکیشن‌ها و ابزارها';
    $catalogTagline = 'ساخته‌ها و راه‌حل‌های کاربردی.';
    $catalogDescription = 'برنامه‌ها و ابزارهای ساخته‌شده را ببینید؛ دسترسی هر مورد با برچسب عمومی یا محدود مشخص شده است.';
} else {
    $pageTitle = 'همهٔ بخش‌ها';
    $catalogTagline = 'هرکدام جای خودشان.';
    $catalogDescription = 'آموزش‌ها، اطلاعیه‌ها و اپلیکیشن‌ها را یکجا مرور کنید یا از فیلتر نوع و دسته‌بندی کمک بگیرید.';
}
?>
<section class="catalog-hero page-shell">
    <span class="eyebrow-line"><span class="live-dot"></span>کتابخانهٔ شخصی</span>
    <div class="catalog-title-row"><h1><?= e($pageTitle) ?><br><span><?= e($catalogTagline) ?></span></h1><p><?= e($catalogDescription) ?></p></div>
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
                <h2><?= $isAnnouncementList ? 'هنوز اطلاعیه‌ای برای نمایش نیست.' : ($hasActiveFilter ? 'موردی با این فیلتر پیدا نشد.' : 'هنوز موردی برای نمایش نیست.') ?></h2>
                <p><?= $isAnnouncementList ? 'وقتی اطلاعیه‌ای با این دسته‌بندی منتشر شود و دسترسی‌اش برای شما مجاز باشد، اینجا می‌بینیدش.' : ($hasActiveFilter ? 'دسته یا نوع دیگری را انتخاب کنید.' : 'وقتی آیتمی منتشر شود یا دسترسی خصوصی برای شما فعال شود، همین‌جا می‌بینیدش.') ?></p>
            </div>
            <?php if ($hasActiveFilter): ?><a class="button button-outline" href="<?= e(app_url('/apps')) ?>">پاک‌کردن فیلتر</a><?php elseif (!$user): ?><a class="button button-outline" href="<?= e(app_url('/login')) ?>">ورود دعوت‌شدگان</a><?php endif; ?>
        </div>
    <?php endif; ?>
</section>
