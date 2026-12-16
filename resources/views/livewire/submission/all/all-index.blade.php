<div>
    @if ($message = Session::get('message'))
        <div class="alert alert-success alert-dismissible" role="status">
            {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Dismiss message">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <x-submission-index kind="all" title="All submissions" code-label="Code"
                        :dataset="$dataset" :budget-total="$budgetTotal" :has-search-filters="$hasSearchFilters"
                        :filter-counts="$filterCounts" :filters-too-long="$filtersTooLong" :sort-options="$sortOptions" :directorates="$directorateOptions"
                        :types="$types"
                        edit-route="per-row">
        <x-slot:actions>
            <button type="button" class="btn btn-outline-secondary mr-2 mb-2"
                    wire:click="download" wire:loading.attr="disabled" wire:target="download">
                <i class="fas fa-file-download mr-1" wire:loading.remove wire:target="download" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="download">Download Excel</span>
                <span wire:loading wire:target="download">Downloading…</span>
            </button>

            <x-submission-import-menu kind="article" />

            <div class="dropdown mb-2">
                <button type="button" class="btn btn-success dropdown-toggle" id="all-add-menu"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="all-add-menu">
                    @foreach ($types as $type => $label)
                        <a class="dropdown-item" href="{{ route('submission.' . $type . '.create') }}">
                            Add {{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::singular($label)) }}
                        </a>
                    @endforeach
                </div>
            </div>
        </x-slot:actions>
    </x-submission-index>
</div>
