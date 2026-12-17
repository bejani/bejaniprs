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
        <p><strong>دربارهٔ قیمت و دسترسی:</strong> این صفحه عمداً قیمت و رایگان‌بودن را وعده نمی‌دهد. پیش از معرفی در کلاس، وضعیت دسترسی، محدودیت‌ها و شرایط هر سرویس را در صفحهٔ رسمی همان ابزار بررسی کنید.</p>
    </div>

    <nav class="ai-guide-index page-shell" aria-label="بخش‌های راهنما">
        <a href="#ai-shared">مشترک برای هر دو رشته</a>
        <a href="#ai-software">رشتهٔ نرم‌افزار</a>
        <a href="#ai-network">رشتهٔ شبکه</a>
        <a href="#ai-safe-use">استفادهٔ امن</a>
    </nav>

    <section class="ai-tool-section page-shell" id="ai-shared" aria-labelledby="ai-shared-title">
        <div class="ai-section-heading">
            <div><span class="section-index">01 / ابزارهای عمومی</span><h2 id="ai-shared-title">مشترک برای هر دو رشته</h2></div>
            <p>برای یادگیری مفاهیم، پرسیدن سؤال بهتر و پیدا کردن منبع؛ جواب نهایی را با جزوه و مستند معتبر بسنج.</p>
        </div>
        <div class="ai-tool-grid">
            <article class="ai-tool-card ai-accent-violet">
                <div class="ai-tool-card-top"><span class="ai-tool-category">گفت‌وگو و توضیح</span><span class="ai-tool-number">01</span></div>
                <h3>ChatGPT، Claude و Gemini</h3>
                <p>یک موضوع را ساده و مرحله‌به‌مرحله توضیح بدهند، برای امتحان از تو سؤال بپرسند یا خطای کد و دستور را با دلیل بررسی کنند.</p>
                <div class="ai-tool-tip"><strong>تمرین:</strong> بگو «فقط جواب نده؛ اول یک راهنمایی بده و بعد از من بخواه مرحلهٔ بعد را خودم حل کنم.»</div>
                <div class="ai-tool-links" aria-label="ورود به سرویس‌ها">
                    <a href="https://chatgpt.com/" target="_blank" rel="noopener noreferrer">ChatGPT ↗</a>
                    <a href="https://claude.ai/" target="_blank" rel="noopener noreferrer">Claude ↗</a>
                    <a href="https://gemini.google.com/" target="_blank" rel="noopener noreferrer">Gemini ↗</a>
                </div>
            </article>

            <article class="ai-tool-card ai-accent-blue">
                <div class="ai-tool-card-top"><span class="ai-tool-category">کار با جزوه و منبع</span><span class="ai-tool-number">02</span></div>
                <h3>NotebookLM</h3>
                <p>جزوه‌ها و منابعی را که خودت انتخاب می‌کنی وارد کن و از روی همان‌ها خلاصه، پرسش، فلش‌کارت یا آزمون تمرینی بساز.</p>
                <div class="ai-tool-caveat"><strong>نکتهٔ مهم:</strong> فایل‌های سایت فعلاً خودکار به NotebookLM وصل نمی‌شوند؛ جزوهٔ مجاز را از بخش آموزش دریافت و جداگانه در سرویس بارگذاری کن.</div>
                <div class="ai-tool-links">
                    <a href="https://notebooklm.google.com/" target="_blank" rel="noopener noreferrer">NotebookLM ↗</a>
                    <a href="<?= e(app_url('/apps?kind=content')) ?>">جزوه‌ها و آموزش‌های سایت</a>
                </div>
            </article>

            <article class="ai-tool-card ai-accent-coral">
                <div class="ai-tool-card-top"><span class="ai-tool-category">جست‌وجو با منبع</span><span class="ai-tool-number">03</span></div>
                <h3>Perplexity</h3>
                <p>برای شروع یک جست‌وجوی موضوعی و دیدن پیوند منابع مفید است؛ منبع اصلی را باز کن و تاریخ، نویسنده و ادعا را خودت بررسی کن.</p>
                <div class="ai-tool-tip"><strong>تمرین:</strong> یک مفهوم شبکه را جست‌وجو کن و دو منبعی را که پاسخ به آن‌ها ارجاع داده با هم مقایسه کن.</div>
                <div class="ai-tool-links"><a href="https://www.perplexity.ai/" target="_blank" rel="noopener noreferrer">Perplexity ↗</a></div>
            </article>

            <article class="ai-tool-card ai-accent-lime">
                <div class="ai-tool-card-top"><span class="ai-tool-category">مدل روی رایانه</span><span class="ai-tool-number">04</span></div>
                <h3>Ollama و LM Studio</h3>
                <p>برای اجرای مدل‌های زبانیِ قابل‌دریافت مثل Qwen یا Llama روی رایانهٔ خودت. بعد از آماده‌سازی مدل، اجرای محلی ممکن است؛ سرعت و کیفیت به سخت‌افزار بستگی دارد.</p>
                <div class="ai-tool-tip"><strong>برای کارگاه:</strong> مدل را از قبل آماده کن؛ دریافت اولیهٔ نرم‌افزار و مدل ممکن است اینترنت بخواهد.</div>
                <div class="ai-tool-links">
                    <a href="https://ollama.com/" target="_blank" rel="noopener noreferrer">Ollama ↗</a>
                    <a href="https://lmstudio.ai/" target="_blank" rel="noopener noreferrer">LM Studio ↗</a>
                </div>
            </article>
        </div>
    </section>

    <section class="ai-tool-section page-shell" id="ai-software" aria-labelledby="ai-software-title">
        <div class="ai-section-heading">
            <div><span class="section-index">02 / از ایده تا برنامه</span><h2 id="ai-software-title">برای رشتهٔ نرم‌افزار</h2></div>
            <p>کد را بخوان، اجرا کن و تغییر بده؛ خروجی‌ای که خودت نمی‌توانی توضیح بدهی هنوز یادگیری تو نشده است.</p>
        </div>
        <div class="ai-tool-grid">
            <article class="ai-tool-card ai-accent-violet">
                <div class="ai-tool-card-top"><span class="ai-tool-category">کمک‌یار داخل ویرایشگر</span><span class="ai-tool-number">05</span></div>
                <h3>دستیار کدنویسی در VS Code</h3>
                <p>دستیارهایی مانند GitHub Copilot می‌توانند تکمیل کد را پیشنهاد دهند، خطا را توضیح دهند یا برای تابعی که نوشته‌ای نمونهٔ آزمون بسازند.</p>
                <div class="ai-tool-tip"><strong>روش تمرین:</strong> اول کد خودت را بنویس؛ بعد از دستیار بخواه خطا را توضیح بدهد و یک تغییر کوچک پیشنهاد کند.</div>
                <div class="ai-tool-links"><a href="https://github.com/features/copilot" target="_blank" rel="noopener noreferrer">GitHub Copilot ↗</a></div>
            </article>

            <article class="ai-tool-card ai-accent-blue">
                <div class="ai-tool-card-top"><span class="ai-tool-category">پایتون در مرورگر</span><span class="ai-tool-number">06</span></div>
                <h3>Google Colab</h3>
                <p>برای شروع Python و اجرای notebook در مرورگر، بدون راه‌اندازی محیط پایتون روی رایانهٔ خودت. برای تمرین‌های مرحله‌ای و آزمایش ایده‌ها مناسب است.</p>
                <div class="ai-tool-tip"><strong>با AI ترکیبش کن:</strong> از مدل بخواه یک سلول را خط‌به‌خط توضیح دهد؛ بعد مقدار ورودی را عوض کن و نتیجه را پیش‌بینی کن.</div>
                <div class="ai-tool-links"><a href="https://colab.research.google.com/" target="_blank" rel="noopener noreferrer">Google Colab ↗</a></div>
            </article>

            <article class="ai-tool-card ai-accent-coral">
                <div class="ai-tool-card-top"><span class="ai-tool-category">تمرین سریع آنلاین</span><span class="ai-tool-number">07</span></div>
                <h3>Replit</h3>
                <p>یک محیط برنامه‌نویسی آنلاین برای شروع سریع و ساخت تمرین‌های کوچک. هر بخش را اجرا کن، ورودی و خروجی را ببین و کد را با دست خودت تغییر بده.</p>
                <div class="ai-tool-tip"><strong>پروژهٔ کوچک:</strong> یک برنامهٔ محاسبهٔ معدل بساز و حالت نمرهٔ نامعتبر را هم آزمایش کن.</div>
                <div class="ai-tool-links"><a href="https://replit.com/" target="_blank" rel="noopener noreferrer">Replit ↗</a></div>
            </article>

            <article class="ai-tool-card ai-accent-lime">
                <div class="ai-tool-card-top"><span class="ai-tool-category">نمونهٔ اولیهٔ رابط</span><span class="ai-tool-number">08</span></div>
                <h3>v0 و Bolt</h3>
                <p>از روی توضیح متنی، نمونهٔ اولیهٔ رابط کاربری یا یک ایدهٔ وب بساز. این خروجی نقطهٔ شروع است، نه محصول آمادهٔ انتشار.</p>
                <div class="ai-tool-tip"><strong>بعد از ساخت:</strong> کد، مسیر داده، اعتبارسنجی فرم و امنیت را بررسی کن و مطمئن شو خودت می‌توانی هر بخش را توضیح بدهی.</div>
                <div class="ai-tool-links">
                    <a href="https://v0.dev/" target="_blank" rel="noopener noreferrer">v0 ↗</a>
                    <a href="https://bolt.new/" target="_blank" rel="noopener noreferrer">Bolt ↗</a>
                </div>
            </article>
        </div>
    </section>

    <section class="ai-tool-section page-shell" id="ai-network" aria-labelledby="ai-network-title">
        <div class="ai-section-heading">
            <div><span class="section-index">03 / آزمایشگاه و عیب‌یابی</span><h2 id="ai-network-title">برای رشتهٔ شبکه</h2></div>
            <p>مدل می‌تواند توضیح بدهد و پیشنهاد بدهد؛ اجرای دستور و دیدن نتیجه با خود هنرجو و در محیط آزمایشگاهی است.</p>
        </div>
        <div class="ai-tool-grid ai-network-grid">
            <article class="ai-tool-card ai-tool-card-wide ai-accent-violet">
                <div class="ai-tool-card-top"><span class="ai-tool-category">راهنمای اختصاصی این سایت</span><span class="ai-tool-number">09</span></div>
                <h3>مربی هوش مصنوعی برای عیب‌یابی شبکه</h3>
                <p>از مدل بخواه subnetting، VLAN یا routing را با یک مثال ساختگی توضیح دهد، خروجی دستورهای <code>show</code> را بخواند یا برای Packet Tracer و GNS3 تمرین مرحله‌ای پیشنهاد کند.</p>
                <div class="ai-tool-tip"><strong>قانون کارگاه:</strong> دستور را در شبیه‌ساز اجرا کن؛ تا نتیجهٔ گام فعلی را بررسی نکرده‌ای، سراغ گام بعد نرو.</div>
                <div class="ai-prompt-panel">
                    <div class="ai-prompt-heading"><strong>پرامپت نمونه برای تمرین</strong><span>نام و نشانی‌ها را ساختگی نگه دار</span></div>
                    <pre dir="rtl"><code>من هنرجوی شبکه‌ام و فقط در یک محیط آزمایشگاهی تمرین می‌کنم.
هدف: [مثلاً پیدا کردن علت ارتباط‌نداشتن دو رایانه]
توپولوژی و نشانی‌های ساختگی: [شرح کوتاه]
خروجی دستور یا لاگِ پاک‌سازی‌شده: [اینجا قرار می‌دهم]

لطفاً اول مسئله را با زبان ساده توضیح بده. سپس فقط یک گام برای Packet Tracer یا GNS3 پیشنهاد کن؛ هر بخش دستور و خروجی مورد انتظار را توضیح بده و بعد منتظر نتیجهٔ من بمان. دستور مخرب یا تغییری روی شبکهٔ واقعی پیشنهاد نکن.</code></pre>
                </div>
            </article>

            <article class="ai-tool-card ai-tool-card-wide ai-accent-blue">
                <div class="ai-tool-card-top"><span class="ai-tool-category">محیط تمرین، نه هوش مصنوعی</span><span class="ai-tool-number">10</span></div>
                <h3>Packet Tracer، GNS3 و Wireshark</h3>
                <p>این‌ها خودشان دستیار هوش مصنوعی نیستند؛ محیط و ابزار تمرینی‌اند که پیشنهادهای مدل را می‌توان در آن‌ها بررسی کرد. برای توضیح بسته‌ها، فقط خلاصهٔ پاک‌سازی‌شده را با AI در میان بگذار.</p>
                <ul class="ai-tool-list">
                    <li>Packet Tracer یا GNS3 برای ساخت توپولوژی و آزمایش پیکربندی.</li>
                    <li>Wireshark برای دیدن و تحلیل بسته‌های شبکه.</li>
                    <li>پس از تمرین، نتیجه را با دستورها و مستندات مرجع تطبیق بده.</li>
                </ul>
                <div class="ai-tool-links">
                    <a href="https://www.netacad.com/cisco-packet-tracer" target="_blank" rel="noopener noreferrer">Cisco Packet Tracer ↗</a>
                    <a href="https://www.gns3.com/software" target="_blank" rel="noopener noreferrer">GNS3 ↗</a>
                    <a href="https://www.wireshark.org/" target="_blank" rel="noopener noreferrer">Wireshark ↗</a>
                </div>
            </article>
        </div>
    </section>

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
