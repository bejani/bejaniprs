<?php
$statusLabels = ['pending' => 'در انتظار بررسی', 'read' => 'خوانده‌شده', 'rejected' => 'ردشده', 'all' => 'همه'];
$statusFilter = $statusFilter ?? 'pending';
$messages = is_array($messages ?? null) ? $messages : [];
$makeUrl = static function (string $status, int $targetPage = 1): string {
    $query = ['status' => $status];
    if ($targetPage > 1) {
        $query['page'] = $targetPage;
    }
    return app_url('/admin/contact') . '?' . http_build_query($query);
};
?>
<section class="admin-page-heading">
    <div><span class="eyebrow">ارتباط با بازدیدکنندگان</span><h1>پیام‌های ارتباطی</h1><p>پیام‌های خصوصی بازدیدکنندگان را بخوانید و وضعیت پیگیری آن‌ها را مشخص کنید.</p></div>
</section>
<section class="admin-panel moderation-panel">
    <form class="moderation-filters" action="<?= e(app_url('/admin/contact')) ?>" method="get">
        <label for="contact-status">وضعیت پیام‌ها</label>
        <select id="contact-status" name="status">
            <?php foreach ($statusLabels as $status => $label): ?><option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <button class="button button-primary" type="submit">نمایش</button>
    </form>
    <div class="moderation-list-heading"><strong><?= number_format((int) ($total ?? 0)) ?> پیام</strong><span>صفحهٔ <?= (int) ($page ?? 1) ?> از <?= (int) ($pages ?? 1) ?></span></div>
    <?php if ($messages): ?>
        <div class="contact-message-list">
            <?php foreach ($messages as $message): ?>
                <?php $created = strtotime((string) $message['created_at']); ?>
                <article class="contact-message-item">
                    <div class="contact-message-head">
                        <div><strong><?= e($message['author_name']) ?></strong><?php if (!empty($message['email'])): ?><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a><?php endif; ?><?php if (!empty($message['account_username'])): ?><small>حساب: <?= e($message['account_username']) ?></small><?php endif; ?></div>
                        <div><span class="comment-status comment-status-<?= e($message['status']) ?>"><?= e($statusLabels[$message['status']] ?? 'نامشخص') ?></span><time datetime="<?= e($created ? date('c', $created) : '') ?>"><?= e($created ? date('Y/m/d H:i', $created) : (string) $message['created_at']) ?></time></div>
                    </div>
                    <div class="contact-message-body"><?= nl2br(e($message['body'])) ?></div>
                    <?php if ($message['status'] === 'pending'): ?>
                        <div class="moderation-actions">
                            <form action="<?= e(app_url('/admin/contact')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $message['id'] ?>"><input type="hidden" name="return_status" value="<?= e($statusFilter) ?>"><button class="button button-primary" type="submit" name="action" value="read">علامت‌گذاری به‌عنوان خوانده‌شده</button></form>
                            <form action="<?= e(app_url('/admin/contact')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $message['id'] ?>"><input type="hidden" name="return_status" value="<?= e($statusFilter) ?>"><button class="button button-danger" type="submit" name="action" value="reject">رد پیام</button></form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?><div class="admin-empty"><span><?= icon('spark') ?></span><p>در این وضعیت پیامی وجود ندارد.</p></div><?php endif; ?>
    <?php if (($pages ?? 1) > 1): ?><nav class="activity-pagination" aria-label="صفحه‌های پیام‌ها"><?php for ($number = 1; $number <= (int) $pages; $number++): ?><a href="<?= e($makeUrl($statusFilter, $number)) ?>" <?= $number === (int) ($page ?? 1) ? 'aria-current="page"' : '' ?>><?= e((string) $number) ?></a><?php endfor; ?></nav><?php endif; ?>
</section>
