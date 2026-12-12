# bejaniprs

> prs web app for bejani

وب‌سایت شخصی فارسی و راست‌چین برای معرفی محمود بجانی و انتشار اپلیکیشن‌ها و محتوا؛ با کاتالوگ عمومی، فضای خصوصی با دسترسیِ اختصاصی هر کاربر، و پنل مدیریت. پیاده‌سازی با PHP 8.3، MySQL و PDO است.

## راه‌اندازی سریع با Docker

پیش‌نیاز: Docker و Docker Compose.

```bash
cp .env.example .env
# مقادیر MYSQL_PASSWORD و MYSQL_ROOT_PASSWORD را فقط برای محیط محلی تغییر دهید.
docker compose up -d --build
docker compose exec app php bin/migrate.php
docker compose exec -it app php bin/create-admin.php
```

در فرمان ساخت مدیر، نام کاربری و رمز را تعاملی وارد کنید. رمز ثابت یا مدیر پیش‌فرضی وجود ندارد. سپس سایت در `http://localhost:8080` در دسترس است. ورود مدیر به `/login` و پنل مدیریت به `/admin` می‌رود. از بخش کاربران، حساب دعوت‌شده بسازید و آیتم‌های مجاز را برای او انتخاب کنید.

برای توقف: `docker compose down`. Docker دادهٔ MySQL را در volume `mysql_data` و فایل‌های بارگذاری‌شده را در volume `uploads_data` نگه می‌دارد؛ هر دو با restart حفظ می‌شوند. فرمان `docker compose down -v` هر دو volume و تمام داده‌های محلی آن‌ها را حذف می‌کند؛ در کار واقعی از آن استفاده نکنید.

## اجرای پروژه در Laragon

پوشهٔ پروژه را در `C:\laragon\www\bejaniprs` قرار دهید، Apache و MySQL را از Laragon روشن کنید و در مرورگر `http://localhost/bejaniprs/` را باز کنید. فایل `index.php` در ریشهٔ پروژه درخواست‌ها را به برنامه می‌فرستد؛ مسیرهایی مانند `/apps` و `/about` و فایل CSS نیز با همین آدرس پایه کار می‌کنند. در Laragon، `mod_rewrite` باید فعال و `AllowOverride All` برای پوشهٔ `www` مجاز باشد. قواعد ریشه دسترسی مستقیم وب به فایل‌های کد، پیکربندی و ذخیره‌سازی را می‌بندند.

برای راه‌اندازی نخستین‌بار، `.env.example` را به `.env` کپی کنید. در `.env`، مقادیر `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` و `DB_PASSWORD` را با اتصال MySQL لارگون خود هماهنگ کنید و `APP_STORAGE_PATH` را روی `storage/uploads` بگذارید. برنامه `.env` را می‌خواند و قوانین `.htaccess` مانع دانلود مستقیم آن می‌شوند. دیتابیس خالی با نام `DB_NAME` باید از قبل در MySQL ایجاد شده باشد. سپس در Terminal داخل پوشهٔ پروژه اجرا کنید:

```powershell
php bin/migrate.php
php bin/create-admin.php
```

اگر Laragon برای پروژه دامنهٔ مجازی جداگانه تنظیم کرده و `DocumentRoot` آن مستقیماً همین پوشه است، همان دامنه را باز کنید؛ `index.php` مسیر پایه را به‌صورت خودکار تشخیص می‌دهد.

## اجرای مستقیم با PHP

PHP 8.3 به‌همراه افزونه‌های `pdo_mysql` و `mbstring`، یک MySQL در دسترس و متغیرهای محیطی لازم است. برنامه در شروع، اگر فایل `.env` در ریشه موجود باشد، مقادیرش را می‌خواند؛ متغیرهایی که از قبل در محیط تنظیم شده‌اند اولویت دارند.

```bash
php bin/migrate.php
php bin/create-admin.php
php -S 127.0.0.1:8080 -t public public/router.php
```

## تنظیمات مهم

- `DATABASE_URL`: اختیاری؛ اتصال MySQL به شکل URL، برای نمونه محیط‌های مدیریت‌شده. اگر تنظیم نشده باشد از `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` و در صورت نیاز `DB_SSL_CA` استفاده می‌شود.
- `APP_STORAGE_PATH`: پوشهٔ فایل‌های بارگذاری‌شده؛ باید بیرون از `public/` و قابل نوشتن برای PHP باشد.
- `APP_COOKIE_SECURE`: برای HTTP محلی `false`؛ در HTTPS تولیدی `true`. Preview HTTPS پشت پراکسی نیز از هدر پراکسی HTTPS استفاده می‌کند.
- `APP_MAX_UPLOAD_MB`: سقف حجم هر فایل؛ مقدار پیش‌فرض 50 مگابایت.
- `APP_URL`: آدرس عمومی نصب، در توسعه `http://localhost:8080`.

در Docker مقادیر توسعهٔ داخل نمونه برای استفادهٔ محلی‌اند؛ آن‌ها را برای میزبانی عمومی به رمزهای تصادفیِ قوی تغییر دهید. هیچ‌وقت فایل `.env` یا کلید GitHub را commit نکنید.

## حساب‌ها و مجوزها

ثبت‌نام عمومی بسته است. مدیر را فقط با `php bin/create-admin.php` از خط فرمان بسازید. مدیر می‌تواند کاربر بسازد/غیرفعال کند و از صفحهٔ هر کاربر تعیین کند کدام آیتم خصوصی برای او قابل مشاهده و دانلود باشد. محتوای پیش‌نویس برای کاربران عادی قابل دسترسی نیست.

## فایل‌ها و میزبانی

فایل‌ها با نام تصادفی و بیرون از web root نگهداری می‌شوند و فقط از مسیر دانلودِ دارای کنترل دسترسی تحویل می‌گردند. در Docker توسعه، volume پایدار `uploads_data` فایل‌ها را حفظ می‌کند. میزبانی با فایل‌سیستم موقت به volume پایدار نیاز دارد؛ مسیر را با `APP_STORAGE_PATH` تنظیم کنید و محدودیت‌های PHP/Apache (`upload_max_filesize`, `post_max_size`) را با `APP_MAX_UPLOAD_MB` هماهنگ سازید.

## ساختار و تست

`app/` منطق برنامه و قالب‌ها، `database/migrations/` طرح MySQL نسخه‌دار، `bin/` فرمان‌های CLI، `public/` تنها مسیر قابل سرو، و `tests/` تست‌های سیاست دسترسی را دارد. اجرای تست‌ها و بررسی نحو PHP:

```bash
php tests/run.php
find app public bin tests -name '*.php' -print0 | xargs -0 -n1 php -l
```

این مخزن عمومی است؛ هیچ اطلاعات واقعی کاربر، رمز، کلید یا فایل بارگذاری‌شده‌ای را به آن اضافه نکنید.
