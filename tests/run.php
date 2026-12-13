<?php

declare(strict_types=1);

define('APP_BASE_PATH', '/bejaniprs');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Security\AccessPolicy;
use App\Support\Slug;
use App\Support\Storage;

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
$userView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/users.php');
$expect(str_contains($itemView, "app_url('/admin/items')") && str_contains($itemView, "app_url('/download/'"), 'item and download links use the base-path helper');
$expect(str_contains($userView, "app_url('/admin/users')"), 'user edit links use the base-path helper');
$adminLayout = (string) file_get_contents(APP_ROOT . '/app/Views/layouts/admin.php');
$uploadScript = (string) file_get_contents(APP_ROOT . '/public/assets/upload-progress.js');
$expect(str_contains($itemView, 'data-upload-progress-form') && str_contains($itemView, 'data-upload-progress-bar'), 'admin item form includes an accessible upload progress bar');
$expect(str_contains($adminLayout, "app_url('/assets/upload-progress.js')") && str_contains($uploadScript, "request.upload.addEventListener('progress'"), 'admin layout loads the upload progress handler');
$expect(str_contains($uploadScript, "form.getAttribute('action')") && !str_contains($uploadScript, 'form.action'), 'upload handler avoids submit-button name collision with form.action');
$activityRepository = (string) file_get_contents(APP_ROOT . '/app/Repositories/ActivityRepository.php');
$activityMigration = (string) file_get_contents(APP_ROOT . '/database/migrations/002_item_activity.sql');
$activityView = (string) file_get_contents(APP_ROOT . '/app/Views/admin/activity.php');
$siteController = (string) file_get_contents(APP_ROOT . '/app/Controllers/SiteController.php');
$downloadController = (string) file_get_contents(APP_ROOT . '/app/Controllers/DownloadController.php');
$application = (string) file_get_contents(APP_ROOT . '/app/Application.php');
$expect(str_contains($application, "'/admin/activity'") && str_contains($activityView, 'IP'), 'admin activity report route and visitor information are present');
$expect(str_contains($activityMigration, 'CREATE TABLE IF NOT EXISTS item_activity') && str_contains($activityRepository, 'INSERT INTO item_activity'), 'activity events have a versioned database table and repository');
$expect(str_contains($siteController, '->record($item, $this->user, \'view\')') && str_contains($downloadController, '->record($item, $this->user, \'download\')'), 'successful item views and authorized download requests are recorded');
$expect(Slug::make('daily-notes for 2026') === 'daily-notes-for-2026', 'slug normalization');
$expect((bool) preg_match('/\Aitem-[a-f0-9]{8}\z/', Slug::make('یادداشت فارسی'),), 'non-Latin slug gets a safe unique fallback');
$expect(Storage::mimeMatchesExtension('apk', 'application/zip'), 'APK accepts the ZIP MIME reported by common Laragon Fileinfo builds');
$expect(Storage::mimeMatchesExtension('ipa', 'application/x-itunes-ipa'), 'IPA accepts its platform-specific MIME type');
$expect(Storage::mimeMatchesExtension('zip', 'application/x-zip-compressed'), 'ZIP accepts the common Windows compressed MIME type');
$expect(!Storage::mimeMatchesExtension('png', 'application/zip'), 'ZIP content is not accepted for a PNG extension');
$supabaseKey = 'supabase:items/' . str_repeat('a', 48) . '.apk';
$expect(Storage::isSupabaseKey($supabaseKey), 'Supabase object keys use the provider prefix and a safe random filename');
$expect(strlen($supabaseKey) <= 80, 'Supabase object keys fit the existing file_key database column');
$expect(!Storage::isSupabaseKey('supabase:items/../../private.apk'), 'Supabase object keys reject traversal paths');

echo "\n{$checks} checks passed.\n";
