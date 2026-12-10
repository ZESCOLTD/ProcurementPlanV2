<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Support\SubmissionTemplate;
use App\Support\SubmissionUpload\ErrorWorkbook;
use App\Support\SubmissionUpload\Staging;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function index()
    {

    }

    public function create()
    {
    }

    public function store(Request $request)
    {
    }

    public function show(Submission $submission)
    {
    }

    public function edit(Submission $submission)
    {
    }

    public function update(Request $request, Submission $submission)
    {
    }

    public function destroy(Submission $submission)
    {
    }

    // The upload pages themselves are the Livewire component App\Http\Livewire\Submission\Upload\Uploader

    public function ArticleImportView()
    {
        return view('submission.article.upload.show');
    }

    public function AccountImportView()
    {
        return view('submission.account.upload.show');
    }

    public function ProjectImportView()
    {
        return view('submission.project.upload.show');
    }

    public function ArticleTemplate()
    {
        return $this->downloadTemplate('article');
    }

    public function AccountTemplate()
    {
        return $this->downloadTemplate('account');
    }

    public function ProjectTemplate()
    {
        return $this->downloadTemplate('project');
    }

    /**
     * Generated on every request, so it always matches the current import rules.
     */
    private function downloadTemplate(string $kind): StreamedResponse
    {
        $spreadsheet = SubmissionTemplate::make($kind, SubmissionTemplate::reference());

        return response()->streamDownload(function () use ($spreadsheet) {
            (new XlsxWriter($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, SubmissionTemplate::fileName($kind), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * The rows of an upload that failed the checks, laid out like the template so they can be
     * corrected and uploaded again. Only the person who uploaded the file can download it.
     */
    public function UploadErrors(string $token): StreamedResponse
    {
        ini_set('memory_limit', '1G');

        $staging = Staging::find($token, auth()->id());
        abort_unless($staging && $staging->has('errors.jsonl'), 404, 'This list of rows is no longer available. Please upload the file again.');

        $kind = $staging->meta()['kind'] ?? null;
        abort_unless(in_array($kind, SubmissionTemplate::KINDS, true), 404);

        $spreadsheet = ErrorWorkbook::build($kind, $staging, SubmissionTemplate::reference());

        return response()->streamDownload(function () use ($spreadsheet) {
            (new XlsxWriter($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, ErrorWorkbook::fileName($kind), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }
}
