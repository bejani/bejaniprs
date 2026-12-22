<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use Phar;
use PharData;
use PharFileInfo;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

final class Backup
{
    private const FORMAT = 'bejaniprs-backup';
    private const VERSION = 1;
    private const MAX_MANIFEST_BYTES = 8_388_608;
    private const MAX_FILES = 100_000;
    private const MAX_RESTORE_SQL_BYTES = 104_857_600;

    /**
     * @return array{path:string,size:int,file_count:int,storage_driver:string,bucket:?string}
     */
    public static function create(?PDO $pdo, Storage $storage, string $outputPath, ?string $databaseDumpPath = null): array
    {
        if (!class_exists(PharData::class) || !extension_loaded('zlib')) {
            throw new RuntimeException('برای ساخت آرشیو بکاپ، افزونه‌های Phar و zlib در PHP لازم هستند.');
        }
        $outputPath = self::normalizeOutputPath($outputPath);
        $outputDirectory = dirname($outputPath);
        self::ensurePrivateDirectory($outputDirectory);
        self::assertOutsidePublicDirectory($outputPath);
        if (file_exists($outputPath)) {
            throw new RuntimeException('فایل خروجی از قبل وجود دارد؛ نام دیگری انتخاب کنید.');
        }

        $workRoot = APP_ROOT . '/storage/tmp/backups';
        self::ensurePrivateDirectory($workRoot);
        $workDirectory = $workRoot . '/' . bin2hex(random_bytes(12));
        if (!mkdir($workDirectory, 0700, true) && !is_dir($workDirectory)) {
            throw new RuntimeException('پوشهٔ موقت بکاپ ساخته نشد.');
        }
        @chmod($workDirectory, 0700);
        $tarPath = substr($outputPath, 0, -3);
        $archiveReady = false;

        try {
            $databasePath = $workDirectory . '/database.sql';
            if ($databaseDumpPath !== null) {
                self::copyDatabaseDump($databaseDumpPath, $databasePath);
                $databaseSource = 'provided-sql';
            } else {
                if (!$pdo instanceof PDO) {
                    throw new RuntimeException('برای خروجی مستقیم، اتصال MySQL لازم است یا فایل SQL را با --database-sql معرفی کنید.');
                }
                self::writeDatabaseDump($pdo, $databasePath);
                $databaseSource = 'pdo';
            }
            $databaseSize = (int) (filesize($databasePath) ?: 0);
            if ($databaseSize < 1) {
                throw new RuntimeException('خروجی دیتابیس خالی است؛ بکاپ ناقص ساخته نمی‌شود.');
            }

            $driver = $storage->driverName();
            $bucket = $driver === 'supabase' ? $storage->bucketName() : null;
            $sourceFiles = $driver === 'supabase'
                ? $storage->listSupabaseFilesForBackup()
                : $storage->listLocalFilesForBackup();
            if (count($sourceFiles) > self::MAX_FILES) {
                throw new RuntimeException('تعداد فایل‌ها از حد پشتیبانی‌شدهٔ یک آرشیو بیشتر است.');
            }

            $manifestFiles = [];
            foreach ($sourceFiles as $source) {
                $key = (string) ($source['key'] ?? '');
                $archivePath = self::archivePathForKey($driver, $key);
                $destination = self::joinWorkPath($workDirectory, $archivePath);
                $destinationDirectory = dirname($destination);
                self::ensurePrivateDirectory($destinationDirectory);

                if ($driver === 'supabase') {
                    $objectPath = substr($key, strlen('supabase:'));
                    $actualSize = $storage->downloadSupabaseObject($objectPath, $destination);
                    $expectedSize = (int) ($source['size'] ?? 0);
                    if ($expectedSize > 0 && $actualSize !== $expectedSize) {
                        throw new RuntimeException('حجم فایل دریافت‌شده با فهرست Supabase هم‌خوانی ندارد: ' . $objectPath);
                    }
                } else {
                    $sourcePath = (string) ($source['path'] ?? '');
                    if ($sourcePath === '' || !is_file($sourcePath) || is_link($sourcePath) || !copy($sourcePath, $destination)) {
                        throw new RuntimeException('کپی یکی از فایل‌های محلی برای بکاپ انجام نشد: ' . $key);
                    }
                    $actualSize = (int) (filesize($destination) ?: 0);
                }

                $manifestFiles[] = [
                    'key' => $key,
                    'path' => $archivePath,
                    'size' => $actualSize,
                    'sha256' => hash_file('sha256', $destination),
                    'mime_type' => (string) ($source['mime'] ?? 'application/octet-stream'),
                ];
            }

            $manifest = [
                'format' => self::FORMAT,
                'version' => self::VERSION,
                'created_at' => date(DATE_ATOM),
                'storage_driver' => $driver,
                'bucket' => $bucket,
                'database' => [
                    'path' => 'database.sql',
                    'source' => $databaseSource,
                    'size' => $databaseSize,
                    'sha256' => hash_file('sha256', $databasePath),
                ],
                'files' => $manifestFiles,
            ];
            $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (file_put_contents($workDirectory . '/manifest.json', $manifestJson . "\n", LOCK_EX) === false) {
                throw new RuntimeException('فهرست آرشیو بکاپ نوشته نشد.');
            }
            @chmod($workDirectory . '/manifest.json', 0600);

            self::writeTarGz($workDirectory, $tarPath);
            if ($tarPath . '.gz' !== $outputPath && !rename($tarPath . '.gz', $outputPath)) {
                throw new RuntimeException('انتقال آرشیو بکاپ به مسیر خروجی انجام نشد.');
            }
            @chmod($outputPath, 0600);
            $archiveReady = true;

            return [
                'path' => $outputPath,
                'size' => (int) (filesize($outputPath) ?: 0),
                'file_count' => count($manifestFiles),
                'storage_driver' => $driver,
                'bucket' => $bucket,
            ];
        } finally {
            if (is_file($tarPath)) {
                @unlink($tarPath);
            }
            if ($tarPath . '.gz' !== $outputPath && is_file($tarPath . '.gz')) {
                @unlink($tarPath . '.gz');
            }
            if (!$archiveReady && is_file($outputPath)) {
                @unlink($outputPath);
            }
            self::removeTree($workDirectory);
        }
    }

    /** @return array<string, mixed> */
    public static function inspect(string $archivePath): array
    {
        if (!class_exists(PharData::class) || !is_file($archivePath) || is_link($archivePath)) {
            throw new RuntimeException('فایل آرشیو بکاپ پیدا نشد یا قابل خواندن نیست.');
        }
        $archivePath = realpath($archivePath) ?: $archivePath;
        try {
            $archive = new PharData($archivePath);
            $manifestEntry = self::archiveEntry($archive, 'manifest.json');
            if ($manifestEntry->getSize() > self::MAX_MANIFEST_BYTES) {
                throw new RuntimeException('فهرست آرشیو بکاپ بیش از حد بزرگ است.');
            }
            $manifestJson = self::readArchiveMember($archivePath, 'manifest.json');
            $manifest = json_decode($manifestJson, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($manifest)
                || ($manifest['format'] ?? null) !== self::FORMAT
                || ($manifest['version'] ?? null) !== self::VERSION
                || !in_array($manifest['storage_driver'] ?? null, ['local', 'supabase'], true)) {
                throw new RuntimeException('قالب یا نسخهٔ آرشیو بکاپ پشتیبانی نمی‌شود.');
            }

            $database = $manifest['database'] ?? null;
            if (!is_array($database) || ($database['path'] ?? null) !== 'database.sql') {
                throw new RuntimeException('اطلاعات پایگاه‌داده در manifest معتبر نیست.');
            }
            self::verifyArchiveMember(
                $archive,
                $archivePath,
                'database.sql',
                (int) ($database['size'] ?? -1),
                (string) ($database['sha256'] ?? '')
            );

            $files = $manifest['files'] ?? null;
            if (!is_array($files) || !array_is_list($files) || count($files) > self::MAX_FILES) {
                throw new RuntimeException('فهرست فایل‌های آرشیو معتبر نیست.');
            }
            $seen = [];
            foreach ($files as $file) {
                if (!is_array($file)) {
                    throw new RuntimeException('یکی از رکوردهای فایل در manifest معتبر نیست.');
                }
                $key = (string) ($file['key'] ?? '');
                $path = (string) ($file['path'] ?? '');
                $expectedPath = self::archivePathForKey((string) $manifest['storage_driver'], $key);
                if ($path !== $expectedPath || isset($seen[$path])) {
                    throw new RuntimeException('مسیر یا کلید فایل در manifest معتبر نیست.');
                }
                $seen[$path] = true;
                self::verifyArchiveMember(
                    $archive,
                    $archivePath,
                    $path,
                    (int) ($file['size'] ?? -1),
                    (string) ($file['sha256'] ?? '')
                );
            }
            return $manifest;
        } catch (Throwable $exception) {
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }
            throw new RuntimeException('آرشیو بکاپ خراب یا غیرقابل خواندن است.', 0, $exception);
        }
    }

    public static function createDatabaseSqlDump(PDO $pdo): string
    {
        $temporaryDirectory = APP_ROOT . '/storage/tmp/database-backups';
        self::ensurePrivateDirectory($temporaryDirectory);
        $destination = $temporaryDirectory . '/database-' . bin2hex(random_bytes(16)) . '.sql';
        self::assertOutsidePublicDirectory($destination);

        try {
            self::writeDatabaseDump($pdo, $destination);
            if (!is_file($destination) || (int) (filesize($destination) ?: 0) < 1) {
                throw new RuntimeException('فایل پشتیبان پایگاه‌داده ساخته نشد یا خالی است.');
            }
            @chmod($destination, 0600);
            return $destination;
        } catch (Throwable $exception) {
            if (is_file($destination)) {
                @unlink($destination);
            }
            throw $exception;
        }
    }

    /** @return int Number of executed SQL statements. */
    public static function restoreDatabaseSql(PDO $pdo, string $sqlPath): int
    {
        $sql = self::readRestoreSql($sqlPath);
        $statements = self::splitSqlStatements($sql);
        if ($statements === []) {
            throw new RuntimeException('فایل SQL شامل هیچ دستور قابل اجرایی نیست.');
        }

        $executed = 0;
        $foreignKeysDisabled = false;
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            $foreignKeysDisabled = true;
            foreach ($statements as $statement) {
                $pdo->exec($statement);
                $executed++;
            }
            return $executed;
        } finally {
            if ($foreignKeysDisabled) {
                try {
                    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
                } catch (Throwable) {
                    // Preserve the original restore error if resetting checks fails.
                }
            }
        }
    }

    private static function readRestoreSql(string $sqlPath): string
    {
        $resolvedPath = realpath($sqlPath) ?: '';
        if ($resolvedPath === '' || !is_file($resolvedPath) || is_link($resolvedPath) || !is_readable($resolvedPath)) {
            throw new RuntimeException('فایل SQL بکاپ پیدا نشد یا قابل خواندن نیست.');
        }
        $size = (int) (filesize($resolvedPath) ?: 0);
        if ($size < 1 || $size > self::MAX_RESTORE_SQL_BYTES) {
            throw new RuntimeException('حجم فایل SQL باید بین ۱ بایت و ۱۰۰ مگابایت باشد.');
        }

        $isGzip = str_ends_with(strtolower($resolvedPath), '.gz');
        if (!$isGzip) {
            $contents = file_get_contents($resolvedPath);
            if (!is_string($contents) || $contents === '') {
                throw new RuntimeException('خواندن فایل SQL بکاپ انجام نشد.');
            }
            return $contents;
        }

        $input = @gzopen($resolvedPath, 'rb');
        if ($input === false) {
            throw new RuntimeException('بازکردن فایل SQL فشرده انجام نشد.');
        }
        $contents = '';
        try {
            while (!gzeof($input)) {
                $chunk = gzread($input, 1024 * 1024);
                if (!is_string($chunk)) {
                    throw new RuntimeException('خواندن فایل SQL فشرده کامل نشد.');
                }
                $contents .= $chunk;
                if (strlen($contents) > self::MAX_RESTORE_SQL_BYTES) {
                    throw new RuntimeException('حجم SQL بازشده از حد مجاز بیشتر است.');
                }
            }
        } finally {
            gzclose($input);
        }
        if ($contents === '') {
            throw new RuntimeException('فایل SQL فشرده خالی است.');
        }
        return $contents;
    }

    /** @return list<string> */
    private static function splitSqlStatements(string $sql): array
    {
        $sql = preg_replace('/\A\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $quote = null;

        for ($index = 0; $index < $length; $index++) {
            $character = $sql[$index];
            $next = $index + 1 < $length ? $sql[$index + 1] : '';

            if ($quote !== null) {
                $buffer .= $character;
                if ($character === '\\' && $next !== '') {
                    $buffer .= $next;
                    $index++;
                } elseif ($character === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
                $buffer .= $character;
                continue;
            }
            if ($character === '-' && $next === '-' && ($index + 2 >= $length || ctype_space($sql[$index + 2]))) {
                $index += 2;
                while ($index < $length && $sql[$index] !== "\n") {
                    $index++;
                }
                $buffer .= "\n";
                continue;
            }
            if ($character === '#') {
                while ($index < $length && $sql[$index] !== "\n") {
                    $index++;
                }
                $buffer .= "\n";
                continue;
            }
            if ($character === '/' && $next === '*') {
                $end = strpos($sql, '*/', $index + 2);
                if ($end === false) {
                    throw new RuntimeException('کامنت SQL بسته نشده است.');
                }
                $index = $end + 1;
                $buffer .= "\n";
                continue;
            }
            if ($character === ';') {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }
            $buffer .= $character;
        }

        $statement = trim($buffer);
        if ($statement !== '') {
            $statements[] = $statement;
        }
        return $statements;
    }

    public static function extractDatabase(string $archivePath, string $destination): string
    {
        $manifest = self::inspect($archivePath);
        $destination = self::normalizeAbsolutePath($destination);
        $directory = dirname($destination);
        self::ensurePrivateDirectory($directory);
        self::assertOutsidePublicDirectory($destination);
        if (file_exists($destination)) {
            throw new RuntimeException('فایل SQL مقصد از قبل وجود دارد؛ نام دیگری انتخاب کنید.');
        }
        self::copyArchiveMember(realpath($archivePath) ?: $archivePath, 'database.sql', $destination);
        @chmod($destination, 0600);
        if (hash_file('sha256', $destination) !== ($manifest['database']['sha256'] ?? null)) {
            @unlink($destination);
            throw new RuntimeException('بررسی checksum فایل SQL پس از استخراج ناموفق بود.');
        }
        return $destination;
    }

    /** @return array{restored:int,storage_driver:string} */
    public static function restoreFiles(string $archivePath, Storage $storage, bool $overwrite = false): array
    {
        $manifest = self::inspect($archivePath);
        $driver = (string) $manifest['storage_driver'];
        if ($storage->driverName() !== $driver) {
            throw new RuntimeException('حالت ذخیره‌سازی مقصد با آرشیو یکی نیست؛ FILE_STORAGE باید ' . $driver . ' باشد.');
        }

        $keys = array_map(static fn (array $file): string => (string) $file['key'], $manifest['files']);
        $existingKeys = [];
        if ($driver === 'supabase') {
            foreach ($storage->listSupabaseFilesForBackup() as $existing) {
                $existingKeys[(string) $existing['key']] = true;
            }
        } else {
            foreach ($storage->listLocalFilesForBackup() as $existing) {
                $existingKeys[(string) $existing['key']] = true;
            }
        }
        if (!$overwrite) {
            $collisions = array_values(array_filter($keys, static fn (string $key): bool => isset($existingKeys[$key])));
            if ($collisions !== []) {
                throw new RuntimeException(sprintf(
                    '%d فایل هم‌کلید از قبل وجود دارد و هیچ فایلی تغییر نکرد. برای جایگزینی، --overwrite را صریحاً اضافه کنید.',
                    count($collisions)
                ));
            }
        }

        $workRoot = APP_ROOT . '/storage/tmp/restores';
        self::ensurePrivateDirectory($workRoot);
        $workDirectory = $workRoot . '/' . bin2hex(random_bytes(12));
        if (!mkdir($workDirectory, 0700, true) && !is_dir($workDirectory)) {
            throw new RuntimeException('پوشهٔ موقت بازیابی ساخته نشد.');
        }
        @chmod($workDirectory, 0700);
        $restored = 0;
        try {
            $resolvedArchive = realpath($archivePath) ?: $archivePath;
            foreach ($manifest['files'] as $file) {
                $archiveRelative = (string) $file['path'];
                $temporaryPath = self::joinWorkPath($workDirectory, basename($archiveRelative));
                self::copyArchiveMember($resolvedArchive, $archiveRelative, $temporaryPath);
                if (hash_file('sha256', $temporaryPath) !== (string) $file['sha256']) {
                    throw new RuntimeException('بررسی checksum یکی از فایل‌های استخراج‌شده ناموفق بود.');
                }
                $key = (string) $file['key'];
                if ($driver === 'supabase') {
                    $storage->restoreSupabaseObject(
                        substr($key, strlen('supabase:')),
                        $temporaryPath,
                        (string) ($file['mime_type'] ?? 'application/octet-stream'),
                        $overwrite
                    );
                } else {
                    $storage->restoreLocalFile($key, $temporaryPath, $overwrite);
                }
                $restored++;
                @unlink($temporaryPath);
            }
            return ['restored' => $restored, 'storage_driver' => $driver];
        } finally {
            self::removeTree($workDirectory);
        }
    }

    public static function archivePathForKey(string $driver, string $key): string
    {
        if ($driver === 'supabase' && Storage::isSupabaseKey($key)) {
            return 'files/supabase/' . substr($key, strlen('supabase:'));
        }
        if ($driver === 'local' && Storage::isLocalKey($key)) {
            return 'files/local/' . $key;
        }
        throw new RuntimeException('کلید فایل با حالت ذخیره‌سازی سازگار نیست.');
    }

    private static function writeDatabaseDump(PDO $pdo, string $destination): void
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('خروجی مستقیم بکاپ فقط برای MySQL پشتیبانی می‌شود.');
        }
        $output = @fopen($destination, 'xb');
        if ($output === false) {
            throw new RuntimeException('فایل SQL موقت ساخته نشد.');
        }
        @chmod($destination, 0600);
        $transactionStarted = false;
        try {
            self::writeAll($output, "-- BejaniPRS database backup; generated by bin/backup.php\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
            $tablesStatement = $pdo->query('SHOW FULL TABLES');
            $tables = [];
            while (($row = $tablesStatement->fetch(PDO::FETCH_NUM)) !== false) {
                $name = (string) ($row[0] ?? '');
                $type = strtoupper((string) ($row[1] ?? 'BASE TABLE'));
                if ($type === 'VIEW') {
                    throw new RuntimeException('در این پایگاه‌داده view وجود دارد؛ خروجی خودکار viewها پشتیبانی نمی‌شود.');
                }
                if ($type === 'BASE TABLE' && $name !== '') {
                    self::quoteIdentifier($name);
                    $tables[] = $name;
                }
            }
            $tablesStatement->closeCursor();
            sort($tables, SORT_STRING);
            if ($tables === []) {
                throw new RuntimeException('هیچ جدول MySQL برای بکاپ پیدا نشد.');
            }

            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
            $transactionStarted = true;
            if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
                $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            }

            $schemas = [];
            $columnsByTable = [];
            foreach ($tables as $table) {
                $quotedTable = self::quoteIdentifier($table);
                $createStatement = $pdo->query('SHOW CREATE TABLE ' . $quotedTable);
                $createRow = $createStatement->fetch(PDO::FETCH_NUM);
                $createStatement->closeCursor();
                $createSql = (string) ($createRow[1] ?? '');
                if ($createSql === '') {
                    throw new RuntimeException('ساختار جدول خوانده نشد: ' . $table);
                }
                $schemas[$table] = rtrim($createSql, ";\r\n");

                $columnsStatement = $pdo->query('SHOW COLUMNS FROM ' . $quotedTable);
                $columns = [];
                while (($column = $columnsStatement->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $columns[] = (string) ($column['Field'] ?? '');
                }
                $columnsStatement->closeCursor();
                if ($columns === []) {
                    throw new RuntimeException('ستون‌های جدول خوانده نشد: ' . $table);
                }
                $columnsByTable[$table] = $columns;
            }

            $creationOrder = self::orderTablesByDependencies($tables, $schemas);
            foreach ($tables as $table) {
                self::writeAll($output, 'DROP TABLE IF EXISTS ' . self::quoteIdentifier($table) . ";\n");
            }
            foreach ($creationOrder as $table) {
                self::writeAll($output, $schemas[$table] . ";\n");
            }
            foreach ($tables as $table) {
                $quotedTable = self::quoteIdentifier($table);
                $columns = $columnsByTable[$table];
                $quotedColumns = implode(',', array_map([self::class, 'quoteIdentifier'], $columns));
                $rows = $pdo->query('SELECT * FROM ' . $quotedTable);
                while (($record = $rows->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $values = [];
                    foreach ($columns as $column) {
                        $value = $record[$column] ?? null;
                        if ($value === null) {
                            $values[] = 'NULL';
                            continue;
                        }
                        $quoted = $pdo->quote((string) $value);
                        if (!is_string($quoted)) {
                            throw new RuntimeException('مقدار یکی از سلول‌های دیتابیس quote نشد.');
                        }
                        $values[] = $quoted;
                    }
                    self::writeAll($output, 'INSERT INTO ' . $quotedTable . ' (' . $quotedColumns . ') VALUES (' . implode(',', $values) . ");\n");
                }
                $rows->closeCursor();
            }
            self::writeAll($output, "SET FOREIGN_KEY_CHECKS=1;\n");
            $pdo->exec('COMMIT');
            $transactionStarted = false;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                try {
                    $pdo->exec('ROLLBACK');
                } catch (Throwable) {
                    // Preserve the original export error.
                }
            }
            throw $exception;
        } finally {
            fclose($output);
            if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
                try {
                    $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
                } catch (Throwable) {
                    // The connection is about to be returned to the CLI process.
                }
            }
        }
    }

    /** @param list<string> $tables @param array<string, string> $schemas @return list<string> */
    private static function orderTablesByDependencies(array $tables, array $schemas): array
    {
        $lookup = [];
        foreach ($tables as $table) {
            $lookup[strtolower($table)] = $table;
        }
        $dependencies = [];
        foreach ($tables as $table) {
            preg_match_all('/\bREFERENCES\s+`?([A-Za-z0-9_]+)`?/i', $schemas[$table] ?? '', $matches);
            foreach ($matches[1] ?? [] as $reference) {
                $dependency = $lookup[strtolower((string) $reference)] ?? null;
                if ($dependency === null) {
                    throw new RuntimeException('جدول مرجع کلید خارجی در بکاپ پیدا نشد: ' . $reference);
                }
                if ($dependency !== $table) {
                    $dependencies[$table][$dependency] = true;
                }
            }
        }

        $remaining = array_fill_keys($tables, true);
        $ordered = [];
        while ($remaining !== []) {
            $progress = false;
            foreach ($tables as $table) {
                if (!isset($remaining[$table])) {
                    continue;
                }
                $ready = true;
                foreach (array_keys($dependencies[$table] ?? []) as $dependency) {
                    if (isset($remaining[$dependency])) {
                        $ready = false;
                        break;
                    }
                }
                if ($ready) {
                    $ordered[] = $table;
                    unset($remaining[$table]);
                    $progress = true;
                }
            }
            if (!$progress) {
                throw new RuntimeException('ترتیب وابستگی جداول قابل حل نیست؛ ساختار چرخه‌ای پشتیبانی نمی‌شود.');
            }
        }
        return $ordered;
    }

    private static function copyDatabaseDump(string $sourcePath, string $destination): void
    {
        $sourcePath = realpath($sourcePath) ?: '';
        if ($sourcePath === '' || !is_file($sourcePath) || is_link($sourcePath) || !is_readable($sourcePath)) {
            throw new RuntimeException('فایل SQL صادرشده از phpMyAdmin پیدا نشد یا قابل خواندن نیست.');
        }
        $output = @fopen($destination, 'xb');
        if ($output === false) {
            throw new RuntimeException('فایل SQL موقت ساخته نشد.');
        }
        @chmod($destination, 0600);
        $input = null;
        try {
            $isGzip = str_ends_with(strtolower($sourcePath), '.gz');
            $input = $isGzip ? @gzopen($sourcePath, 'rb') : @fopen($sourcePath, 'rb');
            if ($input === false || $input === null) {
                throw new RuntimeException('خواندن فایل SQL صادرشده انجام نشد.');
            }
            if ($isGzip) {
                while (!gzeof($input)) {
                    $chunk = gzread($input, 1024 * 1024);
                    if (!is_string($chunk) || ($chunk === '' && !gzeof($input))) {
                        throw new RuntimeException('بازکردن فایل SQL فشرده کامل نشد.');
                    }
                    if ($chunk !== '') {
                        self::writeAll($output, $chunk);
                    }
                }
            } else {
                if (stream_copy_to_stream($input, $output) === false) {
                    throw new RuntimeException('کپی فایل SQL صادرشده کامل نشد.');
                }
            }
            if (ftell($output) < 1) {
                throw new RuntimeException('فایل SQL صادرشده خالی است.');
            }
        } finally {
            if (is_resource($input)) {
                $isGzip ? gzclose($input) : fclose($input);
            }
            fclose($output);
        }
    }

    private static function writeTarGz(string $workDirectory, string $tarPath): void
    {
        if (file_exists($tarPath) || file_exists($tarPath . '.gz')) {
            throw new RuntimeException('فایل موقت آرشیو از قبل وجود دارد.');
        }
        try {
            $tar = new PharData($tarPath);
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($workDirectory, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $entry) {
                if (!$entry->isFile() || $entry->isLink()) {
                    continue;
                }
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry->getPathname(), strlen($workDirectory) + 1));
                if (!self::isSafeArchivePath($relative)) {
                    throw new RuntimeException('یکی از مسیرهای داخل آرشیو معتبر نیست.');
                }
                $tar->addFile($entry->getPathname(), $relative);
            }
            unset($iterator, $tar);
            $tar = new PharData($tarPath);
            $compressed = $tar->compress(Phar::GZ);
            unset($compressed, $tar);
            if (!is_file($tarPath . '.gz')) {
                throw new RuntimeException('فشرده‌سازی آرشیو بکاپ انجام نشد.');
            }
        } catch (Throwable $exception) {
            throw new RuntimeException('ساخت آرشیو tar.gz انجام نشد؛ Phar/zlib و فضای دیسک را بررسی کنید.', 0, $exception);
        }
    }

    private static function normalizeOutputPath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new RuntimeException('مسیر فایل بکاپ خالی است.');
        }
        if (!preg_match('/\.tar\.gz\z/i', $path)) {
            $path .= '.tar.gz';
        }
        if (!self::isAbsolutePath($path)) {
            $path = APP_ROOT . '/' . $path;
        }
        return $path;
    }

    private static function normalizeAbsolutePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new RuntimeException('مسیر مقصد خالی است.');
        }
        return self::isAbsolutePath($path) ? $path : APP_ROOT . '/' . $path;
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\\\')
            || (bool) preg_match('/\A[A-Za-z]:[\\\\\/]/', $path);
    }

    private static function ensurePrivateDirectory(string $directory): void
    {
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('پوشهٔ موردنیاز ساخته نشد: ' . $directory);
        }
        @chmod($directory, 0700);
        $resolved = realpath($directory);
        if ($resolved === false || !is_writable($resolved)) {
            throw new RuntimeException('پوشهٔ مقصد برای بکاپ قابل نوشتن نیست.');
        }
    }

    private static function assertOutsidePublicDirectory(string $path): void
    {
        $publicRoot = realpath(APP_ROOT . '/public');
        if ($publicRoot === false) {
            return;
        }
        $parent = realpath(dirname($path));
        if ($parent === false) {
            return;
        }
        $candidate = rtrim(str_replace('\\', '/', $parent), '/') . '/' . basename($path);
        $public = rtrim(str_replace('\\', '/', $publicRoot), '/') . '/';
        if (str_starts_with(strtolower($candidate . '/'), strtolower($public))) {
            throw new RuntimeException('بکاپ نباید داخل پوشهٔ public ذخیره شود.');
        }
    }

    private static function quoteIdentifier(string $identifier): string
    {
        if (!preg_match('/\A[A-Za-z0-9_]+\z/', $identifier)) {
            throw new RuntimeException('نام جدول یا ستون شامل نویسهٔ غیرمنتظره است.');
        }
        return '`' . $identifier . '`';
    }

    private static function writeAll($stream, string $content): void
    {
        $length = strlen($content);
        $written = 0;
        while ($written < $length) {
            $count = fwrite($stream, substr($content, $written));
            if ($count === false || $count === 0) {
                throw new RuntimeException('نوشتن فایل بکاپ کامل نشد؛ فضای دیسک را بررسی کنید.');
            }
            $written += $count;
        }
    }

    private static function isSafeArchivePath(string $path): bool
    {
        return $path !== ''
            && !str_starts_with($path, '/')
            && !str_contains($path, '\\')
            && !str_contains($path, "\0")
            && !preg_match('/(?:\A|\/)\.{1,2}(?:\/|\z)/', $path)
            && (bool) preg_match('/\A[A-Za-z0-9._\/-]+\z/', $path);
    }

    private static function joinWorkPath(string $root, string $relative): string
    {
        if (!self::isSafeArchivePath($relative)) {
            throw new RuntimeException('مسیر داخل بکاپ نامعتبر است.');
        }
        return rtrim($root, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);
    }

    private static function archiveEntry(PharData $archive, string $member): PharFileInfo
    {
        if (!self::isSafeArchivePath($member) || !isset($archive[$member])) {
            throw new RuntimeException('فایل موردنیاز داخل آرشیو پیدا نشد: ' . $member);
        }
        $entry = $archive[$member];
        if (!$entry instanceof PharFileInfo || !$entry->isFile() || $entry->isLink()) {
            throw new RuntimeException('عضو آرشیو فایل عادی و قابل اعتماد نیست: ' . $member);
        }
        return $entry;
    }

    private static function verifyArchiveMember(PharData $archive, string $archivePath, string $member, int $expectedSize, string $expectedHash): void
    {
        if ($expectedSize < 0 || !preg_match('/\A[a-f0-9]{64}\z/', $expectedHash)) {
            throw new RuntimeException('checksum یا اندازهٔ فایل در manifest معتبر نیست.');
        }
        $entry = self::archiveEntry($archive, $member);
        if ($entry->getSize() !== $expectedSize) {
            throw new RuntimeException('اندازهٔ فایل داخل آرشیو با manifest تطبیق ندارد: ' . $member);
        }
        $file = $entry->openFile('rb');
        $context = hash_init('sha256');
        $read = 0;
        while (!$file->eof()) {
            $chunk = $file->fread(1024 * 1024);
            if ($chunk === '' && !$file->eof()) {
                throw new RuntimeException('خواندن یکی از اعضای آرشیو کامل نشد: ' . $member);
            }
            if ($chunk !== '') {
                $read += strlen($chunk);
                hash_update($context, $chunk);
            }
        }
        unset($file);
        if ($read !== $expectedSize || !hash_equals($expectedHash, hash_final($context))) {
            throw new RuntimeException('checksum فایل داخل آرشیو معتبر نیست: ' . $member);
        }
    }

    private static function readArchiveMember(string $archivePath, string $member): string
    {
        $archive = new PharData($archivePath);
        $contents = self::archiveEntry($archive, $member)->getContent();
        if (!is_string($contents)) {
            throw new RuntimeException('محتوای فایل از آرشیو خوانده نشد.');
        }
        return $contents;
    }

    private static function copyArchiveMember(string $archivePath, string $member, string $destination): void
    {
        $archive = new PharData($archivePath);
        $source = self::archiveEntry($archive, $member)->openFile('rb');
        $target = @fopen($destination, 'xb');
        if ($target === false) {
            unset($source);
            throw new RuntimeException('استخراج فایل از آرشیو انجام نشد.');
        }
        try {
            while (!$source->eof()) {
                $chunk = $source->fread(1024 * 1024);
                if ($chunk === '' && !$source->eof()) {
                    throw new RuntimeException('خواندن فایل از آرشیو کامل نشد.');
                }
                if ($chunk !== '') {
                    self::writeAll($target, $chunk);
                }
            }
        } finally {
            unset($source);
            fclose($target);
        }
    }

    private static function removeTree(string $directory): void
    {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                @rmdir($entry->getPathname());
            } else {
                @unlink($entry->getPathname());
            }
        }
        @rmdir($directory);
    }
}
