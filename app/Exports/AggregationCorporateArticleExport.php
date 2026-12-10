<?php

namespace App\Exports;

use App\Models\AggregationCorporateArticle;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AggregationCorporateArticleExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize, WithStyles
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
    public $searchTermDirectorate;
    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;

    public function __construct($searchTerm = null,  $codeGroup = null, $codeSubGroup = null, $codeClass = null)
    {
        $this->searchTerm = $searchTerm;

        $this->codeGroup = $codeGroup;
        $this->codeSubGroup = $codeSubGroup;
        $this->codeClass = $codeClass;
    }


    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return AggregationCorporateArticle::query()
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
                $term = "%" . strtolower(trim($this->searchTerm)) . "%";

                // Grouped, so the OR does not escape the group / subgroup / class filters.
                return $query->where(function ($search) use ($term) {
                    $search->where(DB::raw("LOWER(article_code)"), "LIKE", $term)
                        ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", $term);
                });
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
