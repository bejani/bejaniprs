<?php

declare(strict_types=1);

define('APP_BASE_PATH', '/bejaniprs');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Security\AccessPolicy;
use App\Repositories\AiToolRepository;
use App\Support\Backup;
use App\Support\ContentCatalog;
use App\Support\Slug;
use App\Support\Storage;
use App\Support\ProfileImage;
use App\Support\AparatVideo;
use App\Support\ActivitySpreadsheet;

$checks = 0;
$expect = static function (bool $condition, string $name) use (&$checks): void {
    $checks++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$name}\n");
        exit(1);
    }
    echo "PASS: {$name}\n";
};

$publishedPublic = ['status' => 'published', 'visibility' => 'public'];
$publishedPrivate = ['status' => 'published', 'visibility' => 'private'];
$draftPublic = ['status' => 'draft', 'visibility' => 'public'];
$guest = null;
$member = ['id' => 4, 'role' => 'member', 'is_active' => 1];
$admin = ['id' => 1, 'role' => 'admin', 'is_active' => 1];
$inactiveAdmin = ['id' => 1, 'role' => 'admin', 'is_active' => 0];

$expect(AccessPolicy::canView($publishedPublic, $guest, false), 'public published item is visible to guests');
$expect(!AccessPolicy::canView($publishedPrivate, $guest, false), 'private item is hidden from guests');
$expect(!AccessPolicy::canView($publishedPrivate, $member, false), 'private item is hidden without a grant');
$expect(AccessPolicy::canView($publishedPrivate, $member, true), 'private item is visible to an assigned member');
$expect(!AccessPolicy::canView($draftPublic, $member, false), 'draft is hidden from a member');
$expect(AccessPolicy::canView($draftPublic, $admin, false), 'admin can preview a draft');
$expect(!AccessPolicy::canView($publishedPrivate, $inactiveAdmin, true), 'inactive admin has no access');
$expect(AccessPolicy::canManage($admin), 'active admin can manage');
$expect(!AccessPolicy::canManage($member), 'member cannot manage');
$expect(app_url('/') === '/bejaniprs/', 'home link retains a Laragon subdirectory base path');
$expect(app_url('/apps') === '/bejaniprs/apps', 'page links retain a Laragon subdirectory base path');
$expect(app_url('/assets/site.css') === '/bejaniprs/assets/site.css', 'asset links retain a Laragon subdirectory base path');
$expect(app_url('/admin/items') === '/bejaniprs/admin/items', 'admin item editing retains a Laragon subdirectory base path');
$itemView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/items.php');
$itemCardView = (string) file_get_contents(APP_ROOT . '/app/Views/partials/item-card.php');
$userView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/users.php');
$expect(str_contains($itemView, "app_url('/admin/items')") && str_contains($itemView, "app_url('/download/'"), 'item and download links use the base-path helper');
$expect(str_contains($userView, "app_url('/admin/users')"), 'user edit links use the base-path helper');
$homeView = (string) file_get_contents(APP_ROOT . '/app/Views/pages/home.php');
$publicLayout = (string) file_get_contents(APP_ROOT . '/app/Views/layouts/public.php');
$siteCss = (string) file_get_contents(APP_ROOT . '/public/assets/site.css');
$expect(str_contains($homeView, 'آموزش‌ها و ویدئوها') && str_contains($homeView, 'اطلاعیه‌های آموزشی')
    && str_contains($homeView, 'اپلیکیشن‌ها و ابزارها'), 'home page presents the three clear content pathways');
$expect(str_contains($homeView, "'category' => \\App\\Support\\ContentCatalog::ANNOUNCEMENTS_CATEGORY"), 'announcement home card links to the fixed category filter');
$expect(str_contains($publicLayout, 'آموزش‌ها و ویدئوها') && str_contains($publicLayout, 'اطلاعیه‌های آموزشی')
    && str_contains($publicLayout, 'دربارهٔ من') && str_contains($publicLayout, 'ورود خصوصی')
    && str_contains($publicLayout, 'راهنمای هوش مصنوعی'), 'public navigation includes learning, AI guide, about, and private login');
$themeScript = (string) file_get_contents(APP_ROOT . '/public/assets/theme.js');
$expect(str_contains($publicLayout, 'data-public-menu-toggle')
    && str_contains($publicLayout, 'id="public-main-nav"')
    && str_contains($siteCss, '.public-menu-toggle')
    && str_contains($themeScript, 'bindPublicMenu'), 'public navigation includes an accessible mobile hamburger menu');
$expect(str_contains($siteCss, '.pathway-grid') && str_contains($siteCss, '@media (max-width: 720px)')
    && str_contains($siteCss, '.main-nav { order: 3; width: 100%; justify-content: center; flex-wrap: wrap;'), 'pathway cards and five-link navigation have responsive mobile styles');
$expect(str_contains($homeView, 'hero-neural-code.webp') && str_contains($homeView, 'alt=""')
    && str_contains($siteCss, '.hero-neural-art') && str_contains($siteCss, '@media (max-width: 720px)'), 'reference-based hero artwork is decorative and has responsive styling');
$heroArtwork = APP_ROOT . '/public/assets/images/hero-neural-code.webp';
$expect(is_file($heroArtwork) && filesize($heroArtwork) < 50000, 'reference-based hero crop is present as a compact public asset');
$expect(str_contains($siteCss, '.main-nav a { font-size: 16px; }')
    && str_contains($siteCss, '.item-card-copy p { font-size: 14px; }')
    && str_contains($siteCss, '.admin-top-nav a, .admin-logout { font-size: 14px; }'), 'public and admin card/menu text is sized for readability');
$expect(str_contains($publicLayout, 'filemtime(APP_ROOT . \'/public/assets/site.css\')')
    && str_contains((string) file_get_contents(APP_ROOT . '/app/Views/layouts/admin.php'), 'filemtime(APP_ROOT . \'/public/assets/site.css\')'), 'public and admin stylesheets use cache-busting versions');
$adminLayoutForTheme = (string) file_get_contents(APP_ROOT . '/app/Views/layouts/admin.php');
$themeScript = (string) file_get_contents(APP_ROOT . '/public/assets/theme.js');
$expect(str_contains($publicLayout, 'data-theme-toggle') && str_contains($adminLayoutForTheme, 'data-theme-toggle')
    && str_contains($themeScript, 'localStorage.setItem(storageKey') && str_contains($themeScript, 'root.dataset.theme'), 'light/dark theme switch is available in both headers and persists across pages');
$expect(str_contains($siteCss, 'linear-gradient(108deg, #087f79') && str_contains($siteCss, ':root[data-theme="dark"]'), 'teal-violet navigation palette and dark surfaces are defined');
$aiToolsView = (string) file_get_contents(APP_ROOT . '/app/Views/pages/ai-tools.php');
$aiToolsApplication = (string) file_get_contents(APP_ROOT . '/app/Application.php');
$aiToolsRoutes = json_decode((string) file_get_contents(APP_ROOT . '/public/manus-routes.json'), true);
$aiToolsMigration = (string) file_get_contents(APP_ROOT . '/database/migrations/006_ai_tools.sql');
$adminAiToolsView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/ai-tools.php');
$expect(str_contains($aiToolsApplication, "\$path === '/ai-tools'")
    && in_array('/ai-tools', array_column($aiToolsRoutes['routes'] ?? [], 'path'), true), 'AI guide route is wired and present in the route manifest');
$expect(str_contains($aiToolsMigration, 'CREATE TABLE IF NOT EXISTS ai_tools')
    && str_contains($aiToolsMigration, 'INSERT IGNORE INTO ai_tools')
    && str_contains($aiToolsMigration, 'links_json') && str_contains($aiToolsMigration, 'is_active'), 'AI tools migration creates the editable catalog and seeds the existing guide');
$validAiLinks = AiToolRepository::parseLinksInput("سرویس | https://example.com/\nجزوه | /apps?kind=content");
$expect(count($validAiLinks) === 2 && $validAiLinks[1]['url'] === '/apps?kind=content', 'AI tool links accept HTTPS and internal site paths');
$unsafeAiLinkRejected = false;
try {
    AiToolRepository::parseLinksInput('دستکاری | javascript:alert(1)');
} catch (InvalidArgumentException) {
    $unsafeAiLinkRejected = true;
}
$expect($unsafeAiLinkRejected, 'AI tool links reject script URLs');
$adminAiRoute = in_array('/admin/ai-tools', array_column($aiToolsRoutes['routes'] ?? [], 'path'), true);
$adminAiRouteGuarded = strpos($aiToolsApplication, "if (str_starts_with(\$path, '/admin'))") < strpos($aiToolsApplication, "if (\$path === '/admin/ai-tools')");
$expect($adminAiRoute && $adminAiRouteGuarded
    && str_contains($adminLayoutForTheme, "app_url('/admin/ai-tools')")
    && str_contains((string) file_get_contents(APP_ROOT . '/app/Controllers/AdminController.php'), 'public function aiTools(string $method): void'), 'AI tools admin route is registered inside the manager guard and linked in admin navigation');
$toolsBySection = [
    'shared' => [[
        'section_key' => 'shared', 'category' => 'آزمایشی', 'title' => 'ابزار <script>alert(1)</script>',
        'description' => 'توضیح آزمایشی', 'tip_label' => 'تمرین', 'tip' => 'گام اول', 'note_label' => '',
        'note' => '', 'details' => '', 'prompt_heading' => '', 'prompt_hint' => '', 'prompt' => '',
        'links' => [['label' => 'سرویس', 'url' => 'https://example.com/']], 'accent' => 'violet',
    ]],
    'software' => [],
    'network' => [[
        'section_key' => 'network', 'category' => 'پرامپت', 'title' => 'مربی شبکه', 'description' => 'راهنمای تمرین',
        'tip_label' => '', 'tip' => '', 'note_label' => '', 'note' => '', 'details' => "مورد نخست\nمورد دوم",
        'prompt_heading' => 'پرامپت نمونه', 'prompt_hint' => 'دادهٔ ساختگی', 'prompt' => 'فقط در آزمایشگاه تمرین کن.',
        'links' => [], 'accent' => 'blue',
    ]],
];
ob_start();
require APP_ROOT . '/app/Views/pages/ai-tools.php';
$renderedAiGuide = (string) ob_get_clean();
$expect(substr_count($renderedAiGuide, 'class="ai-tool-card ') === 2
    && str_contains($renderedAiGuide, '&lt;script&gt;alert(1)&lt;/script&gt;')
    && !str_contains($renderedAiGuide, '<script>alert(1)</script>')
    && !str_contains($renderedAiGuide, 'قیمت') && !str_contains($renderedAiGuide, 'رایگان')
    && str_contains($renderedAiGuide, 'مورد نخست') && str_contains($renderedAiGuide, 'فقط در آزمایشگاه تمرین کن.'), 'public AI guide renders managed sections, tips, lists and prompts as escaped text');
$tools = [[
    'id' => 7, 'section_key' => 'shared', 'category' => 'آزمایشی', 'title' => 'کارت مدیریت',
    'description' => 'متن', 'tip_label' => '', 'tip' => '', 'note_label' => '', 'note' => '', 'details' => '',
    'prompt_heading' => '', 'prompt_hint' => '', 'prompt' => '', 'links' => [], 'accent' => 'violet',
    'sort_order' => 10, 'is_active' => 1,
]];
$editing = null;
$sectionLabels = AiToolRepository::SECTION_LABELS;
$accents = AiToolRepository::ACCENTS;
$csrfToken = 'test-csrf-token';
ob_start();
require APP_ROOT . '/app/Views/admin/ai-tools.php';
$renderedAiAdmin = (string) ob_get_clean();
$expect(str_contains($adminAiToolsView, 'name="action" value="delete"')
    && str_contains($renderedAiAdmin, 'افزودن ابزار جدید') && str_contains($renderedAiAdmin, 'id="ai-tool-form"')
    && str_contains($renderedAiAdmin, 'name="section_key"')
    && str_contains($renderedAiAdmin, 'name="links_text"')
    && str_contains($renderedAiAdmin, 'کارت مدیریت'), 'admin AI tools view provides create/edit/delete fields and lists existing cards');
$expect(str_contains($homeView, "app_url('/ai-tools')") && str_contains($homeView, 'هوش مصنوعی در هنرستان'), 'home page links to the dedicated AI guide');
$items = [];
$user = null;
$kindFilter = 'content';
$categoryFilter = ContentCatalog::ANNOUNCEMENTS_CATEGORY;
$categories = [ContentCatalog::ANNOUNCEMENTS_CATEGORY];
ob_start();
require APP_ROOT . '/app/Views/pages/apps.php';
$announcementEmptyView = (string) ob_get_clean();
$expect(str_contains($announcementEmptyView, 'اطلاعیه‌های آموزشی') && str_contains($announcementEmptyView, 'هنوز اطلاعیه‌ای برای نمایش نیست.')
    && str_contains($announcementEmptyView, 'پاک‌کردن فیلتر'), 'announcement catalog keeps its specific empty state when there are no visible items');
$expect(!str_contains($announcementEmptyView, 'هنوز موردی برای نمایش نیست.'), 'announcement empty state does not fall back to generic catalog copy');
$storageSource = (string) file_get_contents(APP_ROOT . '/app/Support/Storage.php');
$rootHtaccess = (string) file_get_contents(APP_ROOT . '/.htaccess');
$adminLayout = (string) file_get_contents(APP_ROOT . '/app/Views/layouts/admin.php');
$uploadScript = (string) file_get_contents(APP_ROOT . '/public/assets/upload-progress.js');
$itemRepositorySource = (string) file_get_contents(APP_ROOT . '/app/Repositories/ItemRepository.php');
$adminControllerSource = (string) file_get_contents(APP_ROOT . '/app/Controllers/AdminController.php');
$expect(str_contains($itemView, 'data-upload-progress-form') && str_contains($itemView, 'data-upload-progress-bar'), 'admin item form includes an accessible upload progress bar');
$editing = null;
$items = [];
$categories = [];
$csrfToken = 'test-csrf-token';
ob_start();
require APP_ROOT . '/app/Views/admin/items.php';
$renderedAdminItems = (string) ob_get_clean();
$expect(str_contains($renderedAdminItems, 'accept=".apk,.ipa,.zip,.pdf,.ppt,.pptx,.xls,.xlsx')
    && str_contains($renderedAdminItems, 'فایل اکسل (XLS/XLSX)')
    && str_contains($renderedAdminItems, 'فایل قابل‌اشتراک'), 'admin upload form renders the supported attachment formats');
$expect(str_contains($itemView, 'name="card_badge"')
    && str_contains($renderedAdminItems, 'name="card_badge"')
    && str_contains($itemCardView, 'card_badge'), 'admin item form and public card support the editable card badge');
$expect(str_contains($itemView, 'name="q"')
    && str_contains($itemView, 'name="kind"')
    && str_contains($itemView, 'activity-pagination')
    && str_contains($itemRepositorySource, 'public function adminList(')
    && str_contains($adminControllerSource, "\$_GET['q']"), 'admin content supports server-side search, filters and pagination');
$items = [[
    'id' => 12, 'kind' => 'app', 'title' => 'ابزار آزمایشی', 'slug' => 'test-tool',
    'visibility' => 'public', 'status' => 'published', 'grant_count' => 2, 'view_count' => 34,
]];
ob_start();
require APP_ROOT . '/app/Views/admin/items.php';
$renderedAdminItemsWithViews = (string) ob_get_clean();
$expect(str_contains($renderedAdminItemsWithViews, 'class="admin-list-metrics"')
    && str_contains($renderedAdminItemsWithViews, '34') && str_contains($renderedAdminItemsWithViews, 'بازدید'), 'admin item list renders the per-item view count');
$expect(str_contains($adminLayout, "app_url('/assets/upload-progress.js')") && str_contains($uploadScript, "request.upload.addEventListener('progress'"), 'admin layout loads the upload progress handler');
$expect(str_contains($uploadScript, "form.getAttribute('action')") && !str_contains($uploadScript, 'form.action'), 'upload handler avoids submit-button name collision with form.action');
$activityRepository = (string) file_get_contents(APP_ROOT . '/app/Repositories/ActivityRepository.php');
$itemRepositorySource = (string) file_get_contents(APP_ROOT . '/app/Repositories/ItemRepository.php');
$activityMigration = (string) file_get_contents(APP_ROOT . '/database/migrations/002_item_activity.sql');
$activityView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/activity.php');
$activitySpreadsheetSource = (string) file_get_contents(APP_ROOT . '/app/Support/ActivitySpreadsheet.php');
$siteController = (string) file_get_contents(APP_ROOT . '/app/Controllers/SiteController.php');
$downloadController = (string) file_get_contents(APP_ROOT . '/app/Controllers/DownloadController.php');
$application = (string) file_get_contents(APP_ROOT . '/app/Application.php');
$adminController = (string) file_get_contents(APP_ROOT . '/app/Controllers/AdminController.php');
$expect(substr_count($itemRepositorySource, "event_type = 'view'") >= 4
    && !str_contains($itemRepositorySource, "event_type = 'download'"), 'public, assigned and admin item queries count view events only and default to zero');
$expect(str_contains($adminController, "event_type = 'view') AS view_count")
    && str_contains($adminController, 'AS grant_count'), 'admin item query returns view and access counts together');
$profileImageController = (string) file_get_contents(APP_ROOT . '/app/Controllers/ProfileImageController.php');
$settingsView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/settings.php');
$aboutView = (string) file_get_contents(APP_ROOT . '/app/Views/pages/about.php');
$dashboardView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/dashboard.php');
$expect(str_contains($application, "'/admin/activity'") && str_contains($activityView, 'IP'), 'admin activity report route and visitor information are present');
$expect(str_contains($application, "'/admin/activity/export'")
    && str_contains($adminController, 'public function activityExport(string $method): void')
    && str_contains($adminController, 'ActivitySpreadsheet::download($events)'), 'activity export endpoint is routed through the admin controller');
$expect(str_contains($activityRepository, 'public function export(string $eventType = \'\', int $itemId = 0)')
    && str_contains($activityRepository, 'ORDER BY created_at DESC, id DESC')
    && !str_contains(substr($activityRepository, strpos($activityRepository, 'public function export(')), 'LIMIT '), 'activity export returns every matching row without pagination');
$expect(str_contains($activityView, "app_url('/admin/activity/export')")
    && str_contains($activityView, 'http_build_query($filterQuery)')
    && str_contains($activityView, 'نه فقط صفحهٔ فعلی'), 'activity export preserves current report filters and includes all pages');
$expect(str_contains($activitySpreadsheetSource, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
    && str_contains($activitySpreadsheetSource, '\\xEF\\xBB\\xBF')
    && str_contains($activitySpreadsheetSource, 'inlineStr'), 'activity exporter supports Excel XLSX and a UTF-8 CSV fallback with text-safe cells');
if (class_exists(\PharData::class)) {
    $xlsxPath = ActivitySpreadsheet::createXlsx([[
        'created_at' => '2026-12-14 12:30:00',
        'event_type' => 'view',
        'item_title_snapshot' => 'عنوان <آزمایشی>',
        'item_slug_snapshot' => 'test-item',
        'account_username' => '',
        'account_display_name' => '',
        'account_role' => '',
        'ip_address' => '=2+2',
        'user_agent' => 'Browser & test',
    ]]);
    $xlsxArchive = new \PharData($xlsxPath, 0, null, \Phar::ZIP);
    $worksheetXml = $xlsxArchive['xl/worksheets/sheet1.xml']->getContent();
    $packageTypesXml = $xlsxArchive['[Content_Types].xml']->getContent();
    $privateTemporaryPermissions = (fileperms($xlsxPath) & 0777) === 0600
        && (fileperms(dirname($xlsxPath)) & 0777) === 0700;
    unset($xlsxArchive);
    unlink($xlsxPath);
    $expect(str_contains($packageTypesXml, 'spreadsheetml.sheet.main+xml')
        && str_contains($worksheetXml, 'عنوان &lt;آزمایشی&gt;')
        && str_contains($worksheetXml, 't="inlineStr"')
        && str_contains($worksheetXml, '=2+2')
        && $privateTemporaryPermissions, 'generated XLSX has a valid package, text-safe cells and a private temporary file');
}
$renderActivityReport = static function (): string {
    $eventType = 'view';
    $itemId = 12;
    $items = [['id' => 12, 'title' => 'ابزار آزمایشی']];
    $events = [];
    $total = 51;
    $page = 2;
    $pages = 2;
    ob_start();
    require APP_ROOT . '/app/Views/admin/activity.php';
    return (string) ob_get_clean();
};
$renderedActivity = $renderActivityReport();
$expect(str_contains($renderedActivity, '/bejaniprs/admin/activity/export?type=view&amp;item=12')
    && str_contains($renderedActivity, 'نه فقط صفحهٔ فعلی'), 'rendered activity report retains selected filters in the export link');
$expect(str_contains($application, "'/profile-image'") && str_contains($profileImageController, 'ProfileImage::isSafeKey'), 'profile image route serves only validated image keys');
$expect(str_contains($settingsView, 'name="profile_image"') && str_contains($settingsView, 'enctype="multipart/form-data"') && str_contains($adminController, 'ProfileImage::validateUpload'), 'admin profile settings accept and validate image uploads');
$expect(str_contains($aboutView, "app_url('/profile-image')") && str_contains($settingsView, 'remove_profile_image'), 'public about page shows the uploaded portrait and admin can remove it');
$defaultSiteSettings = require APP_ROOT . '/config/site.php';
$expect(str_contains($aboutView, 'دکتری مدیریت اطلاعات سلامت') && str_contains($aboutView, 'شبیه‌ساز برونکوسکوپی')
    && str_contains($aboutView, 'دانشگاه خوارزمی') && str_contains($aboutView, 'آزمون ورودی کارشناسی ارشد'), 'about page includes selected education, research, teaching, and award details from the CV');
$expect(str_contains($aboutView, 'https://doi.org/10.1002/hsr2.1398')
    && str_contains($aboutView, 'https://doi.org/10.1186/s12894-022-01127-z'), 'about page links selected publications to their DOI records');
$expect(!str_contains($aboutView, '+98') && !str_contains($aboutView, 'Araz 4d'), 'about page does not expose the CV phone number or home address');
$expect(str_contains($siteCss, '.resume-card-grid') && str_contains($siteCss, '.resume-publication-list')
    && str_contains($siteCss, '@media (max-width: 720px)'), 'CV sections have dedicated responsive styles');
$expect(str_contains($defaultSiteSettings['about'], 'پژوهشگر انفورماتیک سلامت'), 'new installations use the updated CV-based introduction');
$expect(str_contains($activityMigration, 'CREATE TABLE IF NOT EXISTS item_activity') && str_contains($activityRepository, 'INSERT INTO item_activity'), 'activity events have a versioned database table and repository');
$expect(str_contains($siteController, '->record($item, $this->user, \'view\')') && str_contains($downloadController, '->record($item, $this->user, \'download\')'), 'successful item views and authorized download requests are recorded');
$expect(str_contains($siteController, "\$item['view_count'] = (int) (\$item['view_count'] ?? 0) + 1;")
    && str_contains($siteController, '->record($item, $this->user, \'view\')'), 'detail page adds the current visit to its count after recording succeeds');
$adminGuardPosition = strpos($application, "if (str_starts_with(\$path, '/admin'))");
$databaseBackupRoutePosition = strpos($application, "if (\$path === '/admin/backup/database')");
$guardedBackupRoute = $adminGuardPosition !== false && $databaseBackupRoutePosition !== false
    && $databaseBackupRoutePosition > $adminGuardPosition
    && str_contains(substr($application, $adminGuardPosition, $databaseBackupRoutePosition - $adminGuardPosition), 'AccessPolicy::canManage($user)');
$expect($guardedBackupRoute, 'database backup route is inside the admin-only authorization guard');
$backupMethodPosition = strpos($adminController, 'public function databaseBackup(string $method): void');
$backupMethodEnd = $backupMethodPosition === false ? false : strpos($adminController, 'public function items(string $method): void', $backupMethodPosition);
$backupMethod = $backupMethodPosition !== false && $backupMethodEnd !== false
    ? substr($adminController, $backupMethodPosition, $backupMethodEnd - $backupMethodPosition)
    : '';
$expect(str_contains($backupMethod, "if (\$method !== 'POST')") && str_contains($backupMethod, 'Csrf::valid($_POST[\'_csrf\'] ?? null)'), 'web database backup requires POST and a valid CSRF token');
$expect(str_contains($backupMethod, 'Backup::createDatabaseSqlDump($this->pdo)') && str_contains($backupMethod, 'readfile($sqlPath)') && str_contains($backupMethod, 'unlink($sqlPath)'), 'web backup streams only a SQL dump and removes its temporary file');
$expect(str_contains($dashboardView, "app_url('/admin/backup/database')") && str_contains($dashboardView, 'name="_csrf"')
    && str_contains($dashboardView, 'فایل‌های اپ‌ها و محتوا') && str_contains($dashboardView, 'دانلود بکاپ دیتابیس'), 'admin dashboard offers a CSRF-protected database-only download and explains its scope');
$restoreRoutePosition = strpos($application, "if (\$path === '/admin/restore/database')");
$restoreMethodPosition = strpos($adminController, 'public function databaseRestore(string $method): void');
$expect($restoreRoutePosition !== false && $restoreRoutePosition > $adminGuardPosition
    && $restoreMethodPosition !== false
    && str_contains($adminController, 'Backup::restoreDatabaseSql($this->pdo, $temporaryPath)'), 'database restore endpoint is routed behind the admin guard and executes through the backup service');
$expect(str_contains($dashboardView, "app_url('/admin/restore/database')")
    && str_contains($dashboardView, 'name="database_backup"')
    && str_contains($dashboardView, 'data-confirm-submit')
    && str_contains($dashboardView, 'بازیابی فقط دیتابیس'), 'admin dashboard offers a confirmed SQL-only database restore form');
$expect(Slug::make('daily-notes for 2026') === 'daily-notes-for-2026', 'slug normalization');
$expect((bool) preg_match('/\Aitem-[a-f0-9]{8}\z/', Slug::make('یادداشت فارسی'),), 'non-Latin slug gets a safe unique fallback');
$expect(Storage::mimeMatchesExtension('apk', 'application/zip'), 'APK accepts the ZIP MIME reported by common Laragon Fileinfo builds');
$expect(Storage::mimeMatchesExtension('ipa', 'application/x-itunes-ipa'), 'IPA accepts its platform-specific MIME type');
$expect(Storage::mimeMatchesExtension('zip', 'application/x-zip-compressed'), 'ZIP accepts the common Windows compressed MIME type');
$expect(Storage::mimeMatchesExtension('ppt', 'application/vnd.ms-powerpoint'), 'legacy PowerPoint files accept their registered MIME type');
$expect(Storage::mimeMatchesExtension('pptx', 'application/vnd.openxmlformats-officedocument.presentationml.presentation')
    && Storage::mimeMatchesExtension('pptx', 'application/zip'), 'PPTX accepts official and common Fileinfo ZIP MIME types');
$expect(Storage::mimeMatchesExtension('xls', 'application/vnd.ms-excel')
    && Storage::mimeMatchesExtension('xls', 'application/x-ole-storage'), 'XLS accepts registered and common OLE spreadsheet MIME types');
$expect(Storage::mimeMatchesExtension('xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
    && Storage::mimeMatchesExtension('xlsx', 'application/zip'), 'XLSX accepts official and common Fileinfo ZIP MIME types');
$expect(!Storage::mimeMatchesExtension('xlsx', 'image/png') && !Storage::mimeMatchesExtension('xls', 'image/png'), 'Excel extensions reject unrelated image content');
$expect(!Storage::mimeMatchesExtension('pptx', 'image/png'), 'PowerPoint extension rejects image content');
$expect(!Storage::mimeMatchesExtension('png', 'application/zip'), 'ZIP content is not accepted for a PNG extension');
$itemAccentKeys = ['violet', 'coral', 'lime', 'blue', 'teal', 'orange', 'pink', 'emerald', 'amber', 'slate'];
$itemAccentSource = (string) file_get_contents(APP_ROOT . '/app/Views/partials/item-card.php');
$expect(count($itemAccentKeys) === 10 && str_contains($itemAccentSource, "'slate'"), 'item cards support ten selectable accent colors');
$legacySupabaseObject = 'items/' . str_repeat('a', 48) . '.pdf';
$expect(Storage::normalizeSupabaseKey($legacySupabaseObject) === 'supabase:' . $legacySupabaseObject,
    'legacy raw Supabase object paths are normalized before download');
$expect(Storage::normalizeSupabaseKey('supabase:' . $legacySupabaseObject) === 'supabase:' . $legacySupabaseObject,
    'current Supabase keys remain unchanged during normalization');
$expect(Storage::normalizeSupabaseKey(str_repeat('b', 48) . '.pdf') === null,
    'local storage keys are not misclassified as Supabase objects');
$readSupabaseStart = strpos($storageSource, 'public function readSupabaseObject(');
$readSupabaseEnd = $readSupabaseStart === false ? false : strpos($storageSource, 'public function restoreLocalFile(', $readSupabaseStart);
$readSupabaseMethod = $readSupabaseStart !== false && $readSupabaseEnd !== false
    ? substr($storageSource, $readSupabaseStart, $readSupabaseEnd - $readSupabaseStart)
    : '';
$expect(str_contains($readSupabaseMethod, 'isSafeSupabaseObjectPath($objectPath)') && !str_contains($readSupabaseMethod, '$this->driver()'), 'saved Supabase images remain readable after new uploads switch to local storage');
$expect(str_contains($rootHtaccess, 'storage') && str_contains($itemView, '.pptx')
    && str_contains($itemView, 'FILE_STORAGE'), 'admin form supports PPTX and root web rules block direct storage access');
$profileImageKey = str_repeat('d', 48) . '.png';
$supabaseProfileImageKey = 'supabase:items/' . str_repeat('e', 48) . '.webp';
$expect(ProfileImage::isSafeKey($profileImageKey) && ProfileImage::mimeForKey($profileImageKey) === 'image/png', 'local profile image keys are restricted to known image types');
$expect(ProfileImage::isSafeKey($supabaseProfileImageKey) && ProfileImage::mimeForKey($supabaseProfileImageKey) === 'image/webp', 'Supabase profile image keys use the private storage namespace and known image types');
$expect(!ProfileImage::isSafeKey(str_repeat('d', 48) . '.apk') && !ProfileImage::isSafeKey('supabase:items/../../avatar.png'), 'profile image keys reject non-image content and traversal');
$pngTestPath = sys_get_temp_dir() . '/bejaniprs-profile-test-' . bin2hex(random_bytes(5)) . '.png';
file_put_contents($pngTestPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/ZKkAAAAASUVORK5CYII=', true));
$validProfileImage = false;
try {
    ProfileImage::validateUpload(['error' => UPLOAD_ERR_OK, 'name' => 'portrait.png', 'size' => filesize($pngTestPath), 'tmp_name' => $pngTestPath]);
    $validProfileImage = true;
} catch (RuntimeException) {
}
unlink($pngTestPath);
$expect($validProfileImage, 'profile image validation accepts a real, correctly typed small PNG');
$badImagePath = sys_get_temp_dir() . '/bejaniprs-profile-test-' . bin2hex(random_bytes(5)) . '.png';
file_put_contents($badImagePath, 'not an image');
$badProfileImageRejected = false;
try {
    ProfileImage::validateUpload(['error' => UPLOAD_ERR_OK, 'name' => 'portrait.png', 'size' => filesize($badImagePath), 'tmp_name' => $badImagePath]);
} catch (RuntimeException) {
    $badProfileImageRejected = true;
}
unlink($badImagePath);
$expect($badProfileImageRejected, 'profile image validation rejects non-image files renamed as PNG');
$videoId = 'cz903';
$expect(AparatVideo::videoIdFromUrl('https://www.aparat.com/v/' . $videoId) === $videoId, 'Aparat video page URLs yield a validated video ID');
$expect(AparatVideo::videoIdFromUrl('https://aparat.com/v/' . $videoId . '/sample-title?ref=share') === $videoId, 'Aparat share URLs with a title and query are accepted');
$expect(AparatVideo::videoIdFromUrl('https://www.aparat.com/video/video/embed/videohash/' . $videoId . '/vt/frame') === $videoId, 'official Aparat embed source URLs are accepted');
$expect(AparatVideo::videoIdFromUrl('https://aparat.com.evil.example/v/' . $videoId) === null, 'lookalike Aparat hosts are rejected');
$expect(AparatVideo::videoIdFromUrl('http://www.aparat.com/v/' . $videoId) === null, 'non-HTTPS Aparat URLs are rejected');
$expect(AparatVideo::videoIdFromUrl('javascript:alert(1)') === null, 'script URLs are rejected');
$expect(AparatVideo::embedUrl($videoId) === 'https://www.aparat.com/video/video/embed/videohash/' . $videoId . '/vt/frame', 'validated Aparat IDs produce official embed URLs');
$expect(AparatVideo::embedUrl('invalid/video') === null, 'invalid stored video IDs do not create embed URLs');
$catalogItems = [
    ['kind' => 'content', 'category' => 'آموزش', 'slug' => 'lesson'],
    ['kind' => 'content', 'category' => 'معرفی', 'slug' => 'intro'],
    ['kind' => 'app', 'category' => 'آموزش', 'slug' => 'tool'],
    ['kind' => 'content', 'category' => '', 'slug' => 'uncategorized'],
];
$expect(ContentCatalog::categoriesForContent($catalogItems) === ['آموزش', 'معرفی'], 'content filter options contain unique non-empty categories only');
$expect(array_column(ContentCatalog::filter($catalogItems, 'content', 'آموزش'), 'slug') === ['lesson'], 'category filtering returns only matching content');
$aparatMigration = (string) file_get_contents(APP_ROOT . '/database/migrations/004_aparat_video_content.sql');
$commentMigration = (string) file_get_contents(APP_ROOT . '/database/migrations/005_item_comments.sql');
$commentRepositorySource = (string) file_get_contents(APP_ROOT . '/app/Repositories/CommentRepository.php');
$commentControllerSource = (string) file_get_contents(APP_ROOT . '/app/Controllers/SiteController.php');
$adminCommentsSource = (string) file_get_contents(APP_ROOT . '/app/Views/admin/comments.php');
$expect(str_contains($commentMigration, 'CREATE TABLE IF NOT EXISTS item_comments')
    && str_contains($commentMigration, "DEFAULT 'pending'")
    && str_contains($commentMigration, 'idx_item_comments_public'), 'comments migration creates pending-by-default rows with a public lookup index');
    $expect(str_contains($commentRepositorySource, "status = 'approved'")
        && str_contains($commentRepositorySource, "WHERE id = :id AND status = 'pending'")
        && str_contains($commentRepositorySource, "VALUES (:item_id, :user_id, :author_name, :body, 'pending')")
        && str_contains($commentRepositorySource, 'create(int $itemId, ?int $userId')
        && str_contains($commentRepositorySource, 'PUBLIC_PAGE_SIZE = 20'), 'repository exposes only approved comments, moderates pending comments, and bounds public pages');
$expect(str_contains($commentControllerSource, 'Csrf::valid($_POST[\'_csrf\'] ?? null)')
        && str_contains($commentControllerSource, '$_SESSION[\'_last_comment_submission\']')
        && str_contains($commentControllerSource, '$_POST[\'author_name\']')
        && str_contains($commentControllerSource, 'findVisibleBySlug($slug, $this->user)')
        && str_contains($commentControllerSource, "!== 'content'"), 'comment submission supports guests with CSRF, throttling and access to a content item');
$contactMigration = (string) file_get_contents(APP_ROOT . '/database/migrations/007_contact_messages.sql');
$contactRepositorySource = (string) file_get_contents(APP_ROOT . '/app/Repositories/ContactMessageRepository.php');
$contactViewSource = (string) file_get_contents(APP_ROOT . '/app/Views/pages/contact.php');
$adminContactViewSource = (string) file_get_contents(APP_ROOT . '/app/Views/admin/contact.php');
$expect(str_contains($contactMigration, 'CREATE TABLE IF NOT EXISTS contact_messages')
    && str_contains($contactMigration, "DEFAULT 'pending'")
    && str_contains($contactMigration, 'idx_contact_messages_status')
    && str_contains($contactRepositorySource, 'updateStatus'), 'contact messages have a pending schema and admin status workflow');
$expect(str_contains($application, "\$path === '/contact'")
    && str_contains($contactViewSource, 'name="author_name"')
    && str_contains($contactViewSource, 'name="email"')
    && str_contains($adminContactViewSource, 'name="action" value="read"')
    && str_contains($adminLayout, "app_url('/admin/contact')"), 'public contact form and manager inbox are wired');
$expect(str_contains($application, "'/admin/comments'")
    && str_contains($adminController, 'public function comments(string $method): void')
    && str_contains($adminLayout, "app_url('/admin/comments')"), 'moderation page is routed behind the admin guard and linked in admin navigation');
$expect(str_contains($aparatMigration, 'ADD COLUMN aparat_video_id VARCHAR(64) NULL'), 'versioned migration adds an optional Aparat video ID');
$bootstrapSource = (string) file_get_contents(APP_ROOT . '/app/bootstrap.php');
$expect(str_contains($bootstrapSource, 'frame-src https://www.aparat.com https://aparat.com')
    && !str_contains($bootstrapSource, 'youtube'), 'CSP permits Aparat embeds and removes YouTube frame hosts');
$adminItemsView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/items.php');
$detailView = (string) file_get_contents(APP_ROOT . '/app/Views/pages/item.php');
$appsView = (string) file_get_contents(APP_ROOT . '/app/Views/pages/apps.php');
$videoItem = [
    'title' => 'نمونه ویدئو', 'kind' => 'content', 'aparat_video_id' => $videoId,
    'accent' => 'violet', 'visibility' => 'public', 'status' => 'published',
    'category' => 'آموزش', 'summary' => 'توضیح کوتاه', 'updated_at' => null,
    'created_at' => null, 'body' => 'شرح محتوا', 'slug' => 'sample-video',
    'file_key' => null, 'original_name' => null, 'file_size' => null, 'view_count' => 8,
];
$item = $videoItem;
ob_start();
require APP_ROOT . '/app/Views/partials/item-card.php';
$renderedItemCard = (string) ob_get_clean();
$expect(str_contains($renderedItemCard, 'class="view-count"') && str_contains($renderedItemCard, '8')
    && str_contains($renderedItemCard, 'بازدید'), 'public item card renders the view count');
$customBadgeItem = $videoItem;
$customBadgeItem['card_badge'] = '<PDF>';
$item = $customBadgeItem;
ob_start();
require APP_ROOT . '/app/Views/partials/item-card.php';
$renderedCustomBadgeCard = (string) ob_get_clean();
$expect(str_contains($renderedCustomBadgeCard, '&lt;PDF&gt;') && !str_contains($renderedCustomBadgeCard, '<PDF>'), 'public item card renders a custom badge as escaped text');
$zeroCountItem = $videoItem;
unset($zeroCountItem['view_count']);
$item = $zeroCountItem;
ob_start();
require APP_ROOT . '/app/Views/partials/item-card.php';
$renderedZeroCountCard = (string) ob_get_clean();
$expect(str_contains($renderedZeroCountCard, 'aria-label="0 بازدید"'), 'public card displays zero views when no count is supplied');
$item = $videoItem;
$user = null;
$comments = [];
ob_start();
require APP_ROOT . '/app/Views/pages/item.php';
$renderedVideoPage = (string) ob_get_clean();
$expect(str_contains($adminItemsView, 'name="aparat_url"') && str_contains($detailView, 'AparatVideo::embedUrl')
    && str_contains($renderedVideoPage, 'https://www.aparat.com/video/video/embed/videohash/' . $videoId . '/vt/frame')
    && str_contains($renderedVideoPage, '<iframe'), 'admin accepts Aparat links and content details render a generated player');
$expect(str_contains($renderedVideoPage, 'class="view-count view-count-detail"')
    && str_contains($renderedVideoPage, '8') && str_contains($renderedVideoPage, 'بازدید'), 'public item details render the view count');
    $expect(str_contains($renderedVideoPage, 'id="comments"')
    && str_contains($renderedVideoPage, 'name="author_name"')
    && str_contains($renderedVideoPage, 'همهٔ بازدیدکنندگان'), 'content detail renders a public guest comment form');
$user = ['id' => 4, 'username' => 'member', 'display_name' => 'عضو آزمایشی', 'role' => 'member', 'is_active' => 1];
$comments = [[
    'id' => 91,
    'author_name_snapshot' => 'عضو آزمایشی',
    'body' => '<script>alert("x")</script> دیدگاه امن',
    'created_at' => '2026-12-14 12:00:00',
]];
$commentsCount = 21;
$commentPage = 1;
$commentPages = 2;
ob_start();
require APP_ROOT . '/app/Views/pages/item.php';
$renderedMemberCommentPage = (string) ob_get_clean();
$expect(str_contains($renderedMemberCommentPage, 'name="_csrf"')
    && str_contains($renderedMemberCommentPage, 'name="body"')
    && str_contains($renderedMemberCommentPage, 'ارسال برای بررسی'), 'signed-in content page renders the CSRF-protected comment form');
$expect(str_contains($renderedMemberCommentPage, '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;')
    && !str_contains($renderedMemberCommentPage, '<script>alert'), 'approved comment body is escaped as plain text in public output');
$expect(str_contains($renderedMemberCommentPage, 'comment_page=2')
    && str_contains($renderedMemberCommentPage, '21 دیدگاه تأییدشده'), 'public comment count and pagination controls represent the full approved list');
$statusFilter = 'pending';
$comments = [[
    'id' => 91,
    'item_title' => 'نمونه ویدئو',
    'item_slug' => 'sample-video',
    'author_name_snapshot' => 'عضو آزمایشی',
    'body' => '<b>نیازمند بررسی</b>',
    'status' => 'pending',
    'created_at' => '2026-12-14 12:00:00',
]];
$total = 1;
$page = 1;
$pages = 1;
ob_start();
require APP_ROOT . '/app/Views/admin/comments.php';
$renderedAdminComments = (string) ob_get_clean();
$expect(str_contains($adminCommentsSource, 'name="action" value="approve"')
    && str_contains($renderedAdminComments, 'name="action" value="approve"')
    && str_contains($renderedAdminComments, 'name="action" value="reject"'), 'admin moderation page renders approve and reject actions for pending comments');
$expect(str_contains($renderedAdminComments, '&lt;b&gt;نیازمند بررسی&lt;/b&gt;')
    && !str_contains($renderedAdminComments, '<b>نیازمند بررسی</b>'), 'moderation queue escapes comment text instead of rendering user HTML');
$user = null;
$comments = [];
$commentsCount = 0;
$commentPage = 1;
$commentPages = 1;
$expect(str_contains($appsView, 'name="category"') && str_contains($appsView, 'catalog-kind-filters'), 'content catalogue exposes kind and category filters');
$attachmentItem = $videoItem;
$attachmentItem['id'] = 57;
$attachmentItem['aparat_video_id'] = null;
$attachmentItem['file_key'] = str_repeat('f', 48) . '.pptx';
$attachmentItem['original_name'] = 'presentation.pptx';
$attachmentItem['file_size'] = 1024;
$item = $attachmentItem;
ob_start();
require APP_ROOT . '/app/Views/pages/item.php';
$renderedAttachmentPage = (string) ob_get_clean();
$expect(str_contains($renderedAttachmentPage, 'presentation.pptx') && str_contains($renderedAttachmentPage, '/bejaniprs/download/57'), 'shared content displays its uploaded file through the protected download route');
$accessCheckPosition = strpos($downloadController, 'AccessPolicy::canView');
$storageLookupPosition = strpos($downloadController, '$storage->path($fileKey)');
$expect($accessCheckPosition !== false && $storageLookupPosition !== false && $accessCheckPosition < $storageLookupPosition, 'file access is checked before a local attachment path is read');
$supabaseKey = 'supabase:items/' . str_repeat('a', 48) . '.apk';
$expect(Storage::isSupabaseKey($supabaseKey), 'Supabase object keys use the provider prefix and a safe random filename');
$expect(strlen($supabaseKey) <= 80, 'Supabase object keys fit the existing file_key database column');
$expect(!Storage::isSupabaseKey('supabase:items/../../private.apk'), 'Supabase object keys reject traversal paths');
$localKey = str_repeat('b', 48) . '.zip';
$expect(Storage::isLocalKey($localKey), 'local upload keys use a random filename and restricted extension');
$expect(Backup::archivePathForKey('local', $localKey) === 'files/local/' . $localKey, 'local file backup paths stay under the local files prefix');
$expect(Backup::archivePathForKey('supabase', $supabaseKey) === 'files/supabase/items/' . str_repeat('a', 48) . '.apk', 'Supabase backup paths preserve the storage object key');
$expect(!Storage::isSafeSupabaseObjectPath('items/../private.apk'), 'Supabase backup API rejects path traversal');

if (class_exists(\PharData::class) && extension_loaded('zlib')) {
    $temporaryDirectory = sys_get_temp_dir() . '/bejaniprs-backup-test-' . bin2hex(random_bytes(6));
    mkdir($temporaryDirectory, 0700, true);
    $createArchive = static function (string $archivePath, array $manifest, string $sql, string $fileBytes): void {
        $tar = new \PharData($archivePath);
        $tar->addFromString('database.sql', $sql);
        $key = (string) $manifest['files'][0]['key'];
        $member = Backup::archivePathForKey('supabase', $key);
        $tar->addFromString($member, $fileBytes);
        $tar->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
        unset($tar);
    };
    $testSql = "SELECT 1;\n";
    $testBytes = "archive test file\n";
    $testManifest = [
        'format' => 'bejaniprs-backup',
        'version' => 1,
        'created_at' => '2026-12-13T00:00:00+03:30',
        'storage_driver' => 'supabase',
        'bucket' => 'bejani-app-files',
        'database' => [
            'path' => 'database.sql',
            'source' => 'provided-sql',
            'size' => strlen($testSql),
            'sha256' => hash('sha256', $testSql),
        ],
        'files' => [[
            'key' => $supabaseKey,
            'path' => Backup::archivePathForKey('supabase', $supabaseKey),
            'size' => strlen($testBytes),
            'sha256' => hash('sha256', $testBytes),
            'mime_type' => 'application/vnd.android.package-archive',
        ]],
    ];
    $validArchive = $temporaryDirectory . '/valid.tar';
    $createArchive($validArchive, $testManifest, $testSql, $testBytes);
    $inspected = Backup::inspect($validArchive);
    $expect(($inspected['format'] ?? '') === 'bejaniprs-backup' && count($inspected['files'] ?? []) === 1, 'backup archives verify manifest and file checksums');

    $badManifest = $testManifest;
    $badManifest['files'][0]['path'] = 'files/supabase/../../outside.apk';
    $badArchive = $temporaryDirectory . '/invalid.tar';
    $createArchive($badArchive, $badManifest, $testSql, $testBytes);
    $invalidArchiveRejected = false;
    try {
        Backup::inspect($badArchive);
    } catch (RuntimeException) {
        $invalidArchiveRejected = true;
    }
    $expect($invalidArchiveRejected, 'backup restore rejects archive paths that escape their files prefix');

    $orderMethod = (new ReflectionClass(Backup::class))->getMethod('orderTablesByDependencies');
    $creationOrder = $orderMethod->invoke(null, ['item_activity', 'items', 'users'], [
        'item_activity' => 'CREATE TABLE `item_activity` (`item_id` int, `user_id` int, FOREIGN KEY (`item_id`) REFERENCES `items` (`id`), FOREIGN KEY (`user_id`) REFERENCES `users` (`id`))',
        'items' => 'CREATE TABLE `items` (`id` int)',
        'users' => 'CREATE TABLE `users` (`id` int)',
    ]);
    $itemsPosition = array_search('items', $creationOrder, true);
    $usersPosition = array_search('users', $creationOrder, true);
    $activityPosition = array_search('item_activity', $creationOrder, true);
    $expect($itemsPosition !== false && $usersPosition !== false && $activityPosition !== false
        && $itemsPosition < $activityPosition && $usersPosition < $activityPosition, 'database tables are created after their foreign-key dependencies');

    $cycleRejected = false;
    try {
        $orderMethod->invoke(null, ['first', 'second'], [
            'first' => 'CREATE TABLE `first` (`id` int, FOREIGN KEY (`id`) REFERENCES `second` (`id`))',
            'second' => 'CREATE TABLE `second` (`id` int, FOREIGN KEY (`id`) REFERENCES `first` (`id`))',
        ]);
    } catch (ReflectionException|RuntimeException) {
        $cycleRejected = true;
    }
    $expect($cycleRejected, 'cyclic foreign-key table dependencies are rejected');

    $previousStorageDriver = getenv('FILE_STORAGE');
    $previousStoragePath = getenv('APP_STORAGE_PATH');
    $localSource = $temporaryDirectory . '/local-source';
    $localKey = str_repeat('c', 48) . '.txt';
    mkdir($localSource, 0700, true);
    file_put_contents($localSource . '/' . $localKey, $testBytes);
    putenv('FILE_STORAGE=local');
    putenv('APP_STORAGE_PATH=' . $localSource);
    $_ENV['FILE_STORAGE'] = 'local';
    $_ENV['APP_STORAGE_PATH'] = $localSource;
    $_SERVER['FILE_STORAGE'] = 'local';
    $_SERVER['APP_STORAGE_PATH'] = $localSource;
    $providedSqlPath = $temporaryDirectory . '/provided.sql';
    file_put_contents($providedSqlPath, $testSql);
    $gzipArchive = $temporaryDirectory . '/generated.tar.gz';
    $created = Backup::create(null, new Storage(), $gzipArchive, $providedSqlPath);
    $archivePreview = proc_open(
        [PHP_BINARY, APP_ROOT . '/bin/restore.php', $gzipArchive],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $previewPipes,
        APP_ROOT
    );
    if (is_resource($archivePreview)) {
        fclose($previewPipes[0]);
        $previewOutput = stream_get_contents($previewPipes[1]);
        $previewError = stream_get_contents($previewPipes[2]);
        fclose($previewPipes[1]);
        fclose($previewPipes[2]);
        $previewExit = proc_close($archivePreview);
    } else {
        $previewOutput = '';
        $previewError = 'proc_open failed';
        $previewExit = 1;
    }
    $expect(is_file($gzipArchive) && ($created['path'] ?? '') === $gzipArchive
        && $previewExit === 0 && str_contains((string) $previewOutput, 'Backup archive is valid'), 'a separate PHP process validates the generated tar.gz archive');

    $extractedSql = $temporaryDirectory . '/restored-database.sql';
    $restoreProcess = proc_open(
        [PHP_BINARY, APP_ROOT . '/bin/restore.php', $gzipArchive, '--apply', '--overwrite', '--database-output=' . $extractedSql],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $restorePipes,
        APP_ROOT
    );
    if (is_resource($restoreProcess)) {
        fwrite($restorePipes[0], "RESTORE\n");
        fclose($restorePipes[0]);
        $restoreOutput = stream_get_contents($restorePipes[1]);
        $restoreError = stream_get_contents($restorePipes[2]);
        fclose($restorePipes[1]);
        fclose($restorePipes[2]);
        $restoreExit = proc_close($restoreProcess);
    } else {
        $restoreOutput = '';
        $restoreError = 'proc_open failed';
        $restoreExit = 1;
    }
    $expect($restoreExit === 0 && is_file($extractedSql) && file_get_contents($extractedSql) === $testSql
        && is_file($localSource . '/' . $localKey) && file_get_contents($localSource . '/' . $localKey) === $testBytes
        && str_contains((string) $restoreOutput, 'Files restored: 1'), 'a separate PHP process restores local files and extracts SQL from tar.gz');
    if ($previousStorageDriver === false) {
        putenv('FILE_STORAGE');
        unset($_ENV['FILE_STORAGE'], $_SERVER['FILE_STORAGE']);
    } else {
        putenv('FILE_STORAGE=' . $previousStorageDriver);
        $_ENV['FILE_STORAGE'] = $previousStorageDriver;
        $_SERVER['FILE_STORAGE'] = $previousStorageDriver;
    }
    if ($previousStoragePath === false) {
        putenv('APP_STORAGE_PATH');
        unset($_ENV['APP_STORAGE_PATH'], $_SERVER['APP_STORAGE_PATH']);
    } else {
        putenv('APP_STORAGE_PATH=' . $previousStoragePath);
        $_ENV['APP_STORAGE_PATH'] = $previousStoragePath;
        $_SERVER['APP_STORAGE_PATH'] = $previousStoragePath;
    }

    $cleanup = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($temporaryDirectory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($cleanup as $entry) {
        $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($temporaryDirectory);
}

echo "\n{$checks} checks passed.\n";
