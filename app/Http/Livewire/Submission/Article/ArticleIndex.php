<?php

namespace App\Http\Livewire\Submission\Article;

use App\Exports\SubmissionArticleExport;
use App\Jobs\ImportJob;
use App\Models\ImportRun;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class ArticleIndex extends Component
{
    use WithPagination;
    use WithFileUploads;

    public $batchId;
    public $importFile;
    public $importFilePath;
    public $importing = false;//status variables
    public $importFinished = false;//status variables

    public $processedRows = 0;
    public $totalRows = 0;
    public $percent = 0;


    public $searchTerm;
    public $directorates = [];
    public $searchTermBusinessUnit;
    public $searchTermCostUnit;

    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public $importFailures = [];


    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function updatingSearchTermBusinessUnit()
    {
        $this->resetPage();
    }

    public function updatingSearchTermCostUnit()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset('searchTerm', 'searchTermBusinessUnit', 'searchTermCostUnit');
        $this->resetPage();
    }

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null)
    {
        $this->searchTerm = null;
        $this->searchTermBusinessUnit = null;
        $this->searchTermCostUnit = null;

        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->codeClass = $codeClass ?? null;
    }
    public function render()
    {
        $query = $this->filteredArticles();
        $dataset = $query->clone()->orderBy('id')->paginate();
        $budgetTotal = $query->sum('budget_amount');
        $hasSearchFilters = filled($this->searchTerm)
            || filled($this->searchTermBusinessUnit)
            || filled($this->searchTermCostUnit);

        return view('livewire.submission.article.article-index', compact('dataset', 'budgetTotal', 'hasSearchFilters'));
    }

    public function download()
    {
        return Excel::download(
            new SubmissionArticleExport($this->filteredArticles()->orderBy('id')),
            'submission-articles.xlsx'
        );
    }

    private function filteredArticles(): Builder
    {
        return Submission::query()
            ->whereNotNull('article_code')
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', $this->codeGroup);
            })
            ->when($this->codeSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', $this->codeSubGroup);
            })
            ->when($this->codeClass, function ($query) {
                return $query
                    ->where('code_class', $this->codeClass);
            })
            ->when(filled($this->searchTerm), function ($query) {
                return $query
                    ->where(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
//                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->when(filled($this->searchTermBusinessUnit), function ($query) {
                return $query
                    ->where(DB::raw("LOWER(bu_code)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(bu_name)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
                    ;
            })
            ->when(filled($this->searchTermCostUnit), function ($query) {
                return $query
                    ->where(DB::raw("LOWER(cc_code)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(cc_name)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
                    ;
            });
    }

//    public function import()
//    {
//        $this->validate([
//            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:51200'], // 50GB
//        ]);
//
//        try {
//            $this->importing = true; // Change status
//            $this->importFilePath = $this->importFile->store('imports');
//
//            $batch = Bus::batch([new ImportJob($this->importFilePath),])
//                ->name('submission-article-import')
//                ->dispatch();
//
//            $this->batchId = $batch->id;
//        } catch (\Exception $e) {
//            session()->flash('error', 'An error occurred during the upload: ' . $e->getMessage());
//            $this->importing = false;
//        }
//    }

    public function import()
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:51200'], // 50GB
        ]);

        try {
            $this->importing = true; // Change status
            $this->importFilePath = $this->importFile->store('imports');

            $batch = Bus::batch([new ImportJob($this->importFilePath),])
                ->name('submission_articles')
                ->dispatch();

            $this->batchId = $batch->id;


        } catch (\Exception $e) {
            session()->flash('error', 'An error occurred during the upload: ' . $e->getMessage());
            $this->importing = false;
        }
    }

    public function getImportBatchProperty()
    {
        if (!$this->batchId) {
            return null;
        }

        return Bus::findBatch($this->batchId);
    }


    public function updateImportProgress()
    {

        $run = ImportRun::where('batch_id', $this->batchId)
            ->where('type', 'submission_articles')
            ->first();

        if (!$run) return;

        $this->processedRows = (int) $run->processed_rows;
        $this->totalRows = $run->total_rows ? (int)$run->total_rows : null;

        if ($this->totalRows && $this->totalRows > 0) {
            $this->percent = (int) min(100, round(($this->processedRows / $this->totalRows) * 100));
        } else {
            $this->percent = 0;
        }


        $this->importFinished = $this->importBatch->finished();

        if ($this->importFinished) {
            // load failures from DB (instead of session)
            $run = ImportRun::where('batch_id', $this->batchId)
                ->where('type', 'submission_articles')
                ->first();

            $this->importFailures = $run->failures()
                ->orderBy('row_number')
                ->get()
                ->toArray();


            // cleanup + status
            Storage::delete($this->importFilePath);
            $this->importing = false;
        }
    }
}
