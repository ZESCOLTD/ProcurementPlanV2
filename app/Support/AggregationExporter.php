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
            self::width($column),
        ], $columns);

        $budget = 0.0;

        $path = QueryExport::write(
            $query,
            $definition,
            $aggregation->title(),
            function ($row) use ($columns, &$budget) {
                $values = [];

                foreach ($columns as [, $column, $type]) {
                    $value = $row->{$column} ?? null;

                    $values[] = match ($type) {
                        'number' => is_numeric($value) ? $value : 0,
                        'currency' => filled($value) ? (string)$value : 'ZMW',
                        default => $value === null ? null : trim((string)$value),
                    };
                }

                $budget += is_numeric($row->budget_amount ?? null) ? (float)$row->budget_amount : 0.0;

                return $values;
            },
            function (int $rows) use ($aggregation, $payload, &$budget) {
                return self::summary($aggregation, $payload, $rows, $budget);
            }
        );

        return [$path, $aggregation->fileName($filters['plan'] ?? null)];
    }

    /** Column width: codes are short, names and descriptions need room, money needs the thousands separators. */
    private static function width(array $column): int
    {
        [$heading, , $type] = $column;

        return match (true) {
            str_contains($heading, 'description') => 40,
            str_contains($heading, 'name') => 28,
            str_contains($heading, 'Directorate') => 34,
            str_contains($heading, '(ZMW)') => 22,
            $heading === 'Version' || $type === 'currency' => 10,
            str_contains($heading, 'code') || $heading === 'Budget year' => 15,
            default => 16,
        };
    }

    /**
     * The "Summary" sheet: what the file holds and how it was filtered, so a file passed around
     * still says which plan and which filters it came from.
     *
     * @return array<int, array{0: string, 1?: mixed, 2?: bool}>
     */
    private static function summary(Aggregation $aggregation, array $payload, int $rows, float $budget): array
    {
        $filters = $payload['filters'] ?? [];
        $scope = array_filter($payload['scope'] ?? [], fn ($code) => filled($code));
        $scopeLabels = ['codeGroup' => 'Group', 'codeSubGroup' => 'Sub group', 'codeClass' => 'Class', 'codeArticle' => 'Article'];

        $lines = [
            [$aggregation->reportTitle()],
            ['Plan', Aggregation::planLabel($filters['plan'] ?? '')],
        ];

        foreach ($scope as $parameter => $code) {
            $lines[] = [$scopeLabels[$parameter] ?? $parameter, (string)$code];
        }

        foreach ([
            'search' => $aggregation->searchLabel(),
            'businessUnit' => 'Business unit',
            'costUnit' => 'Cost unit',
            'directorate' => 'Directorate',
        ] as $key => $label) {
            if (filled($filters[$key] ?? null)) {
                $lines[] = [$label . ' filter', (string)$filters[$key]];
            }
        }

        $sort = (string)($filters['sort'] ?? '');
        $lines[] = ['Sorted by', $aggregation->sortOptions()[$sort] ?? 'Default order'];
        $lines[] = ['Rows', $rows];
        $lines[] = ['Total budget (ZMW)', $budget, true];
        $lines[] = ['Generated by', (string)(auth()->user()?->name ?? '')];
        $lines[] = ['Generated at', now()->format('d M Y H:i')];

        return $lines;
    }
}
