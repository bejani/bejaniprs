<?php $pageTitle = 'راه‌اندازی سایت'; ?>
<section class="error-page page-shell"><span class="error-code">503</span><span class="eyebrow">یک لحظه صبر کنید</span><h1>قفسه هنوز آمادهٔ نمایش نیست.</h1><p><?= e($message ?? 'اتصال MySQL را بررسی کنید و فرمان migration را اجرا کنید.') ?></p><a class="button button-primary" href="<?= e(app_url('/')) ?>">تلاش دوباره <?= icon('arrow') ?></a></section>
