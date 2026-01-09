<?php

namespace App\Http\Livewire\Submission\Article;

use App\Jobs\ImportJob;
use App\Models\ImportRun;
use App\Models\Submission;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;
    use WithFileUploads;

    public $batchId;
    public $importFile;
    public $importFilePath;
    public $importing = false;//status variables
    public $importFinished = false;//status variables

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
        $query = Submission::query()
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
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
//                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->when($this->searchTermBusinessUnit, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(bu_code)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(bu_name)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
                    ;
            })
            ->when($this->searchTermCostUnit, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(cc_code)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(cc_name)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
                    ;
            });

        $dataset = $query->clone()->paginate();
        $datasetStats = $query->clone();

        return view('livewire.submission.article.article-index',compact('dataset','datasetStats') );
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

            // Check for failures after the batch finishes
            if (session()->has('failures')) {
                $failures = session()->get('failures');

                Log::error('ImportJob failed: ' . json_encode($failures));

//                session()->forget('failures'); // Clear failures from session

                return back()->withFailures($failures);
            }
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

//    public function updateImportProgress()
//    {
//        $this->importFinished = $this->importBatch->finished();//get status
//
//        if ($this->importFinished) {
//            Storage::delete($this->importFilePath);
//            $this->importing = false;//change status
//        }
//    }

    public function updateImportProgress()
    {
        $this->importFinished = $this->importBatch->finished();

        if ($this->importFinished) {
            // load failures from DB (instead of session)
            $run = ImportRun::where('batch_id', $this->batchId)
                ->where('type', 'submission_articles')
                ->first();

            $this->importFailures = $run
                ? $run->failures()
                    ->orderBy('row_number')
                    ->get()
                    ->map(fn ($r) => [
                        'row' => $r->row_number,
                        'attribute' => $r->attribute,
                        'errors' => json_decode($r->errors, true) ?: [],
                        'value' => (json_decode($r->values, true) ?: [])[$r->attribute] ?? null,
                        'values' => json_decode($r->values, true) ?: [],
                    ])->toArray()
                : [];


            // cleanup + status
            Storage::delete($this->importFilePath);
            $this->importing = false;
        }
    }
}
