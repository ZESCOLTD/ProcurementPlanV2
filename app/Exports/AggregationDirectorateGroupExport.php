<?php

namespace App\Exports;

use App\Models\AggregationDirectorateGroup;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AggregationDirectorateGroupExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize, WithStyles
{
    use Exportable;

    public function batchSize(): int
    {
        return 500;
    }

    public function chunkSize(): int
    {
        return 500;
    }


    private $searchTerm;
    private $searchTermDirectorate;

    public function __construct($searchTerm = null, $searchTermDirectorate = null)
    {
        $this->searchTerm = $searchTerm;
        $this->searchTermDirectorate = $searchTermDirectorate;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return AggregationDirectorateGroup::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->where('version', session()->get('version'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->when($this->searchTermDirectorate, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(directorate)"), "LIKE", "%" . strtolower(trim($this->searchTermDirectorate)) . "%");
            })
            ->get();
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as bold text.
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function headings(): array
    {
        return [
            "ANNUAL TAG",
            "DIRECTORATE",
            "GROUP CODE",
            "GROUP DESCRIPTION",
            "QUANTITY",
            "CURRENCY",
            "BUDGET AMOUNT",
        ];
    }

    public function map($item): array
    {
        return [
            $item->annual_tag ?? "----",
            $item->directorate ?? "----",

            !is_null($item->code_group) ? (int)$item->code_group : "----",
            $item->code_group_description ?? "----",


            $item->quantity ?? "----",
            $item->currency ?? "ZMW",
            $item->budget_amount ?? 0,
        ];
    }
}
