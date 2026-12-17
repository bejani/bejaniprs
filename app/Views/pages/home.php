<section class="hero-section page-shell">
    <div class="hero-copy">
        <div class="eyebrow-line"><span class="live-dot"></span><?= e($site['eyebrow']) ?></div>
        <h1><?= e($site['headline']) ?></h1>
        <p class="hero-intro"><?= e($site['intro']) ?></p>
        <div class="hero-actions">
            <a class="button button-primary" href="<?= e(app_url('/apps?kind=content')) ?>">رفتن به آموزش‌ها <?= icon('arrow') ?></a>
            <a class="button button-quiet" href="<?= e(app_url('/apps?kind=app')) ?>">دیدن اپلیکیشن‌ها</a>
        </div>
        <div class="hero-note"><span class="note-mark">✳</span><span>آموزش، اطلاعیه و ابزار؛ هر کدام در جای خودش.</span></div>
    </div>
    <div class="hero-art">
        <img class="hero-neural-art" src="<?= e(app_url('/assets/images/hero-neural-code.webp')) ?>" width="474" height="411" alt="" aria-hidden="true" decoding="async" fetchpriority="high">
    </div>
</section>
<section class="intro-strip page-shell">
    <div><span class="section-index">01 / نگاه کوتاه</span><h2>سه مسیر روشن،<br><span>برای سه جور نیاز.</span></h2></div>
    <p>ویدئوهای آموزشی، اطلاعیه‌ها و نتایج کلاسی، و اپلیکیشن‌ها از هم جدا شده‌اند تا راحت‌تر چیزی را که می‌خواهید پیدا کنید. بعضی موارد عمومی‌اند و بعضی فقط با دسترسی مدیر باز می‌شوند.</p>
    <a class="text-link" href="<?= e(app_url('/about')) ?>">بیشتر دربارهٔ این فضا <?= icon('arrow') ?></a>
</section>
<section class="pathways-section page-shell" aria-labelledby="pathways-title">
    <div class="section-heading pathways-heading">
        <div><span class="section-index">02 / مسیرهای سایت</span><h2 id="pathways-title">از کجا شروع کنیم؟</h2></div>
    </div>
    <div class="pathway-grid">
        <a class="pathway-card pathway-learning" href="<?= e(app_url('/apps?kind=content')) ?>">
            <span class="pathway-icon"><?= icon('spark') ?></span><span class="pathway-kicker">یادگیری</span>
            <h3>آموزش‌ها و ویدئوها</h3>
            <p>ویدئوهای آپارات و مطالب آموزشی را بر اساس موضوع‌هایی مثل Word و Excel پیدا کنید.</p>
            <span class="pathway-link">دیدن آموزش‌ها <?= icon('arrow') ?></span>
        </a>
        <a class="pathway-card pathway-notices" href="<?= e(app_url('/apps') . '?' . http_build_query(['kind' => 'content', 'category' => \App\Support\ContentCatalog::ANNOUNCEMENTS_CATEGORY])) ?>">
            <span class="pathway-icon"><?= icon('download') ?></span><span class="pathway-kicker">کلاس و اطلاع‌رسانی</span>
            <h3>اطلاعیه‌های آموزشی</h3>
            <p>نتایج، فایل‌های Word و Excel و اطلاعیه‌های مربوط به کلاس‌ها را یک‌جا ببینید.</p>
            <span class="pathway-link">دیدن اطلاعیه‌ها <?= icon('arrow') ?></span>
        </a>
        <a class="pathway-card pathway-apps" href="<?= e(app_url('/apps?kind=app')) ?>">
            <span class="pathway-icon"><?= icon('grid') ?></span><span class="pathway-kicker">ابزارهای کاربردی</span>
            <h3>اپلیکیشن‌ها و ابزارها</h3>
            <p>برنامه‌های ساخته‌شده را پیدا کنید؛ بعضی برای همه و بعضی با دسترسی دعوتی هستند.</p>
            <span class="pathway-link">دیدن اپلیکیشن‌ها <?= icon('arrow') ?></span>
        </a>
        <a class="pathway-card pathway-ai" href="<?= e(app_url('/ai-tools')) ?>">
            <span class="pathway-icon">AI</span><span class="pathway-kicker">ویژهٔ هنرجویان</span>
            <h3>هوش مصنوعی در هنرستان</h3>
            <p>ابزارها را با تمرین‌های واقعیِ نرم‌افزار و شبکه یاد بگیرید؛ همراه با راهنمای استفادهٔ امن.</p>
            <span class="pathway-link">رفتن به راهنما <?= icon('arrow') ?></span>
        </a>
    </div>
</section>
<section class="catalog-section page-shell">
    <div class="section-heading">
        <div><span class="section-index">03 / تازه‌های سایت</span><h2>تازه‌منتشرشده‌ها</h2></div>
        <a class="text-link" href="<?= e(app_url('/apps')) ?>">دیدن همهٔ بخش‌ها <?= icon('arrow') ?></a>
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
