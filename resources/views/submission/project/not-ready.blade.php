@extends('layouts.master')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card card-outline card-warning">
                <div class="card-header">
                    <h4 class="card-title mb-0">Project submissions are not set up on this database yet</h4>
                </div>
                <div class="card-body">
                    <p>
                        Project based submissions need a new <code>project_code</code> column on the
                        <code>submissions</code> table. It has not been added to this database yet.
                    </p>
                    <p class="mb-1">Ask the system administrator to run this once on the server:</p>
                    <pre class="bg-light border rounded p-2 mb-3"><code>php artisan migrate</code></pre>
                    <p class="text-muted small mb-0">
                        It only adds one empty column; existing article and account submissions are not changed.
                        This page works as soon as the migration has run.
                    </p>
                </div>
                <div class="card-footer">
                    <a class="btn btn-outline-secondary" href="{{ route('submission.article.index') }}">
                        <i class="fa fa-arrow-left"></i> Back to articles
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
