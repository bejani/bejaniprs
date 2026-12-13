# بکاپ و بازیابی BejaniPRS

ابزارهای این پروژه یک آرشیو `tar.gz` می‌سازند که شامل `database.sql`، فایل‌های بارگذاری‌شدهٔ برنامه، manifest و checksum هر فایل است. فایل `.env`، رمز دیتابیس، کلید Supabase و کلید GitHub داخل آرشیو قرار نمی‌گیرند. خروجی پیش‌فرض در `storage/backups/` ذخیره می‌شود؛ این مسیر در Git نادیده گرفته شده و از وب قابل دریافت مستقیم نیست.

آرشیو حاوی دادهٔ سایت، hash رمز کاربران، گزارش IP و اطلاعات مرورگر است؛ آن را خصوصی نگه دارید و پیش از انتقال به فضای ابری با ابزار رمزگذاری مورداعتماد خود رمز کنید. checksum خرابی ناخواسته را پیدا می‌کند، اما امضای اصالت نیست؛ آرشیو را از منبع ناشناس بازیابی نکنید.

## Laragon یا MySQL در دسترس محلی

در پوشهٔ پروژه، Terminal را باز کنید و اجرا کنید:

```bash
php bin/backup.php
```

این فرمان دیتابیسِ معرفی‌شده در `.env` و فایل‌های driver فعلی را می‌گیرد. با `FILE_STORAGE=local`، فایل‌های `storage/uploads` طبق `APP_STORAGE_PATH` در آرشیو می‌آیند؛ با `FILE_STORAGE=supabase`، فایل‌های برنامه زیر prefix `items/` از bucket خصوصی Supabase دریافت می‌شوند. برای نگهداری در مسیر دلخواه می‌توان از این شکل استفاده کرد:

```bash
php bin/backup.php --output="D:/Backups/bejaniprs.tar.gz"
```

پیش‌نیاز بکاپ Supabase این است که در `.env` محلی `FILE_STORAGE=supabase` و `SUPABASE_URL`, `SUPABASE_SECRET_KEY`, `SUPABASE_BUCKET` تنظیم شده باشند. کلید محرمانه را فقط در `.env` محلی نگه دارید؛ آن را در Git، چت یا فایل نمونه نگذارید.

## بکاپ دیتابیس تولیدی InfinityFree

InfinityFree اتصال MySQL از بیرون حساب میزبانی را نمی‌پذیرد؛ بنابراین اجرای بکاپ PDO از کامپیوتر شما مستقیماً به دیتابیس production وصل نمی‌شود. دیتابیس را از داخل phpMyAdmin هاست صادر کنید، سپس با ابزار محلی فایل SQL را کنار فایل‌های Supabase بسته‌بندی کنید:

1. از control panel هاست وارد phpMyAdmin شوید، دیتابیس صحیح را باز کنید و از **Export** خروجی **SQL** بگیرید. فایل `.sql` یا `.sql.gz` را بیرون از web root و بیرون از پوشهٔ Git نگه دارید.
2. در پروژهٔ محلی، مقادیر Supabase را در `.env` محلی تنظیم کنید و `FILE_STORAGE=supabase` بگذارید. `--database-sql` باعث می‌شود ابزار به دیتابیس محلی/production وصل نشود.
3. فرمان زیر را با مسیر فایل خروجی جایگزین اجرا کنید:

   ```bash
   php bin/backup.php --database-sql="C:/Users/YourName/Downloads/bejaniprs.sql"
   ```

اگر phpMyAdmin هنگام export یا import زمان‌تمامی داد، جدول‌ها را به بخش‌های کوچک‌تر صادر/وارد کنید؛ مستند راهنمای InfinityFree دربارهٔ export محدود و import نیز همین مسیر phpMyAdmin را توضیح می‌دهد.

## بررسی و بازیابی

ابتدا آرشیو را فقط بررسی کنید؛ این حالت هیچ داده‌ای را تغییر نمی‌دهد:

```bash
php bin/restore.php storage/backups/bejaniprs-YYYYMMDD-HHMMSS.tar.gz
```

برای بازیابی، محیط مقصد را پیش از اجرا تنظیم کنید: `FILE_STORAGE` باید با driver آرشیو یکی باشد؛ برای Supabase، URL، کلید secret و bucket مقصد را در `.env` محلی تنظیم کنید. سپس:

```bash
php bin/restore.php storage/backups/bejaniprs-YYYYMMDD-HHMMSS.tar.gz --apply
```

فرمان از شما می‌خواهد دقیقاً `RESTORE` را تایپ کنید. فایل‌های موجود با کلید یکسان قبل از هر تغییری شناسایی می‌شوند و بدون گزینهٔ جداگانه هیچ فایلی جایگزین نمی‌شود. اگر آگاهانه می‌خواهید فایل‌های هم‌کلید را بازنویسی کنید، ابتدا از وضعیت فعلی بکاپ بگیرید و سپس `--overwrite` را اضافه کنید:

```bash
php bin/restore.php storage/backups/bejaniprs-YYYYMMDD-HHMMSS.tar.gz --apply --overwrite
```

این ابزار SQL را خودکار روی دیتابیس اجرا نمی‌کند. فایل SQL را در `storage/backups/restored/` استخراج می‌کند تا پیش از import مقصد را بررسی کنید. در InfinityFree آن را با phpMyAdmin import کنید؛ در Laragon هم می‌توانید از phpMyAdmin یا ابزار MySQL استفاده کنید. فایل‌های SQL ساخته‌شده توسط بکاپ مستقیم شامل `DROP TABLE IF EXISTS` هستند؛ بازیابی را ترجیحاً روی دیتابیس تازه/خالی انجام دهید. اگر قرار است دیتابیس فعلی را جایگزین کنید، قبل از import یک خروجی مستقل و سالم از وضعیت فعلی نگه دارید.

هیچ فایل موجودی از bucket حذف نمی‌شود؛ بازیابی فقط objectهای آرشیوشده را اضافه یا (با `--overwrite`) جایگزین می‌کند. اگر bucket جدیدی انتخاب می‌کنید، پس از تأیید بازیابی، همان bucket را در `.env` هاست تنظیم کنید. برای بازیابی کامل تولیدی، هم SQL را در phpMyAdmin وارد کنید و هم ابزار محلی را با Supabase مقصد اجرا کنید.

بازیابی چندین فایل تراکنشی نیست. اگر ارتباط قطع شود یا فایلی خطا بدهد، ممکن است بخشی از فایل‌ها منتقل شده باشد؛ مقصد را بررسی کنید و پس از بکاپ از وضعیت فعلی، در صورت نیاز دوباره با `--overwrite` اجرا کنید.

## محدودیت‌ها و منابع

ابزار محلی برای PHP 8، `pdo_mysql` (فقط وقتی SQL را مستقیماً از اتصال جاری می‌گیرد)، `Phar` و `zlib` طراحی شده است. فایل‌های ذخیره‌شدهٔ برنامه زیر `items/` پوشش داده می‌شوند؛ اشیای دستی خارج از این مسیر در آرشیو نیستند. زمان، فضای دیسک و پهنای باند برای آرشیوهای بزرگ کافی باشد. در حال حاضر backup زمان‌بندی‌شده نیست و باید آن را دستی اجرا و در محل امن دیگری نگهداری کنید.

- [محدودیت اتصال MySQL از بیرون InfinityFree](https://forum.infinityfree.com/t/issue-with-remote-mysql-database-connection/100347)
- [راهنمای export دیتابیس در phpMyAdmin در InfinityFree](https://forum.infinityfree.com/t/is-it-possible-to-export-an-sql-dump/122294)
- [راهنمای import فایل SQL در InfinityFree](https://forum.infinityfree.com/t/how-to-import-a-mysql-database-backup/49341)
- [Supabase Storage: فهرست‌کردن فایل‌ها](https://supabase.com/docs/reference/javascript/storage-from-list)
- [Supabase Storage: دانلود فایل از bucket خصوصی](https://supabase.com/docs/reference/javascript/storage-from-download)
- [Supabase Storage: بارگذاری فایل](https://supabase.com/docs/reference/javascript/storage-from-upload)
