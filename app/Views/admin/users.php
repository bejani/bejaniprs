<?php
$pageTitle = 'کاربران';
$form = $editing ?? ['id' => '', 'username' => '', 'display_name' => '', 'is_active' => 1];
$selected = array_map('intval', $assignedIds ?? []);
?>
<section class="admin-page-heading"><div><span class="section-index">حساب‌های دعوتی</span><h1><?= $editing ? 'ویرایش دسترسی کاربر' : 'مدیریت کاربران' ?></h1><p>برای هر فرد حساب جدا بسازید و فقط موارد موردنیازش را مشخص کنید.</p></div></section>
<div class="admin-content-grid users-layout">
    <section class="admin-panel editor-panel">
        <div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'حساب موجود' : 'حساب تازه' ?></span><h2><?= $editing ? e($form['display_name']) : 'دعوت یک کاربر' ?></h2></div><?php if ($editing): ?><a class="tiny-link" href="<?= e(app_url('/admin/users')) ?>">لغو ویرایش</a><?php endif; ?></div>
        <form action="<?= e(app_url('/admin/users')) ?>" method="post" class="form-stack admin-form">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">
            <label for="display_name">نام نمایشی</label><input id="display_name" name="display_name" required maxlength="120" value="<?= e($form['display_name'] ?? '') ?>">
            <label for="username">نام کاربری (انگلیسی)</label><input id="username" name="username" required maxlength="40" autocapitalize="none" dir="ltr" value="<?= e($form['username'] ?? '') ?>">
            <label for="password"><?= $editing ? 'رمز تازه (اختیاری)' : 'رمز عبور' ?></label><input id="password" name="password" type="password" <?= $editing ? '' : 'required' ?> minlength="12" maxlength="200" autocomplete="new-password"><small class="field-note">حداقل ۱۲ نویسه. برای امنیت، رمز را از مسیر امن به کاربر بدهید.</small>
            <?php if ($editing): ?><label class="check-label"><input type="checkbox" name="is_active" value="1" <?= !empty($form['is_active']) ? 'checked' : '' ?>> حساب فعال باشد</label><?php endif; ?>
            <fieldset class="permission-fieldset"><legend>موارد خصوصیِ مجاز</legend>
                <?php if ($privateItems): foreach ($privateItems as $item): ?><label class="permission-option"><input type="checkbox" name="item_ids[]" value="<?= (int) $item['id'] ?>" <?= in_array((int) $item['id'], $selected, true) ? 'checked' : '' ?>><span><strong><?= e($item['title']) ?></strong><small><?= $item['kind'] === 'content' ? 'محتوا' : 'اپلیکیشن' ?> · <?= $item['status'] === 'published' ? 'منتشرشده' : 'پیش‌نویس' ?></small></span></label><?php endforeach; else: ?><p class="muted-note">هنوز آیتم خصوصی نساخته‌اید.</p><?php endif; ?>
            </fieldset>
            <button class="button button-primary" type="submit" name="action" value="save"><?= $editing ? 'ذخیرهٔ تغییرات' : 'ساخت کاربر و ذخیرهٔ دسترسی‌ها' ?></button>
        </form>
    </section>
    <section class="admin-panel list-panel">
        <div class="panel-heading"><div><span class="eyebrow">دعوت‌شدگان</span><h2>حساب‌های کاربری</h2></div><span class="count-badge"><?= count($users) ?></span></div>
        <?php if ($users): ?><div class="admin-list">
            <?php foreach ($users as $person): ?><article class="admin-list-item"><div class="admin-list-main"><span class="status-dot <?= $person['is_active'] ? 'is-active' : 'is-inactive' ?>"></span><h3><a href="<?= e(app_url('/admin/users')) ?>?id=<?= (int) $person['id'] ?>"><?= e($person['display_name']) ?></a></h3><p>@<?= e($person['username']) ?> · <?= $person['is_active'] ? 'فعال' : 'غیرفعال' ?></p></div>
                <?php if ($person['is_active']): ?><form action="<?= e(app_url('/admin/users')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $person['id'] ?>"><button class="tiny-danger" type="submit" name="action" value="deactivate">غیرفعال‌سازی</button></form><?php endif; ?>
            </article><?php endforeach; ?>
        </div><?php else: ?><div class="admin-empty"><span><?= icon('user') ?></span><p>هنوز حساب دعوت‌شده‌ای ساخته نشده است.</p></div><?php endif; ?>
    </section>
</div>
