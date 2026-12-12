<?php $pageTitle = 'ورود خصوصی'; ?>
<section class="login-wrap page-shell">
    <div class="login-decoration"><span class="login-circle"></span><span class="login-shape">b<span>.</span></span><span class="login-caption">INVITED<br>ACCESS</span></div>
    <div class="login-card">
        <span class="eyebrow-line"><span class="live-dot"></span>ورود دعوت‌شدگان</span>
        <h1>این قفسه،<br><span>برای شما باز می‌شود.</span></h1>
        <p>نام کاربری و رمزی را وارد کنید که مدیر سایت در اختیارتان گذاشته است. ثبت‌نام عمومی فعال نیست.</p>
        <form action="<?= e(app_url('/login')) ?>" method="post" class="form-stack">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <label for="username">نام کاربری</label>
            <input id="username" name="username" type="text" autocomplete="username" required maxlength="40" autocapitalize="none" spellcheck="false">
            <label for="password">رمز عبور</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="200">
            <button class="button button-primary button-full" type="submit">ورود امن <?= icon('arrow') ?></button>
        </form>
        <a class="back-link login-back" href="<?= e(app_url('/')) ?>">بازگشت به صفحهٔ اصلی</a>
    </div>
</section>
