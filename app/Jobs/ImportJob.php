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
    public $tries = 0;
//    public $timeout = 120;
    public $timeout = 0; // imports can be long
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
    public function handle()
    {
        // IMPORTANT: build a stable full path (your $uploadFile is a relative storage path)
        $fullPath = Storage::disk('local')->path($this->uploadFile);

        // clear any previous failures for this batch (avoid showing old errors)
        ImportRun::where('batch_id', $this->batchId)
            ->where('type', 'submission_articles')
            ->delete();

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

            $import = new SubmissionImport($run->getKey());

            // Import
            $import->import($fullPath, null, \Maatwebsite\Excel\Excel::XLSX);


            $failedCount = $import->failures()->count();

            $run->update([
                'status' => $failedCount > 0 ? 'completed_with_errors' : 'completed',
                'failed_rows' => $failedCount,
                'finished_at' => now(),
            ]);

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {

            $failures = $e->failures();

            foreach ($failures as $failure) {
                $run->failures()->create([
                    'row_number' => (int) $failure->row(),
                    'attribute'  => (string) $failure->attribute(),
                    'errors'     => $failure->errors(), // <-- array
                    'values'     => $failure->values(), // <-- array
                    'kind'       => 'validation',
                ]);
            }

            $run->update([
                'status' => 'completed_with_errors', // I’d use this instead of "failed"
                'failed_rows' => $run->failures()->count(),
                'exception' => $e->getMessage(),
                'finished_at' => now(),
            ]);

        } catch (\Throwable $e) {
            // Unreadable/corrupt file, DB outage, etc. Record it so the run never stays stuck on "running".
            Log::error('ImportJob failed', ['path' => $this->uploadFile, 'exception' => $e]);

            $run->failures()->create([
                'row_number' => 0,
                'attribute' => 'file',
                'errors' => ['The file could not be imported. Make sure it is a valid .xlsx file created from the template.'],
                'values' => [],
                'kind' => 'file',
            ]);

            $run->update([
                'status' => 'failed',
                'exception' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        }
    }


}
