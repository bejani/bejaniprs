<?php
$pageTitle = $item['title'];
$isPrivate = ($item['visibility'] ?? '') === 'private';
$aparatEmbedUrl = ($item['kind'] ?? '') === 'content'
    ? \App\Support\AparatVideo::embedUrl($item['aparat_video_id'] ?? null)
    : null;
$approvedComments = is_array($comments ?? null) ? $comments : [];
$commentUser = isset($user) && is_array($user) ? $user : null;
$commentTotal = (int) ($commentsCount ?? count($approvedComments));
$commentPage = max(1, (int) ($commentPage ?? 1));
$commentPages = max(1, (int) ($commentPages ?? 1));
?>
<section class="detail-shell page-shell">
    <a class="back-link" href="<?= e(app_url('/apps')) ?>"><?= icon('chevron') ?> بازگشت به قفسه</a>
    <article class="detail-card accent-<?= e(in_array($item['accent'] ?? '', ['violet', 'coral', 'lime', 'blue', 'teal', 'orange', 'pink', 'emerald', 'amber', 'slate'], true) ? $item['accent'] : 'violet') ?>">
        <div class="detail-head">
            <div class="detail-labels"><span class="kind-pill"><?= ($item['kind'] ?? '') === 'content' ? 'محتوا' : 'اپلیکیشن' ?></span><span class="access-pill <?= $isPrivate ? 'access-private' : 'access-public' ?>"><?= $isPrivate ? icon('lock') . ' خصوصی' : icon('spark') . ' عمومی' ?></span><?php if (($item['status'] ?? '') === 'draft'): ?><span class="kind-pill">پیش‌نویس</span><?php endif; ?></div>
            <?php if (!empty($item['category'])): ?><span class="eyebrow"><?= e($item['category']) ?></span><?php endif; ?>
            <h1><?= e($item['title']) ?></h1>
            <p class="detail-summary"><?= e($item['summary']) ?></p>
            <div class="detail-meta">
                <span class="detail-date">به‌روزرسانی <?= e(format_date($item['updated_at'] ?? $item['created_at'] ?? null)) ?></span>
                <span class="view-count view-count-detail" aria-label="<?= e(number_format((int) ($item['view_count'] ?? 0))) ?> بازدید"><?= icon('eye') ?> <span><?= e(number_format((int) ($item['view_count'] ?? 0))) ?></span> <span>بازدید</span></span>
            </div>
        </div>
        <div class="detail-body"><?= nl2br(e($item['body'])) ?></div>
        <?php if ($aparatEmbedUrl !== null): ?>
            <div class="video-embed"><iframe src="<?= e($aparatEmbedUrl) ?>" title="پخش ویدئوی آپارات: <?= e($item['title']) ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>
        <?php endif; ?>
        <?php if (!empty($item['file_key'])): ?>
            <div class="download-panel"><div><strong><?= e($item['original_name']) ?></strong><small><?= number_format(((int) $item['file_size']) / 1048576, 2) ?> مگابایت · دریافت کنترل‌شده</small></div><a class="button button-primary" href="<?= e(app_url('/download/' . (int) $item['id'])) ?>"><?= icon('download') ?> دریافت فایل</a></div>
        <?php endif; ?>
    </article>
    <?php if (($item['kind'] ?? '') === 'content'): ?>
        <section class="comments-section" id="comments" aria-labelledby="comments-title">
            <div class="comments-heading">
                <div><span class="eyebrow">گفت‌وگو دربارهٔ محتوا</span><h2 id="comments-title">دیدگاه‌ها</h2></div>
                <span class="comments-count"><?= number_format($commentTotal) ?> دیدگاه تأییدشده</span>
            </div>
            <?php if ($approvedComments): ?>
                <div class="public-comment-list">
                    <?php foreach ($approvedComments as $comment): ?>
                        <article class="public-comment">
                            <div class="public-comment-meta"><strong><?= e($comment['author_name_snapshot']) ?></strong><time datetime="<?= e(($commentTime = strtotime((string) $comment['created_at'])) ? date('c', $commentTime) : '') ?>"><?= e(format_date((string) $comment['created_at'])) ?></time></div>
                            <div class="public-comment-body"><?= nl2br(e($comment['body'])) ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="comments-empty">هنوز دیدگاهی برای این محتوا ثبت نشده است.</p>
            <?php endif; ?>
            <?php if ($commentPages > 1): ?>
                <nav class="activity-pagination comment-pagination" aria-label="صفحه‌های دیدگاه‌ها">
                    <?php if ($commentPage > 1): ?><a href="<?= e(app_url('/apps/' . $item['slug']) . '?' . http_build_query(['comment_page' => $commentPage - 1]) . '#comments') ?>">دیدگاه‌های تازه‌تر</a><?php endif; ?>
                    <?php for ($number = max(1, $commentPage - 2); $number <= min($commentPages, $commentPage + 2); $number++): ?>
                        <a href="<?= e(app_url('/apps/' . $item['slug']) . '?' . http_build_query(['comment_page' => $number]) . '#comments') ?>" <?= $number === $commentPage ? 'aria-current="page"' : '' ?>><?= e((string) $number) ?></a>
                    <?php endfor; ?>
                    <?php if ($commentPage < $commentPages): ?><a href="<?= e(app_url('/apps/' . $item['slug']) . '?' . http_build_query(['comment_page' => $commentPage + 1]) . '#comments') ?>">دیدگاه‌های قدیمی‌تر</a><?php endif; ?>
                </nav>
            <?php endif; ?>
            <div class="comment-form-panel">
                <?php if ($commentUser !== null): ?>
                    <h3>دیدگاه خود را بنویسید</h3>
                    <p>دیدگاه پس از بررسی و تأیید مدیر برای کاربران مجاز نمایش داده می‌شود.</p>
                    <form action="<?= e(app_url('/apps/' . $item['slug'] . '/comments')) ?>" method="post" class="form-stack comment-form">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="comment-honeypot">
                        <label for="comment-body">متن دیدگاه</label>
                        <textarea id="comment-body" name="body" rows="5" maxlength="2000" required aria-describedby="comment-help"></textarea>
                        <small id="comment-help" class="field-note">حداکثر ۲۰۰۰ نویسه؛ از درج اطلاعات حساس خودداری کنید.</small>
                        <button class="button button-primary" type="submit">ارسال برای بررسی</button>
                    </form>
                <?php else: ?>
                    <h3>دیدگاه خود را بنویسید</h3>
                    <p>همهٔ بازدیدکنندگان می‌توانند نظر بدهند. دیدگاه‌ها پس از بررسی و تأیید مدیر نمایش داده می‌شوند.</p>
                    <form action="<?= e(app_url('/apps/' . $item['slug'] . '/comments')) ?>" method="post" class="form-stack comment-form">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="comment-honeypot">
                        <label for="comment-author-name">نام نمایشی</label>
                        <input id="comment-author-name" type="text" name="author_name" maxlength="120" required autocomplete="name" placeholder="مثلاً مریم رضایی">
                        <label for="comment-body">متن دیدگاه</label>
                        <textarea id="comment-body" name="body" rows="5" maxlength="2000" required aria-describedby="comment-help"></textarea>
                        <small id="comment-help" class="field-note">حداکثر ۲۰۰۰ نویسه؛ از درج اطلاعات حساس خودداری کنید.</small>
                        <button class="button button-primary" type="submit">ارسال برای بررسی</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</section>
