CREATE TABLE IF NOT EXISTS ai_tools (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(20) NOT NULL,
    category VARCHAR(120) NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    tip_label VARCHAR(80) NULL,
    tip TEXT NULL,
    note_label VARCHAR(80) NULL,
    note TEXT NULL,
    details TEXT NULL,
    prompt_heading VARCHAR(160) NULL,
    prompt_hint VARCHAR(240) NULL,
    prompt MEDIUMTEXT NULL,
    links_json MEDIUMTEXT NOT NULL,
    accent VARCHAR(16) NOT NULL DEFAULT 'violet',
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ai_tools_public (is_active, section_key, sort_order, id),
    CONSTRAINT chk_ai_tools_section CHECK (section_key IN ('shared', 'software', 'network')),
    CONSTRAINT chk_ai_tools_accent CHECK (accent IN ('violet', 'blue', 'coral', 'lime'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO ai_tools
(id,section_key,category,title,description,tip_label,tip,note_label,note,details,prompt_heading,prompt_hint,prompt,links_json,accent,sort_order,is_active)
VALUES
(1,'shared','گفت‌وگو و توضیح','ChatGPT، Claude و Gemini','یک موضوع را ساده و مرحله‌به‌مرحله توضیح بدهند، برای امتحان از تو سؤال بپرسند یا خطای کد و دستور را با دلیل بررسی کنند.','تمرین','بگو «فقط جواب نده؛ اول یک راهنمایی بده و بعد از من بخواه مرحلهٔ بعد را خودم حل کنم.»',NULL,NULL,NULL,NULL,NULL,NULL,'[{"label":"ChatGPT","url":"https://chatgpt.com/"},{"label":"Claude","url":"https://claude.ai/"},{"label":"Gemini","url":"https://gemini.google.com/"}]','violet',10,1),
(2,'shared','کار با جزوه و منبع','NotebookLM','جزوه‌ها و منابعی را که خودت انتخاب می‌کنی وارد کن و از روی همان‌ها خلاصه، پرسش، فلش‌کارت یا آزمون تمرینی بساز.',NULL,NULL,'نکتهٔ مهم','فایل‌های سایت فعلاً خودکار به NotebookLM وصل نمی‌شوند؛ جزوهٔ مجاز را از بخش آموزش دریافت و جداگانه در سرویس بارگذاری کن.',NULL,NULL,NULL,NULL,'[{"label":"NotebookLM","url":"https://notebooklm.google.com/"},{"label":"جزوه‌ها و آموزش‌های سایت","url":"/apps?kind=content"}]','blue',20,1),
(3,'shared','جست‌وجو با منبع','Perplexity','برای شروع یک جست‌وجوی موضوعی و دیدن پیوند منابع مفید است؛ منبع اصلی را باز کن و تاریخ، نویسنده و ادعا را خودت بررسی کن.','تمرین','یک مفهوم شبکه را جست‌وجو کن و دو منبعی را که پاسخ به آن‌ها ارجاع داده با هم مقایسه کن.',NULL,NULL,NULL,NULL,NULL,NULL,'[{"label":"Perplexity","url":"https://www.perplexity.ai/"}]','coral',30,1),
(4,'shared','مدل روی رایانه','Ollama و LM Studio','برای اجرای مدل‌های زبانیِ قابل‌دریافت مثل Qwen یا Llama روی رایانهٔ خودت. بعد از آماده‌سازی مدل، اجرای محلی ممکن است؛ سرعت و کیفیت به سخت‌افزار بستگی دارد.','برای کارگاه','مدل را از قبل آماده کن؛ دریافت اولیهٔ نرم‌افزار و مدل ممکن است اینترنت بخواهد.',NULL,NULL,NULL,NULL,NULL,NULL,'[{"label":"Ollama","url":"https://ollama.com/"},{"label":"LM Studio","url":"https://lmstudio.ai/"}]','lime',40,1),
(5,'software','کمک‌یار داخل ویرایشگر','دستیار کدنویسی در VS Code','دستیارهایی مانند GitHub Copilot می‌توانند تکمیل کد را پیشنهاد دهند، خطا را توضیح دهند یا برای تابعی که نوشته‌ای نمونهٔ آزمون بسازند.','روش تمرین','اول کد خودت را بنویس؛ بعد از دستیار بخواه خطا را توضیح بدهد و یک تغییر کوچک پیشنهاد کند.',NULL,NULL,NULL,NULL,NULL,NULL,'[{"label":"GitHub Copilot","url":"https://github.com/features/copilot"}]','violet',10,1),
(6,'software','پایتون در مرورگر','Google Colab','برای شروع Python و اجرای notebook در مرورگر، بدون راه‌اندازی محیط پایتون روی رایانهٔ خودت. برای تمرین‌های مرحله‌ای و آزمایش ایده‌ها مناسب است.','با AI ترکیبش کن','از مدل بخواه یک سلول را خط‌به‌خط توضیح دهد؛ بعد مقدار ورودی را عوض کن و نتیجه را پیش‌بینی کن.',NULL,NULL,NULL,NULL,NULL,NULL,'[{"label":"Google Colab","url":"https://colab.research.google.com/"}]','blue',20,1),
(7,'software','تمرین سریع آنلاین','Replit','یک محیط برنامه‌نویسی آنلاین برای شروع سریع و ساخت تمرین‌های کوچک. هر بخش را اجرا کن، ورودی و خروجی را ببین و کد را با دست خودت تغییر بده.','پروژهٔ کوچک','یک برنامهٔ محاسبهٔ معدل بساز و حالت نمرهٔ نامعتبر را هم آزمایش کن.',NULL,NULL,NULL,NULL,NULL,NULL,'[{"label":"Replit","url":"https://replit.com/"}]','coral',30,1),
(8,'software','نمونهٔ اولیهٔ رابط','v0 و Bolt','از روی توضیح متنی، نمونهٔ اولیهٔ رابط کاربری یا یک ایدهٔ وب بساز. این خروجی نقطهٔ شروع است، نه محصول آمادهٔ انتشار.','بعد از ساخت','کد، مسیر داده، اعتبارسنجی فرم و امنیت را بررسی کن و مطمئن شو خودت می‌توانی هر بخش را توضیح بدهی.',NULL,NULL,NULL,NULL,NULL,NULL,'[{"label":"v0","url":"https://v0.dev/"},{"label":"Bolt","url":"https://bolt.new/"}]','lime',40,1),
(9,'network','راهنمای اختصاصی این سایت','مربی هوش مصنوعی برای عیب‌یابی شبکه','از مدل بخواه subnetting، VLAN یا routing را با یک مثال ساختگی توضیح دهد، خروجی دستورهای show را بخواند یا برای Packet Tracer و GNS3 تمرین مرحله‌ای پیشنهاد کند.','قانون کارگاه','دستور را در شبیه‌ساز اجرا کن؛ تا نتیجهٔ گام فعلی را بررسی نکرده‌ای، سراغ گام بعد نرو.',NULL,NULL,NULL,'پرامپت نمونه برای تمرین','نام و نشانی‌ها را ساختگی نگه دار','من هنرجوی شبکه‌ام و فقط در یک محیط آزمایشگاهی تمرین می‌کنم.
هدف: [مثلاً پیدا کردن علت ارتباط‌نداشتن دو رایانه]
توپولوژی و نشانی‌های ساختگی: [شرح کوتاه]
خروجی دستور یا لاگِ پاک‌سازی‌شده: [اینجا قرار می‌دهم]

لطفاً اول مسئله را با زبان ساده توضیح بده. سپس فقط یک گام برای Packet Tracer یا GNS3 پیشنهاد کن؛ هر بخش دستور و خروجی مورد انتظار را توضیح بده و بعد منتظر نتیجهٔ من بمان. دستور مخرب یا تغییری روی شبکهٔ واقعی پیشنهاد نکن.','[]','violet',10,1),
(10,'network','محیط تمرین، نه هوش مصنوعی','Packet Tracer، GNS3 و Wireshark','این‌ها خودشان دستیار هوش مصنوعی نیستند؛ محیط و ابزار تمرینی‌اند که پیشنهادهای مدل را می‌توان در آن‌ها بررسی کرد. برای توضیح بسته‌ها، فقط خلاصهٔ پاک‌سازی‌شده را با AI در میان بگذار.',NULL,NULL,NULL,NULL,'Packet Tracer یا GNS3 برای ساخت توپولوژی و آزمایش پیکربندی.\nWireshark برای دیدن و تحلیل بسته‌های شبکه.\nپس از تمرین، نتیجه را با دستورها و مستندات مرجع تطبیق بده.',NULL,NULL,NULL,'[{"label":"Cisco Packet Tracer","url":"https://www.netacad.com/cisco-packet-tracer"},{"label":"GNS3","url":"https://www.gns3.com/software"},{"label":"Wireshark","url":"https://www.wireshark.org/"}]','blue',20,1);
