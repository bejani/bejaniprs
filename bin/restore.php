<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Support\Backup;
use App\Support\Storage;

$archivePath = null;
$apply = false;
$overwrite = false;
$databaseOutput = null;
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--help' || $argument === '-h') {
        echo "BejaniPRS restore\n\n";
        echo "Usage:\n  php bin/restore.php path/to/backup.tar.gz [--apply] [--overwrite] [--database-output=path/to/database.sql]\n\n";
        echo "Default mode only verifies and previews the archive.\n";
        echo "--apply requires typing RESTORE, restores files, and extracts database.sql; it never imports SQL automatically.\n";
        echo "--overwrite is required to replace existing files in local storage or the Supabase bucket.\n";
        exit(0);
    }
    if ($argument === '--apply') {
        $apply = true;
        continue;
    }
    if ($argument === '--overwrite') {
        $overwrite = true;
        continue;
    }
    if (str_starts_with($argument, '--database-output=')) {
        $databaseOutput = substr($argument, strlen('--database-output='));
        continue;
    }
    if (str_starts_with($argument, '--')) {
        fwrite(STDERR, 'پارامتر ناشناخته است: ' . $argument . "\n");
        exit(2);
    }
    if ($archivePath !== null) {
        fwrite(STDERR, "فقط یک فایل آرشیو می‌توان معرفی کرد.\n");
        exit(2);
    }
    $archivePath = $argument;
}

if ($archivePath === null) {
    fwrite(STDERR, "Usage: php bin/restore.php path/to/backup.tar.gz [--apply] [--overwrite]\n");
    exit(2);
}
if ($overwrite && !$apply) {
    fwrite(STDERR, "گزینهٔ --overwrite فقط همراه --apply مجاز است.\n");
    exit(2);
}

try {
    $manifest = Backup::inspect($archivePath);
    $databaseName = basename($archivePath, '.tar.gz');
    $storageName = (string) $manifest['storage_driver'];
    if ($storageName === 'supabase' && !empty($manifest['bucket'])) {
        $storageName .= ' / ' . (string) $manifest['bucket'];
    }
    echo "Backup archive is valid.\n";
    echo 'Created: ' . (string) ($manifest['created_at'] ?? 'نامشخص') . "\n";
    echo 'Storage: ' . $storageName . "\n";
    echo 'Files: ' . count($manifest['files']) . "\n";
    echo 'Database SQL size: ' . number_format((int) $manifest['database']['size']) . " bytes\n";
    if (!$apply) {
        echo "\nPreview only; no files or database were changed. Add --apply to continue.\n";
        exit(0);
    }

    $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', $databaseName) ?: 'backup';
    $databaseOutput ??= APP_ROOT . '/storage/backups/restored/' . $safeBase . '-database.sql';
    echo "\nThis will restore files to the configured storage and extract SQL to:\n";
    echo $databaseOutput . "\n";
    echo "The SQL will NOT be imported automatically. Import it through phpMyAdmin, or to a local empty database.\n";
    if ($overwrite) {
        echo "Existing files with the same keys WILL be replaced.\n";
    } else {
        echo "Existing file keys are checked first; any collision stops the operation before files are changed.\n";
    }
    fwrite(STDOUT, "برای تأیید دقیقاً RESTORE را وارد کنید: ");
    $confirmation = fgets(STDIN);
    if (trim((string) $confirmation) !== 'RESTORE') {
        fwrite(STDERR, "بازیابی لغو شد؛ هیچ تغییری انجام نشد.\n");
        exit(2);
    }

    $sqlPath = Backup::extractDatabase($archivePath, $databaseOutput);
    $storageResult = Backup::restoreFiles($archivePath, new Storage(), $overwrite);
    echo "\nRestore package applied.\n";
    echo 'Files restored: ' . $storageResult['restored'] . "\n";
    echo 'Database SQL extracted to: ' . $sqlPath . "\n";
    echo "Next: import the SQL into the intended database with phpMyAdmin. Prefer a new/empty database; importing can replace tables if the SQL contains DROP TABLE statements.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Restore failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
