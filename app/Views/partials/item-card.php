<?php
$accent = in_array($item['accent'] ?? '', ['violet', 'coral', 'lime', 'blue', 'teal', 'orange', 'pink', 'emerald', 'amber', 'slate'], true) ? $item['accent'] : 'violet';
$cardBadge = trim((string) ($item['card_badge'] ?? ''));
$cardBadge = $cardBadge !== '' ? $cardBadge : (($item['kind'] ?? '') === 'content' ? 'ن.' : 'ب.');
$isPrivate = ($item['visibility'] ?? '') === 'private';
$kindLabel = ($item['kind'] ?? '') === 'content'
    ? (!empty($item['aparat_video_id']) ? 'ویدئو' : 'محتوا')
    : 'اپلیکیشن';
?>
<article class="item-card accent-<?= e($accent) ?>">
    <div class="item-card-top">
        <span class="kind-pill"><?= e($kindLabel) ?></span>
        <span class="access-pill <?= $isPrivate ? 'access-private' : 'access-public' ?>">
            <?= $isPrivate ? icon('lock') : icon('spark') ?>
            <?= $isPrivate ? 'خصوصی' : 'عمومی' ?>
        </span>
    </div>
    <div class="item-glyph" aria-hidden="true"><?= e($cardBadge) ?></div>
    <div class="item-card-copy">
        <?php if (!empty($item['category'])): ?><span class="eyebrow"><?= e($item['category']) ?></span><?php endif; ?>
        <h3><a href="<?= e(app_url('/apps/' . rawurlencode((string) $item['slug']))) ?>"><?= e($item['title']) ?></a></h3>
        <p><?= e($item['summary']) ?></p>
    </div>
    <div class="item-card-bottom">
        <div class="item-card-meta">
            <span><?= e($kindLabel) ?> · <?= e(format_date($item['created_at'] ?? null)) ?></span>
            <span class="view-count" aria-label="<?= e(number_format((int) ($item['view_count'] ?? 0))) ?> بازدید"><?= icon('eye') ?> <span><?= e(number_format((int) ($item['view_count'] ?? 0))) ?></span> <span>بازدید</span></span>
        </div>
        <a class="round-arrow" href="<?= e(app_url('/apps/' . rawurlencode((string) $item['slug']))) ?>" aria-label="نمایش <?= e($item['title']) ?>"><?= icon('arrow') ?></a>
    </div>
</article>
