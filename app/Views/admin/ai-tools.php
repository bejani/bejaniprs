<?php
$pageTitle = 'مدیریت ابزارهای هوش مصنوعی';
$form = $editing ?? [
    'id' => 0, 'section_key' => 'shared', 'category' => '', 'title' => '', 'description' => '',
    'tip_label' => '', 'tip' => '', 'note_label' => '', 'note' => '', 'details' => '',
    'prompt_heading' => '', 'prompt_hint' => '', 'prompt' => '', 'links' => [],
    'accent' => 'violet', 'sort_order' => 0, 'is_active' => 1,
];
$linksText = implode("\n", array_map(
    static fn (array $link): string => (string) ($link['label'] ?? '') . ' | ' . (string) ($link['url'] ?? ''),
    $form['links'] ?? [],
));
?>
<section class="admin-page-heading">
    <div><span class="section-index">مدیریت محتوای آموزشی</span><h1><?= $editing ? 'ویرایش ابزار' : 'راهنمای هوش مصنوعی هنرستان' ?></h1><p>کارت‌ها را اضافه یا ویرایش کنید؛ ابزار غیرفعال در صفحهٔ عمومی نمایش داده نمی‌شود.</p></div>
    <div class="ai-tool-page-actions">
        <a class="button button-primary" href="<?= e(app_url('/admin/ai-tools')) ?>#ai-tool-form">افزودن ابزار جدید</a>
        <a class="button button-quiet" href="<?= e(app_url('/ai-tools')) ?>">دیدن صفحهٔ عمومی <?= icon('arrow') ?></a>
    </div>
</section>
<div class="admin-content-grid ai-tool-admin-grid">
    <section id="ai-tool-form" class="admin-panel editor-panel">
        <div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'ویرایش کارت' : 'کارت تازه' ?></span><h2><?= $editing ? e($form['title']) : 'افزودن ابزار یا راهنما' ?></h2></div><?php if ($editing): ?><a class="tiny-link" href="<?= e(app_url('/admin/ai-tools')) ?>">لغو ویرایش</a><?php endif; ?></div>
        <p class="field-note ai-tool-admin-note">متن‌ها به‌صورت ساده ذخیره می‌شوند و در سایت با امن‌سازی نمایش داده می‌شوند. برای پیوندها، هر خط را به‌شکل «عنوان | https://نشانی» بنویسید؛ پیوند داخلی مثل «جزوه‌ها | /apps?kind=content» هم پذیرفته است.</p>
        <form action="<?= e(app_url('/admin/ai-tools')) ?>" method="post" class="form-stack admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">
            <div class="form-row">
                <div><label for="section_key">بخش</label><select id="section_key" name="section_key" required><?php foreach ($sectionLabels as $key => $label): ?><option value="<?= e($key) ?>" <?= ($form['section_key'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
                <div><label for="category">برچسب کارت</label><input id="category" name="category" required maxlength="120" value="<?= e($form['category'] ?? '') ?>" placeholder="مثلاً جست‌وجو با منبع"></div>
            </div>
            <label for="title">عنوان ابزار یا راهنما</label><input id="title" name="title" required maxlength="180" value="<?= e($form['title'] ?? '') ?>">
            <label for="description">توضیح اصلی</label><textarea id="description" name="description" rows="4" maxlength="6000" required><?= e($form['description'] ?? '') ?></textarea>
            <div class="form-row">
                <div><label for="tip_label">عنوان پیشنهاد تمرین (اختیاری)</label><input id="tip_label" name="tip_label" maxlength="80" value="<?= e($form['tip_label'] ?? '') ?>" placeholder="مثلاً تمرین"></div>
                <div><label for="tip">پیشنهاد یا روش تمرین (اختیاری)</label><textarea id="tip" name="tip" rows="3" maxlength="3000"><?= e($form['tip'] ?? '') ?></textarea></div>
            </div>
            <div class="form-row">
                <div><label for="note_label">عنوان نکته (اختیاری)</label><input id="note_label" name="note_label" maxlength="80" value="<?= e($form['note_label'] ?? '') ?>" placeholder="مثلاً نکتهٔ مهم"></div>
                <div><label for="note">نکته یا هشدار (اختیاری)</label><textarea id="note" name="note" rows="3" maxlength="3000"><?= e($form['note'] ?? '') ?></textarea></div>
            </div>
            <label for="details">نکته‌های فهرستی (اختیاری؛ هر مورد در یک خط)</label><textarea id="details" name="details" rows="4" maxlength="6000" placeholder="هر مورد را در خط جداگانه بنویسید."><?= e($form['details'] ?? '') ?></textarea>
            <div class="form-row">
                <div><label for="prompt_heading">عنوان جعبهٔ پرامپت (اختیاری)</label><input id="prompt_heading" name="prompt_heading" maxlength="160" value="<?= e($form['prompt_heading'] ?? '') ?>"></div>
                <div><label for="prompt_hint">توضیح کوتاه کنار عنوان (اختیاری)</label><input id="prompt_hint" name="prompt_hint" maxlength="240" value="<?= e($form['prompt_hint'] ?? '') ?>"></div>
            </div>
            <label for="prompt">پرامپت نمونه (اختیاری)</label><textarea id="prompt" name="prompt" rows="8" maxlength="20000" dir="auto" placeholder="اگر پر شود، در کارت به‌صورت متن قابل‌کپی نمایش می‌یابد."><?= e($form['prompt'] ?? '') ?></textarea>
            <label for="links_text">پیوندها (اختیاری؛ هر خط: عنوان | نشانی)</label><textarea id="links_text" name="links_text" rows="4" maxlength="12000" dir="auto" placeholder="ChatGPT | https://chatgpt.com/"><?= e($linksText) ?></textarea>
            <div class="form-row">
                <div><label for="accent">رنگ کارت</label><select id="accent" name="accent"><?php foreach (['violet' => 'بنفش', 'blue' => 'آبی', 'coral' => 'مرجانی', 'lime' => 'لیمویی'] as $key => $label): ?><option value="<?= e($key) ?>" <?= ($form['accent'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
                <div><label for="sort_order">ترتیب در بخش (عدد کوچک‌تر زودتر نمایش داده می‌شود)</label><input id="sort_order" type="number" name="sort_order" min="0" max="9999" value="<?= (int) ($form['sort_order'] ?? 0) ?>"></div>
            </div>
            <label class="check-label"><input type="checkbox" name="is_active" value="1" <?= !empty($form['is_active']) ? 'checked' : '' ?>> نمایش در صفحهٔ عمومی</label>
            <div class="form-actions"><button class="button button-primary" type="submit" name="action" value="save"><?= $editing ? 'ذخیرهٔ تغییرات' : 'افزودن ابزار جدید' ?></button></div>
        </form>
        <?php if ($editing): ?>
            <form action="<?= e(app_url('/admin/ai-tools')) ?>" method="post" class="ai-tool-delete-form" data-confirm-submit="این کارت برای همیشه از فهرست ابزارها حذف شود؟">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                <button class="button button-danger" type="submit" name="action" value="delete">حذف دائمی این کارت</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="admin-panel list-panel">
        <div class="panel-heading"><div><span class="eyebrow">موجودی راهنما</span><h2>ابزارهای ثبت‌شده</h2></div><span class="count-badge"><?= count($tools) ?></span></div>
        <?php if ($tools): ?><div class="admin-list">
            <?php foreach ($tools as $tool): ?>
                <article class="admin-list-item ai-tool-admin-item">
                    <div class="admin-list-main"><span class="kind-pill"><?= e($sectionLabels[$tool['section_key']] ?? $tool['section_key']) ?> · <?= e($tool['category']) ?></span><h3><a href="<?= e(app_url('/admin/ai-tools')) ?>?id=<?= (int) $tool['id'] ?>"><?= e($tool['title']) ?></a></h3><p>ترتیب <?= (int) $tool['sort_order'] ?> · <?= !empty($tool['is_active']) ? 'نمایش داده می‌شود' : 'پنهان از صفحهٔ عمومی' ?></p></div>
                    <a class="tiny-link ai-tool-edit-link" href="<?= e(app_url('/admin/ai-tools')) ?>?id=<?= (int) $tool['id'] ?>">ویرایش</a>
                </article>
            <?php endforeach; ?>
        </div><?php else: ?><div class="admin-empty"><span>✳</span><p>هنوز کارتی ثبت نشده است؛ از فرم این صفحه یک ابزار اضافه کنید.</p></div><?php endif; ?>
    </section>
</div>
