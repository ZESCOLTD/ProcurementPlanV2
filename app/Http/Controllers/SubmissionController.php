<?php

namespace App\Http\Controllers;

use App\Imports\SubmissionAccountBasedImport;
use App\Imports\SubmissionImport;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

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

    public function ArticleImportView()
    {
        return view('submission.article.upload.show');
    }

    public function ArticleImport()
    {
        ini_set('max_execution_time', 0); // 0 = Unlimited
        ini_set('upload_max_filesize', 0); // 0 = Unlimited
        ini_set('post_max_size', 0); // 0 = Unlimited
        ini_set('memory_limit', '2G'); // 0 = Unlimited
        ini_set('max_input_time', 0); // 0 = Unlimited
        ini_set('xdebug.max_nesting_level', 1000);

        $file = request()->file('file');

        $import = new SubmissionImport();
        $import->import($file);

//        dd($import->errors());
//        dd($import->failures());

        if ($import->failures()->isNotEmpty()) {
            return back()->withFailures($import->failures());
        }

        //return back()
        return Redirect::route('submission.article.upload.show')
            ->with('message', 'Procurement Plan Article excel uploaded successfully');
    }

    public function AccountImportView()
    {
        return view('submission.account.upload.show');
    }

    public function AccountImport()
    {
        ini_set('max_execution_time', 0); // 0 = Unlimited
        ini_set('upload_max_filesize', 0); // 0 = Unlimited
        ini_set('post_max_size', 0); // 0 = Unlimited
        ini_set('memory_limit', '2G'); // 0 = Unlimited
        ini_set('max_input_time', 0); // 0 = Unlimited
        ini_set('xdebug.max_nesting_level', 1000);

        $file = request()->file('file');

        $import = new SubmissionAccountBasedImport();
        $import->import($file);

//        dd($import->errors());
//        dd($import->failures());

        if ($import->failures()->isNotEmpty()) {
            return back()->withFailures($import->failures());
        }

        //return back()
        return Redirect::route('submission.account.upload.show')
            ->with('message', 'Procurement Plan Account excel uploaded successfully');
    }
}
