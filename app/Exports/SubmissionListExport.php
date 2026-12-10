<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Excel export of whatever an article, account or project list is currently showing (all pages,
 * with the filters applied).
 */
class SubmissionListExport extends StringValueBinder implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
{
    private const CODE_COLUMNS = [
        'article' => ['Article code' => 'article_code', 'Article description' => 'article_description'],
        'account' => ['Account code' => 'account_code'],
        'project' => ['Project code' => 'project_code'],
        'all' => ['Type' => '__type', 'Article code' => 'article_code', 'Article description' => 'article_description', 'Account code' => 'account_code', 'Project code' => 'project_code'],
    ];

    private const CLASSIFICATION = [
        'Group code' => 'code_group',
        'Group description' => 'code_group_description',
        'Subgroup code' => 'code_subgroup',
        'Subgroup description' => 'code_sub_group_description',
        'Class code' => 'code_class',
        'Class description' => 'code_class_description',
    ];

    private const NUMBERS = ['budget_amount', 'unit_cost', 'quantity'];

    /** @var array<string,string> heading => column */
    private array $columns;

    public function __construct(private Builder $items, string $kind)
    {
        $this->setNumericConversion(false);

        $this->columns = array_merge(
            self::CODE_COLUMNS[$kind] ?? self::CODE_COLUMNS['article'],
            [
                'Procurement description' => 'procurement_description',
                'Business unit code' => 'bu_code',
                'Business unit name' => 'bu_name',
                'Cost unit code' => 'cc_code',
                'Cost unit name' => 'cc_name',
                'Budget amount (ZMW)' => 'budget_amount',
                'Quantity' => 'quantity',
                'Unit cost (ZMW)' => 'unit_cost',
                'Budget year' => 'budget_year',
                'Budget version' => 'budget_version',
                'Annual tag' => 'annual_tag',
                'Version' => 'version',
            ],
            in_array($kind, ['article', 'all'], true) ? self::CLASSIFICATION : [],
            [
                'Tender advertised' => 'tender_advertised_at',
                'Contract execution' => 'contract_execution_at',
                'Contract completion' => 'contract_completion_at',
                'Contract duration' => 'contract_duration',
                'Uploaded by (staff no.)' => 'created_by_man_no',
                'Uploaded by (name)' => 'created_by_name',
                'Uploader business unit' => 'created_by_bu_name',
                'Uploader directorate' => 'created_by_directorate',
                'Uploaded at' => 'created_at',
            ]
        );
    }

    public function query(): Builder
    {
        return $this->items;
    }

    public function headings(): array
    {
        return array_keys($this->columns);
    }

    public function map($item): array
    {
        $row = [];

        foreach ($this->columns as $column) {
            if ($column === '__type') {
                $type = 'Project';

                if (filled($item->getRawOriginal('article_code'))) {
                    $type = 'Article';
                } elseif (filled($item->getRawOriginal('account_code'))) {
                    $type = 'Account';
                }

                $row[] = $type;

                continue;
            }

            $value = $item->getRawOriginal($column);

            if ($value !== null && in_array($column, self::NUMBERS, true)) {
                $value = (float)$value;
            }

            $row[] = $value;
        }

        return $row;
    }
}
