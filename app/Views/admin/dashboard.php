<?php $pageTitle = 'نمای کلی'; ?>
<section class="admin-page-heading"><div><span class="section-index">فضای شخصی / مدیریت</span><h1>خوش آمدید، <?= e($user['display_name'] ?? '') ?>.</h1><p>از اینجا می‌توانید محتوا و مجوزهای دسترسی را کنترل کنید.</p></div><a class="button button-primary" href="<?= e(app_url('/admin/items')) ?>">ساخت آیتم تازه <?= icon('plus') ?></a></section>
<section class="stats-grid">
    <article class="stat-card stat-violet"><span>منتشرشده</span><strong><?= (int) $publishedCount ?></strong><small>آیتم عمومی یا خصوصی</small></article>
    <article class="stat-card stat-coral"><span>خصوصی</span><strong><?= (int) $privateCount ?></strong><small>با دسترسی انتخابی</small></article>
    <article class="stat-card stat-lime"><span>کاربران فعال</span><strong><?= (int) $userCount ?></strong><small>حساب‌های دعوت‌شده</small></article>
    <article class="stat-card stat-blue"><span>پیش‌نویس</span><strong><?= (int) $draftCount ?></strong><small>هنوز منتشر نشده</small></article>
</section>
<section class="admin-welcome-grid">
    <article class="admin-info-card"><span class="eyebrow">گام بعدی</span><h2>قفسه‌ات را پر کن.</h2><p>اپ یا محتوای تازه بساز، سطح دسترسی‌اش را تعیین کن و اگر لازم است فایل همراهش را بارگذاری کن. فایل‌ها از مسیر عمومی وب قابل دسترسی مستقیم نیستند.</p><a class="text-link" href="<?= e(app_url('/admin/items')) ?>">مدیریت اپ‌ها و محتوا <?= icon('arrow') ?></a></article>
    <article class="admin-info-card invite-card"><span class="eyebrow">برای افراد خاص</span><h2>دسترسی را دقیق بده.</h2><p>برای هر نفر حساب جدا بساز و فقط آیتم‌های خصوصی موردنیازش را انتخاب کن. ثبت‌نام عمومی خاموش است.</p><a class="text-link" href="<?= e(app_url('/admin/users')) ?>">مدیریت کاربران <?= icon('arrow') ?></a></article>
</section>
<section class="admin-backup-panel" aria-labelledby="database-backup-title">
    <div class="admin-backup-copy">
        <span class="eyebrow">پشتیبان‌گیری</span>
        <h2 id="database-backup-title">نسخهٔ پایگاه‌داده</h2>
        <p>فایل SQL شامل جدول‌ها و اطلاعات دیتابیس است. فایل‌های اپ‌ها و محتوا، از جمله فایل‌های Supabase، داخل این نسخه نیستند.</p>
        <p class="admin-backup-warning">این خروجی اطلاعات محرمانه و hash رمز حساب‌ها را دارد. آن را امن نگه دارید. import کردن SQL ممکن است جدول‌های مقصد را جایگزین کند.</p>
    </div>
    <form action="<?= e(app_url('/admin/backup/database')) ?>" method="post">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <button class="button button-primary" type="submit"><?= icon('download') ?> دانلود بکاپ دیتابیس</button>
    </form>
</section>
<section class="admin-backup-panel admin-restore-panel" aria-labelledby="database-restore-title">
    <div class="admin-backup-copy">
        <span class="eyebrow">بازیابی</span>
        <h2 id="database-restore-title">بازیابی فقط دیتابیس</h2>
        <p>یک فایل SQL ساخته‌شده از همین سایت یا خروجی phpMyAdmin را انتخاب کنید. این عملیات جدول‌ها و اطلاعات دیتابیس فعلی را جایگزین می‌کند.</p>
        <p class="admin-backup-warning">قبل از بازیابی، از دیتابیس فعلی نسخهٔ جدید بگیرید. فایل‌های اپ‌ها و محتوا از این عملیات تغییر نمی‌کنند، اما اطلاعات حساب‌ها و تنظیمات دیتابیس جایگزین می‌شوند.</p>
    </div>
    <form action="<?= e(app_url('/admin/restore/database')) ?>" method="post" enctype="multipart/form-data" data-confirm-submit="این فایل جایگزین دیتابیس فعلی می‌شود. ابتدا مطمئن شوید بکاپ درست را انتخاب کرده‌اید. ادامه می‌دهید؟">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <label for="database_backup">فایل بکاپ SQL</label>
        <input id="database_backup" name="database_backup" type="file" accept=".sql,.gz,application/sql,application/gzip" required>
        <small class="field-note">حداکثر <?= (int) app_env('APP_MAX_BACKUP_MB', '100') ?> مگابایت؛ فرمت‌های SQL و SQL.GZ.</small>
        <button class="button button-danger" type="submit">بازیابی دیتابیس</button>
    </form>
</section>
