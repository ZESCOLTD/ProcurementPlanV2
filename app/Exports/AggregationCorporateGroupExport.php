<?php

namespace App\Exports;

use App\Models\AggregationCorporateGroup;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AggregationCorporateGroupExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize, WithStyles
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

    public function __construct($searchTerm = null)
    {
        $this->searchTerm = $searchTerm;
    }


    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return AggregationCorporateGroup::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->where('version', session()->get('version'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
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
            !is_null($item->code_group) ? (int)$item->code_group : "----",

            $item->code_group_description ?? "----",


            $item->quantity ?? 0,
            $item->currency ?? "ZMW",
            $item->budget_amount?? 0,
        ];
    }
}
