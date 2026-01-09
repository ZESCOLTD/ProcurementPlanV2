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
//        ImportRun::where('batch_id', $this->batchId)
//            ->where('type', 'submission_articles')
//            ->delete();

        // Get/create one ImportRun row per batch+type
        $run = ImportRun::firstOrCreate(
            ['batch_id' => $this->batchId, 'type' => 'submission_articles'],
            [
                'disk' => 'local',
                'path' => $this->uploadFile,
                'original_name' => null,
                'status' => 'queued',
            ]
        );

        // Clear previous failures for this run
        $run->failures()->delete();

        try {
            $run->update(['status' => 'running', 'started_at' => now()]);

            $import = new SubmissionImport();

            // Import
            $import->import($fullPath, null, \Maatwebsite\Excel\Excel::XLSX);

            // Persist failures
            if ($import->failures()->isNotEmpty()) {

                foreach ($import->failures() as $failure) {
                    $run->failures()->create([
                        'row_number' => $failure->row(),
                        'attribute'  => $failure->attribute(),
                        'errors'     => $failure->errors(),
                        'values'     => $failure->values(),
                        'kind'       => 'validation',
                    ]);
                }

//                foreach ($import->failures() as $failure) {
//                    $row = (int) $failure->row();
//
//                    // Some failures can have multiple messages
//                    foreach ((array) $failure->errors() as $msg) {
//                        $this->storeFailure(
//                            $run,
//                            $row,
//                            $msg,
//                            (array) $failure->values(),
//                            $failure->attribute(),
//                            'validation'
//                        );
//                    }
//                }

            }

            $failedCount = $import->failures()->count();

            $run->update([
                'status' => $failedCount > 0 ? 'completed_with_errors' : 'completed',
                'failed_rows' => $failedCount,
                'finished_at' => now(),
            ]);

        } catch (\Throwable $e) {

            $run->failures()->create([
                'row_number' => 0,
                'attribute'  => '__system__',
                'errors'     => json_encode([$e->getMessage()]),
                'values'     => json_encode(['file' => $this->uploadFile]),
                'kind'       => 'runtime',
            ]);

            $run->update([
                'status' => 'failed',
                'exception' => $e->getMessage() . "\n" . $e->getTraceAsString(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    private function storeFailure($run, int $rowNumber, string $message, array $values = [], ?string $attribute = null, string $kind = 'business'): void
    {
        $run->failures()->create([
            'row_number'      => $rowNumber,
            'attribute'       => $attribute,
            'kind'            => $kind,
            'message'         => $message,
            'display_message' => "There was an error on row {$rowNumber}. {$message}",
            'values'          => $values ? json_encode($values) : null,
        ]);
    }

}
