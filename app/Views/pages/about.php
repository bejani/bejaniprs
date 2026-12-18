<?php $pageTitle = 'دربارهٔ من'; ?>
<section class="page-hero page-shell">
    <div class="profile-orbit"><?php if (!empty($site['profile_image'])): ?><img class="profile-photo" src="<?= e(app_url('/profile-image')) ?>" alt="عکس <?= e($site['owner_name']) ?>"><?php else: ?><span class="profile-monogram">ب<span>.</span></span><?php endif; ?><span class="profile-ring ring-a"></span><span class="profile-ring ring-b"></span><span class="profile-star" aria-hidden="true">✳</span></div>
    <div class="page-hero-copy"><span class="eyebrow-line"><span class="live-dot"></span><?= e($site['eyebrow']) ?></span><h1>سلام، من <?= e($site['owner_name']) ?> هستم.</h1><p><?= e($site['about']) ?></p>
        <?php if (!empty($site['location'])): ?><p class="profile-meta"><?= e($site['location']) ?></p><?php endif; ?>
        <div class="hero-actions">
            <a class="button button-primary" href="<?= e(app_url('/apps')) ?>">رفتن به قفسهٔ اپ‌ها <?= icon('arrow') ?></a>
            <a class="button button-outline" href="<?= e(app_url('/contact')) ?>">ارتباط با مدیر سایت</a>
            <?php if (!empty($site['email'])): ?><a class="button button-quiet" href="mailto:<?= e($site['email']) ?>">ارسال پیام</a><?php endif; ?>
        </div>
    </div>
</section>
<section class="about-story page-shell">
    <div class="section-index">چرا این سایت؟</div>
    <div><h2>چیزهای شخصی،<br><span>با راهی ساده برای شریک‌شدن.</span></h2><p><?= e($site['intro']) ?></p><p>بخشی از این فضا عمومی است و هر بازدیدکننده‌ای می‌تواند از آن استفاده کند. بخش خصوصی برای کسانی است که حساب کاربری دارند و به مورد مشخصی دسترسی گرفته‌اند.</p></div>
</section>
<section class="about-resume page-shell" aria-labelledby="resume-title">
    <div class="about-resume-heading">
        <span class="section-index">مسیر علمی و حرفه‌ای</span>
        <div><h2 id="resume-title">فناوری،<br><span>در خدمت سلامت و یادگیری.</span></h2><p>پژوهشگر انفورماتیک سلامت با پیشینهٔ مهندسی نرم‌افزار؛ علاقه‌مند به شبیه‌سازی پزشکی، واقعیت مجازی، سلامت دیجیتال و آموزش مبتنی بر فناوری.</p></div>
    </div>
    <div class="resume-card-grid">
        <article class="resume-card resume-card-violet"><span class="resume-card-label">پژوهش دکتری · ۲۰۱۸–۲۰۲۳</span><h3>شبیه‌ساز برونکوسکوپی با واقعیت مجازی</h3><p>طراحی مدل سه‌بعدی راه‌های هوایی و یک شبیه‌ساز کم‌هزینه؛ ردیابی برونکوسکوپ با Arduino و C# و ارزیابی کاربردپذیری و اثربخشی آموزشی.</p></article>
        <article class="resume-card resume-card-coral"><span class="resume-card-label">آموزش و راهبری پروژه · ۲۰۰۶–۲۰۱۵</span><h3>برنامه‌نویسی در کنار پروژه‌های واقعی</h3><p>هدایت پروژه‌های برنامه‌نویسی دانشجویان دانشگاه فنی‌وحرفه‌ای با همکاری صنعت، آموزش زبان‌های برنامه‌نویسی و همراهی در استقرار و نگهداری پروژه‌ها.</p></article>
        <article class="resume-card resume-card-blue"><span class="resume-card-label">پروژهٔ کارشناسی ارشد · ۲۰۱۵</span><h3>امنیت اطلاعات پزشکی</h3><p>پیاده‌سازی روشی برای جای‌گذاری رمزگذاری‌شدهٔ متن گزارش پزشکی در تصاویر MRI با زبان Java.</p></article>
    </div>
    <div class="resume-detail-grid">
        <section class="resume-detail-card" aria-labelledby="education-title">
            <h3 id="education-title">تحصیلات</h3>
            <ul class="resume-education-list">
                <li><strong>دکتری مدیریت اطلاعات سلامت</strong><span>دانشگاه علوم پزشکی تبریز · ۲۰۱۶–۲۰۲۶</span><p>رساله: طراحی و ارزیابی شبیه‌ساز برونکوسکوپی مبتنی بر واقعیت مجازی.</p></li>
                <li><strong>کارشناسی ارشد انفورماتیک پزشکی</strong><span>دانشگاه علوم پزشکی تهران · ۲۰۱۳–۲۰۱۶</span></li>
                <li><strong>کارشناسی مهندسی نرم‌افزار</strong><span>دانشگاه خوارزمی · ۱۹۹۹–۲۰۰۴</span></li>
            </ul>
            <p class="resume-award">رتبهٔ سوم آزمون ورودی کارشناسی ارشد و انتخاب به‌عنوان دانشجوی ممتاز دانشگاه علوم پزشکی تهران در سال ۲۰۱۲.</p>
        </section>
        <section class="resume-detail-card" aria-labelledby="expertise-title">
            <h3 id="expertise-title">حوزه‌ها و ابزارها</h3>
            <div class="resume-tags"><span>انفورماتیک سلامت</span><span>شبیه‌سازی پزشکی</span><span>واقعیت مجازی</span><span>Unity</span><span>Python</span><span>C#</span><span>PHP</span><span>JavaScript</span><span>Arduino</span><span>MySQL</span><span>SQL Server</span><span>R و SPSS</span></div>
            <p>ترکیب پژوهش سلامت با طراحی و ارزیابی نرم‌افزار، از سامانه‌های اطلاعات سلامت تا ابزارهای آموزشی و مراقبت دیجیتال.</p>
        </section>
    </div>
    <section class="resume-publications" aria-labelledby="publications-title">
        <div class="resume-publications-heading"><span class="section-index">پژوهش‌های منتشرشده</span><h3 id="publications-title">چند مقالهٔ منتخب</h3></div>
        <ol class="resume-publication-list">
            <li><a href="https://doi.org/10.1002/hsr2.1398" target="_blank" rel="noopener noreferrer">The effects of virtual reality-based bronchoscopy simulator on learning outcomes of medical trainees: A systematic review</a><span>Health Science Reports · ۲۰۲۳</span></li>
            <li><a href="https://doi.org/10.1186/s12911-021-01661-0" target="_blank" rel="noopener noreferrer">Prevention and control of urinary tract stones using a smartphone-based self-care application: design and evaluation</a><span>BMC Medical Informatics and Decision Making · ۲۰۲۱</span></li>
            <li><a href="https://doi.org/10.1186/s12894-022-01127-z" target="_blank" rel="noopener noreferrer">A smartphone-based self-care application for patients with urinary tract stones: identification of information content and functional capabilities</a><span>BMC Urology · ۲۰۲۲</span></li>
            <li><a href="https://doi.org/10.4314/ejhs.v31i1.10" target="_blank" rel="noopener noreferrer">Improving Self-Care Management in Patients with Breast Cancer through Health Literacy Promotion</a><span>Ethiopian Journal of Health Sciences · ۲۰۲۱</span></li>
        </ol>
    </section>
</section>
<section class="profile-links page-shell">
    <span class="section-index">در وب</span>
    <div class="profile-link-list">
        <?php if (!empty($site['github'])): ?><a href="<?= e($site['github']) ?>" target="_blank" rel="noopener noreferrer"><span>01</span><strong>GitHub</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (!empty($site['linkedin'])): ?><a href="<?= e($site['linkedin']) ?>" target="_blank" rel="noopener noreferrer"><span>02</span><strong>LinkedIn</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (!empty($site['website'])): ?><a href="<?= e($site['website']) ?>" target="_blank" rel="noopener noreferrer"><span>03</span><strong>وب‌سایت</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (!empty($site['email'])): ?><a href="mailto:<?= e($site['email']) ?>"><span>04</span><strong>ایمیل</strong><span class="link-arrow">↗</span></a><?php endif; ?>
        <?php if (empty($site['github']) && empty($site['linkedin']) && empty($site['website']) && empty($site['email'])): ?><p class="muted-note">راه‌های ارتباطی را می‌توانید از بخش تنظیمات پنل مدیریت اضافه کنید.</p><?php endif; ?>
    </div>
</section>
