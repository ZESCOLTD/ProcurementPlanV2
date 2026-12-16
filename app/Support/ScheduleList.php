<?php

namespace App\Support;

use App\Models\ScheduleArticle;
use App\Models\ScheduleClass;
use App\Models\ScheduleGroup;
use App\Models\ScheduleSubGroup;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * What the Schedules pages (group, sub group, class and article) list: the filters, the sort and
 * the columns of the Excel file. The page and the download both use query() and ordered(), so the
 * file always holds exactly what the page matches.
 *
 * Filter keys: search, group, subGroup, class, refined, codeGroup, codeSubGroup, codeClass, sort.
 * The rows are also narrowed to the plan and directorate chosen in the top bar (see ActiveScope).
 */
class ScheduleList
{
    /** level => [model, title, code column, description column, further level filters] */
    private const LEVELS = [
        'group' => [ScheduleGroup::class, 'Group', 'code_group', 'code_group_description'],
        'subgroup' => [ScheduleSubGroup::class, 'Sub group', 'code_subgroup', 'code_sub_group_description'],
        'class' => [ScheduleClass::class, 'Class', 'code_class', 'code_class_description'],
        'article' => [ScheduleArticle::class, 'Article', 'article_code', 'article_description'],
    ];

    private const DATES = [
        'advertising' => 'Advertising',
        'tender_close_open' => 'Tender close / open',
        'tender_evaluation' => 'Tender evaluation',
        'committee_approval' => 'Committee approval',
        'contract_clearance_min' => 'Contract clearance (ministry)',
        'award_notification' => 'Award notification',
        'contract_clearance_attorney' => 'Contract clearance (attorney)',
        'contract_signing' => 'Contract signing',
        'contract_execution' => 'Contract execution',
        'project_completion' => 'Project completion',
    ];

    public static function levels(): array
    {
        return array_keys(self::LEVELS);
    }

    public static function title(string $level): string
    {
        return self::definition($level)[1];
    }

    /** The rows that match the filters. */
    public static function query(string $level, array $filters = []): Builder
    {
        [$model, , $code, $description] = self::definition($level);

        $query = $model::query();

        // The plan chosen in the top bar. A parked download carries it as scopePlan.
        [$year, $version] = array_pad(explode('|', trim((string)(array_key_exists('scopePlan', $filters) ? $filters['scopePlan'] : ActiveScope::plan())), 2), 2, '');

        if (trim($year) !== '') {
            $query->where('annual_tag', trim($year));
        }

        if (trim($version) !== '') {
            $query->where('version', trim($version));
        }

        // Only the article schedules know their directorate.
        $directorate = trim((string)(array_key_exists('scopeDirectorate', $filters) ? $filters['scopeDirectorate'] : ActiveScope::directorate()));

        if ($directorate !== '' && $level === 'article') {
            $query->where('directorate', $directorate);
        }

        if (filled($filters['refined'] ?? null)) {
            $query->whereNull('updated_by_name');
        }

        $group = trim((string)($filters['group'] ?? '')) ?: trim((string)($filters['codeGroup'] ?? ''));
        $subGroup = trim((string)($filters['subGroup'] ?? '')) ?: trim((string)($filters['codeSubGroup'] ?? ''));
        $class = trim((string)($filters['class'] ?? '')) ?: trim((string)($filters['codeClass'] ?? ''));

        if ($group !== '' && $level !== 'group') {
            $query->where('code_group', $group);
        }

        if ($subGroup !== '' && in_array($level, ['class', 'article'], true)) {
            $query->where('code_subgroup', $subGroup);
        }

        if ($class !== '' && $level === 'article') {
            $query->where('code_class', $class);
        }

        // Typing in the box matches the description or the code, one value or a pasted list.
        return ListFilter::apply($query, $description, $filters['search'] ?? '', [$code]);
    }

    /** Add the chosen sort, then the page's own order. */
    public static function ordered(Builder|\Illuminate\Database\Query\Builder $query, string $level, string $sort = ''): Builder|\Illuminate\Database\Query\Builder
    {
        ListSort::apply($query, $sort, self::sortOptions($level));

        return $query->orderBy(self::definition($level)[2])->orderBy('id');
    }

    /**
     * The "sort by" choices, value => label.
     *
     * @return array<string, string>
     */
    public static function sortOptions(string $level): array
    {
        [, $title, $code, $description] = self::definition($level);

        $options = [
            '' => 'Default order',
            'budget_amount:desc' => 'Budget amount: high to low',
            'budget_amount:asc' => 'Budget amount: low to high',
            'quantity:desc' => 'Quantity: high to low',
            'quantity:asc' => 'Quantity: low to high',
        ];

        if ($level === 'article') {
            $options['unit_cost:desc'] = 'Unit cost: high to low';
            $options['unit_cost:asc'] = 'Unit cost: low to high';
        }

        $options[$code . ':asc'] = $title . ' code: A to Z';
        $options[$code . ':desc'] = $title . ' code: Z to A';
        $options[$description . ':asc'] = $title . ' description: A to Z';
        $options['advertising:asc'] = 'Advertising date: earliest first';
        $options['advertising:desc'] = 'Advertising date: latest first';

        if ($level === 'article') {
            $options['bu_code:asc'] = 'Business unit: A to Z';
            $options['cc_code:asc'] = 'Cost unit: A to Z';
            $options['directorate:asc'] = 'Directorate: A to Z';
        }

        return $options;
    }

    /**
     * The columns of the Excel file, in order.
     *
     * @return array<int, array{0: string, 1: string, 2: string}> heading, column, type (text, number, money, duration)
     */
    public static function exportColumns(string $level): array
    {
        $columns = [['Annual tag', 'annual_tag', 'text'], ['Version', 'version', 'text']];

        $hierarchy = [
            'group' => [['Group code', 'code_group'], ['Group description', 'code_group_description']],
            'subgroup' => [['Sub group code', 'code_subgroup'], ['Sub group description', 'code_sub_group_description']],
            'class' => [['Class code', 'code_class'], ['Class description', 'code_class_description']],
            'article' => [['Article code', 'article_code'], ['Article description', 'article_description']],
        ];

        foreach (array_keys(self::LEVELS) as $name) {
            foreach ($hierarchy[$name] as [$heading, $column]) {
                $columns[] = [$heading, $column, 'text'];
            }

            if ($name === $level) {
                break;
            }
        }

        if ($level === 'article') {
            $columns[] = ['Unit of measure', 'unit_of_measure', 'text'];
            $columns[] = ['Procurement description', 'procurement_description', 'text'];
        }

        $columns[] = ['Quantity', 'quantity', 'number'];
        $columns[] = ['Currency', 'currency', 'currency'];

        if ($level === 'article') {
            $columns[] = ['Unit cost (ZMW)', 'unit_cost', 'money'];
        }

        $columns[] = ['Budget amount (ZMW)', 'budget_amount', 'money'];
        $columns[] = ['Schedule level', 'schedule_level', 'text'];
        $columns[] = ['Procurement method', 'procurement_method', 'text'];
        $columns[] = ['Quarter', 'quarter', 'text'];
        $columns[] = ['Funds source', 'funds_source', 'text'];

        foreach (self::DATES as $column => $heading) {
            $columns[] = [$heading, $column, 'date'];

            if ($column === 'contract_signing') {
                $columns[] = ['Contract duration', 'contract_duration', 'duration'];
            }
        }

        if ($level === 'article') {
            $columns[] = ['Business unit code', 'bu_code', 'text'];
            $columns[] = ['Business unit name', 'bu_name', 'text'];
            $columns[] = ['Cost unit code', 'cc_code', 'text'];
            $columns[] = ['Cost unit name', 'cc_name', 'text'];
            $columns[] = ['Directorate', 'directorate', 'text'];
        }

        $columns[] = ['Refined by', 'updated_by_name', 'text'];

        return $columns;
    }

    public static function fileName(string $level): string
    {
        $names = ['group' => 'Group', 'subgroup' => 'SubGroup', 'class' => 'Class', 'article' => 'Articles'];

        return 'ProcurementPlan' . $names[$level] . '-Schedules-' . now()->format('M-Y') . '.xlsx';
    }

    /** @return array{0: class-string, 1: string, 2: string, 3: string} */
    private static function definition(string $level): array
    {
        return self::LEVELS[$level] ?? throw new InvalidArgumentException("Unknown schedule level [{$level}].");
    }
}
