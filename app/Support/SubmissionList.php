<?php

namespace App\Support;

use App\Http\Middleware\EnsureProjectSubmissionsReady;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The rows of an article, account, project or combined submissions list for a set of filters.
 *
 * The list pages and their Excel download both build their rows here, so a download always holds
 * exactly what the table is showing.
 *
 * Filters (all optional): search (the code), bu, cc, directorate (the directorate of the business unit), staff, type (combined list only),
 * group, subgroup, class (article list only), names (also match business / cost unit names),
 * sort (one of sortOptions(); applied by ordered(), not by query(), so sums stay plain).
 *
 * Every list is also narrowed to the plan and directorate chosen in the top bar (see ActiveScope).
 * scopePlan and scopeDirectorate carry those values into a parked download; without them the
 * current selection is used.
 */
class SubmissionList
{
    public const KINDS = ['article', 'account', 'project', 'all'];

    /** @param array<string, mixed> $filters */
    public static function query(string $kind, array $filters = []): Builder
    {
        $query = Submission::query();
        $codeColumn = self::codeColumn($kind);

        if ($kind === 'all') {
            $codes = self::allCodeColumns();
            $type = (string)($filters['type'] ?? '');
            $selected = $type . '_code';

            if ($type !== '' && in_array($selected, $codes, true)) {
                $query->whereNotNull($selected);
            } else {
                $query->where(function (Builder $inner) use ($codes) {
                    foreach ($codes as $column) {
                        $inner->orWhereNotNull($column);
                    }
                });
            }

            // The code box searches whichever code the row has.
            $codeColumn = 'COALESCE(' . implode(', ', $codes) . ')';
        } else {
            $query->whereNotNull($codeColumn);
        }

        if ($kind === 'article') {
            foreach (['group' => 'code_group', 'subgroup' => 'code_subgroup', 'class' => 'code_class'] as $key => $column) {
                $value = trim((string)($filters[$key] ?? ''));

                if ($value !== '') {
                    $query->where($column, $value);
                }
            }
        }

        $names = !empty($filters['names']);

        ListFilter::apply($query, $codeColumn, (string)($filters['search'] ?? ''));
        ListFilter::apply($query, 'bu_code', (string)($filters['bu'] ?? ''), $names ? ['bu_name'] : []);
        ListFilter::apply($query, 'cc_code', (string)($filters['cc'] ?? ''), $names ? ['cc_name'] : []);
        ListFilter::apply($query, 'created_by_man_no', (string)($filters['staff'] ?? ''), ['created_by_name']);

        $directorate = ActiveScope::directorate();

        // The directorate chosen in the top bar wins over the filter box of the page.
        if (array_key_exists('scopeDirectorate', $filters)) {
            $directorate = trim((string)$filters['scopeDirectorate']);
        }

        if ($directorate === '') {
            $directorate = trim((string)($filters['directorate'] ?? ''));
        }

        if ($directorate !== '') {
            $query->where('directorate', $directorate);
        }

        BudgetStamp::wherePlan($query, array_key_exists('scopePlan', $filters) ? (string)$filters['scopePlan'] : ActiveScope::plan());

        return $query;
    }

    /**
     * The directorates that have submissions, for the directorate filter.
     *
     * @return string[]
     */
    public static function directorates(): array
    {
        try {
            return Submission::query()
                ->whereNotNull('directorate')
                ->distinct()
                ->orderBy('directorate')
                ->pluck('directorate')
                ->map(fn ($name) => trim((string)$name))
                ->filter()
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** Types the combined list can show on this database (projects need the project_code column). */
    public static function allTypes(): array
    {
        $types = ['article' => 'Articles', 'account' => 'Accounts'];

        if (EnsureProjectSubmissionsReady::isReady()) {
            $types['project'] = 'Projects';
        }

        return $types;
    }

    /**
     * The "sort by" choices of a list, value => label. The empty value is the list's own order.
     *
     * @return array<string, string>
     */
    public static function sortOptions(string $kind, string $defaultLabel = 'Upload order'): array
    {
        $options = [
            '' => $defaultLabel,
            'budget_amount:desc' => 'Budget amount: high to low',
            'budget_amount:asc' => 'Budget amount: low to high',
            'quantity:desc' => 'Quantity: high to low',
            'quantity:asc' => 'Quantity: low to high',
            'unit_cost:desc' => 'Unit cost: high to low',
            'unit_cost:asc' => 'Unit cost: low to high',
        ];

        if ($kind !== 'all') {
            $column = self::codeColumn($kind);
            $name = ucfirst($kind);

            $options[$column . ':asc'] = $name . ' code: A to Z';
            $options[$column . ':desc'] = $name . ' code: Z to A';
        }

        if ($kind === 'article') {
            $options['article_description:asc'] = 'Article description: A to Z';
        }

        return $options + [
            'procurement_description:asc' => 'Procurement description: A to Z',
            'bu_code:asc' => 'Business unit: A to Z',
            'cc_code:asc' => 'Cost unit: A to Z',
            'created_at:desc' => 'Uploaded: newest first',
            'created_at:asc' => 'Uploaded: oldest first',
        ];
    }

    /**
     * Put the rows in order: the chosen sort first, then the page's own order (upload order unless
     * told otherwise) so rows with the same value never move between pages.
     *
     * @param string[] $default columns of the page's own order
     */
    public static function ordered(Builder|QueryBuilder $query, string $kind, ?string $sort = '', array $default = ['id']): Builder|QueryBuilder
    {
        ListSort::apply($query, $sort, self::sortOptions($kind));

        foreach ($default as $column) {
            $query->orderBy($column);
        }

        return $query;
    }

    /** @return string[] */
    private static function allCodeColumns(): array
    {
        return array_map(fn (string $type) => $type . '_code', array_keys(self::allTypes()));
    }

    private static function codeColumn(string $kind): string
    {
        return in_array($kind, ['account', 'project'], true) ? $kind . '_code' : 'article_code';
    }
}
