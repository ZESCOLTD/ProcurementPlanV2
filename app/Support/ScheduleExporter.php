<?php

namespace App\Support;

use App\Support\Xlsx\QueryExport;
use App\Support\Xlsx\XlsxWriter;

/**
 * Excel file of a Schedules page (group, sub group, class or article).
 *
 * The rows come from the page's own query and sort (ScheduleList), are read one at a time and
 * written straight to disk. The page parks what it shows with stash(); the browser is then sent to
 * the download address, which calls run().
 */
class ScheduleExporter
{
    /** Park what the page shows for the download address. Returns the token to put in it. */
    public static function stash(string $level, array $filters): string
    {
        // The file holds what the page showed: freeze the plan and directorate chosen in the top bar.
        $filters += ['scopePlan' => ActiveScope::plan(), 'scopeDirectorate' => ActiveScope::directorate()];

        return ExportTicket::issue([
            'kind' => 'schedule',
            'level' => $level,
            'filters' => $filters,
        ]);
    }

    /**
     * Build the file for a parked request.
     *
     * @return array{0: string, 1: string} path of the file, name to download it as
     */
    public static function run(array $payload): array
    {
        $level = (string)($payload['level'] ?? '');
        $filters = $payload['filters'] ?? [];

        $query = ScheduleList::query($level, $filters)->toBase();
        ScheduleList::ordered($query, $level, (string)($filters['sort'] ?? ''));

        $columns = ScheduleList::exportColumns($level);

        $definition = array_map(fn (array $column) => [
            $column[0],
            match ($column[2]) {
                'money' => XlsxWriter::MONEY,
                'number', 'duration' => XlsxWriter::NUMBER,
                default => XlsxWriter::TEXT,
            },
            str_contains($column[0], 'description') ? 40 : (str_contains($column[0], 'name') ? 28 : 18),
        ], $columns);

        $path = QueryExport::write($query, $definition, ScheduleList::title($level), function ($row) use ($columns) {
            $values = [];

            foreach ($columns as [, $column, $type]) {
                $value = $row->{$column} ?? null;

                $values[] = match ($type) {
                    'money', 'number' => is_numeric($value) ? $value : 0,
                    'duration' => is_numeric($value) ? $value : null,
                    'currency' => filled($value) ? (string)$value : 'ZMW',
                    'date' => $value === null ? null : QueryExport::plainDate(trim((string)$value)),
                    default => $value === null ? null : trim((string)$value),
                };
            }

            return $values;
        });

        return [$path, ScheduleList::fileName($level)];
    }
}
