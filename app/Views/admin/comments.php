<?php
$pageTitle = 'مدیریت دیدگاه‌ها';
$statusLabels = ['pending' => 'در انتظار', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'all' => 'همه'];
?>
<section class="admin-page-heading">
    <div><span class="section-index">بازبینی محتوا</span><h1>مدیریت دیدگاه‌ها</h1><p>فقط دیدگاه‌هایی که تأیید کنید در صفحهٔ محتوا برای افراد مجاز نمایش داده می‌شوند.</p></div>
</section>
<section class="admin-panel moderation-panel">
    <form class="moderation-filters" action="<?= e(app_url('/admin/comments')) ?>" method="get">
        <label for="comment-status">وضعیت دیدگاه‌ها</label>
        <select id="comment-status" name="status">
            <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $statusFilter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button button-primary" type="submit">نمایش</button>
    </form>
    <div class="moderation-list-heading"><strong><?= number_format((int) $total) ?> دیدگاه</strong><span>صفحهٔ <?= (int) $page ?> از <?= (int) $pages ?></span></div>
    <?php if ($comments): ?>
        <div class="moderation-list">
            <?php foreach ($comments as $comment): ?>
                <?php $created = strtotime((string) $comment['created_at']); ?>
                <article class="moderation-card">
                    <div class="moderation-card-meta">
                        <span class="comment-status comment-status-<?= e($comment['status']) ?>"><?= e($statusLabels[$comment['status']] ?? 'نامشخص') ?></span>
                        <time datetime="<?= e($created ? date('c', $created) : '') ?>"><?= e($created ? date('Y/m/d H:i', $created) : (string) $comment['created_at']) ?></time>
                    </div>
                    <h2><a href="<?= e(app_url('/apps/' . $comment['item_slug'])) ?>#comments"><?= e($comment['item_title']) ?></a></h2>
                    <p class="moderation-author">ارسال‌کننده: <strong><?= e($comment['author_name_snapshot']) ?></strong></p>
                    <div class="moderation-body"><?= nl2br(e($comment['body'])) ?></div>
                    <?php if ($comment['status'] === 'pending'): ?>
                        <div class="moderation-actions">
                            <form action="<?= e(app_url('/admin/comments')) ?>" method="post">
                                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $comment['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>">
                                <button class="button button-primary" type="submit" name="action" value="approve">تأیید و نمایش</button>
                            </form>
                            <form action="<?= e(app_url('/admin/comments')) ?>" method="post">
                                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $comment['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>">
                                <button class="tiny-danger" type="submit" name="action" value="reject">رد دیدگاه</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="admin-empty"><span><?= icon('spark') ?></span><p>در این وضعیت دیدگاهی وجود ندارد.</p></div>
    <?php endif; ?>
    <?php if ($pages > 1): ?>
        <nav class="activity-pagination" aria-label="صفحه‌های دیدگاه‌ها">
            <?php if ($page > 1): ?><a href="<?= e(app_url('/admin/comments')) ?>?<?= e(http_build_query(['status' => $statusFilter, 'page' => $page - 1])) ?>">صفحهٔ قبل</a><?php endif; ?>
            <?php for ($number = max(1, $page - 2); $number <= min($pages, $page + 2); $number++): ?>
                <a href="<?= e(app_url('/admin/comments')) ?>?<?= e(http_build_query(['status' => $statusFilter, 'page' => $number])) ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= e((string) $number) ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><a href="<?= e(app_url('/admin/comments')) ?>?<?= e(http_build_query(['status' => $statusFilter, 'page' => $page + 1])) ?>">صفحهٔ بعد</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
