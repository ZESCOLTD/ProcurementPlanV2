<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\HeadingRowImport;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use Throwable;
use ZipArchive;

/**
 * Pre-flight checks for Excel uploads.
 *
 * Runs BEFORE the import starts so users get a clear, actionable message
 * instead of a raw PhpSpreadsheet exception (e.g. "Could not find zip member ...#_rels/.rels").
 */
class ExcelUploadGuard
{
    public const MAX_KB = 20480; // 20 MB

    /**
     * @param  string[]  $requiredHeadings  slugged headings, e.g. "article_code"
     *
     * @throws ValidationException
     */
    public static function check(?UploadedFile $file, array $requiredHeadings): void
    {
        if ($file === null) {
            self::fail('No file was received. Please choose an .xlsx file. If the file is very large, it may exceed the server upload limit (max ' . (self::MAX_KB / 1024) . ' MB).');
        }

        if (!$file->isValid()) {
            self::fail('The upload failed: ' . $file->getErrorMessage() . ' Please try again.');
        }

        if (strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            self::fail('Only Excel Workbook (.xlsx) files are accepted. CSV, .xls and other formats are not supported. Open the file in Excel and use File > Save As > Excel Workbook (*.xlsx).');
        }

        if ($file->getSize() === 0) {
            self::fail('The uploaded file is empty (0 KB). Please re-save the file in Excel and upload again.');
        }

        if ($file->getSize() > self::MAX_KB * 1024) {
            self::fail('The file is too large. The maximum size is ' . (self::MAX_KB / 1024) . ' MB. Please split it into smaller files.');
        }

        self::assertIsXlsxPackage($file->getRealPath());
        self::assertHeadings($file, $requiredHeadings);
        self::assertHasDataRows($file->getRealPath());
    }

    private static function assertHasDataRows(string $path): void
    {
        try {
            $info = (new XlsxReader())->listWorksheetInfo($path);
        } catch (Throwable) {
            return; // the import itself will report anything unreadable
        }

        if (($info[0]['totalRows'] ?? 0) < 2) {
            self::fail('The file has the column headings but no data rows. Fill in your procurement items from row 2 downwards on the first sheet, then upload again.');
        }
    }

    private static function assertIsXlsxPackage(string $path): void
    {
        $handle = @fopen($path, 'rb');
        $magic = $handle ? fread($handle, 8) : '';
        if ($handle) {
            fclose($handle);
        }

        // Legacy .xls OR a password-protected .xlsx (both use the OLE2 container)
        if (str_starts_with($magic, "\xD0\xCF\x11\xE0")) {
            self::fail('This file is either an old .xls workbook with the wrong extension, or it is protected (password or restricted access rights). Do not use a password. In Excel, set the access rights (sensitivity) to "ZESCO Confidential External", then save it as Excel Workbook (*.xlsx) and upload again.');
        }

        if (!str_starts_with($magic, "PK\x03\x04")) {
            self::fail('This file is not a valid .xlsx workbook (it may be a CSV, HTML or a renamed file, or it may be corrupted). Open it in Excel and use File > Save As > Excel Workbook (*.xlsx), then upload again.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            self::fail('The workbook appears to be corrupted and cannot be opened. Please re-save it in Excel and upload again.');
        }

        $isWorkbook = $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('xl/workbook.xml') !== false;
        $zip->close();

        if (!$isWorkbook) {
            self::fail('The file is not a valid Excel workbook (required internal parts are missing). Please re-save it in Excel as .xlsx and upload again.');
        }
    }

    private static function assertHeadings(UploadedFile $file, array $requiredHeadings): void
    {
        try {
            $sheets = Excel::toArray(new HeadingRowImport(), $file);
        } catch (Throwable $e) {
            report($e);
            self::fail('The workbook could not be read. Please re-save it in Excel as .xlsx and upload again.');
        }

        $found = array_filter(array_map(
            fn($h) => is_string($h) ? $h : (is_null($h) ? '' : (string)$h),
            $sheets[0][0] ?? []
        ));

        if (empty($found)) {
            self::fail('The first sheet has no header row. Please use the downloaded template without removing or moving the header row.');
        }

        $missing = array_values(array_diff($requiredHeadings, $found));

        if (!empty($missing)) {
            $pretty = implode(', ', array_map(fn($h) => strtoupper(str_replace('_', ' ', $h)), $missing));
            self::fail("The file is missing required column(s): {$pretty}. Please download the latest template and copy your data into it. Headings must be in the first row of the first sheet.");
        }
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
