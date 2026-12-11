<?php

namespace App\Support;

use App\Support\Xlsx\QueryExport;
use App\Support\Xlsx\XlsxWriter;

/**
 * Excel file of an aggregation page (group, sub group, class, article or item of the corporate,
 * business unit / cost unit or directorate view).
 *
 * The rows come from the page's own query and sort (Aggregation), are read one at a time and
 * written straight to disk. The page parks what it shows with stash(); the browser is then sent to
 * the download address, which calls run().
 */
class AggregationExporter
{
    /** Park what the page shows for the download address. Returns the token to put in it. */
    public static function stash(string $family, string $level, array $scope, array $filters): string
    {
        return ExportTicket::issue([
            'kind' => 'aggregation',
            'family' => $family,
            'level' => $level,
            'scope' => $scope,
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
        $aggregation = Aggregation::make((string)($payload['family'] ?? ''), (string)($payload['level'] ?? ''));
        $filters = $payload['filters'] ?? [];

        $query = $aggregation->query($payload['scope'] ?? [], $filters)->toBase();
        $aggregation->ordered($query, (string)($filters['sort'] ?? ''));

        $columns = $aggregation->exportColumns();

        $definition = array_map(fn (array $column) => [
            $column[0],
            $column[2] === 'number' ? (str_contains($column[0], '(ZMW)') ? XlsxWriter::MONEY : XlsxWriter::NUMBER) : XlsxWriter::TEXT,
            str_contains($column[0], 'description') ? 40 : (str_contains($column[0], 'name') ? 28 : 18),
        ], $columns);

        $path = QueryExport::write($query, $definition, $aggregation->title(), function ($row) use ($columns) {
            $values = [];

            foreach ($columns as [, $column, $type]) {
                $value = $row->{$column} ?? null;

                $values[] = match ($type) {
                    'number' => is_numeric($value) ? $value : 0,
                    'currency' => filled($value) ? (string)$value : 'ZMW',
                    default => $value === null ? null : trim((string)$value),
                };
            }

            return $values;
        });

        return [$path, $aggregation->fileName()];
    }
}
