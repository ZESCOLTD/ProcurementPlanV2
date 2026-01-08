<?php

namespace App\Jobs;

use App\Imports\SubmissionImport;
use App\Models\ImportRun;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ImportJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $uploadFile;
    public $tries = 3;
    public $timeout = 120;
//    public $timeout = 0; // imports can be long
    /**
     * Create a new job instance.
     */
    public function __construct($uploadFile)
    {
        $this->uploadFile = $uploadFile;// you store this as "imports/...."
    }

    /**
     * Execute the job.
     */
//    public function handle(): void
//    {
//        try {
//            Excel::import(new SubmissionImport, $this->uploadFile,null, \Maatwebsite\Excel\Excel::XLSX);
//        } catch (\Exception $e) {
//            \Log::error('ImportJob failed: ' . $e->getMessage(), [
//                'trace' => $e->getTraceAsString(),
//            ]);
//            throw $e; // Re-throw the exception to mark the job as failed
//        }
//    }

    public function handle()
    {
        // IMPORTANT: build a stable full path (your $uploadFile is a relative storage path)
        $fullPath = Storage::disk('local')->path($this->uploadFile);

        // clear any previous failures for this batch (avoid showing old errors)
        ImportRun::where('batch_id', $this->batchId)
            ->where('type', 'submission_articles')
            ->delete();

        try {
            $import = new SubmissionImport();

            // Import
            $import->import($fullPath, null, \Maatwebsite\Excel\Excel::XLSX);

            // Persist failures
            if ($import->failures()->isNotEmpty()) {
                foreach ($import->failures() as $failure) {
                    ImportRun::create([
                        'batch_id'  => $this->batchId,
                        'type'      => 'submission_articles',
                        'row'       => $failure->row(),
                        'attribute' => $failure->attribute(),
                        'errors'    => json_encode($failure->errors()),
                        'values'    => json_encode($failure->values()),
                        'created_at'=> now(),
                    ]);
                }
            }

        } catch (\Throwable $e) {
            Log::error('ImportJob failed', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
                'batchId' => $this->batchId,
                'file'    => $this->uploadFile,
            ]);

            // Optional: save the exception as a "row 0" failure so UI can show it
            ImportRun::create([
                'batch_id'  => $this->batchId,
                'type'      => 'submission_articles',
                'row'       => 0,
                'attribute' => '__system__',
                'errors'    => json_encode([$e->getMessage()]),
                'values'    => json_encode(['file' => $this->uploadFile]),
                'created_at'=> now(),
            ]);

            throw $e;
        }
    }

}
