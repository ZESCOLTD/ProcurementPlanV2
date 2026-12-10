<?php

namespace App\Exports;

use App\Support\CorporateAggregation;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel file of a corporate aggregation page (group, sub group, class, article or item) with the
 * filters that page has. It reads its rows from the same query as the page, so the file is never
 * emptier than the table.
 */
class AggregationCorporateExport extends StringValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    /** @var array<string, array{0: string, 1: string}> */
    private array $columns;

    public function __construct(
        private string $level,
        private array $scope = [],
        private array $filters = []
    ) {
        // Codes such as "01" or "010401-0184" must stay text.
        $this->setNumericConversion(false);

        $this->columns = CorporateAggregation::exportColumns($level);
    }

    public function collection(): Collection
    {
        $query = CorporateAggregation::ordered(
            CorporateAggregation::query($this->level, $this->scope, $this->filters),
            $this->level
        );

        // Plain rows instead of models: lighter on memory for a large item list.
        return $query->toBase()->get();
    }

    public function headings(): array
    {
        return array_keys($this->columns);
    }

    public function map($row): array
    {
        $line = [];

        foreach ($this->columns as [$column, $type]) {
            $value = $row->{$column} ?? null;

            $line[] = match ($type) {
                'number' => is_numeric($value) ? (float)$value : 0.0,
                'currency' => filled($value) ? (string)$value : 'ZMW',
                default => $value === null ? null : trim((string)$value),
            };
        }

        return $line;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
