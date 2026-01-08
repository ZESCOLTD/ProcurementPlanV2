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
use Maatwebsite\Excel\Facades\Excel;

class ImportJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $uploadFile;
    public $tries = 3;
    public $timeout = 120;
    /**
     * Create a new job instance.
     */
    public function __construct($uploadFile)
    {
        $this->uploadFile = $uploadFile;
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
        try {
            $import = new SubmissionImport();

        // Use the Excel facade to import the file
//            Excel::import($import, $this->uploadFile, null, \Maatwebsite\Excel\Excel::XLSX);

            $import->import($this->uploadFile, null, \Maatwebsite\Excel\Excel::XLSX);

            // Store failures in the cache or session
            if ($import->failures()->isNotEmpty()) {
                session()->put('failures', $import->failures());

                foreach ($import->failures() as $failure) {
                    Log::error('Import failure', [
                        'row' => $failure->row(),
                        'attribute' => $failure->attribute(),
                        'errors' => $failure->errors(),
                        'values' => $failure->values(),
                    ]);
                }

                foreach ($import->failures() as $failure) {
                    ImportRun::create([
                        'row' => $failure->row(),
                        'attribute' => $failure->attribute(),
                        'errors' => json_encode($failure->errors()),
                        'values' => json_encode($failure->values()),
                        'created_at' => now(),
                    ]);
                }

            }
        } catch (\Exception $e) {
            Log::error('ImportJob failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);;
            throw $e; // Re-throw the exception to mark the job as failed
        }
    }
}
