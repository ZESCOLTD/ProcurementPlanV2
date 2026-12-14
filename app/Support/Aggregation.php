<?php

namespace App\Support;

use App\Models\AggregationBUCCArticle;
use App\Models\AggregationBUCCClass;
use App\Models\AggregationBUCCGroup;
use App\Models\AggregationBUCCItem;
use App\Models\AggregationBUCCSubGroup;
use App\Models\AggregationCorporateArticle;
use App\Models\AggregationCorporateClass;
use App\Models\AggregationCorporateGroup;
use App\Models\AggregationCorporateItem;
use App\Models\AggregationCorporateSubGroup;
use App\Models\AggregationDirectorateArticle;
use App\Models\AggregationDirectorateClass;
use App\Models\AggregationDirectorateGroup;
use App\Models\AggregationDirectorateItem;
use App\Models\AggregationDirectorateSubGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;
use Throwable;

/**
 * Everything the aggregation pages share: group, sub group, class, article and item, for the
 * corporate, business unit / cost unit and directorate views of the budget.
 *
 * The page and its Excel download both build their rows through query() and ordered(), so a
 * download always holds exactly what the table shows for the same filters and the same sort.
 *
 * Filters (all optional): search, plan (corporate), businessUnit and costUnit (where the level has
 * them), directorate (directorate views), year and version (views limited to the budget the user
 * picked), sort (one of sortOptions()).
 */
class Aggregation
{
    /** Top to bottom. The position is the depth: a level is narrowed by every code above it. */
    public const LEVELS = ['group', 'subgroup', 'class', 'article', 'item'];

    public const FAMILIES = ['corporate', 'bucc', 'directorate'];

    /** Route parameter => column, in the same order as LEVELS. */
    private const SCOPE_COLUMNS = [
        'codeGroup' => 'code_group',
        'codeSubGroup' => 'code_subgroup',
        'codeClass' => 'code_class',
        'codeArticle' => 'article_code',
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

    /**
     * What each view of the budget has.
     *
     * models: one table or view per level. routes: the start of its route names.
     * plans: the plan filter (all budget years and versions are listed). session: only the budget
     * the user picked is listed. unitLevels / directorateLevels / currencyLevels: the levels that
     * show business and cost unit, directorate, and currency columns. dimensionsFirst: those
     * columns come before the group columns instead of after.
     */
    private const CONFIG = [
        'corporate' => [
            'heading' => 'Corporate aggregation',
            'file' => 'Corporate-aggregation',
            'routes' => 'corporate',
            'models' => [
                'group' => AggregationCorporateGroup::class,
                'subgroup' => AggregationCorporateSubGroup::class,
                'class' => AggregationCorporateClass::class,
                'article' => AggregationCorporateArticle::class,
                'item' => AggregationCorporateItem::class,
            ],
            'plans' => true,
            'session' => false,
            'unitLevels' => ['item'],
            'directorateLevels' => ['item'],
            'directorateFilter' => false,
            'currencyLevels' => ['item'],
            'dimensionsFirst' => false,
            'unitCost' => true,
        ],
        'bucc' => [
            'heading' => 'Business unit and cost unit aggregation',
            'file' => 'BU-CC-aggregation',
            'routes' => 'bu-cc',
            'models' => [
                'group' => AggregationBUCCGroup::class,
                'subgroup' => AggregationBUCCSubGroup::class,
                'class' => AggregationBUCCClass::class,
                'article' => AggregationBUCCArticle::class,
                'item' => AggregationBUCCItem::class,
            ],
            'plans' => false,
            'session' => true,
            'unitLevels' => self::LEVELS,
            'directorateLevels' => [],
            'directorateFilter' => false,
            'currencyLevels' => self::LEVELS,
            'dimensionsFirst' => true,
            'unitCost' => false,
        ],
        'directorate' => [
            'heading' => 'Directorate aggregation',
            'file' => 'Directorate-aggregation',
            'routes' => 'directorate',
            'models' => [
                'group' => AggregationDirectorateGroup::class,
                'subgroup' => AggregationDirectorateSubGroup::class,
                'class' => AggregationDirectorateClass::class,
                'article' => AggregationDirectorateArticle::class,
                'item' => AggregationDirectorateItem::class,
            ],
            'plans' => false,
            'session' => true,
            'unitLevels' => [],
            'directorateLevels' => self::LEVELS,
            'directorateFilter' => true,
            'currencyLevels' => self::LEVELS,
            'dimensionsFirst' => true,
            'unitCost' => false,
        ],
    ];

    private function __construct(private string $family, private string $level)
    {
    }

    public static function make(string $family, string $level): self
    {
        if (!isset(self::CONFIG[$family])) {
            throw new InvalidArgumentException("Unknown aggregation [$family].");
        }

        if (!in_array($level, self::LEVELS, true)) {
            throw new InvalidArgumentException("Unknown aggregation level [$level].");
        }

        return new self($family, $level);
    }

    public function level(): string
    {
        return $this->level;
    }

    public function title(): string
    {
        return self::TITLES[$this->level];
    }

    /** "Corporate aggregation", "Directorate aggregation" ... */
    public function heading(): string
    {
        return $this->setting('heading');
    }

    public function hasPlanFilter(): bool
    {
        return $this->setting('plans');
    }

    /** True when only the budget year and version the user picked are listed. */
    public function isSessionScoped(): bool
    {
        return $this->setting('session');
    }

    public function hasUnitFilters(): bool
    {
        return $this->showsOn('unitLevels');
    }

    public function hasDirectorateFilter(): bool
    {
        return (bool)$this->setting('directorateFilter');
    }

    /** Label of the box that searches the level's own code and description. */
    public function searchLabel(): string
    {
        return match ($this->level) {
            'group' => 'Group code or description',
            'subgroup' => 'Sub group code or description',
            'class' => 'Class code or description',
            default => 'Article code or description',
        };
    }

    public function searchExample(): string
    {
        return match ($this->level) {
            'group' => 'e.g. 01, 02 or "furniture"',
            'subgroup' => 'e.g. 04, 05 or "vehicles"',
            'class' => 'e.g. 01, 02 or "office"',
            default => 'e.g. 010401-0184 or "paper"',
        };
    }

    /**
     * @param array{codeGroup?: ?string, codeSubGroup?: ?string, codeClass?: ?string, codeArticle?: ?string} $scope codes taken from the address
     * @param array<string, mixed> $filters
     */
    public function query(array $scope = [], array $filters = []): Builder
    {
        $depth = $this->depth();
        $config = self::HIERARCHY[$this->level] ?? self::HIERARCHY['article'];

        /** @var class-string<\Illuminate\Database\Eloquent\Model> $model */
        $model = $this->setting('models')[$this->level];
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

        if ($this->isSessionScoped()) {
            if (filled($filters['year'] ?? null)) {
                $query->where('annual_tag', $filters['year']);
            }

            if (filled($filters['version'] ?? null)) {
                $query->where('version', $filters['version']);
            }
        }

        // One plan: "year|version". Empty keeps every plan, as the pages always did.
        // In these views annual_tag / version hold the plan year / plan version
        // (see the 2026_12_14 aggregation_corporate_items migration).
        $plan = trim((string)($filters['plan'] ?? ''));
        if ($this->hasPlanFilter() && $plan !== '') {
            [$year, $version] = array_pad(explode('|', $plan, 2), 2, '');

            if (trim($year) !== '') {
                $query->where('annual_tag', trim($year));
            }

            if (trim($version) !== '') {
                $query->where('version', trim($version));
            }
        }

        ListFilter::apply($query, $config[1], $filters['search'] ?? '', [$config[2]]);

        if ($this->hasUnitFilters()) {
            ListFilter::apply($query, 'bu_code', $filters['businessUnit'] ?? '', ['bu_name']);
            ListFilter::apply($query, 'cc_code', $filters['costUnit'] ?? '', ['cc_name']);
        }

        $directorate = trim((string)($filters['directorate'] ?? ''));
        if ($this->hasDirectorateFilter() && $directorate !== '') {
            $query->where('directorate', $directorate);
        }

        return $query;
    }

    /**
     * Sorting is kept apart because Oracle refuses an ORDER BY on a sum(): totals are taken from
     * query(), the rows shown or exported from ordered().
     */
    public function ordered(Builder|QueryBuilder $query, ?string $sort = ''): Builder|QueryBuilder
    {
        ListSort::apply($query, $sort, $this->sortOptions());

        foreach ($this->defaultOrder() as $column) {
            $query->orderBy($column);
        }

        return $query;
    }

    /**
     * The "sort by" choices, value => label. The empty value is the default order.
     *
     * @return array<string, string>
     */
    public function sortOptions(): array
    {
        [$label, $code, $description] = self::HIERARCHY[$this->level] ?? self::HIERARCHY['article'];

        $options = [
            '' => 'Default order',
            'budget_amount:desc' => 'Budget amount: high to low',
            'budget_amount:asc' => 'Budget amount: low to high',
            'quantity:desc' => 'Quantity: high to low',
            'quantity:asc' => 'Quantity: low to high',
        ];

        if ($this->level === 'item' && $this->setting('unitCost')) {
            $options['price_map:desc'] = 'Unit cost: high to low';
            $options['price_map:asc'] = 'Unit cost: low to high';
        }

        $options[$code . ':asc'] = $label . ' code: A to Z';
        $options[$code . ':desc'] = $label . ' code: Z to A';
        $options[$description . ':asc'] = $label . ' description: A to Z';

        if ($this->hasUnitFilters()) {
            $options['bu_code:asc'] = 'Business unit: A to Z';
            $options['cc_code:asc'] = 'Cost unit: A to Z';
        }

        if ($this->hasDirectorateFilter()) {
            $options['directorate:asc'] = 'Directorate: A to Z';
        }

        return $options;
    }

    /**
     * The budget years and versions that hold data, for the plan filter.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function plans(): array
    {
        if (!$this->hasPlanFilter()) {
            return [];
        }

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
     * The directorates that have rows, for the directorate filter.
     *
     * @param array<string, mixed> $filters year and version limit the list to the budget in use
     * @return string[]
     */
    public function directorates(array $filters = []): array
    {
        if (!$this->hasDirectorateFilter()) {
            return [];
        }

        try {
            $model = $this->setting('models')['group'];

            return $model::query()
                ->when(filled($filters['year'] ?? null), fn ($query) => $query->where('annual_tag', $filters['year']))
                ->when(filled($filters['version'] ?? null), fn ($query) => $query->where('version', $filters['version']))
                ->whereNotNull('directorate')
                ->distinct()
                ->orderBy('directorate')
                ->pluck('directorate')
                ->map(fn ($name) => trim((string)$name))
                ->filter()
                ->unique()
                ->values()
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
    public function drillUrl($row): ?string
    {
        $group = trim((string)($row->code_group ?? ''));
        $subGroup = trim((string)($row->code_subgroup ?? ''));
        $class = trim((string)($row->code_class ?? ''));
        $article = trim((string)($row->article_code ?? ''));

        return match ($this->level) {
            'group' => $group !== ''
                ? $this->route('group.codeGroup.sub-group.index', [$group])
                : null,
            'subgroup' => $group !== '' && $subGroup !== ''
                ? $this->route('group.codeGroup.sub-group.codeSubGroup.class.index', [$group, $subGroup])
                : null,
            'class' => $group !== '' && $subGroup !== '' && $class !== ''
                ? $this->route('group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', [$group, $subGroup, $class])
                : null,
            'article' => $group !== '' && $subGroup !== '' && $class !== '' && $article !== ''
                ? $this->route('group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', [$group, $subGroup, $class, $article])
                : null,
            default => null,
        };
    }

    public function drillLabel(): ?string
    {
        return match ($this->level) {
            'group' => 'View sub groups',
            'subgroup' => 'View classes',
            'class' => 'View articles',
            'article' => 'View items',
            default => null,
        };
    }

    /** The level above, with the codes already in the address. Null at the top or without codes. */
    public function backUrl(array $scope): ?string
    {
        $group = trim((string)($scope['codeGroup'] ?? ''));
        $subGroup = trim((string)($scope['codeSubGroup'] ?? ''));
        $class = trim((string)($scope['codeClass'] ?? ''));

        return match ($this->level) {
            'subgroup' => $group !== '' ? $this->route('group.index') : null,
            'class' => $group !== '' ? $this->route('group.codeGroup.sub-group.index', [$group]) : null,
            'article' => $group !== '' && $subGroup !== ''
                ? $this->route('group.codeGroup.sub-group.codeSubGroup.class.index', [$group, $subGroup])
                : null,
            'item' => $group !== '' && $subGroup !== '' && $class !== ''
                ? $this->route('group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', [$group, $subGroup, $class])
                : null,
            default => null,
        };
    }

    /**
     * Columns of the table on screen.
     *
     * type "plan": budget year and version; "pair": a code with its description (the level's own
     * pair links to the level below); "text"; "currency"; "number"; "money".
     *
     * @return array<int, array{label: string, type: string, keys: string[], drill?: bool, align?: string}>
     */
    public function columns(): array
    {
        $columns = [['label' => 'Plan', 'type' => 'plan', 'keys' => ['annual_tag', 'version']]];

        $dimensions = [];

        if ($this->showsOn('unitLevels')) {
            $dimensions[] = ['label' => 'Business unit', 'type' => 'pair', 'keys' => ['bu_code', 'bu_name']];
            $dimensions[] = ['label' => 'Cost unit', 'type' => 'pair', 'keys' => ['cc_code', 'cc_name']];
        }

        if ($this->showsOn('directorateLevels')) {
            $dimensions[] = ['label' => 'Directorate', 'type' => 'text', 'keys' => ['directorate']];
        }

        $hierarchy = [];

        foreach ($this->hierarchyUpTo() as $name => [$label, $code, $description]) {
            $hierarchy[] = ['label' => $label, 'type' => 'pair', 'keys' => [$code, $description], 'drill' => $name === $this->level];
        }

        $columns = array_merge($columns, $this->setting('dimensionsFirst') ? $dimensions : $hierarchy, $this->setting('dimensionsFirst') ? $hierarchy : $dimensions);

        if ($this->level === 'item') {
            $columns[] = ['label' => 'Unit', 'type' => 'text', 'keys' => ['unit_of_measure']];
        }

        $columns[] = ['label' => 'Quantity', 'type' => 'number', 'keys' => ['quantity'], 'align' => 'right'];

        if ($this->level === 'item' && $this->setting('unitCost')) {
            $columns[] = ['label' => 'Unit cost', 'type' => 'money', 'keys' => ['price_map'], 'align' => 'right'];
        }

        if ($this->showsOn('currencyLevels')) {
            $columns[] = ['label' => 'Currency', 'type' => 'currency', 'keys' => ['currency']];
        }

        $columns[] = ['label' => 'Budget (ZMW)', 'type' => 'money', 'keys' => ['budget_amount'], 'align' => 'right'];

        return $columns;
    }

    /**
     * Columns of the Excel file: heading, column, type (text, number, currency). Codes are text,
     * so "01" stays "01".
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public function exportColumns(): array
    {
        $columns = [['Budget year', 'annual_tag', 'text'], ['Version', 'version', 'text']];

        $dimensions = [];

        if ($this->showsOn('unitLevels')) {
            $dimensions[] = ['Business unit code', 'bu_code', 'text'];
            $dimensions[] = ['Business unit name', 'bu_name', 'text'];
            $dimensions[] = ['Cost unit code', 'cc_code', 'text'];
            $dimensions[] = ['Cost unit name', 'cc_name', 'text'];
        }

        if ($this->showsOn('directorateLevels')) {
            $dimensions[] = ['Directorate', 'directorate', 'text'];
        }

        $hierarchy = [];

        foreach ($this->hierarchyUpTo() as [$label, $code, $description]) {
            $hierarchy[] = [$label . ' code', $code, 'text'];
            $hierarchy[] = [$label . ' description', $description, 'text'];
        }

        $columns = array_merge($columns, $this->setting('dimensionsFirst') ? $dimensions : $hierarchy, $this->setting('dimensionsFirst') ? $hierarchy : $dimensions);

        if ($this->level === 'item') {
            $columns[] = ['Unit of measure', 'unit_of_measure', 'text'];
        }

        $columns[] = ['Quantity', 'quantity', 'number'];

        if ($this->level === 'item' && $this->setting('unitCost')) {
            $columns[] = ['Unit cost (ZMW)', 'price_map', 'number'];
        }

        if ($this->showsOn('currencyLevels')) {
            $columns[] = ['Currency', 'currency', 'currency'];
        }

        $columns[] = ['Budget amount (ZMW)', 'budget_amount', 'number'];

        return $columns;
    }

    public function fileName(): string
    {
        return $this->setting('file') . '-' . strtolower($this->title()) . '-' . now()->format('Ymd-His') . '.xlsx';
    }

    /** @return string[] columns of the default order */
    private function defaultOrder(): array
    {
        $columns = array_slice(
            ['code_group', 'code_subgroup', 'code_class', 'article_code'],
            0,
            min($this->depth() + 1, count(self::HIERARCHY))
        );

        if ($this->showsOn('unitLevels')) {
            $columns[] = 'bu_code';
            $columns[] = 'cc_code';
        }

        if ($this->hasDirectorateFilter()) {
            $columns[] = 'directorate';
        }

        return $columns;
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    private function hierarchyUpTo(): array
    {
        return array_slice(self::HIERARCHY, 0, min($this->depth() + 1, count(self::HIERARCHY)), true);
    }

    private function depth(): int
    {
        $depth = array_search($this->level, self::LEVELS, true);

        return $depth === false ? count(self::LEVELS) - 1 : $depth;
    }

    private function showsOn(string $setting): bool
    {
        return in_array($this->level, $this->setting($setting), true);
    }

    private function setting(string $key): mixed
    {
        return self::CONFIG[$this->family][$key];
    }

    private function route(string $name, array $parameters = []): string
    {
        return route($this->setting('routes') . '.' . $name, $parameters);
    }
}
