<div>
    @if ($message = Session::get('message'))
        <div class="alert alert-success alert-dismissible" role="status">
            {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Dismiss message">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <x-submission-index kind="account" title="Accounts" code-label="Account code"
                        :dataset="$dataset" :budget-total="$budgetTotal" :has-search-filters="$hasSearchFilters"
                        edit-route="submission.account.edit">
        <x-slot:actions>
            <div class="dropdown mr-2 mb-2">
                <button type="button" class="btn btn-outline-secondary dropdown-toggle" id="account-import-menu"
                        data-toggle="dropdown" aria-expanded="false">
                    Import Excel
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="account-import-menu">
                    <a class="dropdown-item" href="{{ route('submission.account.upload.show') }}">Upload accounts</a>
                    <a class="dropdown-item" href="{{ route('submission.article.upload.show') }}">Upload articles</a>
                </div>
            </div>

            <a class="btn btn-success mb-2" href="{{ route('submission.account.create') }}">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add account
            </a>
        </x-slot:actions>
    </x-submission-index>
</div>
