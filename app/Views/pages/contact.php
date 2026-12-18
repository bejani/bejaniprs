<?php
$pageTitle = 'ارتباط با مدیر سایت';
$contactUser = isset($user) && is_array($user) ? $user : null;
$defaultName = $contactUser ? (string) ($contactUser['display_name'] ?? $contactUser['username'] ?? '') : '';
?>
<section class="contact-wrap page-shell">
    <div class="contact-intro">
        <span class="eyebrow-line"><span class="live-dot"></span>ارتباط مستقیم</span>
        <h1>حرفی دارید؟<br><span>برای من بنویسید.</span></h1>
        <p>اگر پیشنهادی، پرسشی یا نظری دربارهٔ این سایت و محتوای آن دارید، پیام‌تان را بفرستید. برای ارسال پیام نیازی به حساب کاربری نیست؛ پیام‌ها پس از بررسی در پنل مدیریت پیگیری می‌شوند.</p>
        <?php if (!empty($site['email'])): ?><p class="contact-email-note">برای پیام‌های فوری می‌توانید از <a href="mailto:<?= e($site['email']) ?>">ایمیل <?= e($site['email']) ?></a> هم استفاده کنید.</p><?php endif; ?>
    </div>
    <section class="contact-form-card" id="contact-form" aria-labelledby="contact-title">
        <span class="section-index">پیام شما</span>
        <h2 id="contact-title">ارتباط با مدیر سایت</h2>
        <form action="<?= e(app_url('/contact')) ?>" method="post" class="form-stack contact-form">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="comment-honeypot">
            <label for="contact-name">نام</label>
            <input id="contact-name" type="text" name="author_name" maxlength="120" required value="<?= e($defaultName) ?>" autocomplete="name" placeholder="مثلاً مریم رضایی">
            <label for="contact-email">ایمیل <span class="field-optional">اختیاری</span></label>
            <input id="contact-email" type="email" name="email" maxlength="190" autocomplete="email" placeholder="برای پاسخ‌دادن به شما">
            <label for="contact-body">پیام یا نظر</label>
            <textarea id="contact-body" name="body" rows="8" maxlength="3000" required aria-describedby="contact-help"></textarea>
            <small id="contact-help" class="field-note">پیام شما عمومی نمایش داده نمی‌شود؛ حداکثر ۳۰۰۰ نویسه.</small>
            <button class="button button-primary" type="submit">ارسال پیام</button>
        </form>
    </section>
</section>
