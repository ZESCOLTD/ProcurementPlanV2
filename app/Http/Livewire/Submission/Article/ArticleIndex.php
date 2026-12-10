<?php

namespace App\Http\Livewire\Submission\Article;

use App\Exports\SubmissionListExport;
use App\Http\Livewire\Submission\Concerns\FiltersSubmissions;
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
    use FiltersSubmissions;
    public $batchId;
    public $importFile;
    public $importFilePath;
    public $importing = false;//status variables
    public $importFinished = false;//status variables

    public $processedRows = 0;
    public $totalRows = 0;
    public $percent = 0;


    public $directorates = [];

    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;

    protected $paginationTheme = 'bootstrap';

    public $importFailures = [];

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null)
    {
        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->codeClass = $codeClass ?? null;
    }
    public function render()
    {
        $query = $this->filteredArticles();
        $dataset = $query->clone()->orderBy('id')->paginate();
        $budgetTotal = $query->sum('budget_amount');
        $hasSearchFilters = $this->hasListFilters();

        return view('livewire.submission.article.article-index', compact('dataset', 'budgetTotal', 'hasSearchFilters') + $this->filterSummary());
    }

    /** Everything the filters match, not just the page on screen. */
    public function download()
    {
        return Excel::download(
            new SubmissionListExport($this->filteredArticles()->orderBy('id'), 'article'),
            'submission-articles-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    private function filteredArticles(): Builder
    {
        return $this->applyListFilters(
            Submission::query()
                ->whereNotNull('article_code')
                ->when($this->codeGroup, fn ($query) => $query->where('code_group', $this->codeGroup))
                ->when($this->codeSubGroup, fn ($query) => $query->where('code_subgroup', $this->codeSubGroup))
                ->when($this->codeClass, fn ($query) => $query->where('code_class', $this->codeClass)),
            'article_code'
        );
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
