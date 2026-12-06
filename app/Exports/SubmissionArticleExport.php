<?php

namespace App\Exports;

use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class SubmissionArticleExport extends StringValueBinder implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
{
    private const COLUMNS = [
        'Article code' => 'article_code',
        'Article description' => 'article_description',
        'Procurement description' => 'procurement_description',
        'Business unit code' => 'bu_code',
        'Business unit name' => 'bu_name',
        'Cost unit code' => 'cc_code',
        'Cost unit name' => 'cc_name',
        'Budget amount (ZMW)' => 'budget_amount',
        'Quantity' => 'quantity',
        'Unit cost (ZMW)' => 'unit_cost',
        'Annual tag' => 'annual_tag',
        'Version' => 'version',
        'Group code' => 'code_group',
        'Group description' => 'code_group_description',
        'Subgroup code' => 'code_subgroup',
        'Subgroup description' => 'code_sub_group_description',
        'Class code' => 'code_class',
        'Class description' => 'code_class_description',
        'Tender advertised' => 'tender_advertised_at',
        'Contract execution' => 'contract_execution_at',
        'Contract completion' => 'contract_completion_at',
        'Contract duration' => 'contract_duration',
    ];

    public function __construct(private Builder $articles)
    {
        $this->setNumericConversion(false);
    }

    public function query(): Builder
    {
        return $this->articles;
    }

    public function headings(): array
    {
        return array_keys(self::COLUMNS);
    }

    /** @param Submission $article */
    public function map($article): array
    {
        $row = [];

        foreach (self::COLUMNS as $column) {
            $value = $article->getRawOriginal($column);

            if ($value !== null && in_array($column, ['budget_amount', 'unit_cost', 'quantity'], true)) {
                $value = (float) $value;
            }

            $row[] = $value;
        }

        return $row;
    }
}
