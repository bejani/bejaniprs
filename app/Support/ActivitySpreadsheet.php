<?php

declare(strict_types=1);

namespace App\Support;

use Phar;
use PharData;
use Throwable;

final class ActivitySpreadsheet
{
    /** @var list<string> */
    private const HEADERS = [
        'زمان',
        'نوع رویداد',
        'عنوان آیتم',
        'شناسه مسیر',
        'بازدیدکننده',
        'نام کاربری',
        'نوع حساب',
        'نشانی IP',
        'مرورگر',
    ];

    /** @param list<array<string, mixed>> $events */
    public static function download(array $events): never
    {
        $xlsxPath = null;
        try {
            $xlsxPath = self::createXlsx($events);
        } catch (Throwable $exception) {
            error_log('Activity XLSX export failed; using CSV fallback: ' . $exception::class);
        }

        if ($xlsxPath !== null && is_file($xlsxPath) && is_readable($xlsxPath)) {
            $size = filesize($xlsxPath);
            $filename = 'bejaniprs-activity-' . date('Ymd-His') . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
            header('X-Content-Type-Options: nosniff');
            if ($size !== false) {
                header('Content-Length: ' . $size);
            }
            readfile($xlsxPath);
            self::removeTemporaryFile($xlsxPath);
            exit;
        }

        self::downloadCsv($events);
    }

    /** @param list<array<string, mixed>> $events */
    public static function createXlsx(array $events): string
    {
        if (!class_exists(PharData::class)) {
            throw new \RuntimeException('PharData is unavailable.');
        }
        $directory = sys_get_temp_dir() . '/bejaniprs-activity-' . bin2hex(random_bytes(10));
        if (!@mkdir($directory, 0700) || !@chmod($directory, 0700)) {
            @rmdir($directory);
            throw new \RuntimeException('A private temporary directory could not be created.');
        }
        $path = $directory . '/report.zip';
        register_shutdown_function(static function () use ($path): void {
            self::removeTemporaryFile($path);
        });
        try {
            $archive = new PharData($path, 0, null, Phar::ZIP);
            $archive->addFromString('[Content_Types].xml', self::contentTypesXml());
            $archive->addFromString('_rels/.rels', self::packageRelationshipsXml());
            $archive->addFromString('xl/workbook.xml', self::workbookXml());
            $archive->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelationshipsXml());
            $archive->addFromString('xl/worksheets/sheet1.xml', self::worksheetXml($events));
            unset($archive);
            if (!@chmod($path, 0600)) {
                throw new \RuntimeException('The temporary workbook permissions could not be restricted.');
            }
            clearstatcache(true, $path);
            if (!is_file($path) || filesize($path) === false || filesize($path) < 1) {
                throw new \RuntimeException('XLSX archive could not be created.');
            }
            return $path;
        } catch (Throwable $exception) {
            self::removeTemporaryFile($path);
            throw $exception;
        }
    }

    private static function removeTemporaryFile(string $path): void
    {
        $directory = dirname($path);
        $prefix = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'bejaniprs-activity-';
        if (!str_starts_with($directory, $prefix)) {
            return;
        }
        if (is_file($path)) {
            @unlink($path);
        }
        if (is_dir($directory)) {
            @rmdir($directory);
        }
    }

    /** @param list<array<string, mixed>> $events */
    private static function worksheetXml(array $events): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $rows = [self::HEADERS];
        foreach ($events as $event) {
            $rows[] = self::eventValues($event);
        }
        foreach ($rows as $rowIndex => $values) {
            $rowNumber = $rowIndex + 1;
            $xml .= '<row r="' . $rowNumber . '">';
            foreach ($values as $columnIndex => $value) {
                $reference = self::columnName($columnIndex + 1) . $rowNumber;
                $xml .= '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">'
                    . self::xml((string) $value)
                    . '</t></is></c>';
            }
            $xml .= '</row>';
        }
        return $xml . '</sheetData></worksheet>';
    }

    /** @param array<string, mixed> $event @return list<string> */
    private static function eventValues(array $event): array
    {
        $eventLabels = ['view' => 'بازدید صفحه', 'download' => 'درخواست دانلود'];
        $roleLabels = ['admin' => 'مدیر', 'member' => 'عضو'];
        $username = (string) ($event['account_username'] ?? '');
        $displayName = trim((string) ($event['account_display_name'] ?? ''));
        $role = (string) ($event['account_role'] ?? '');

        return [
            (string) ($event['created_at'] ?? ''),
            $eventLabels[(string) ($event['event_type'] ?? '')] ?? 'رویداد',
            (string) ($event['item_title_snapshot'] ?? ''),
            (string) ($event['item_slug_snapshot'] ?? ''),
            $username === '' ? 'مهمان' : ($displayName !== '' ? $displayName : $username),
            $username,
            $roleLabels[$role] ?? '',
            (string) ($event['ip_address'] ?? 'نامشخص') ?: 'نامشخص',
            (string) ($event['user_agent'] ?? 'نامشخص') ?: 'نامشخص',
        ];
    }

    private static function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $number = intdiv($number - 1, 26);
        }
        return $name;
    }

    private static function xml(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8');
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
    }

    private static function packageRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="گزارش فعالیت" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private static function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';
    }

    /** @param list<array<string, mixed>> $events */
    private static function downloadCsv(array $events): never
    {
        $filename = 'bejaniprs-activity-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Content-Type-Options: nosniff');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            exit;
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, self::HEADERS, ',', '"', '\\');
        foreach ($events as $event) {
            $values = array_map(static function (string $value): string {
                return preg_match('/\A\s*[=+@-]/u', $value) === 1 ? "'" . $value : $value;
            }, self::eventValues($event));
            fputcsv($output, $values, ',', '"', '\\');
        }
        fclose($output);
        exit;
    }
}
