<?php
$pageTitle = 'اپ‌ها و محتوا';
$form = $editing ?? ['id' => '', 'kind' => 'app', 'title' => '', 'slug' => '', 'summary' => '', 'body' => '', 'category' => '', 'aparat_video_id' => null, 'accent' => 'violet', 'card_badge' => null, 'visibility' => 'public', 'status' => 'draft', 'featured' => 0, 'file_key' => null, 'original_name' => null];
$categories = $categories ?? [];
$filters = $filters ?? ['search' => '', 'kind' => '', 'status' => '', 'visibility' => '', 'category' => ''];
$total = (int) ($total ?? count($items));
$page = (int) ($page ?? 1);
$pages = max(1, (int) ($pages ?? 1));
$filterQuery = [];
foreach (['kind', 'status', 'visibility', 'category'] as $filterKey) {
    if ($filters[$filterKey] !== '') {
        $filterQuery[$filterKey] = $filters[$filterKey];
    }
}
if ($filters['search'] !== '') {
    $filterQuery['q'] = $filters['search'];
}
$makeListUrl = static function (int $targetPage) use ($filterQuery): string {
    $query = $filterQuery;
    if ($targetPage > 1) {
        $query['page'] = $targetPage;
    }
    return app_url('/admin/items') . ($query === [] ? '' : '?' . http_build_query($query));
};
$editQuery = $filterQuery === [] ? '' : '&' . http_build_query($filterQuery);
?>
<section class="admin-page-heading"><div><span class="section-index">مدیریت محتوا</span><h1><?= $editing ? 'ویرایش آیتم' : 'قفسهٔ اپ‌ها و محتوا' ?></h1><p>هر آیتم می‌تواند عمومی یا خصوصی باشد؛ فایل‌ها فقط پس از بررسی مجوز دانلود می‌شوند.</p></div></section>
<div class="admin-content-grid">
    <section class="admin-panel editor-panel">
        <div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'ویرایش' : 'مورد تازه' ?></span><h2><?= $editing ? e($form['title']) : 'ساخت آیتم تازه' ?></h2></div><?php if ($editing): ?><a class="tiny-link" href="<?= e(app_url('/admin/items')) ?>">لغو ویرایش</a><?php endif; ?></div>
        <form action="<?= e(app_url('/admin/items')) ?>" method="post" enctype="multipart/form-data" class="form-stack admin-form" data-upload-progress-form>
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">
            <div class="form-row"><div><label for="kind">نوع</label><select id="kind" name="kind"><option value="app" <?= ($form['kind'] ?? '') === 'app' ? 'selected' : '' ?>>اپلیکیشن</option><option value="content" <?= ($form['kind'] ?? '') === 'content' ? 'selected' : '' ?>>محتوا</option></select></div><div><label for="visibility">دسترسی</label><select id="visibility" name="visibility"><option value="public" <?= ($form['visibility'] ?? '') === 'public' ? 'selected' : '' ?>>عمومی؛ همه</option><option value="private" <?= ($form['visibility'] ?? '') === 'private' ? 'selected' : '' ?>>خصوصی؛ با مجوز</option></select></div></div>
            <label for="title">عنوان</label><input id="title" name="title" required maxlength="140" value="<?= e($form['title'] ?? '') ?>">
            <label for="slug">نشانی کوتاه (حروف انگلیسی/عدد/خط تیره)</label><input id="slug" name="slug" maxlength="110" dir="ltr" placeholder="مثلاً daily-notes" value="<?= e($form['slug'] ?? '') ?>">
            <label for="summary">خلاصه</label><textarea id="summary" name="summary" rows="2" maxlength="280"><?= e($form['summary'] ?? '') ?></textarea>
            <label for="body">توضیحات</label><textarea id="body" name="body" rows="6" maxlength="20000" placeholder="متن ساده؛ HTML اجرا نمی‌شود."><?= e($form['body'] ?? '') ?></textarea>
            <label for="card_badge">نشان کارت (اختیاری)</label><input id="card_badge" name="card_badge" maxlength="40" value="<?= e($form['card_badge'] ?? '') ?>" placeholder="مثلاً Word، PDF یا AI"><small class="field-note">یک حرف یا کلمهٔ کوتاه مرتبط با آیتم که در بالای کارت نمایش داده می‌شود. اگر خالی بماند، نشان پیش‌فرض نمایش داده خواهد شد.</small>
            <div class="form-row"><div><label for="category">دسته‌بندی</label><input id="category" name="category" list="content-category-options" maxlength="80" value="<?= e($form['category'] ?? '') ?>"><datalist id="content-category-options"><?php foreach ($categories as $categoryOption): ?><option value="<?= e($categoryOption) ?>"><?php endforeach; ?><option value="<?= e(\App\Support\ContentCatalog::ANNOUNCEMENTS_CATEGORY) ?>"></datalist><small class="field-note">برای ویدئوها موضوعی مثل «Word» یا «Excel» بنویسید؛ برای نتایج و خبرهای کلاس، دستهٔ «اطلاعیه‌های آموزشی» را انتخاب کنید.</small></div><div><label for="accent">رنگ کارت</label><select id="accent" name="accent"><?php foreach (['violet' => 'بنفش', 'coral' => 'مرجانی', 'lime' => 'لیمویی', 'blue' => 'آبی', 'teal' => 'فیروزه‌ای', 'orange' => 'نارنجی', 'pink' => 'صورتی', 'emerald' => 'سبز زمردی', 'amber' => 'کهربایی', 'slate' => 'خاکستری آبی'] as $key => $label): ?><option value="<?= e($key) ?>" <?= ($form['accent'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div></div>
            <label for="aparat_url">لینک ویدئوی آپارات (اختیاری)</label><input id="aparat_url" name="aparat_url" type="url" inputmode="url" maxlength="2048" dir="ltr" placeholder="https://www.aparat.com/v/..." value="<?= e(\App\Support\AparatVideo::watchUrl((string) ($form['aparat_video_id'] ?? '')) ?? '') ?>"><small class="field-note">فقط برای آیتم «محتوا». لینک صفحهٔ ویدئو یا نشانی src از کد Embed آپارات را وارد کنید؛ پلیر در صفحهٔ آیتم ساخته می‌شود.</small>
            <label for="attachment">فایل قابل‌اشتراک (اختیاری)</label><input id="attachment" name="attachment" type="file" accept=".apk,.ipa,.zip,.pdf,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.txt,.md,.csv,.json" data-upload-progress-file><small class="field-note">PDF، پاورپوینت (PPT/PPTX)، فایل اکسل (XLS/XLSX)، تصویر و فرمت‌های پشتیبانی‌شدهٔ دیگر؛ حداکثر <?= (int) app_env('APP_MAX_UPLOAD_MB', '20') ?> مگابایت. فایل روی storage محلی یا bucket خصوصی، مطابق FILE_STORAGE ذخیره می‌شود و دریافت آن همیشه از مسیر کنترل‌شدهٔ سایت است. برای اشتراک‌گذاری مستقل، نوع آیتم را «محتوا» انتخاب کنید.</small>
            <section class="upload-progress" data-upload-progress hidden aria-live="polite" aria-atomic="true">
                <div class="upload-progress-heading"><strong data-upload-progress-status>آمادهٔ بارگذاری</strong><span data-upload-progress-percent>۰٪</span></div>
                <progress class="upload-progress-track" data-upload-progress-bar max="100" value="0" aria-label="درصد پیشرفت ارسال فایل"></progress>
                <p class="upload-progress-details" data-upload-progress-details></p>
            </section>
            <?php if (!empty($form['original_name'])): ?><p class="current-file">فایل فعلی: <a href="<?= e(app_url('/download/' . (int) $form['id'])) ?>"><?= e($form['original_name']) ?></a></p><?php endif; ?>
            <div class="form-row"><div><label for="status">وضعیت</label><select id="status" name="status"><option value="draft" <?= ($form['status'] ?? '') === 'draft' ? 'selected' : '' ?>>پیش‌نویس</option><option value="published" <?= ($form['status'] ?? '') === 'published' ? 'selected' : '' ?>>منتشرشده</option></select></div><label class="check-label"><input type="checkbox" name="featured" value="1" <?= !empty($form['featured']) ? 'checked' : '' ?>> نمایش در اولویت</label></div>
            <div class="form-actions"><button class="button button-primary" type="submit" name="action" value="save">ذخیرهٔ آیتم</button><?php if ($editing): ?><button class="button button-danger" type="submit" name="action" value="delete">حذف آیتم</button><?php endif; ?></div>
        </form>
    </section>
    <section class="admin-panel list-panel">
        <div class="panel-heading"><div><span class="eyebrow">موجودی</span><h2>آیتم‌های ثبت‌شده</h2></div><span class="count-badge"><?= number_format($total) ?></span></div>
        <form class="moderation-filters items-filters" action="<?= e(app_url('/admin/items')) ?>" method="get">
            <div class="items-filter-grid">
                <label for="items-search">جستجو<input id="items-search" name="q" type="search" value="<?= e($filters['search']) ?>" maxlength="100" placeholder="عنوان، نشانی، خلاصه یا دسته‌بندی"></label>
                <label for="items-kind">نوع<select id="items-kind" name="kind"><option value="">همهٔ انواع</option><option value="app" <?= $filters['kind'] === 'app' ? 'selected' : '' ?>>اپلیکیشن</option><option value="content" <?= $filters['kind'] === 'content' ? 'selected' : '' ?>>محتوا</option></select></label>
                <label for="items-status">وضعیت<select id="items-status" name="status"><option value="">همهٔ وضعیت‌ها</option><option value="published" <?= $filters['status'] === 'published' ? 'selected' : '' ?>>منتشرشده</option><option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>پیش‌نویس</option></select></label>
                <label for="items-visibility">دسترسی<select id="items-visibility" name="visibility"><option value="">همهٔ دسترسی‌ها</option><option value="public" <?= $filters['visibility'] === 'public' ? 'selected' : '' ?>>عمومی</option><option value="private" <?= $filters['visibility'] === 'private' ? 'selected' : '' ?>>خصوصی</option></select></label>
                <label for="items-category">دسته‌بندی<select id="items-category" name="category"><option value="">همهٔ دسته‌بندی‌ها</option><?php foreach ($categories as $categoryOption): ?><option value="<?= e($categoryOption) ?>" <?= $filters['category'] === $categoryOption ? 'selected' : '' ?>><?= e($categoryOption) ?></option><?php endforeach; ?></select></label>
            </div>
            <div class="activity-filter-actions"><button class="button button-primary" type="submit">اعمال فیلتر</button><a class="tiny-link" href="<?= e(app_url('/admin/items')) ?>">پاک‌کردن فیلترها</a></div>
        </form>
        <div class="moderation-list-heading"><strong><?= number_format($total) ?> آیتم</strong><span>صفحهٔ <?= $page ?> از <?= $pages ?></span></div>
        <?php if ($items): ?><div class="admin-list">
            <?php foreach ($items as $item): ?>
                <article class="admin-list-item">
                    <div class="admin-list-main"><span class="kind-pill"><?= $item['kind'] === 'content' ? 'محتوا' : 'اپلیکیشن' ?></span><h3><a href="<?= e(app_url('/admin/items')) ?>?id=<?= (int) $item['id'] ?><?= e($editQuery) ?>"><?= e($item['title']) ?></a></h3><p><?= e($item['slug']) ?> · <?= e($item['visibility'] === 'private' ? 'خصوصی' : 'عمومی') ?> · <?= e($item['status'] === 'published' ? 'منتشرشده' : 'پیش‌نویس') ?></p></div>
                    <div class="admin-list-metrics">
                        <span class="view-count" aria-label="<?= e(number_format((int) ($item['view_count'] ?? 0))) ?> بازدید"><?= icon('eye') ?> <span><?= e(number_format((int) ($item['view_count'] ?? 0))) ?></span> <span>بازدید</span></span>
                        <span class="grant-count"><?= (int) $item['grant_count'] ?> دسترسی</span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div><?php else: ?><div class="admin-empty"><span>✳</span><p><?= $total > 0 ? 'آیتمی با این جستجو یا فیلتر پیدا نشد.' : 'اولین اپ یا محتوایت را از فرم کناری اضافه کن.' ?></p></div><?php endif; ?>
        <?php if ($pages > 1): ?><nav class="activity-pagination" aria-label="صفحه‌های آیتم‌ها">
            <?php if ($page > 1): ?><a href="<?= e($makeListUrl($page - 1)) ?>">صفحهٔ قبل</a><?php endif; ?>
            <?php for ($number = max(1, $page - 2); $number <= min($pages, $page + 2); $number++): ?><a href="<?= e($makeListUrl($number)) ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a><?php endfor; ?>
            <?php if ($page < $pages): ?><a href="<?= e($makeListUrl($page + 1)) ?>">صفحهٔ بعد</a><?php endif; ?>
        </nav><?php endif; ?>
    </section>
</div>
