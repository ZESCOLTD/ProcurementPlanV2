<?php

namespace App\Support;

use App\Http\Middleware\EnsureProjectSubmissionsReady;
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
use App\Models\Budget;
use App\Models\SubmissionRollup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Everything the aggregation pages share: group, sub group, class, article and item, for the
 * corporate, business unit / cost unit and directorate views of the budget, plus the account code
 * and project sections (rolled up from the submissions themselves).
 *
 * The page and its Excel download both build their rows through query() and ordered(), so a
 * download always holds exactly what the table shows for the same filters and the same sort.
 *
 * Filters (all optional): search, plan ("year|version"; every view starts on the plan the user
 * picked on the Budget year page, empty means all plans), businessUnit and costUnit (where the
 * level has them), directorate (directorate views), sort (one of sortOptions()).
 */
class Aggregation
{
    /** Top to bottom. The position is the depth: a level is narrowed by every code above it. */
    public const LEVELS = ['group', 'subgroup', 'class', 'article', 'item'];

    /** Sections that are not part of the group > item hierarchy: one row per account code or project. */
    public const SECTIONS = ['account', 'project'];

    public const FAMILIES = ['corporate', 'bucc', 'directorate'];

    /** Level => the part of its route name (the route is "<family routes>.<segment>.index"). */
    private const SEGMENTS = [
        'group' => 'group',
        'subgroup' => 'sub-group',
        'class' => 'class',
        'article' => 'article',
        'item' => 'item',
        'account' => 'account',
        'project' => 'project',
    ];

    /** Route parameter names, in the order the codes are given to route(). */
    private const ROUTE_PARAMETERS = ['codeGroup', 'codeSubGroup', 'codeClass', 'codeArticle'];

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
        'account' => 'Accounts',
        'project' => 'Projects',
    ];

    /**
     * What each view of the budget has.
     *
     * models: one table or view per level. routes: the start of its route names.
     * plans: the plan filter (all budget years and versions are listed). unitLevels /
     * directorateLevels / currencyLevels: the levels that show business and cost unit, directorate,
     * and currency columns. dimensionsFirst: those columns come before the group columns instead of
     * after.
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
            'plans' => true,
            'unitLevels' => [...self::LEVELS, ...self::SECTIONS],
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
            'plans' => true,
            'unitLevels' => [],
            'directorateLevels' => [...self::LEVELS, ...self::SECTIONS],
            'directorateFilter' => true,
            'currencyLevels' => self::LEVELS,
            'dimensionsFirst' => true,
            'unitCost' => false,
        ],
    ];

    /** The plan ("year|version") the page is on, so the links it builds keep it. Null: links carry no plan. */
    private ?string $plan = null;

    private function __construct(private string $family, private string $level)
    {
    }

    public static function make(string $family, string $level): self
    {
        if (!isset(self::CONFIG[$family])) {
            throw new InvalidArgumentException("Unknown aggregation [$family].");
        }

        if (!in_array($level, [...self::LEVELS, ...self::SECTIONS], true)) {
            throw new InvalidArgumentException("Unknown aggregation level [$level].");
        }

        return new self($family, $level);
    }

    /** Make every link this builds (drill down, back, sections) stay on the given plan. */
    public function withPlan(?string $plan): self
    {
        $this->plan = $plan;

        return $this;
    }

    public function level(): string
    {
        return $this->level;
    }

    /** True for the account and project sections, which are rolled up from submissions. */
    public function isRollup(): bool
    {
        return in_array($this->level, self::SECTIONS, true);
    }

    /** The plan the signed-in user picked on the Budget year page, as "year|version" (empty when none). */
    public static function currentPlan(): string
    {
        $year = trim((string)session('current_budget'));

        return $year === '' ? '' : $year . '|' . trim((string)session('version'));
    }

    /** "2027 · version 1", or "All plans" for an empty plan. */
    public static function planLabel(?string $plan): string
    {
        $plan = trim((string)$plan);

        if ($plan === '') {
            return 'All plans';
        }

        [$year, $version] = array_pad(explode('|', $plan, 2), 2, '');
        $version = trim($version);

        return trim($year) . ($version !== '' ? ' · version ' . $version : '');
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
            'account' => 'Account code',
            'project' => 'Project code',
            default => 'Article code or description',
        };
    }

    public function searchExample(): string
    {
        return match ($this->level) {
            'group' => 'e.g. 01, 02 or "furniture"',
            'subgroup' => 'e.g. 04, 05 or "vehicles"',
            'class' => 'e.g. 01, 02 or "office"',
            'account' => 'e.g. 1112300 or 51*',
            'project' => 'e.g. 20205M',
            default => 'e.g. 010401-0184 or "paper"',
        };
    }

    /**
     * @param array{codeGroup?: ?string, codeSubGroup?: ?string, codeClass?: ?string, codeArticle?: ?string} $scope codes taken from the address
     * @param array<string, mixed> $filters
     */
    public function query(array $scope = [], array $filters = []): Builder
    {
        if ($this->isRollup()) {
            return $this->rollup($filters);
        }

        $depth = $this->depth();
        $config = self::HIERARCHY[$this->level] ?? self::HIERARCHY['article'];

        /** @var class-string<\Illuminate\Database\Eloquent\Model> $model */
        $model = $this->setting('models')[$this->level];
        $scopeDirectorate = $this->scopeDirectorate($filters);

        if ($scopeDirectorate !== '' && !$this->viewHasDirectorate()) {
            // These views add the directorates up, so cut them from the items instead.
            $query = $model::query()->fromSub($this->directorateSource($scopeDirectorate), (new $model())->getTable());
        } else {
            $query = $model::query();

            if ($scopeDirectorate !== '') {
                $query->where('directorate', $scopeDirectorate);
            }
        }

        $position = 0;
        foreach (self::SCOPE_COLUMNS as $parameter => $column) {
            $value = trim((string)($scope[$parameter] ?? ''));

            // A level is only narrowed by the codes above it (they are the columns it has).
            if ($value !== '' && $position < $depth) {
                $query->where($column, $value);
            }

            $position++;
        }

        // One plan: "year|version". Empty keeps every plan.
        // In these views annual_tag / version hold the plan year / plan version
        // (see the 2026_12_14 aggregation_corporate_items migration).
        [$year, $version] = $this->planParts($filters['plan'] ?? '');

        if ($year !== '') {
            $query->where('annual_tag', $year);
        }

        if ($version !== '') {
            $query->where('version', $version);
        }

        ListFilter::apply($query, $config[1], $filters['search'] ?? '', [$config[2]]);

        if ($this->hasUnitFilters()) {
            ListFilter::apply($query, 'bu_code', $filters['businessUnit'] ?? '', ['bu_name']);
            ListFilter::apply($query, 'cc_code', $filters['costUnit'] ?? '', ['cc_name']);
        }

        $directorate = trim((string)($filters['directorate'] ?? ''));
        if ($this->hasDirectorateFilter() && $directorate !== '' && $scopeDirectorate === '') {
            $query->where('directorate', $directorate);
        }

        return $query;
    }

    /** @return array{0: string, 1: string} year and version of a "year|version" plan (empty strings when not given) */
    private function planParts(mixed $plan): array
    {
        [$year, $version] = array_pad(explode('|', trim((string)$plan), 2), 2, '');

        return [trim($year), trim($version)];
    }

    /**
     * The directorate chosen in the top bar. A parked download carries it as scopeDirectorate, so the
     * file holds what the page showed.
     *
     * @param array<string, mixed> $filters
     */
    private function scopeDirectorate(array $filters): string
    {
        return trim((string)(array_key_exists('scopeDirectorate', $filters) ? $filters['scopeDirectorate'] : ActiveScope::directorate()));
    }

    /** Whether the table or view of this level has a directorate column (the directorate views, and every item level). */
    private function viewHasDirectorate(): bool
    {
        return $this->family === 'directorate' || $this->level === 'item';
    }

    /**
     * The rows of this level, added up from the items of one directorate. It has the columns of the
     * level's own view (plan, unit, group... and the quantity and budget sums).
     */
    private function directorateSource(string $directorate): QueryBuilder
    {
        $dimensions = ['annual_tag', 'version'];

        if ($this->family === 'bucc') {
            array_push($dimensions, 'bu_code', 'bu_name', 'cc_code', 'cc_name');
        }

        foreach ($this->hierarchyUpTo() as [, $code, $description]) {
            array_push($dimensions, $code, $description);
        }

        if ($this->level === 'article') {
            $dimensions[] = 'unit_of_measure';
        }

        return DB::table('aggregation_corporate_items')
            ->where('directorate', $directorate)
            ->selectRaw(implode(', ', $dimensions) . ', SUM(quantity) AS quantity, SUM(budget_amount) AS budget_amount')
            ->groupByRaw(implode(', ', $dimensions));
    }

    /**
     * One row per account code or project (and per plan and unit), added up from the submissions.
     * The grouping is done in SQL as a sub query, so the page can count and page it like a view.
     *
     * @param array<string, mixed> $filters
     */
    private function rollup(array $filters): Builder
    {
        $column = $this->level === 'project' ? 'project_code' : 'account_code';
        $year = BudgetStamp::yearExpression();
        $version = BudgetStamp::versionExpression();

        $select = ["{$year} AS annual_tag", "{$version} AS version"];
        $group = [$year, $version];

        foreach ($this->rollupDimensions() as $dimension) {
            $select[] = $dimension;
            $group[] = $dimension;
        }

        array_push($select, $column, 'COUNT(*) AS item_count', 'SUM(quantity) AS quantity', 'SUM(budget_amount) AS budget_amount');
        $group[] = $column;

        $inner = DB::table('submissions')
            ->whereNull('deleted_at')
            ->whereNotNull($column)
            ->selectRaw(implode(', ', $select))
            ->groupByRaw(implode(', ', $group));

        $scopeDirectorate = $this->scopeDirectorate($filters);

        if ($scopeDirectorate !== '') {
            $inner->where('directorate', $scopeDirectorate);
        }

        [$planYear, $planVersion] = $this->planParts($filters['plan'] ?? '');

        if ($planYear !== '') {
            $inner->whereRaw("{$year} = ?", [$planYear]);
        }

        if ($planVersion !== '') {
            $inner->whereRaw("{$version} = ?", [$planVersion]);
        }

        $query = SubmissionRollup::query()->fromSub($inner, 'rollup');

        ListFilter::apply($query, $column, $filters['search'] ?? '');

        if ($this->hasUnitFilters()) {
            ListFilter::apply($query, 'bu_code', $filters['businessUnit'] ?? '', ['bu_name']);
            ListFilter::apply($query, 'cc_code', $filters['costUnit'] ?? '', ['cc_name']);
        }

        $directorate = trim((string)($filters['directorate'] ?? ''));
        if ($this->hasDirectorateFilter() && $directorate !== '' && $scopeDirectorate === '') {
            $query->where('directorate', $directorate);
        }

        return $query;
    }

    /** @return string[] columns a rolled up section is split by, besides the plan and the code */
    private function rollupDimensions(): array
    {
        $dimensions = [];

        if ($this->showsOn('unitLevels')) {
            array_push($dimensions, 'bu_code', 'bu_name', 'cc_code', 'cc_name');
        }

        if ($this->showsOn('directorateLevels')) {
            $dimensions[] = 'directorate';
        }

        return $dimensions;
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
        if ($this->isRollup()) {
            $code = $this->level === 'project' ? 'project_code' : 'account_code';
            $label = $this->level === 'project' ? 'Project' : 'Account';

            $options = [
                '' => 'Default order',
                'budget_amount:desc' => 'Budget amount: high to low',
                'budget_amount:asc' => 'Budget amount: low to high',
                'item_count:desc' => 'Items: most to fewest',
                'item_count:asc' => 'Items: fewest to most',
                $code . ':asc' => $label . ' code: A to Z',
                $code . ':desc' => $label . ' code: Z to A',
            ];

            if ($this->hasUnitFilters()) {
                $options['bu_code:asc'] = 'Business unit: A to Z';
                $options['cc_code:asc'] = 'Cost unit: A to Z';
            }

            if ($this->hasDirectorateFilter()) {
                $options['directorate:asc'] = 'Directorate: A to Z';
            }

            return $options;
        }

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
     * The budget years and versions to choose from: the ones that hold data, the plans set up on the
     * Budget year page, and the plan in use (even before anything is submitted into it).
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function plans(): array
    {
        if (!$this->hasPlanFilter()) {
            return [];
        }

        $plans = [];
        $add = function (mixed $year, mixed $version) use (&$plans) {
            $year = trim((string)$year);
            $version = trim((string)$version);

            if ($year !== '') {
                $plans[$year . '|' . $version] = [$year, $version];
            }
        };

        try {
            foreach (AggregationCorporateGroup::query()->select('annual_tag', 'version')->distinct()->get() as $row) {
                $add($row->annual_tag, $row->version);
            }
        } catch (Throwable) {
            // the list is only a convenience: fall through to the plans that are known otherwise
        }

        try {
            foreach (Budget::query()->get(['year', 'version']) as $budget) {
                $add($budget->year, $budget->version);
            }
        } catch (Throwable) {
        }

        [$currentYear, $currentVersion] = $this->planParts(self::currentPlan());
        $add($currentYear, $currentVersion);

        uasort($plans, fn (array $a, array $b) => strnatcmp($b[0], $a[0]) ?: strnatcmp($b[1], $a[1]));

        return array_values(array_map(
            fn (string $value) => ['value' => $value, 'label' => self::planLabel($value)],
            array_keys($plans)
        ));
    }

    /**
     * The directorates that have rows, for the directorate filter.
     *
     * @param array<string, mixed> $filters plan limits the list to that budget year and version
     * @return string[]
     */
    public function directorates(array $filters = []): array
    {
        if (!$this->hasDirectorateFilter()) {
            return [];
        }

        [$year, $version] = $this->planParts($filters['plan'] ?? '');

        try {
            $model = $this->setting('models')['group'];

            return $model::query()
                ->when($year !== '', fn ($query) => $query->where('annual_tag', $year))
                ->when($version !== '', fn ($query) => $query->where('version', $version))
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
     * pair links to the level below); "code": a code on its own; "text"; "currency"; "number";
     * "money"; "share": the row's part of the budget of all matching rows.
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

        if ($this->isRollup()) {
            $code = $this->level === 'project' ? 'project_code' : 'account_code';

            return array_merge($columns, $dimensions, [
                ['label' => $this->level === 'project' ? 'Project code' : 'Account code', 'type' => 'code', 'keys' => [$code]],
                ['label' => 'Items', 'type' => 'number', 'keys' => ['item_count'], 'align' => 'right'],
                ['label' => 'Budget (ZMW)', 'type' => 'money', 'keys' => ['budget_amount'], 'align' => 'right'],
                ['label' => 'Share', 'type' => 'share', 'keys' => ['budget_amount']],
            ]);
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
        $columns[] = ['label' => 'Share', 'type' => 'share', 'keys' => ['budget_amount']];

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

        if ($this->isRollup()) {
            $code = $this->level === 'project' ? 'project_code' : 'account_code';

            return array_merge($columns, $dimensions, [
                [$this->level === 'project' ? 'Project code' : 'Account code', $code, 'text'],
                ['Items', 'item_count', 'number'],
                ['Budget amount (ZMW)', 'budget_amount', 'number'],
            ]);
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

    /** Name of the Excel file: the view, the section, the plan and when it was made. */
    public function fileName(?string $plan = null): string
    {
        $plan = trim((string)$plan);
        $label = $plan === '' ? 'all-plans' : strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', trim(str_replace('|', ' v', $plan))) ?? '');

        return $this->setting('file') . '-' . strtolower($this->title()) . '-' . trim($label, '-') . '-' . now()->format('Ymd-His') . '.xlsx';
    }

    /** The sheet name and title of the file, e.g. "Directorate aggregation: articles". */
    public function reportTitle(): string
    {
        return $this->heading() . ': ' . strtolower($this->title());
    }

    /** @return string[] columns of the default order */
    private function defaultOrder(): array
    {
        if ($this->isRollup()) {
            $columns = [$this->level === 'project' ? 'project_code' : 'account_code'];

            if ($this->hasUnitFilters()) {
                array_push($columns, 'bu_code', 'cc_code');
            }

            if ($this->hasDirectorateFilter()) {
                $columns[] = 'directorate';
            }

            // The plan last, so a code keeps one steady place when several plans are listed
            return array_merge($columns, ['annual_tag', 'version']);
        }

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

        return array_merge($columns, ['annual_tag', 'version']);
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

    private function route(string $name, array $parameters = [], array $query = []): string
    {
        // Codes are given in order; name them so the plan can ride along as a query string.
        $named = array_combine(array_slice(self::ROUTE_PARAMETERS, 0, count($parameters)), array_values($parameters)) ?: [];

        if ($this->plan !== null) {
            $named['plan'] = $this->plan;
        }

        return route($this->setting('routes') . '.' . $name, $named + $query);
    }

    /**
     * Address of a page of this view (for the overview's links), e.g. link('group.index', [], ['bu' => '1409100']).
     *
     * @param string[] $codes group, sub group, class, article codes the route needs, in that order
     * @param array<string, string> $query extra filters for the page (bu, cc, directorate, search ...)
     */
    public function link(string $name, array $codes = [], array $query = []): string
    {
        return $this->route($name, $codes, $query);
    }

    /**
     * The pages of this view, for the tabs on top of every page: overview, the five levels, and the
     * account and project sections.
     *
     * @return array<int, array{key: string, label: string, url: string, active: bool}>
     */
    public function sections(): array
    {
        $sections = [[
            'key' => 'dashboard',
            'label' => 'Overview',
            'url' => $this->route('dashboard'),
            'active' => false,
        ]];

        $levels = [...self::LEVELS, 'account'];

        if (EnsureProjectSubmissionsReady::isReady()) {
            $levels[] = 'project';
        }

        foreach ($levels as $level) {
            $sections[] = [
                'key' => $level,
                'label' => self::TITLES[$level],
                'url' => $this->route(self::SEGMENTS[$level] . '.index'),
                'active' => $level === $this->level,
            ];
        }

        return $sections;
    }

    /** The overview page of this view. */
    public function dashboardUrl(): string
    {
        return $this->route('dashboard');
    }

    /** The page of one section (group ... project) of this view. */
    public function sectionUrl(string $level): string
    {
        return $this->route((self::SEGMENTS[$level] ?? 'group') . '.index');
    }
}
