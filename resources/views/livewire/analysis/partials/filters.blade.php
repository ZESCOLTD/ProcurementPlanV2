{{-- Search, directorate and severity filters of the analysis lists. Needs: $directorateOptions, $hasFilters, $showSeverity --}}
<div class="card shadow-sm mb-3">
    <div class="card-body py-3">
        <div class="row align-items-end">
            <div class="col-sm-6 col-lg-4 mb-2">
                <label class="mb-1" for="analysis-search">Search</label>
                <input id="analysis-search" type="search" class="form-control" autocomplete="off"
                       placeholder="Code, description, business unit, uploader" wire:model.live.debounce.500ms="search">
            </div>
            <div class="col-sm-6 col-lg-3 mb-2">
                <label class="mb-1" for="analysis-directorate">Directorate</label>
                <select id="analysis-directorate" class="form-control" wire:model.live="directorate">
                    <option value="">All directorates</option>
                    @foreach ($directorateOptions as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($showSeverity)
                <div class="col-sm-6 col-lg-2 mb-2">
                    <label class="mb-1" for="analysis-severity">Severity</label>
                    <select id="analysis-severity" class="form-control" wire:model.live="severity">
                        <option value="">All</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
            @endif
            <div class="col-sm-6 col-lg-auto mb-2">
                <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters" @disabled(!$hasFilters)>Clear filters</button>
            </div>
        </div>
    </div>
</div>
