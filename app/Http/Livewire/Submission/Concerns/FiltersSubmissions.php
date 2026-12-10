<?php

namespace App\Http\Livewire\Submission\Concerns;

use App\Models\Submission;
use App\Support\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * The filter boxes shared by the article, account and project lists. Each box accepts one value or
 * a list (see ListFilter). The component using this trait must also use WithPagination.
 */
trait FiltersSubmissions
{
    /** The article, account or project code. */
    #[Url(except: '')]
    public string $searchTerm = '';

    #[Url(as: 'bu', except: '')]
    public string $searchTermBusinessUnit = '';

    #[Url(as: 'cc', except: '')]
    public string $searchTermCostUnit = '';

    /** Staff number(s) of the person who uploaded; a single value also matches their name. */
    #[Url(as: 'staff', except: '')]
    public string $searchTermStaff = '';

    public function updatingSearchTerm(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermBusinessUnit(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermCostUnit(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermStaff(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('searchTerm', 'searchTermBusinessUnit', 'searchTermCostUnit', 'searchTermStaff');
        $this->resetPage();
    }

    /** One click on "uploaded by" shows everything that person uploaded. */
    public function filterByStaff(int $id): void
    {
        $manNo = Submission::query()->whereKey($id)->value('created_by_man_no');

        if (filled($manNo)) {
            $this->searchTermStaff = trim((string)$manNo);
            $this->resetPage();
        }
    }

    protected function applyListFilters(Builder $query, string $codeColumn): Builder
    {
        ListFilter::apply($query, $codeColumn, $this->searchTerm);
        ListFilter::apply($query, 'bu_code', $this->searchTermBusinessUnit);
        ListFilter::apply($query, 'cc_code', $this->searchTermCostUnit);
        ListFilter::apply($query, 'created_by_man_no', $this->searchTermStaff, ['created_by_name']);

        return $query;
    }

    protected function hasListFilters(): bool
    {
        return filled($this->searchTerm)
            || filled($this->searchTermBusinessUnit)
            || filled($this->searchTermCostUnit)
            || filled($this->searchTermStaff);
    }

    /**
     * What the filter boxes need to show: how many values each holds, and whether a list was cut.
     *
     * @return array{filterCounts: array<string,int>, filtersTooLong: bool}
     */
    protected function filterSummary(): array
    {
        $boxes = [
            'searchTerm' => $this->searchTerm,
            'searchTermBusinessUnit' => $this->searchTermBusinessUnit,
            'searchTermCostUnit' => $this->searchTermCostUnit,
            'searchTermStaff' => $this->searchTermStaff,
        ];

        return [
            'filterCounts' => array_map(fn ($value) => ListFilter::count($value), $boxes),
            'filtersTooLong' => collect($boxes)->contains(fn ($value) => ListFilter::exceedsLimit($value)),
        ];
    }
}
