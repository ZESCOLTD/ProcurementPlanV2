<?php

namespace App\Http\Livewire\Submission\Upload;

use App\Http\Middleware\EnsureProjectSubmissionsReady;
use App\Support\ExcelUploadGuard;
use App\Support\SubmissionTemplate;
use App\Support\SubmissionUpload\Analyzer;
use App\Support\SubmissionUpload\Committer;
use App\Support\SubmissionUpload\Staging;
use App\Support\SubmissionUpload\UploadProblem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Upload page for article, account and project submissions.
 *
 *   choose   pick the Excel file (the browser shows the transfer progress)
 *   checked  every row has been checked; preview, errors, and the duplicate choice. Nothing saved yet.
 *   saving   the page asks for the next chunk until all ready rows are saved (real progress)
 *   failed   saving stopped; what was saved stays saved and it can be resumed
 *   done     summary
 */
class Uploader extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $kind = 'article';

    #[Locked]
    public string $stage = 'choose';

    /** Folder of the checked file (see Staging). Only the server can change it. */
    #[Locked]
    public ?string $token = null;

    #[Locked]
    public int $offset = 0;

    #[Locked]
    public int $processed = 0;

    #[Locked]
    public array $tally = ['inserted' => 0, 'updated' => 0, 'skipped' => 0];

    /** Duplicate choice as it was when saving started. */
    #[Locked]
    public string $runMode = 'overwrite';

    public $file;

    /** overwrite | skip | new */
    public string $mode = 'overwrite';

    public ?string $problem = null;

    public function mount(string $kind): void
    {
        abort_unless(in_array($kind, SubmissionTemplate::KINDS, true), 404);

        $this->kind = $kind;
    }

    // ------------------------------------------------------------------ choose + check

    public function updatedFile(): void
    {
        $this->problem = null;
        $this->resetErrorBag();

        if ($this->stage !== 'choose' || !$this->file || $this->notReady()) {
            $this->discardTemporaryFile();

            return;
        }

        @set_time_limit(0);
        @ini_set('memory_limit', '2G');

        $staging = null;

        try {
            ExcelUploadGuard::check($this->file, SubmissionTemplate::headings($this->kind));

            $staging = Staging::create();
            (new Analyzer($this->kind))->analyse(
                $this->file->getRealPath(),
                $this->file->getClientOriginalName(),
                $staging,
                Auth::id()
            );

            $this->token = $staging->token;
            $this->mode = 'overwrite';
            $this->stage = 'checked';
        } catch (ValidationException $e) {
            $this->problem = collect($e->errors())->flatten()->first();
            $staging?->destroy();
        } catch (UploadProblem $e) {
            $this->problem = $e->getMessage();
            $staging?->destroy();
        } catch (Throwable $e) {
            $this->problem = $this->logged('Upload check failed', $e, 'Your file could not be checked.');
            $staging?->destroy();
        } finally {
            $this->discardTemporaryFile();
        }
    }

    // ------------------------------------------------------------------ save

    public function start(): void
    {
        if ($this->stage !== 'checked') {
            return;
        }

        $meta = $this->meta();

        if (!$meta || (int)$meta['ok'] === 0) {
            return;
        }

        $this->runMode = in_array($this->mode, Committer::MODES, true) ? $this->mode : 'overwrite';
        $this->offset = 0;
        $this->processed = 0;
        $this->tally = ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
        $this->problem = null;
        $this->stage = 'saving';

        $this->dispatch('upload-drive');
    }

    public function resume(): void
    {
        if ($this->stage !== 'failed') {
            return;
        }

        $this->problem = null;
        $this->stage = 'saving';

        $this->dispatch('upload-drive');
    }

    /**
     * Saves the next chunk. The page calls this again for as long as it returns true.
     */
    public function step(): bool
    {
        if ($this->stage !== 'saving') {
            return false;
        }

        $staging = $this->staging();
        $meta = $staging?->meta();

        if (!$staging || !$meta) {
            $this->reset('token');
            $this->stage = 'choose';
            $this->problem = 'The checked file is no longer available. Please upload it again.';

            return false;
        }

        @set_time_limit(0);

        try {
            $result = (new Committer($staging))->step($this->offset, $this->runMode, Committer::audit(Auth::user()));
        } catch (Throwable $e) {
            $this->stage = 'failed';
            $this->problem = $this->logged('Upload saving failed', $e, 'Saving stopped.')
                . ' Rows already saved stay saved. You can resume from where it stopped.';

            return false;
        }

        $this->offset = $result['offset'];
        $this->processed += $result['rows'];
        $this->tally = [
            'inserted' => $this->tally['inserted'] + $result['inserted'],
            'updated' => $this->tally['updated'] + $result['updated'],
            'skipped' => $this->tally['skipped'] + $result['skipped'],
        ];

        if ($result['rows'] === 0 || $this->processed >= (int)$meta['ok']) {
            $this->stage = 'done';
            $staging->remove('ok.jsonl');

            Log::info('Submission upload saved', [
                'kind' => $this->kind,
                'file' => $meta['file'] ?? null,
                'mode' => $this->runMode,
                'user' => Auth::user()->man_no ?? Auth::id(),
            ] + $this->tally + ['rows_with_errors' => $meta['bad'] ?? 0]);

            return false;
        }

        return true;
    }

    // ------------------------------------------------------------------ leaving

    /** Back to choosing a file. A file that was checked but not saved is thrown away. */
    public function another(): void
    {
        $staging = $this->staging();

        if ($staging) {
            // After saving, the list of rows to fix stays available for download
            $this->stage === 'done' ? $staging->remove('ok.jsonl') : $staging->destroy();
        }

        $this->reset('token', 'offset', 'processed', 'tally', 'problem', 'mode');
        $this->stage = 'choose';
    }

    // ------------------------------------------------------------------ view

    public function render()
    {
        $meta = null;

        if ($this->token) {
            $meta = $this->meta();

            if (!$meta) {
                $this->reset('token', 'offset', 'processed');
                $this->stage = 'choose';
                $this->problem ??= 'The checked file is no longer available. Please upload it again.';
            }
        }

        $kindLabel = ucfirst($this->kind);

        return view('livewire.submission.upload.uploader', [
            'kindLabel' => $kindLabel,
            'notReady' => $this->notReady(),
            'meta' => $meta,
            'outcome' => $meta ? Committer::outcome($meta['combos'] ?? [], $this->mode) : null,
            'columns' => SubmissionTemplate::columnHints($this->kind),
            'maxMb' => ExcelUploadGuard::MAX_KB / 1024,
            'maxRows' => Analyzer::MAX_ROWS,
            'percent' => ($meta && (int)$meta['ok'] > 0) ? min(100, (int)floor($this->processed / (int)$meta['ok'] * 100)) : 0,
            'backUrl' => route('submission.' . ($this->notReady() ? 'article' : $this->kind) . '.index'),
        ]);
    }

    // ------------------------------------------------------------------ helpers

    private function notReady(): bool
    {
        return $this->kind === 'project' && !EnsureProjectSubmissionsReady::isReady();
    }

    private function staging(): ?Staging
    {
        return $this->token ? Staging::find($this->token, Auth::id()) : null;
    }

    private function meta(): ?array
    {
        return $this->staging()?->meta();
    }

    private function discardTemporaryFile(): void
    {
        try {
            $this->file?->delete();
        } catch (Throwable) {
            // Livewire removes stale temporary uploads itself
        }

        $this->file = null;
    }

    /** Log the real cause with a reference, and return a message that is safe to show. */
    private function logged(string $what, Throwable $e, string $message): string
    {
        $ref = strtoupper(Str::random(8));

        Log::error("{$what} [{$ref}]", [
            'kind' => $this->kind,
            'user' => Auth::id(),
            'exception' => $e,
        ]);

        return "{$message} Reference: {$ref}. If it keeps happening, send this reference to the system administrator.";
    }
}
