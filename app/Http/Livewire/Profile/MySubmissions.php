<?php

namespace App\Http\Livewire\Profile;

use App\Models\Submission;
use App\Support\Access;
use App\Support\BudgetStamp;
use App\Support\ListFilter;
use App\Support\SubmissionActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/**
 * "My submissions" on the owner's own profile: what they submitted, grouped by procurement plan,
 * with the means to remove it again - everything, one article / account / project, or a hand-picked
 * few.
 *
 * Removal is permanent (the rows are deleted, not just hidden), because the aggregation pages read
 * the submissions table and a hidden row would still be counted there. Every query is limited to
 * rows created by the profile's owner, whatever the browser sends. The owner is the signed-in user,
 * unless the viewer holds the submissions.manage-all permission (checked on every query).
 */
class MySubmissions extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    private const PER_PAGE = 25;

    private const CHUNK = 500;

    private const CODE_OPTIONS = 500;

    /** "year|version" of the plan being looked at; empty is every plan. */
    public string $plan = '';

    /** all, article, account or project. */
    public string $scope = 'all';

    /** One article / account / project code inside the scope; empty is every code. */
    public string $code = '';

    /** Codes (one or several) or a word of the description. */
    public string $search = '';

    /** Ids ticked on screen. */
    public array $selected = [];

    /** True when "select everything that matches" was used, so the choice spans every page. */
    public bool $allMatching = false;

    public bool $confirming = false;

    public ?string $message = null;

    public ?string $failure = null;

    /** Whose submissions these are; empty means the signed-in user's own. */
    #[Locked]
    public string $ownerManNo = '';

    public function mount(?string $manNo = null): void
    {
        $this->ownerManNo = trim((string)$manNo);
        $this->manNo();
    }

    // ------------------------------------------------------------------ actions

    public function choosePlan(string $plan = ''): void
    {
        $this->plan = trim($plan);
        $this->scope = 'all';
        $this->code = '';
        $this->search = '';
        $this->resetChoice();
    }

    public function updated($name): void
    {
        if ($name === 'selected' || str_starts_with((string)$name, 'selected.')) {
            $this->allMatching = false;
            $this->confirming = false;

            return;
        }

        if (in_array($name, ['plan', 'scope', 'code', 'search'], true)) {
            if ($name === 'scope') {
                $this->code = '';
            }

            $this->resetChoice();
        }
    }

    public function selectPage(): void
    {
        $this->selected = $this->pageIds();
        $this->allMatching = false;
        $this->confirming = false;
    }

    public function selectEverything(): void
    {
        $this->selected = $this->pageIds();
        $this->allMatching = true;
        $this->confirming = false;
    }

    public function clearSelection(): void
    {
        $this->selected = [];
        $this->allMatching = false;
        $this->confirming = false;
    }

    public function confirmDelete(): void
    {
        $this->message = $this->failure = null;

        if ($this->allMatching || $this->selected !== []) {
            $this->confirming = true;
        }
    }

    public function cancelDelete(): void
    {
        $this->confirming = false;
    }

    public function deleteItems(): void
    {
        $this->message = $this->failure = null;
        $this->confirming = false;

        $ids = $this->targetIds();

        if ($ids === []) {
            $this->failure = 'Nothing was selected, so nothing was deleted.';

            return;
        }

        try {
            $deleted = DB::transaction(function () use ($ids) {
                $count = 0;

                foreach (array_chunk($ids, self::CHUNK) as $chunk) {
                    $count += $this->base()->whereIn('id', $chunk)->forceDelete();
                }

                return $count;
            });
        } catch (Throwable $e) {
            $ref = strtoupper(Str::random(8));

            Log::error("Submission removal failed [{$ref}]", [
                'user' => $this->manNo(),
                'count' => count($ids),
                'exception' => $e,
            ]);

            $this->failure = "The items could not be deleted and nothing was changed. Reference: {$ref}. Please try again, and if it keeps failing send this reference to the system administrator.";

            return;
        }

        Log::info('Submissions removed', [
            'user' => $this->manNo(),
            'removed_by' => trim((string)Auth::user()?->man_no),
            'deleted' => $deleted,
            'plan' => $this->plan,
            'scope' => $this->scope(),
            'code' => $this->code,
            'ids' => array_slice($ids, 0, 5000),
        ]);

        $this->message = number_format($deleted) . ($deleted === 1 ? ' submission was' : ' submissions were') . ' permanently deleted.';
        $this->selected = [];
        $this->allMatching = false;
        $this->resetPage();

        // A plan, article, account or project that no longer has items must not stay chosen.
        if ($this->filtered()->doesntExist()) {
            $this->plan = '';
            $this->scope = 'all';
            $this->code = '';
            $this->search = '';
        }

        $this->dispatch('submissions-changed');
    }

    // ------------------------------------------------------------------ render

    public function render()
    {
        $plans = $this->plans();

        if ($plans === [] && $this->message === null && $this->failure === null) {
            return view('livewire.profile.my-submissions', ['empty' => true]);
        }

        $filtered = $this->filtered();
        $totals = (clone $filtered)->selectRaw('COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum')->first();
        $total = (int)($totals->item_count ?? 0);

        $rows = $filtered->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(self::PER_PAGE);
        $rows->setCollection($rows->getCollection()->map(fn(Submission $row) => $this->present($row)));

        return view('livewire.profile.my-submissions', [
            'empty' => false,
            'plans' => $plans,
            'planTotals' => [
                'items' => array_sum(array_column($plans, 'items')),
                'budget' => array_sum(array_column($plans, 'budget')),
                'kinds' => collect(SubmissionActivity::kinds())
                    ->mapWithKeys(fn($kind) => [$kind => array_sum(array_map(fn($plan) => $plan['kinds'][$kind] ?? 0, $plans))])
                    ->all(),
            ],
            'kinds' => SubmissionActivity::kinds(),
            'scopeNow' => $this->scope(),
            'codes' => $this->codeOptions(),
            'rows' => $rows,
            'total' => $total,
            'budget' => (float)($totals->budget_sum ?? 0),
            'selectedCount' => $this->allMatching ? $total : count($this->selected),
            'planLabel' => $this->planLabel($this->plan),
            'isOwn' => $this->isOwn(),
        ]);
    }

    // ------------------------------------------------------------------ queries

    private function manNo(): string
    {
        $own = trim((string)Auth::user()?->man_no);
        $manNo = $this->ownerManNo !== '' ? $this->ownerManNo : $own;

        abort_if($manNo === '', 403);

        // Someone else's rows: only with the permission, checked again on every request.
        abort_if($manNo !== $own && ! Access::allows(Auth::user(), 'submissions.manage-all'), 403);

        return $manNo;
    }

    private function isOwn(): bool
    {
        return $this->manNo() === trim((string)Auth::user()?->man_no);
    }

    /** Only ever this profile's rows: the user's own, or the chosen person's for those allowed. */
    private function base(): Builder
    {
        return Submission::query()->where('created_by_man_no', $this->manNo());
    }

    private function scope(): string
    {
        return in_array($this->scope, SubmissionActivity::kinds(), true) ? $this->scope : 'all';
    }

    private function applyPlan(Builder $query): void
    {
        $plan = trim($this->plan);

        if ($plan === '') {
            return;
        }

        [$year, $version] = array_pad(explode('|', $plan, 2), 2, '');

        $query->whereRaw(BudgetStamp::yearExpression() . ' = ?', [trim($year)]);

        if (trim($version) !== '') {
            $query->whereRaw(BudgetStamp::versionExpression() . ' = ?', [trim($version)]);
        } else {
            $query->whereRaw(BudgetStamp::versionExpression() . ' IS NULL');
        }
    }

    private function filtered(bool $withCode = true, bool $withSearch = true): Builder
    {
        $query = $this->base();
        $this->applyPlan($query);

        $scope = $this->scope();

        if ($scope !== 'all') {
            $query->whereNotNull($scope . '_code');

            if ($withCode && trim($this->code) !== '') {
                $query->where($scope . '_code', trim($this->code));
            }
        }

        if ($withSearch && trim($this->search) !== '') {
            $columns = $scope === 'all'
                ? array_map(fn($kind) => $kind . '_code', SubmissionActivity::kinds())
                : [$scope . '_code'];

            $column = count($columns) > 1 ? 'COALESCE(' . implode(', ', $columns) . ')' : $columns[0];

            ListFilter::apply($query, $column, $this->search, ['procurement_description']);
        }

        return $query;
    }

    /** @return string[] */
    private function pageIds(): array
    {
        return $this->filtered()
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->forPage($this->getPage(), self::PER_PAGE)
            ->pluck('id')
            ->map(fn($id) => (string)$id)
            ->all();
    }

    /** @return int[] ids to delete: everything that matches, or the ticked ones that are really the user's */
    private function targetIds(): array
    {
        if ($this->allMatching) {
            return $this->filtered()->pluck('id')->map(fn($id) => (int)$id)->all();
        }

        $ticked = array_values(array_unique(array_filter(array_map('intval', $this->selected))));
        $ids = [];

        foreach (array_chunk($ticked, self::CHUNK) as $chunk) {
            foreach ($this->base()->whereIn('id', $chunk)->pluck('id') as $id) {
                $ids[] = (int)$id;
            }
        }

        return $ids;
    }

    /** One row per plan the user has submitted into, newest first. */
    private function plans(): array
    {
        $year = BudgetStamp::yearExpression();
        $version = BudgetStamp::versionExpression();
        $columns = '';

        foreach (SubmissionActivity::kinds() as $kind) {
            $columns .= ", SUM(CASE WHEN {$kind}_code IS NOT NULL THEN 1 ELSE 0 END) AS {$kind}_count";
        }

        return $this->base()
            ->selectRaw("{$year} AS plan_year, {$version} AS plan_version, COUNT(*) AS item_count, "
                . 'SUM(budget_amount) AS budget_sum' . $columns)
            ->groupByRaw("{$year}, {$version}")
            ->get()
            ->map(function ($row) {
                $year = trim((string)$row->plan_year);
                $version = trim((string)$row->plan_version);
                $kinds = [];

                foreach (SubmissionActivity::kinds() as $kind) {
                    $kinds[$kind] = (int)($row->{$kind . '_count'} ?? 0);
                }

                return [
                    'key' => $year . '|' . $version,
                    'year' => $year,
                    'version' => $version,
                    'items' => (int)$row->item_count,
                    'budget' => (float)$row->budget_sum,
                    'kinds' => $kinds,
                ];
            })
            ->sort(fn($a, $b) => [$b['year'], $b['version']] <=> [$a['year'], $a['version']])
            ->values()
            ->all();
    }

    /** The codes the user has in the chosen plan and scope, for the "one article / account / project" picker. */
    private function codeOptions(): array
    {
        $scope = $this->scope();

        if ($scope === 'all') {
            return [];
        }

        $column = $scope . '_code';
        $name = match ($scope) {
            'article' => 'article_description',
            'account' => 'account_name',
            default => 'procurement_description',
        };

        return $this->filtered(false, false)
            ->selectRaw("{$column} AS code_value, MAX({$name}) AS code_name, COUNT(*) AS item_count")
            ->groupBy($column)
            ->orderBy($column)
            ->limit(self::CODE_OPTIONS)
            ->get()
            ->map(fn($row) => [
                'code' => trim((string)$row->code_value),
                'name' => Str::limit(trim((string)$row->code_name), 50),
                'items' => (int)$row->item_count,
            ])
            ->filter(fn($option) => $option['code'] !== '')
            ->values()
            ->all();
    }

    private function present(Submission $row): array
    {
        $kind = match (true) {
            filled($row->article_code) => 'article',
            filled($row->account_code) => 'account',
            filled($row->project_code) => 'project',
            default => 'other',
        };

        $description = $kind === 'article'
            ? ($row->article_description ?: $row->procurement_description)
            : ($kind === 'account' ? ($row->procurement_description ?: $row->account_name) : $row->procurement_description);

        return [
            'id' => (string)$row->getKey(),
            'kind' => $kind,
            'code' => trim((string)($row->{$kind . '_code'} ?? '')),
            'description' => trim((string)$description),
            'unit' => trim((string)$row->bu_name),
            'budget' => (float)$row->budget_amount,
            'plan' => $this->planLabel(trim((string)($row->budget_year ?: $row->annual_tag)) . '|' . trim((string)($row->budget_version ?: $row->version))),
            'at' => $row->created_at,
        ];
    }

    private function planLabel(string $key): string
    {
        if (trim($key) === '') {
            return 'All plans';
        }

        [$year, $version] = array_pad(explode('|', $key, 2), 2, '');

        return trim($year) . (trim($version) !== '' ? ' (version ' . trim($version) . ')' : '');
    }

    private function resetChoice(): void
    {
        $this->selected = [];
        $this->allMatching = false;
        $this->confirming = false;
        $this->message = $this->failure = null;
        $this->resetPage();
    }
}
