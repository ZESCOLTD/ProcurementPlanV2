<?php

namespace App\Http\Livewire\AggregationCorporate\AccountCode;

use App\Support\ListFilter;
use App\Support\SubmissionExporter;
use App\Support\SubmissionList;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AccountIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $searchTerm = '';

    #[Url(as: 'bu', except: '')]
    public string $searchTermBusinessUnit = '';

    #[Url(as: 'cc', except: '')]
    public string $searchTermCostUnit = '';

    /** One of SubmissionList::sortOptions(). Empty keeps account code order. */
    #[Url(as: 'sort', except: '')]
    public string $sort = '';

    protected $paginationTheme = 'bootstrap';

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

    public function clearFilters(): void
    {
        $this->reset('searchTerm', 'searchTermBusinessUnit', 'searchTermCostUnit');
        $this->resetPage();
    }

    public function render()
    {
        $query = $this->filteredAccounts();

        $dataset = SubmissionList::ordered($query->clone(), 'account', $this->sort, ['account_code', 'id'])->paginate();
        $datasetStats = $query->clone();

        return view('livewire.aggregation-corporate.account-code.account-index', [
            'dataset' => $dataset,
            'datasetStats' => $datasetStats,
            'hasFilters' => filled($this->searchTerm) || filled($this->searchTermBusinessUnit) || filled($this->searchTermCostUnit),
            'filterCounts' => [
                'searchTerm' => ListFilter::count($this->searchTerm),
                'searchTermBusinessUnit' => ListFilter::count($this->searchTermBusinessUnit),
                'searchTermCostUnit' => ListFilter::count($this->searchTermCostUnit),
            ],
            'sortOptions' => SubmissionList::sortOptions('account', 'Account code order'),
        ]);
    }

    /** Everything the filters match, not just the page on screen (built and streamed at the download address). */
    public function download()
    {
        $token = SubmissionExporter::stash('account', $this->listFilters(), 'Corporate-aggregation-account-codes');

        return $this->redirect(route('submission.export.download', $token, false));
    }

    /** Business and cost unit boxes here also match the unit name. */
    private function listFilters(): array
    {
        return [
            'search' => $this->searchTerm,
            'bu' => $this->searchTermBusinessUnit,
            'cc' => $this->searchTermCostUnit,
            'names' => true,
            'sort' => $this->sort,
        ];
    }

    private function filteredAccounts()
    {
        return SubmissionList::query('account', $this->listFilters());
    }
}
