<?php

namespace App\Exports;

use App\Models\AggregationDirectorateArticle;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AggregationDirectorateArticleExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize, WithStyles
{
    use \Maatwebsite\Excel\Concerns\Exportable;

    public function batchSize(): int
    {
        return 500;
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public $searchTerm;
    public $searchTermDirectorate;#

    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;

    public function __construct($searchTerm = null, $searchTermDirectorate = null, $codeGroup = null, $codeSubGroup = null, $codeClass = null)
    {
        $this->searchTerm = $searchTerm;
        $this->searchTermDirectorate = $searchTermDirectorate;

        $this->codeGroup = $codeGroup;
        $this->codeSubGroup = $codeSubGroup;
        $this->codeClass = $codeClass;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return AggregationDirectorateArticle::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->where('version', session()->get('version'))
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', $this->codeGroup);
            })
            ->when($this->codeSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', $this->codeSubGroup);
            })
            ->when($this->codeClass, function ($query) {
                return $query
                    ->where('code_class', $this->codeClass);
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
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

            "SUBGROUP CODE",
            "SUBGROUP DESCRIPTION",

            "CLASS CODE",
            "CLASS DESCRIPTION",

            "ARTICLE CODE",
            "ARTICLE DESCRIPTION",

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

            !is_null($item->code_subgroup) ? (int)$item->code_subgroup : "----",
            $item->code_sub_group_description ?? "----",

            !is_null($item->code_class) ? (int)$item->code_class : "----",
            $item->code_class_description ?? "----",

            $item->article_code ?? "----",
            $item->article_description ?? "----",


            $item->quantity ?? 0,
            $item->currency ?? "ZMW",
            $item->budget_amount ?? 0,
        ];
    }

}
