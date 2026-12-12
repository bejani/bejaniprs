<section class="hero-section page-shell">
    <div class="hero-copy">
        <div class="eyebrow-line"><span class="live-dot"></span><?= e($site['eyebrow']) ?></div>
        <h1><?= e($site['headline']) ?></h1>
        <p class="hero-intro"><?= e($site['intro']) ?></p>
        <div class="hero-actions">
            <a class="button button-primary" href="<?= e(app_url('/apps')) ?>">دیدن قفسهٔ اپ‌ها <?= icon('arrow') ?></a>
            <a class="button button-quiet" href="<?= e(app_url('/about')) ?>">کمی دربارهٔ من</a>
        </div>
        <div class="hero-note"><span class="note-mark">✳</span><span>عمومی برای همه؛ خصوصی فقط برای دعوت‌شده‌ها.</span></div>
    </div>
    <div class="hero-art" aria-label="نمایی از فضای دیجیتال شخصی">
        <div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div>
        <div class="art-card art-card-main"><span class="art-overline">PERSONAL / DIGITAL</span><strong>ابزارها<br>برای زندگیِ<br><em>روزمره.</em></strong><span class="art-scribble">✳</span></div>
        <div class="art-card art-card-small art-public"><span class="art-dot"></span><span><b>عمومی</b><small>برای همه</small></span><span class="mini-arrow">↙</span></div>
        <div class="art-card art-card-small art-private"><span class="lock-badge"><?= icon('lock') ?></span><span><b>خصوصی</b><small>فقط با دسترسی</small></span></div>
        <div class="art-stamp">B<span>.</span><small>STUDIO<br>2026</small></div>
        <span class="art-spark spark-a">✳</span><span class="art-spark spark-b">✦</span>
    </div>
</section>
<section class="intro-strip page-shell">
    <div><span class="section-index">01 / نگاه کوتاه</span><h2>یک قفسه،<br><span>چند جور دسترسی.</span></h2></div>
    <p>اینجا جای اپ‌ها و محتواهایی است که برای کار واقعی ساخته شده‌اند. چیزهای عمومی را آزادانه ببینید؛ برای بخش خصوصی، صاحب هر محتوا دسترسی شما را جداگانه مشخص می‌کند.</p>
    <a class="text-link" href="<?= e(app_url('/about')) ?>">بیشتر دربارهٔ این فضا <?= icon('arrow') ?></a>
</section>
<section class="catalog-section page-shell">
    <div class="section-heading">
        <div><span class="section-index">02 / از قفسه</span><h2>چیزهای منتشرشده</h2></div>
        <a class="text-link" href="<?= e(app_url('/apps')) ?>">همهٔ اپ‌ها و محتوا <?= icon('arrow') ?></a>
    </div>
    <?php if ($items): ?>
        <div class="item-grid">
            <?php foreach ($items as $item): require APP_ROOT . '/app/Views/partials/item-card.php'; endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state empty-public">
            <span class="empty-icon"><?= icon('spark') ?></span>
            <div><span class="eyebrow">فضا برای چیزهای تازه</span><h3>قفسه آماده است؛ اولین آیتم هنوز منتشر نشده.</h3><p>وقتی اپ یا محتوایی عمومی شود، از همین‌جا در دسترس همه قرار می‌گیرد.</p></div>
            <a class="button button-outline" href="<?= e(app_url('/about')) ?>">آشنایی با صاحب سایت</a>
        </div>
    <?php endif; ?>
</section>
<section class="invite-band page-shell">
    <div class="invite-lock"><?= icon('lock') ?></div>
    <div><span class="section-index">فضای دعوتی</span><h2>چیزی برای شما کنار گذاشته شده؟</h2><p>با حسابی که مدیر سایت ساخته وارد شوید؛ فقط مواردی را می‌بینید که دسترسی‌شان برای شما فعال شده.</p></div>
    <a class="button button-light" href="<?= e(app_url('/login')) ?>">ورود به بخش خصوصی <?= icon('arrow') ?></a>
</section>
