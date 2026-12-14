<?php
$pageTitle = 'گزارش بازدیدها';
$eventLabels = ['view' => 'بازدید صفحه', 'download' => 'درخواست دانلود'];
$filterQuery = [];
if ($eventType !== '') {
    $filterQuery['type'] = $eventType;
}
if ($itemId > 0) {
    $filterQuery['item'] = $itemId;
}
$paginationUrl = static function (int $targetPage) use ($filterQuery): string {
    return app_url('/admin/activity') . '?' . http_build_query($filterQuery + ['page' => $targetPage]);
};
?>
<section class="admin-page-heading">
    <div><span class="section-index">آمار داخلی</span><h1>گزارش بازدیدها و دریافت‌ها</h1><p>دسترسی‌های موفق به صفحهٔ جزئیات و درخواست‌های مجاز دریافت فایل در اینجا ثبت می‌شوند.</p></div>
</section>
<section class="admin-panel activity-panel">
    <form class="activity-filters" action="<?= e(app_url('/admin/activity')) ?>" method="get">
        <label>اپ یا محتوا
            <select name="item">
                <option value="">همهٔ موارد</option>
                <?php foreach ($items as $option): ?>
                    <option value="<?= (int) $option['id'] ?>" <?= $itemId === (int) $option['id'] ? 'selected' : '' ?>><?= e($option['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>نوع رویداد
            <select name="type">
                <option value="" <?= $eventType === '' ? 'selected' : '' ?>>همهٔ رویدادها</option>
                <option value="view" <?= $eventType === 'view' ? 'selected' : '' ?>>بازدید صفحه</option>
                <option value="download" <?= $eventType === 'download' ? 'selected' : '' ?>>درخواست دانلود</option>
            </select>
        </label>
        <div class="activity-filter-actions"><button class="button button-primary" type="submit">اعمال فیلتر</button><a class="button button-primary" href="<?= e(app_url('/admin/activity/export') . ($filterQuery === [] ? '' : '?' . http_build_query($filterQuery))) ?>">دانلود فایل Excel</a><a class="tiny-link" href="<?= e(app_url('/admin/activity')) ?>">پاک‌کردن فیلترها</a></div>
    </form>

    <p class="activity-export-note">خروجی شامل همهٔ رویدادهای مطابق فیلترهای بالا است، نه فقط صفحهٔ فعلی. فایل Excel با مرورگرها و صفحه‌گسترده‌های رایج باز می‌شود.</p>
    <p class="activity-privacy-note">برای همهٔ این رویدادها، IP و اطلاعات مرورگر ثبت می‌شود؛ برای اعضای واردشده، نام حساب هم ثبت می‌شود. IP به‌تنهایی هویت واقعی فرد را مشخص نمی‌کند. «درخواست دانلود» یعنی درخواست مجاز به مسیر دریافت رسیده؛ اتمام دانلود از فضای ابری قابل تأیید قطعی نیست.</p>
    <div class="activity-table-heading"><strong><?= number_format($total) ?> رویداد</strong><span>صفحهٔ <?= (int) $page ?> از <?= (int) $pages ?></span></div>
    <div class="activity-table-wrap">
        <table class="activity-table">
            <thead><tr><th scope="col">زمان</th><th scope="col">رویداد</th><th scope="col">اپ / محتوا</th><th scope="col">بازدیدکننده</th><th scope="col">IP</th><th scope="col">مرورگر</th></tr></thead>
            <tbody>
            <?php foreach ($events as $event): ?>
                <?php $time = strtotime((string) $event['created_at']); $label = $eventLabels[$event['event_type']] ?? 'رویداد'; ?>
                <tr>
                    <td><time datetime="<?= e($time ? date('c', $time) : '') ?>"><?= e($time ? date('Y/m/d H:i', $time) : (string) $event['created_at']) ?></time></td>
                    <td><span class="activity-event activity-event-<?= e($event['event_type']) ?>"><?= e($label) ?></span></td>
                    <td><strong><?= e($event['item_title_snapshot']) ?></strong><small class="activity-slug" dir="ltr"><?= e($event['item_slug_snapshot']) ?></small></td>
                    <td>
                        <?php if (!empty($event['account_username'])): ?>
                            <strong><?= e($event['account_display_name'] ?: $event['account_username']) ?></strong>
                            <small><?= e($event['account_username']) ?><?= !empty($event['account_role']) ? ' · ' . e($event['account_role'] === 'admin' ? 'مدیر' : 'عضو') : '' ?></small>
                        <?php else: ?>
                            <strong>مهمان</strong>
                        <?php endif; ?>
                    </td>
                    <td dir="ltr"><?= e($event['ip_address'] ?: 'نامشخص') ?></td>
                    <?php $agent = (string) $event['user_agent']; ?>
                    <td class="activity-agent" title="<?= e($agent) ?>" dir="ltr"><?= e($agent === '' ? 'نامشخص' : mb_strimwidth($agent, 0, 58, '…', 'UTF-8')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($events === []): ?><tr><td colspan="6" class="activity-empty">هنوز رویدادی برای این فیلتر ثبت نشده است.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="activity-pagination" aria-label="صفحه‌های گزارش">
            <?php if ($page > 1): ?><a href="<?= e($paginationUrl($page - 1)) ?>">صفحهٔ قبل</a><?php endif; ?>
            <?php for ($number = max(1, $page - 2); $number <= min($pages, $page + 2); $number++): ?>
                <a href="<?= e($paginationUrl($number)) ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= e((string) $number) ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><a href="<?= e($paginationUrl($page + 1)) ?>">صفحهٔ بعد</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
