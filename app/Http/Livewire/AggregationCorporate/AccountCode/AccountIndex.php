<?php

namespace App\Http\Livewire\AggregationCorporate\AccountCode;

use App\Exports\SubmissionListExport;
use App\Models\Submission;
use App\Support\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class AccountIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $searchTerm = '';

    #[Url(as: 'bu', except: '')]
    public string $searchTermBusinessUnit = '';

    #[Url(as: 'cc', except: '')]
    public string $searchTermCostUnit = '';

    protected $paginationTheme = 'bootstrap';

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

        $dataset = $query->clone()->orderBy('account_code')->orderBy('id')->paginate();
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
        ]);
    }

    /** Everything the filters match, not just the page on screen. */
    public function download()
    {
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '0');

        return Excel::download(
            new SubmissionListExport($this->filteredAccounts()->orderBy('account_code')->orderBy('id'), 'account'),
            'Corporate-aggregation-account-codes-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    private function filteredAccounts(): Builder
    {
        $query = Submission::query()->whereNotNull('account_code');

        ListFilter::apply($query, 'account_code', $this->searchTerm);
        ListFilter::apply($query, 'bu_code', $this->searchTermBusinessUnit, ['bu_name']);
        ListFilter::apply($query, 'cc_code', $this->searchTermCostUnit, ['cc_name']);

        return $query;
    }
}
