<?php
$sectionDefinitions = [
    'shared' => [
        'id' => 'ai-shared',
        'index' => '01 / ابزارهای عمومی',
        'title' => 'مشترک برای هر دو رشته',
        'summary' => 'برای یادگیری مفاهیم، پرسیدن سؤال بهتر و پیدا کردن منبع؛ جواب نهایی را با جزوه و مستند معتبر بسنج.',
    ],
    'software' => [
        'id' => 'ai-software',
        'index' => '02 / از ایده تا برنامه',
        'title' => 'برای رشتهٔ نرم‌افزار',
        'summary' => 'کد را بخوان، اجرا کن و تغییر بده؛ خروجی‌ای که خودت نمی‌توانی توضیح بدهی هنوز یادگیری تو نشده است.',
    ],
    'network' => [
        'id' => 'ai-network',
        'index' => '03 / آزمایشگاه و عیب‌یابی',
        'title' => 'برای رشتهٔ شبکه',
        'summary' => 'مدل می‌تواند توضیح بدهد و پیشنهاد بدهد؛ اجرای دستور و دیدن نتیجه با خود هنرجو و در محیط آزمایشگاهی است.',
    ],
];
$toolsBySection = $toolsBySection ?? [];
$totalActiveTools = array_sum(array_map('count', $toolsBySection));
$toolNumber = 0;
?>
<section class="ai-guide-page">
    <header class="ai-guide-hero page-shell">
        <div class="ai-guide-hero-copy">
            <span class="ai-guide-label"><span>راهنمای کارگاهی</span> ویژهٔ هنرجویان هنرستان</span>
            <h1>معرفی ابزارهای هوش مصنوعی <span>در حوزهٔ هنرستان</span></h1>
            <p>از فهم یک مفهوم دشوار تا پیدا کردن خطای کد یا عیب‌یابی یک شبکهٔ آزمایشگاهی؛ ابزار را برای حل مسئله به‌کار بگیر، نه برای کپی‌کردن جواب.</p>
            <div class="ai-guide-hero-actions">
                <a class="button button-primary" href="#ai-shared">دیدن ابزارها</a>
                <a class="button button-quiet" href="#ai-network">رفتن به تمرین شبکه</a>
            </div>
        </div>
        <aside class="ai-guide-snapshot" aria-label="روش پیشنهادی یادگیری">
            <span class="ai-snapshot-kicker">روش کار پیشنهادی</span>
            <strong>اول خودت امتحان کن؛ بعد از AI کمک بگیر.</strong>
            <p>یک تلاش، یک سؤال دقیق، یک توضیح قابل‌آزمایش.</p>
            <ol>
                <li>مسئله را خودت تعریف کن.</li>
                <li>از ابزار بخواه دلیل و گام بعدی را توضیح بدهد.</li>
                <li>جواب را در محیط تمرین اجرا و بررسی کن.</li>
            </ol>
        </aside>
    </header>

    <div class="ai-guide-notice page-shell" role="note">
        <span class="ai-notice-mark" aria-hidden="true">i</span>
        <p><strong>پیش از استفاده:</strong> شرایط دسترسی، قوانین مدرسه و سیاست حریم خصوصی هر سرویس را از منبع رسمی بررسی کنید؛ اطلاعات واقعی و حساس را وارد ابزارهای عمومی نکنید.</p>
    </div>

    <nav class="ai-guide-index page-shell" aria-label="بخش‌های راهنما">
        <?php foreach ($sectionDefinitions as $key => $section): ?>
            <?php if (!empty($toolsBySection[$key])): ?><a href="#<?= e($section['id']) ?>"><?= e($section['title']) ?></a><?php endif; ?>
        <?php endforeach; ?>
        <a href="#ai-safe-use">استفادهٔ امن</a>
    </nav>

    <?php if ($totalActiveTools === 0): ?>
        <div class="ai-guide-notice page-shell" role="status"><span class="ai-notice-mark" aria-hidden="true">i</span><p>فهرست ابزارها در حال به‌روزرسانی است؛ راهنمای تمرین و استفادهٔ امن همچنان در دسترس است.</p></div>
    <?php endif; ?>

    <?php foreach ($sectionDefinitions as $key => $section): ?>
        <?php if (empty($toolsBySection[$key])) { continue; } ?>
        <section class="ai-tool-section page-shell" id="<?= e($section['id']) ?>" aria-labelledby="<?= e($section['id']) ?>-title">
            <div class="ai-section-heading">
                <div><span class="section-index"><?= e($section['index']) ?></span><h2 id="<?= e($section['id']) ?>-title"><?= e($section['title']) ?></h2></div>
                <p><?= e($section['summary']) ?></p>
            </div>
            <div class="ai-tool-grid <?= $key === 'network' ? 'ai-network-grid' : '' ?>">
                <?php foreach ($toolsBySection[$key] as $tool): ?>
                    <?php
                    $toolNumber++;
                    $details = preg_split('/\R/u', trim((string) ($tool['details'] ?? ''))) ?: [];
                    $details = array_values(array_filter(array_map('trim', $details), static fn (string $line): bool => $line !== ''));
                    $hasWideContent = trim((string) ($tool['prompt'] ?? '')) !== '' || $details !== [];
                    ?>
                    <article class="ai-tool-card <?= $hasWideContent ? 'ai-tool-card-wide ' : '' ?>ai-accent-<?= e($tool['accent']) ?>">
                        <div class="ai-tool-card-top"><span class="ai-tool-category"><?= e($tool['category']) ?></span><span class="ai-tool-number"><?= e(str_pad((string) $toolNumber, 2, '0', STR_PAD_LEFT)) ?></span></div>
                        <h3><?= e($tool['title']) ?></h3>
                        <p><?= nl2br(e($tool['description'])) ?></p>
                        <?php if (($tool['tip'] ?? '') !== ''): ?><div class="ai-tool-tip"><strong><?= e($tool['tip_label'] ?: 'پیشنهاد تمرین') ?>:</strong> <?= nl2br(e($tool['tip'])) ?></div><?php endif; ?>
                        <?php if (($tool['note'] ?? '') !== ''): ?><div class="ai-tool-caveat"><strong><?= e($tool['note_label'] ?: 'نکته') ?>:</strong> <?= nl2br(e($tool['note'])) ?></div><?php endif; ?>
                        <?php if ($details): ?><ul class="ai-tool-list"><?php foreach ($details as $detail): ?><li><?= e($detail) ?></li><?php endforeach; ?></ul><?php endif; ?>
                        <?php if (($tool['prompt'] ?? '') !== ''): ?>
                            <div class="ai-prompt-panel">
                                <div class="ai-prompt-heading"><strong><?= e($tool['prompt_heading'] ?: 'پرامپت نمونه') ?></strong><?php if (($tool['prompt_hint'] ?? '') !== ''): ?><span><?= e($tool['prompt_hint']) ?></span><?php endif; ?></div>
                                <pre dir="rtl"><code><?= e($tool['prompt']) ?></code></pre>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($tool['links'])): ?>
                            <div class="ai-tool-links" aria-label="پیوندهای ابزار">
                                <?php foreach ($tool['links'] as $link): ?>
                                    <?php $internalLink = str_starts_with($link['url'], '/'); ?>
                                    <a href="<?= e($internalLink ? app_url($link['url']) : $link['url']) ?>"<?= $internalLink ? '' : ' target="_blank" rel="noopener noreferrer"' ?>><?= e($link['label']) ?><?= $internalLink ? '' : ' ↗' ?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <section class="ai-guide-bottom page-shell" id="ai-safe-use" aria-labelledby="ai-safe-title">
        <div class="ai-teaching-rule">
            <span class="ai-bottom-index">قاعدهٔ پیشنهادی تدریس</span>
            <h2>اول خودت امتحان کن؛ بعد از هوش مصنوعی بخواه توضیح بدهد یا اشکال را پیدا کند.</h2>
            <p>اگر فقط کد یا دستور آماده را کپی کنی، شاید مسئله حل شود؛ اما مهارت حل مسئله را تمرین نکرده‌ای.</p>
        </div>
        <aside class="ai-security-alert" aria-labelledby="ai-safe-title">
            <span class="ai-security-mark" aria-hidden="true">!</span>
            <div>
                <span class="ai-bottom-index">مهم برای رشتهٔ شبکه و نرم‌افزار</span>
                <h2 id="ai-safe-title">اطلاعات واقعی را وارد ابزار آنلاین نکن.</h2>
                <p>رمزها، IP و پیکربندی شبکهٔ مدرسه یا شرکت، اطلاعات دانش‌آموزان، کلیدهای API و کد محرمانه را نفرست. برای تمرین از نام، نشانی، فایل و خروجی ساختگی یا پاک‌سازی‌شده استفاده کن. دستور تولیدشده را روی شبکهٔ واقعی اجرا نکن.</p>
            </div>
        </aside>
    </section>

    <p class="ai-guide-footer-note page-shell">این معرفی برای انتخاب مسیر یادگیری است؛ امکانات و شرایط سرویس‌ها ممکن است تغییر کند. برای تصمیم نهایی، راهنمای رسمی هر ابزار و مقررات مدرسه را بررسی کنید.</p>
</section>
