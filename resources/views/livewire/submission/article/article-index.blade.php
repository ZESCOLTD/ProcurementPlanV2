<div>
    @if ($message = Session::get('message'))
        <div class="alert alert-success alert-dismissible" role="status">
            {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Dismiss message">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <x-submission-index kind="article" title="Articles" code-label="Article code"
                        :dataset="$dataset" :budget-total="$budgetTotal" :has-search-filters="$hasSearchFilters"
                        :filter-counts="$filterCounts" :filters-too-long="$filtersTooLong" :sort-options="$sortOptions" :directorates="$directorateOptions"
                        :classification="['Group' => $codeGroup, 'Subgroup' => $codeSubGroup, 'Class' => $codeClass]"
                        upload-route="submission.article.upload.show"
                        edit-route="submission.article.edit"
                        template-route="submission.article.upload.template">
        <x-slot:actions>
            <button type="button" class="btn btn-outline-secondary mr-2 mb-2"
                    wire:click="download" wire:loading.attr="disabled" wire:target="download">
                <i class="fas fa-file-download mr-1" wire:loading.remove wire:target="download" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="download">Download Excel</span>
                <span wire:loading wire:target="download">Downloading…</span>
            </button>

            <x-submission-import-menu kind="article" />

            <a class="btn btn-success mb-2" href="{{ route('submission.article.create') }}">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add article
            </a>
        </x-slot:actions>
    </x-submission-index>
</div>
