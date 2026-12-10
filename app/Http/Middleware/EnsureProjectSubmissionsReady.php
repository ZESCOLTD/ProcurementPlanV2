<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Project submissions need the submissions.project_code column. Until the migration has been
 * run on this database, show what to do instead of a raw "invalid identifier" database error.
 */
class EnsureProjectSubmissionsReady
{
    public function handle(Request $request, Closure $next)
    {
        if (!self::isReady()) {
            // An upload attempt goes back to the upload page with the reason, not to a bare error page.
            if (!$request->isMethod('GET')) {
                return redirect()->route('submission.project.upload.show')->withErrors([
                    'file' => 'Project submissions are not set up on this database yet. Ask the system administrator to run "php artisan migrate", then upload again. Nothing was saved.',
                ]);
            }

            return response()->view('submission.project.not-ready', [], 503);
        }

        return $next($request);
    }

    public static function isReady(): bool
    {
        // Only a positive answer is cached, so the page works as soon as the migration has run.
        if (Cache::get('submissions_has_project_code') === true) {
            return true;
        }

        try {
            $ready = Schema::hasColumn('submissions', 'project_code');
        } catch (Throwable) {
            return false;
        }

        if ($ready) {
            Cache::put('submissions_has_project_code', true, now()->addHours(12));
        }

        return $ready;
    }
}
