<?php

namespace App\Exports;

use App\Models\AggregationDirectorateItem;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AggregationDirectorateItemExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize, WithStyles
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
    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;
    public $codeArticle;

    public function __construct($searchTerm = null, $searchTermDirectorate = null, $codeGroup = null, $codeSubGroup = null, $codeClass = null, $codeArticle = null)
    {
        $this->searchTerm = $searchTerm;
        $this->searchTermDirectorate = $searchTermDirectorate;

        $this->codeGroup = $codeGroup;
        $this->codeSubGroup = $codeSubGroup;
        $this->codeClass = $codeClass;
        $this->codeArticle = $codeArticle;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return AggregationDirectorateItem::query()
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
            ->when($this->codeArticle, function ($query) {
                return $query
                    ->where('article_code', $this->codeArticle);
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->orWhere(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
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

            "CODE SUB GROUP",
            "CODE SUB GROUP DESCRIPTION",

            "CODE CLASS",
            "CODE CLASS DESCRIPTION",

            "ARTICLE CODE",
            "ARTICLE DESCRIPTION",

            "QUANTITY",
            "UNIT OF MEASURE",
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

            $item->quantity ?? "----",
            $item->unit_of_measure ?? "----",
            $item->currency ?? "ZMW",
            $item->budget_amount ?? 0,
        ];
    }
}
