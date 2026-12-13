<?php
$accent = in_array($item['accent'] ?? '', ['violet', 'coral', 'lime', 'blue'], true) ? $item['accent'] : 'violet';
$isPrivate = ($item['visibility'] ?? '') === 'private';
$kindLabel = ($item['kind'] ?? '') === 'content'
    ? (!empty($item['youtube_video_id']) ? 'ویدئو' : 'محتوا')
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
    <div class="item-glyph" aria-hidden="true"><?= ($item['kind'] ?? '') === 'content' ? 'ن.' : 'ب.' ?></div>
    <div class="item-card-copy">
        <?php if (!empty($item['category'])): ?><span class="eyebrow"><?= e($item['category']) ?></span><?php endif; ?>
        <h3><a href="<?= e(app_url('/apps/' . rawurlencode((string) $item['slug']))) ?>"><?= e($item['title']) ?></a></h3>
        <p><?= e($item['summary']) ?></p>
    </div>
    <div class="item-card-bottom">
        <span><?= e($kindLabel) ?> · <?= e(format_date($item['created_at'] ?? null)) ?></span>
        <a class="round-arrow" href="<?= e(app_url('/apps/' . rawurlencode((string) $item['slug']))) ?>" aria-label="نمایش <?= e($item['title']) ?>"><?= icon('arrow') ?></a>
    </div>
</article>
