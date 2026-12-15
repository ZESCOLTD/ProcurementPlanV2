<?php

namespace App\Support\Xlsx;

use Closure;
use Illuminate\Database\Query\Builder;
use Throwable;

/**
 * Turns a query into an .xlsx file: the rows are read one at a time and written straight to disk
 * (see XlsxWriter), so a large list neither runs out of memory nor out of time.
 *
 * Every list export in the application ends up here, whatever page it came from.
 */
class QueryExport
{
    /** A finished or abandoned file older than this is removed the next time anyone exports. */
    private const KEEP_FILES_SECONDS = 3600;

    /**
     * Write every row of the query to a new .xlsx and return its path. The caller deletes the file.
     *
     * @param Builder $query already filtered, limited to the exported columns and ordered
     * @param array<int, array{0: string, 1: string, 2: int|float}> $columns heading, XlsxWriter type, width
     * @param Closure(object): array $values one row of the query as the cell values, in column order
     * @param Closure(int): array|null $summary called once every row is written, with the row count; returns the
     *                                          label / value rows of a second "Summary" sheet
     */
    public static function write(Builder $query, array $columns, string $sheetName, Closure $values, ?Closure $summary = null): string
    {
        $directory = self::directory();
        $writer = new XlsxWriter($sheetName, $columns, $directory);
        $output = tempnam($directory, 'sx');

        try {
            // One query for the whole list; rows come back a few at a time and are never held together.
            foreach ($query->cursor() as $row) {
                if (!$writer->addRow($values($row))) {
                    break; // Excel's row limit
                }
            }

            if ($summary !== null) {
                $writer->setSummary($summary($writer->dataRows()));
            }

            $writer->save($output);
        } catch (Throwable $exception) {
            $writer->discard();
            @unlink($output);

            throw $exception;
        }

        return $output;
    }

    /** Folder for the files being built; leftovers from a failed export are removed. */
    public static function directory(): string
    {
        $directory = storage_path('app/exports');

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file) && !str_ends_with($file, '.gitignore') && filemtime($file) < time() - self::KEEP_FILES_SECONDS) {
                @unlink($file);
            }
        }

        return $directory;
    }

    /** A date column comes back as "2026-03-01 00:00:00"; the time part means nothing for these. */
    public static function plainDate(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        if (str_ends_with($value, ' 00:00:00')) {
            return substr($value, 0, -9);
        }

        if (str_ends_with($value, ' 00:00:00.000000')) {
            return substr($value, 0, -16);
        }

        return $value;
    }
}
