<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Throwable;

/**
 * Shared, fail-safe import runner for controllers.
 */
trait RunsSafeExcelImport
{
    /**
     * Validate the file, run the import in ONE transaction (all rows or nothing),
     * and convert every failure into a message the user can act on.
     *
     * @param  object    $import            Import class using Importable + SkipsFailures
     * @param  string[]  $requiredHeadings
     */
    protected function runImport(?UploadedFile $file, object $import, array $requiredHeadings, string $successRoute, string $successMessage): RedirectResponse
    {
        try {
            ExcelUploadGuard::check($file, $requiredHeadings);

            DB::transaction(function () use ($file, $import) {
                $import->import($file);

                // Rows skipped with failures must not leave a half-imported file behind.
                if ($import->failures()->isNotEmpty()) {
                    throw new ExcelValidationException(
                        ValidationException::withMessages([]),
                        $import->failures()->all()
                    );
                }
            });

        } catch (ExcelValidationException $e) {
            // Row-level problems: show the Row / Column / Error table. Nothing was saved.
            return back()->withFailures($e->failures());
        } catch (ValidationException $e) {
            // File-level problems (wrong type, missing columns, ...)
            return back()->withErrors($e->errors());
        } catch (Throwable $e) {
            $ref = strtoupper(Str::random(8));

            Log::error("Excel import failed [{$ref}]", [
                'file' => $file?->getClientOriginalName(),
                'import' => get_class($import),
                'user' => auth()->id(),
                'exception' => $e,
            ]);

            return back()->withErrors([
                'file' => "The import failed and NO data was saved. Reference: {$ref}."
                    . ' Please check the file against the template and try again; if it keeps failing, send this reference and the file to the system administrator.',
            ]);
        }

        return redirect()->route($successRoute)->with('message', $successMessage);
    }
}
