<?php $pageTitle = 'دربارهٔ من'; ?>
<section class="page-hero page-shell">
    <div class="profile-orbit"><?php if (!empty($site['profile_image'])): ?><img class="profile-photo" src="<?= e(app_url('/profile-image')) ?>" alt="عکس <?= e($site['owner_name']) ?>"><?php else: ?><span class="profile-monogram">ب<span>.</span></span><?php endif; ?><span class="profile-ring ring-a"></span><span class="profile-ring ring-b"></span><span class="profile-star" aria-hidden="true">✳</span></div>
    <div class="page-hero-copy"><span class="eyebrow-line"><span class="live-dot"></span><?= e($site['eyebrow']) ?></span><h1>سلام، من <?= e($site['owner_name']) ?> هستم.</h1><p><?= e($site['about']) ?></p>
        <?php if (!empty($site['location'])): ?><p class="profile-meta"><?= e($site['location']) ?></p><?php endif; ?>
        <div class="hero-actions">
            <a class="button button-primary" href="<?= e(app_url('/apps')) ?>">رفتن به قفسهٔ اپ‌ها <?= icon('arrow') ?></a>
            <?php if (!empty($site['email'])): ?><a class="button button-quiet" href="mailto:<?= e($site['email']) ?>">ارسال پیام</a><?php endif; ?>
        </div>
    </div>
</section>
<section class="about-story page-shell">
    <div class="section-index">چرا این سایت؟</div>
    <div><h2>چیزهای شخصی،<br><span>با راهی ساده برای شریک‌شدن.</span></h2><p><?= e($site['intro']) ?></p><p>بخشی از این فضا عمومی است و هر بازدیدکننده‌ای می‌تواند از آن استفاده کند. بخش خصوصی برای کسانی است که حساب کاربری دارند و به مورد مشخصی دسترسی گرفته‌اند.</p></div>
</section>
<section class="profile-links page-shell">
    <span class="section-index">در وب</span>
    <div class="profile-link-list">
        <?php if (!empty($site['github'])): ?><a href="<?= e($site['github']) ?>" target="_blank" rel="noopener noreferrer"><span>01</span><strong>GitHub</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (!empty($site['linkedin'])): ?><a href="<?= e($site['linkedin']) ?>" target="_blank" rel="noopener noreferrer"><span>02</span><strong>LinkedIn</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (!empty($site['website'])): ?><a href="<?= e($site['website']) ?>" target="_blank" rel="noopener noreferrer"><span>03</span><strong>وب‌سایت</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (!empty($site['email'])): ?><a href="mailto:<?= e($site['email']) ?>"><span>04</span><strong>ایمیل</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (empty($site['github']) && empty($site['linkedin']) && empty($site['website']) && empty($site['email'])): ?><p class="muted-note">راه‌های ارتباطی را می‌توانید از بخش تنظیمات پنل مدیریت اضافه کنید.</p><?php endif; ?>
    </div>
</section>
