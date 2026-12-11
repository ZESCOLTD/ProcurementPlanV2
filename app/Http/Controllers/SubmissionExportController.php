<?php

namespace App\Http\Controllers;

use App\Support\AggregationExporter;
use App\Support\ExportTicket;
use App\Support\ScheduleExporter;
use App\Support\SubmissionExporter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sends the Excel file of a list page. The page parks what it is showing (see ExportTicket) and
 * sends the browser here, so only the person who asked for the file can download it, and only for
 * a few minutes. The same address serves every list: submissions, aggregations and schedules.
 */
class SubmissionExportController extends Controller
{
    public function download(string $token): BinaryFileResponse
    {
        $payload = ExportTicket::claim($token);

        abort_if($payload === null, 404, 'This download link has expired. Export again from the list.');

        // A large list takes a while to read; the file itself is written in small steps.
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        [$path, $name] = match ($payload['kind'] ?? '') {
            'aggregation' => AggregationExporter::run($payload),
            'schedule' => ScheduleExporter::run($payload),
            default => SubmissionExporter::run($payload),
        };

        return response()
            ->download($path, $name, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ])
            ->deleteFileAfterSend(true);
    }
}
