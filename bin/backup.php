<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Database;
use App\Support\Backup;
use App\Support\Storage;

$databaseDump = null;
$outputPath = APP_ROOT . '/storage/backups/bejaniprs-' . date('Ymd-His') . '.tar.gz';
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--help' || $argument === '-h') {
        echo "BejaniPRS backup\n\n";
        echo "Usage:\n  php bin/backup.php [--database-sql=path/to/export.sql[.gz]] [--output=path/to/backup.tar.gz]\n\n";
        echo "Without --database-sql, the script exports the MySQL database configured in .env.\n";
        echo "Use --database-sql for a phpMyAdmin export; this avoids connecting to InfinityFree MySQL from your computer.\n";
        echo "The archive contains database.sql, storage files, checksums and a manifest; it never contains .env or credentials.\n";
        exit(0);
    }
    if (str_starts_with($argument, '--database-sql=')) {
        $databaseDump = substr($argument, strlen('--database-sql='));
        continue;
    }
    if (str_starts_with($argument, '--output=')) {
        $outputPath = substr($argument, strlen('--output='));
        continue;
    }
    throw new RuntimeException('پارامتر ناشناخته است: ' . $argument . ' (برای راهنما --help را اجرا کنید)');
}

try {
    $pdo = $databaseDump === null ? Database::connection() : null;
    $result = Backup::create($pdo, new Storage(), $outputPath, $databaseDump);
    echo "Backup created successfully.\n";
    echo 'Archive: ' . $result['path'] . "\n";
    echo 'Size: ' . number_format($result['size']) . " bytes\n";
    echo 'Storage: ' . $result['storage_driver'] . ($result['bucket'] !== null ? ' / ' . $result['bucket'] : '') . "\n";
    echo 'Files included: ' . $result['file_count'] . "\n";
    echo "Keep this archive in a secure place; it contains database data and password hashes.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Backup failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
