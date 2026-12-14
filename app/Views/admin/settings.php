<?php $pageTitle = 'معرفی سایت'; ?>
<section class="admin-page-heading"><div><span class="section-index">هویت شخصی</span><h1>مشخصات سایت</h1><p>این متن‌ها در صفحهٔ اصلی و معرفی نمایش داده می‌شوند. راه ارتباطی را فقط در صورت تمایل پر کنید.</p></div></section>
<section class="admin-panel settings-panel">
    <form action="<?= e(app_url('/admin/settings')) ?>" method="post" enctype="multipart/form-data" class="form-stack settings-form" data-upload-progress-form data-upload-save-label="ذخیرهٔ معرفی">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="form-row"><div><label for="owner_name">نام نمایشی</label><input id="owner_name" name="owner_name" required maxlength="120" value="<?= e($settings['owner_name'] ?? '') ?>"></div><div><label for="site_title">عنوان سایت</label><input id="site_title" name="site_title" required maxlength="180" value="<?= e($settings['site_title'] ?? '') ?>"></div></div>
        <div class="settings-photo-control">
            <div class="settings-photo-preview" aria-label="پیش‌نمایش عکس معرفی">
                <?php if (!empty($settings['profile_image'])): ?><img src="<?= e(app_url('/profile-image')) ?>" alt="عکس <?= e($settings['owner_name'] ?? '') ?>">
                <?php else: ?><span aria-hidden="true">ب<span>.</span></span><?php endif; ?>
            </div>
            <div class="settings-photo-fields">
                <label for="profile_image">عکس صفحهٔ معرفی</label>
                <input id="profile_image" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp" data-upload-progress-file>
                <small class="field-note">JPG، PNG یا WebP؛ حداکثر ۵ مگابایت. اگر عکس تازه انتخاب نکنید، عکس فعلی حفظ می‌شود.</small>
                <?php if (!empty($settings['profile_image'])): ?><label class="check-label settings-photo-remove"><input type="checkbox" name="remove_profile_image" value="1"> حذف عکس فعلی</label><?php endif; ?>
            </div>
        </div>
        <div class="upload-progress" data-upload-progress hidden aria-live="polite">
            <div class="upload-progress-heading"><strong data-upload-progress-status>فایل انتخاب شد.</strong><span data-upload-progress-percent>۰٪</span></div>
            <progress class="upload-progress-track" max="100" value="0" data-upload-progress-bar>0%</progress>
            <p class="upload-progress-details" data-upload-progress-details></p>
        </div>
        <label for="eyebrow">برچسب کوتاه</label><input id="eyebrow" name="eyebrow" maxlength="120" value="<?= e($settings['eyebrow'] ?? '') ?>">
        <label for="headline">تیتر اصلی</label><input id="headline" name="headline" required maxlength="220" value="<?= e($settings['headline'] ?? '') ?>">
        <label for="intro">معرفی کوتاه</label><textarea id="intro" name="intro" rows="3" maxlength="3000"><?= e($settings['intro'] ?? '') ?></textarea>
        <label for="about">متن صفحهٔ معرفی</label><textarea id="about" name="about" rows="5" maxlength="3000"><?= e($settings['about'] ?? '') ?></textarea>
        <div class="form-row"><div><label for="location">موقعیت (اختیاری)</label><input id="location" name="location" maxlength="180" value="<?= e($settings['location'] ?? '') ?>"></div><div><label for="email">ایمیل (اختیاری)</label><input id="email" name="email" type="email" maxlength="254" dir="ltr" value="<?= e($settings['email'] ?? '') ?>"></div></div>
        <div class="form-row"><div><label for="github">GitHub (HTTPS)</label><input id="github" name="github" type="url" maxlength="500" dir="ltr" value="<?= e($settings['github'] ?? '') ?>"></div><div><label for="linkedin">LinkedIn (HTTPS)</label><input id="linkedin" name="linkedin" type="url" maxlength="500" dir="ltr" value="<?= e($settings['linkedin'] ?? '') ?>"></div></div>
        <label for="website">وب‌سایت شخصی (HTTPS)</label><input id="website" name="website" type="url" maxlength="500" dir="ltr" value="<?= e($settings['website'] ?? '') ?>">
        <div class="form-actions"><button class="button button-primary" type="submit">ذخیرهٔ معرفی</button></div>
    </form>
</section>
