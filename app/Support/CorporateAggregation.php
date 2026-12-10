<?php

namespace App\Support;

use App\Models\AggregationCorporateArticle;
use App\Models\AggregationCorporateClass;
use App\Models\AggregationCorporateGroup;
use App\Models\AggregationCorporateItem;
use App\Models\AggregationCorporateSubGroup;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Everything the corporate aggregation pages (group, sub group, class, article, item) share.
 *
 * The page and its Excel download both build their rows through query(), so a download always
 * holds exactly what the table is showing for the same filters.
 */
class CorporateAggregation
{
    /** Top to bottom. The position is the depth: a level is narrowed by every code above it. */
    public const LEVELS = ['group', 'subgroup', 'class', 'article', 'item'];

    /** Route parameter => column, in the same order as LEVELS. */
    private const SCOPE_COLUMNS = [
        'codeGroup' => 'code_group',
        'codeSubGroup' => 'code_subgroup',
        'codeClass' => 'code_class',
        'codeArticle' => 'article_code',
    ];

    private const LEVEL_MODELS = [
        'group' => AggregationCorporateGroup::class,
        'subgroup' => AggregationCorporateSubGroup::class,
        'class' => AggregationCorporateClass::class,
        'article' => AggregationCorporateArticle::class,
        'item' => AggregationCorporateItem::class,
    ];

    /** label, code column, description column */
    private const HIERARCHY = [
        'group' => ['Group', 'code_group', 'code_group_description'],
        'subgroup' => ['Sub group', 'code_subgroup', 'code_sub_group_description'],
        'class' => ['Class', 'code_class', 'code_class_description'],
        'article' => ['Article', 'article_code', 'article_description'],
    ];

    private const TITLES = [
        'group' => 'Groups',
        'subgroup' => 'Sub groups',
        'class' => 'Classes',
        'article' => 'Articles',
        'item' => 'Items',
    ];

    /** @return string[] */
    public static function levels(): array
    {
        return self::LEVELS;
    }

    public static function title(string $level): string
    {
        return self::TITLES[$level] ?? ucfirst($level);
    }

    /** Label of the box that searches the level's own code and description. */
    public static function searchLabel(string $level): string
    {
        return match ($level) {
            'group' => 'Group code or description',
            'subgroup' => 'Sub group code or description',
            'class' => 'Class code or description',
            default => 'Article code or description',
        };
    }

    public static function searchExample(string $level): string
    {
        return match ($level) {
            'group' => 'e.g. 01, 02 or "furniture"',
            'subgroup' => 'e.g. 04, 05 or "vehicles"',
            'class' => 'e.g. 01, 02 or "office"',
            default => 'e.g. 010401-0184 or "paper"',
        };
    }

    /**
     * @param array{codeGroup?: ?string, codeSubGroup?: ?string, codeClass?: ?string, codeArticle?: ?string} $scope codes taken from the address
     * @param array{search?: ?string, plan?: ?string, businessUnit?: ?string, costUnit?: ?string} $filters
     */
    public static function query(string $level, array $scope = [], array $filters = []): Builder
    {
        $depth = self::depth($level);
        $config = self::HIERARCHY[$level] ?? self::HIERARCHY['article'];

        /** @var class-string<\Illuminate\Database\Eloquent\Model> $model */
        $model = self::LEVEL_MODELS[$level];
        $query = $model::query();

        $position = 0;
        foreach (self::SCOPE_COLUMNS as $parameter => $column) {
            $value = trim((string)($scope[$parameter] ?? ''));

            // A level is only narrowed by the codes above it (they are the columns it has).
            if ($value !== '' && $position < $depth) {
                $query->where($column, $value);
            }

            $position++;
        }

        // One plan: "year|version". Empty keeps every plan, as the pages always did.
        $plan = trim((string)($filters['plan'] ?? ''));
        if ($plan !== '') {
            [$year, $version] = array_pad(explode('|', $plan, 2), 2, '');

            if (trim($year) !== '') {
                $query->where('annual_tag', trim($year));
            }

            if (trim($version) !== '') {
                $query->where('version', trim($version));
            }
        }

        ListFilter::apply($query, $config[1], $filters['search'] ?? '', [$config[2]]);

        if ($level === 'item') {
            ListFilter::apply($query, 'bu_code', $filters['businessUnit'] ?? '', ['bu_name']);
            ListFilter::apply($query, 'cc_code', $filters['costUnit'] ?? '', ['cc_name']);
        }

        return $query;
    }

    /** Sorting is kept apart because Oracle refuses an ORDER BY on a sum(). */
    public static function ordered(Builder $query, string $level): Builder
    {
        $columns = ['code_group', 'code_subgroup', 'code_class', 'article_code'];
        $depth = min(self::depth($level) + 1, count($columns));

        foreach (array_slice($columns, 0, $depth) as $column) {
            $query->orderBy($column);
        }

        if ($level === 'item') {
            $query->orderBy('bu_code')->orderBy('cc_code');
        }

        return $query;
    }

    /**
     * The budget years and versions that hold data, for the plan filter.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function plans(): array
    {
        try {
            return AggregationCorporateGroup::query()
                ->select('annual_tag', 'version')
                ->distinct()
                ->orderBy('annual_tag', 'desc')
                ->orderBy('version', 'desc')
                ->get()
                ->map(function ($row) {
                    $year = trim((string)$row->annual_tag);
                    $version = trim((string)$row->version);

                    return [
                        'value' => $year . '|' . $version,
                        'label' => $year . ($version !== '' ? ' · version ' . $version : ''),
                    ];
                })
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Where a row leads: the level underneath it. Null when there is nothing deeper.
     *
     * @param object $row
     */
    public static function drillUrl(string $level, $row): ?string
    {
        $group = trim((string)($row->code_group ?? ''));
        $subGroup = trim((string)($row->code_subgroup ?? ''));
        $class = trim((string)($row->code_class ?? ''));
        $article = trim((string)($row->article_code ?? ''));

        return match ($level) {
            'group' => $group !== ''
                ? route('corporate.group.codeGroup.sub-group.index', [$group])
                : null,
            'subgroup' => $group !== '' && $subGroup !== ''
                ? route('corporate.group.codeGroup.sub-group.codeSubGroup.class.index', [$group, $subGroup])
                : null,
            'class' => $group !== '' && $subGroup !== '' && $class !== ''
                ? route('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', [$group, $subGroup, $class])
                : null,
            'article' => $group !== '' && $subGroup !== '' && $class !== '' && $article !== ''
                ? route('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', [$group, $subGroup, $class, $article])
                : null,
            default => null,
        };
    }

    public static function drillLabel(string $level): ?string
    {
        return match ($level) {
            'group' => 'View sub groups',
            'subgroup' => 'View classes',
            'class' => 'View articles',
            'article' => 'View items',
            default => null,
        };
    }

    /** The level above, with the codes already in the address. Null at the top or without codes. */
    public static function backUrl(string $level, array $scope): ?string
    {
        $group = trim((string)($scope['codeGroup'] ?? ''));
        $subGroup = trim((string)($scope['codeSubGroup'] ?? ''));
        $class = trim((string)($scope['codeClass'] ?? ''));

        return match ($level) {
            'subgroup' => $group !== '' ? route('corporate.group.index') : null,
            'class' => $group !== '' ? route('corporate.group.codeGroup.sub-group.index', [$group]) : null,
            'article' => $group !== '' && $subGroup !== ''
                ? route('corporate.group.codeGroup.sub-group.codeSubGroup.class.index', [$group, $subGroup])
                : null,
            'item' => $group !== '' && $subGroup !== '' && $class !== ''
                ? route('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', [$group, $subGroup, $class])
                : null,
            default => null,
        };
    }

    /**
     * Columns of the table on screen.
     *
     * type "plan": budget year and version; "pair": a code with its description (the level's own
     * pair links to the level below); "text"; "number"; "money".
     *
     * @return array<int, array{label: string, type: string, keys: string[], drill?: bool, align?: string}>
     */
    public static function columns(string $level): array
    {
        $columns = [['label' => 'Plan', 'type' => 'plan', 'keys' => ['annual_tag', 'version']]];

        foreach (self::hierarchyUpTo($level) as $name => [$label, $code, $description]) {
            $columns[] = ['label' => $label, 'type' => 'pair', 'keys' => [$code, $description], 'drill' => $name === $level];
        }

        if ($level === 'item') {
            $columns[] = ['label' => 'Business unit', 'type' => 'pair', 'keys' => ['bu_code', 'bu_name']];
            $columns[] = ['label' => 'Cost unit', 'type' => 'pair', 'keys' => ['cc_code', 'cc_name']];
            $columns[] = ['label' => 'Unit', 'type' => 'text', 'keys' => ['unit_of_measure']];
        }

        $columns[] = ['label' => 'Quantity', 'type' => 'number', 'keys' => ['quantity'], 'align' => 'right'];

        if ($level === 'item') {
            $columns[] = ['label' => 'Unit cost', 'type' => 'money', 'keys' => ['price_map'], 'align' => 'right'];
        }

        $columns[] = ['label' => 'Budget (ZMW)', 'type' => 'money', 'keys' => ['budget_amount'], 'align' => 'right'];

        return $columns;
    }

    /**
     * Columns of the Excel file: heading => [column, type]. Codes are text, so "01" stays "01".
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function exportColumns(string $level): array
    {
        $columns = ['Budget year' => ['annual_tag', 'text'], 'Version' => ['version', 'text']];

        foreach (self::hierarchyUpTo($level) as [$label, $code, $description]) {
            $columns[$label . ' code'] = [$code, 'text'];
            $columns[$label . ' description'] = [$description, 'text'];
        }

        if ($level === 'item') {
            $columns['Business unit code'] = ['bu_code', 'text'];
            $columns['Business unit name'] = ['bu_name', 'text'];
            $columns['Cost unit code'] = ['cc_code', 'text'];
            $columns['Cost unit name'] = ['cc_name', 'text'];
            $columns['Directorate'] = ['directorate', 'text'];
            $columns['Unit of measure'] = ['unit_of_measure', 'text'];
        }

        $columns['Quantity'] = ['quantity', 'number'];

        if ($level === 'item') {
            $columns['Unit cost (ZMW)'] = ['price_map', 'number'];
            $columns['Currency'] = ['currency', 'currency'];
        }

        $columns['Budget amount (ZMW)'] = ['budget_amount', 'number'];

        return $columns;
    }

    public static function fileName(string $level): string
    {
        return 'Corporate-aggregation-' . strtolower(self::title($level)) . '-' . now()->format('Ymd-His') . '.xlsx';
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    private static function hierarchyUpTo(string $level): array
    {
        return array_slice(self::HIERARCHY, 0, min(self::depth($level) + 1, count(self::HIERARCHY)), true);
    }

    private static function depth(string $level): int
    {
        $depth = array_search($level, self::LEVELS, true);

        return $depth === false ? count(self::LEVELS) - 1 : $depth;
    }
}
