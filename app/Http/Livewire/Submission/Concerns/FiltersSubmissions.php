<?php

namespace App\Http\Livewire\Submission\Concerns;

use App\Models\Submission;
use App\Support\ListFilter;
use App\Support\SubmissionExporter;
use App\Support\SubmissionList;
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

    /** The directorate of the business unit (see Directorates). Empty shows every directorate. */
    #[Url(as: 'directorate', except: '')]
    public string $searchTermDirectorate = '';

    /** Staff number(s) of the person who uploaded; a single value also matches their name. */
    #[Url(as: 'staff', except: '')]
    public string $searchTermStaff = '';

    /** One of SubmissionList::sortOptions(), e.g. "budget_amount:desc". Empty keeps upload order. */
    #[Url(as: 'sort', except: '')]
    public string $sort = '';

    public function updatingSort(): void
    {
        $this->resetPage();
    }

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

    public function updatingSearchTermDirectorate(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('searchTerm', 'searchTermBusinessUnit', 'searchTermCostUnit', 'searchTermDirectorate', 'searchTermStaff');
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

    /** Which list this is: article, account, project or all. */
    abstract protected function exportKind(): string;

    /** The filter boxes and the sort, as SubmissionList::query() and ordered() take them. */
    protected function listFilters(): array
    {
        return [
            'search' => $this->searchTerm,
            'bu' => $this->searchTermBusinessUnit,
            'cc' => $this->searchTermCostUnit,
            'directorate' => $this->searchTermDirectorate,
            'staff' => $this->searchTermStaff,
            'sort' => $this->sort,
        ];
    }

    /**
     * Excel file of everything the filters match, not just the page on screen. The filters are parked
     * and the browser is sent to the download address: the file is built and streamed there, so a big
     * list never has to travel inside the page's own response.
     */
    public function download()
    {
        $token = SubmissionExporter::stash($this->exportKind(), $this->listFilters());

        return $this->redirect(route('submission.export.download', $token, false));
    }

    protected function hasListFilters(): bool
    {
        return filled($this->searchTerm)
            || filled($this->searchTermBusinessUnit)
            || filled($this->searchTermCostUnit)
            || filled($this->searchTermDirectorate)
            || filled($this->searchTermStaff);
    }

    /**
     * What the filter boxes need to show: how many values each holds, and whether a list was cut.
     *
     * @return array{filterCounts: array<string,int>, filtersTooLong: bool, sortOptions: array<string,string>, directorateOptions: string[]}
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
            'sortOptions' => SubmissionList::sortOptions($this->exportKind()),
            'directorateOptions' => SubmissionList::directorates(),
        ];
    }
}
