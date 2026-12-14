(() => {
    'use strict';

    const forms = document.querySelectorAll('[data-upload-progress-form]');
    const number = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 });

    const formatBytes = (bytes) => {
        if (bytes < 1024 * 1024) {
            return `${number.format(bytes / 1024)} کیلوبایت`;
        }
        return `${number.format(bytes / (1024 * 1024))} مگابایت`;
    };

    forms.forEach((form) => {
        const saveLabel = form.dataset.uploadSaveLabel || 'ذخیرهٔ آیتم';
        const fileInput = form.querySelector('[data-upload-progress-file]');
        const panel = form.querySelector('[data-upload-progress]');
        const bar = form.querySelector('[data-upload-progress-bar]');
        const status = form.querySelector('[data-upload-progress-status]');
        const percentLabel = form.querySelector('[data-upload-progress-percent]');
        const details = form.querySelector('[data-upload-progress-details]');
        if (!fileInput || !panel || !bar || !status || !percentLabel || !details) return;

        fileInput.addEventListener('change', () => {
            const selected = fileInput.files && fileInput.files[0];
            if (!selected) {
                panel.hidden = true;
                return;
            }
            panel.hidden = false;
            panel.dataset.state = 'ready';
            bar.value = 0;
            percentLabel.textContent = '۰٪';
            status.textContent = `فایل انتخاب شد؛ برای شروع روی «${saveLabel}» بزنید.`;
            details.textContent = `${selected.name} — ${formatBytes(selected.size)}`;
        });

        form.addEventListener('submit', (event) => {
            const selected = fileInput.files && fileInput.files[0];
            const submitter = event.submitter;
            if (!selected || (submitter && submitter.name === 'action' && submitter.value === 'delete')) return;
            if (!window.XMLHttpRequest || !('upload' in new XMLHttpRequest()) || !window.FormData) return;

            event.preventDefault();
            panel.hidden = false;
            panel.dataset.state = 'uploading';
            bar.value = 0;
            percentLabel.textContent = '۰٪';
            status.textContent = 'در حال ارسال فایل به سایت…';
            details.textContent = `۰ از ${formatBytes(selected.size)} ارسال شده است.`;

            const formData = new FormData(form);
            if (submitter && submitter.name && !formData.has(submitter.name)) {
                formData.append(submitter.name, submitter.value);
            }
            const formControls = Array.from(form.querySelectorAll('button, input, select, textarea'));
            const previousDisabled = formControls.map((control) => control.disabled);
            formControls.forEach((control) => { control.disabled = true; });

            const restoreControls = () => {
                formControls.forEach((control, index) => { control.disabled = previousDisabled[index]; });
            };
            const showFailure = (message) => {
                panel.dataset.state = 'error';
                status.textContent = message;
                details.textContent = 'صفحه را نبندید؛ می‌توانید دوباره تلاش کنید.';
                restoreControls();
            };

            const request = new XMLHttpRequest();
            const formAction = form.getAttribute('action') || window.location.href;
            request.open('POST', formAction, true);
            request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            request.upload.addEventListener('progress', (progressEvent) => {
                if (!progressEvent.lengthComputable || progressEvent.total <= 0) {
                    bar.removeAttribute('value');
                    percentLabel.textContent = '…';
                    status.textContent = 'در حال ارسال فایل…';
                    details.textContent = 'حجم ارسال‌شده در حال محاسبه است.';
                    return;
                }
                const percent = Math.min(100, Math.round((progressEvent.loaded / progressEvent.total) * 100));
                const uploadedFileBytes = Math.min(selected.size, Math.round(selected.size * progressEvent.loaded / progressEvent.total));
                bar.value = percent;
                percentLabel.textContent = `${number.format(percent)}٪`;
                details.textContent = `${formatBytes(uploadedFileBytes)} از ${formatBytes(selected.size)} ارسال شده است.`;
                if (percent >= 100) {
                    panel.dataset.state = 'processing';
                    status.textContent = 'ارسال از مرورگر کامل شد؛ سرور در حال نهایی‌کردن ذخیرهٔ فایل است…';
                    details.textContent = 'لطفاً صفحه را نبندید؛ این مرحله ممکن است کمی طول بکشد.';
                }
            });

            request.addEventListener('load', () => {
                if (request.status >= 200 && request.status < 400) {
                    bar.value = 100;
                    percentLabel.textContent = '۱۰۰٪';
                    panel.dataset.state = 'processing';
                    status.textContent = 'فایل دریافت شد؛ در حال ثبت نتیجه…';
                    details.textContent = 'در حال بازکردن صفحهٔ نتیجه.';
                    const destination = request.responseURL || formAction;
                    try {
                        const resolved = new URL(destination, window.location.href);
                        if (resolved.origin !== window.location.origin) {
                            showFailure('پاسخ سرور معتبر نیست؛ آدرس صفحه تغییر کرد.');
                            return;
                        }
                        window.location.assign(resolved.href);
                    } catch (_error) {
                        showFailure('پاسخ سرور قابل پردازش نیست.');
                    }
                    return;
                }
                showFailure(`بارگذاری کامل نشد (خطای ${number.format(request.status)}).`);
            });

            request.addEventListener('error', () => {
                showFailure('ارتباط هنگام بارگذاری قطع شد. اتصال را بررسی و دوباره تلاش کنید.');
            });
            request.addEventListener('abort', () => {
                showFailure('بارگذاری لغو شد. برای ادامه، دوباره ذخیره را بزنید.');
            });
            request.send(formData);
        });
    });
})();
