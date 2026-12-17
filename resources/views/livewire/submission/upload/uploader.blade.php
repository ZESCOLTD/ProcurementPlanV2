@php
    $money = fn ($value) => number_format((float) $value, 2);
    $count = fn ($value) => number_format((int) $value);
    $typeBadges = ['article' => 'badge-primary', 'account' => 'badge-info', 'project' => 'badge-warning'];
@endphp

<div x-data="{
        pct: 0,
        dragging: false,
        driving: false,
        lost: false,
        clientProblem: null,
        maxBytes: {{ (int) ($maxMb * 1048576) }},
        humanSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        },
        problemWith(file) {
            if (!/\.xlsx$/i.test(file.name)) return 'Only Excel Workbook (.xlsx) files are accepted. In Excel use File > Save As > Excel Workbook (*.xlsx).';
            if (file.size === 0) return 'This file is empty (0 KB). Please check it and choose another file.';
            if (file.size > this.maxBytes) return 'This file is ' + this.humanSize(file.size) + '. The maximum is {{ $maxMb }} MB. Please split it into smaller files.';
            return null;
        },
        guard(event) {
            const file = event.target.files[0];
            if (!file) return;
            const problem = this.problemWith(file);
            this.clientProblem = problem;
            if (problem) {
                event.stopImmediatePropagation();
                event.target.value = '';
            }
        },
        drop(event) {
            if (event.dataTransfer.files.length) {
                $refs.file.files = event.dataTransfer.files;
                $refs.file.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
        async drive() {
            if (this.driving) return;
            this.driving = true;
            this.lost = false;
            try {
                let more = true;
                while (more) { more = await $wire.step(); }
            } catch (error) {
                console.error(error);
                this.lost = true;
            } finally {
                this.driving = false;
            }
        }
    }"
     x-on:upload-drive.window="drive()"
     x-on:livewire-upload-start="pct = 0; clientProblem = null"
     x-on:livewire-upload-progress="pct = $event.detail.progress"
     x-on:livewire-upload-finish="pct = 100"
     x-on:livewire-upload-error="clientProblem = 'The file did not reach the server. It may be larger than the server allows, or the connection dropped. Please try again.'"
     x-on:beforeunload.window="if (driving) { $event.preventDefault(); $event.returnValue = ''; }">

    <div class="row">
        <div class="col-xl-10">
            <div class="card">
                <div class="card-header">
                    <a class="btn btn-outline-success float-right" href="{{ $backUrl }}">
                        <i class="fa fa-backward"></i> Back
                    </a>
                    <h4 class="title mb-0">Upload Procurement Plan</h4>
                </div>

                <div class="card-body">

                        {{-- Problems with the file itself --}}
                        @if ($problem)
                            <div class="alert alert-danger" role="alert">
                                <strong><i class="fa fa-exclamation-triangle"></i> {{ $stage === 'failed' ? 'Saving stopped.' : 'The file could not be used.' }}</strong>
                                <div>{{ $problem }}</div>
                                @if ($stage === 'choose')
                                    <hr>
                                    <small>Nothing was saved. Fix the problem and upload the file again.</small>
                                @endif
                            </div>
                        @endif

                        {{-- ============================== CHOOSE ============================== --}}
                        @if ($stage === 'choose')
                            <div class="alert alert-success py-2" role="status">
                                <i class="far fa-calendar-alt"></i>
                                Every row will be saved to <strong>{{ $planLabel }}</strong>, the plan selected in the top bar.
                                To use another plan, choose it in the top bar before you pick the file.
                            </div>

                            <h5 class="mb-3">How it works</h5>
                            <ol class="pl-3">
                                <li>Download the template and fill in your data from row 2 downwards. <strong>Always use the latest template.</strong></li>
                                <li>One file can hold <strong>articles, accounts and projects</strong>: set <strong>ITEM TYPE</strong> on each row and put the matching code in <strong>CODE</strong>.</li>
                                <li>Save it as an <strong>Excel Workbook (.xlsx)</strong> with no password. Set the access rights (sensitivity) to <strong>ZESCO Confidential External</strong>.</li>
                                <li>Choose the file. Every row is checked, and <strong>nothing is saved yet</strong>.</li>
                                <li>Review the preview, fix any rows with errors, then upload the rows that are ready.</li>
                            </ol>

                            <a href="{{ route('submission.upload.template') }}" class="btn btn-outline-success mb-3">
                                <i class="fa fa-download"></i> Download Template
                            </a>

                            <details class="mb-4">
                                <summary class="text-bold" style="cursor: pointer;">Required columns and formats</summary>
                                <table class="table table-sm mt-2">
                                    <tbody>
                                    @foreach ($columns as $heading => $info)
                                        <tr>
                                            <td class="text-nowrap font-weight-bold" style="width: 230px;">{{ $heading }}</td>
                                            <td>{{ $info['required'] ? '' : 'Optional. ' }}{{ $info['hint'] }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                <p class="text-muted small mb-0">
                                    Dates: use <code>DD/MM/YYYY</code> (e.g. 01/01/{{ now()->format('Y') }}) or
                                    <code>D Month YYYY</code> (e.g. 1 January {{ now()->format('Y') }}).
                                    Up to {{ $count($maxRows) }} rows per file.
                                </p>
                            </details>

                            <div x-show="clientProblem" style="display: none;" class="alert alert-danger py-2" role="alert" x-text="clientProblem"></div>

                            <label for="upload-file" class="d-block text-center p-4 mb-2"
                                   style="border: 2px dashed #adb5bd; border-radius: .5rem; cursor: pointer;"
                                   :style="dragging ? 'background: #f1f8f4; border-color: #28a745;' : ''"
                                   x-on:dragover.prevent="dragging = true"
                                   x-on:dragleave.prevent="dragging = false"
                                   x-on:drop.prevent="dragging = false; drop($event)">
                                <i class="fa fa-file-excel fa-2x text-success d-block mb-2"></i>
                                <span>Click to choose a file, or drag and drop it here</span><br>
                                <small class="text-muted">.xlsx only, up to {{ $maxMb }} MB</small>
                                <input id="upload-file" type="file" accept=".xlsx" class="d-none"
                                       wire:model="file" x-ref="file" x-on:change.capture="guard($event)">
                            </label>

                            <div wire:loading.block wire:target="file" style="display: none;" class="mt-3" role="status">
                                <div class="progress" style="height: 1.4rem;">
                                    <div class="progress-bar bg-success progress-bar-striped progress-bar-animated"
                                         :style="'width: ' + pct + '%'" x-text="pct + '%'"></div>
                                </div>
                                <div class="small text-muted mt-1">
                                    <span x-show="pct < 100">Sending your file to the server...</span>
                                    <span x-show="pct >= 100" style="display: none;">
                                        <i class="fa fa-spinner fa-spin"></i> Checking every row. This can take a little while for big files.
                                    </span>
                                </div>
                            </div>
                        @endif

                        {{-- ============================== CHECKED ============================== --}}
                        @if ($stage === 'checked' && $meta)
                            @php
                                $ready = (int) $meta['ok'];
                                $bad = (int) $meta['bad'];
                                $dupSaved = (int) $meta['dup_db'];
                                $dupFile = (int) $meta['dup_file'];
                                $hasDuplicates = $dupSaved > 0 || $dupFile > 0;
                                $sendCount = $outcome['insert'] + $outcome['update'];
                            @endphp

                            <p class="text-muted mb-3">
                                <i class="fa fa-file-excel text-success"></i>
                                <strong>{{ $meta['file'] }}</strong> &middot; checked just now. <strong>Nothing has been saved yet.</strong>
                                @if (filled($meta['budget_year'] ?? null))
                                    <br>
                                    <i class="far fa-calendar-alt text-success"></i>
                                    These items will be saved to <strong>{{ $planLabel }}</strong>{{ filled($meta['year'] ?? null) ? ' (annual tag ' . $meta['year'] . ')' : '' }}.
                                    To use another plan, change it in the top bar and upload the file again.
                                @endif
                            </p>

                            @if (!empty($meta['unchecked']))
                                <div class="alert alert-warning">
                                    <i class="fa fa-exclamation-triangle"></i>
                                    The reference data could not be reached, so these codes were <strong>not verified</strong>:
                                    <strong>{{ implode(', ', $meta['unchecked']) }}</strong>.
                                    Names and article details are left blank or taken from your file. Make sure the codes are correct before you upload.
                                </div>
                            @endif

                            <div class="row text-center mb-3">
                                <div class="col-6 col-md-3 mb-2">
                                    <div class="border rounded p-2 h-100">
                                        <div class="h3 mb-0">{{ $count($meta['rows']) }}</div>
                                        <div class="text-muted small">Rows in your file</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3 mb-2">
                                    <div class="border border-success rounded p-2 h-100">
                                        <div class="h3 mb-0 text-success">{{ $count($ready) }}</div>
                                        <div class="text-muted small">Ready to upload</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3 mb-2">
                                    <div class="border {{ $bad ? 'border-danger' : '' }} rounded p-2 h-100">
                                        <div class="h3 mb-0 {{ $bad ? 'text-danger' : '' }}">{{ $count($bad) }}</div>
                                        <div class="text-muted small">With errors</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3 mb-2">
                                    <div class="border {{ $hasDuplicates ? 'border-warning' : '' }} rounded p-2 h-100">
                                        <div class="h3 mb-0">{{ $count($dupSaved + $dupFile) }}</div>
                                        <div class="text-muted small">Duplicates</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Errors --}}
                            @if ($bad > 0)
                                <div class="alert alert-danger" role="alert">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between">
                                        <div class="mr-3">
                                            <strong><i class="fa fa-exclamation-triangle"></i>
                                                {{ $count($bad) }} {{ Str::plural('row', $bad) }} with errors will <u>not</u> be uploaded.</strong>
                                            <div>Download them, fix the highlighted cells, and upload that file again. Rows already uploaded will be treated as duplicates.</div>
                                        </div>
                                        <a href="{{ route('submission.upload.errors', $token) }}" class="btn btn-danger my-1">
                                            <i class="fa fa-download"></i> Download rows with errors (.xlsx)
                                        </a>
                                    </div>
                                    @if (!empty($meta['problems']))
                                        <div class="mt-2">
                                            Most common problems:
                                            @foreach (array_slice($meta['problems'], 0, 6, true) as $column => $rows)
                                                <span class="badge badge-light border mr-1">{{ $column }} &middot; {{ $count($rows) }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="table-responsive mb-3" style="max-height: 340px; overflow-y: auto;" tabindex="0">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead class="thead-light" style="position: sticky; top: 0;">
                                        <tr>
                                            <th style="width: 80px;">Excel row</th>
                                            <th>What is wrong</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach ($meta['error_preview'] as $row)
                                            <tr wire:key="error-{{ $row['n'] }}">
                                                <td class="font-weight-bold text-nowrap">{{ $row['n'] }}</td>
                                                <td>
                                                    @foreach ($row['e'] as $error)
                                                        <div>
                                                            <span class="badge badge-danger">{{ $error['c'] }}</span>
                                                            {{ $error['m'] }}
                                                            @if (($error['v'] ?? '') !== '')
                                                                <span class="text-muted">(your value: {{ $error['v'] }})</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @if ($bad > count($meta['error_preview']))
                                    <p class="text-muted small">Showing the first {{ count($meta['error_preview']) }} of {{ $count($bad) }} rows. The download has all of them.</p>
                                @endif
                            @endif

                            @if ($ready === 0)
                                <div class="alert alert-warning mb-0" role="alert">
                                    None of the rows are ready to upload. Fix the errors above and choose the file again.
                                </div>
                            @else
                                {{-- Duplicates --}}
                                @if ($hasDuplicates)
                                    <div class="card card-outline card-warning mb-3">
                                        <div class="card-header">
                                            <strong><i class="fa fa-clone"></i> Duplicates found</strong>
                                        </div>
                                        <div class="card-body">
                                            <p class="mb-2">
                                                A duplicate is a row with the same <strong>Item Type, BU Code, CC Code, Code and Budget Amount</strong>
                                                as a record already saved for {{ $planLabel }}@if ($dupFile > 0), or as another row in your file @endif.
                                                @if ($dupSaved > 0) <strong>{{ $count($dupSaved) }}</strong> already {{ $dupSaved === 1 ? 'exists' : 'exist' }}. @endif
                                                @if ($dupFile > 0) <strong>{{ $count($dupFile) }}</strong> {{ $dupFile === 1 ? 'is a repeat' : 'are repeats' }} inside the file. @endif
                                                What should happen to them?
                                            </p>

                                            @foreach ([
                                                'overwrite' => ['Overwrite', 'Update the existing record with the values in your file. If a row appears more than once in the file, the last one is used. Recommended.'],
                                                'skip' => ['Skip', 'Keep the existing records as they are and leave these rows out. If a row appears more than once in the file, the first one is used.'],
                                                'new' => ['Create new records', 'Save every row as a new record, even if the same item already exists. You may end up with the same item twice.'],
                                            ] as $value => [$title, $help])
                                                <div class="custom-control custom-radio mb-2">
                                                    <input type="radio" class="custom-control-input" id="mode-{{ $value }}" value="{{ $value }}" wire:model.live="mode">
                                                    <label class="custom-control-label font-weight-normal" for="mode-{{ $value }}">
                                                        <strong>{{ $title }}</strong> <span class="text-muted">&ndash; {{ $help }}</span>
                                                    </label>
                                                </div>
                                            @endforeach

                                            <div class="table-responsive mt-3" style="max-height: 260px; overflow-y: auto;" tabindex="0">
                                                <table class="table table-sm table-bordered mb-0">
                                                    <thead class="thead-light" style="position: sticky; top: 0;">
                                                    <tr>
                                                        <th style="width: 80px;">Excel row</th>
                                                        <th>Type</th>
                                                        <th>Code</th>
                                                        <th>BU</th>
                                                        <th>CC</th>
                                                        <th class="text-right">Budget (ZMW)</th>
                                                        <th>Why it is a duplicate</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    @foreach ($meta['duplicate_preview'] as $row)
                                                        <tr wire:key="dup-{{ $row['n'] }}">
                                                            <td>{{ $row['n'] }}</td>
                                                            <td><span class="badge {{ $typeBadges[$row['kind'] ?? ''] ?? 'badge-light' }}">{{ ucfirst($row['kind'] ?? '') }}</span></td>
                                                            <td>{{ $row['code'] }}</td>
                                                            <td>{{ $row['bu'] }}</td>
                                                            <td>{{ $row['cc'] }}</td>
                                                            <td class="text-right">{{ $money($row['budget']) }}</td>
                                                            <td>
                                                                @if ($row['state'] === 'saved')
                                                                    <span class="badge badge-warning">Already saved</span> record #{{ $row['db'] }}
                                                                @else
                                                                    <span class="badge badge-secondary">Repeated in your file</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                            @if ($dupSaved + $dupFile > count($meta['duplicate_preview']))
                                                <p class="text-muted small mb-0 mt-1">Showing the first {{ count($meta['duplicate_preview']) }}.</p>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                {{-- Preview --}}
                                <h5 class="mb-2">Preview of rows ready to upload</h5>
                                <div class="table-responsive mb-1" style="max-height: 320px; overflow-y: auto;" tabindex="0">
                                    <table class="table table-sm table-striped table-bordered mb-0">
                                        <thead class="thead-light" style="position: sticky; top: 0;">
                                        <tr>
                                            <th style="width: 80px;">Excel row</th>
                                            <th>Type</th>
                                            <th>Description</th>
                                            <th>Code</th>
                                            <th>BU</th>
                                            <th>CC</th>
                                            <th class="text-right">Budget (ZMW)</th>
                                            <th>Status</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach ($meta['ready_preview'] as $row)
                                            <tr wire:key="ready-{{ $row['n'] }}">
                                                <td>{{ $row['n'] }}</td>
                                                <td><span class="badge {{ $typeBadges[$row['kind'] ?? ''] ?? 'badge-light' }}">{{ ucfirst($row['kind'] ?? '') }}</span></td>
                                                <td>{{ $row['description'] }}</td>
                                                <td>{{ $row['code'] }}</td>
                                                <td>{{ $row['bu'] }}</td>
                                                <td>{{ $row['cc'] }}</td>
                                                <td class="text-right">{{ $money($row['budget']) }}</td>
                                                <td>
                                                    @if ($row['state'] === 'saved')
                                                        <span class="badge badge-warning">Already saved</span>
                                                    @elseif ($row['state'] === 'repeat')
                                                        <span class="badge badge-secondary">Repeat</span>
                                                    @else
                                                        <span class="badge badge-success">New</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <p class="text-muted small">
                                    Showing the first {{ count($meta['ready_preview']) }} of {{ $count($ready) }} ready rows.
                                    Total budget of ready rows: <strong>ZMW {{ $money($meta['budget_ok']) }}</strong>.
                                    @if (!empty($meta['kinds']))
                                        Of these:
                                        @foreach ($meta['kinds'] as $kindKey => $kindRows)
                                            <span class="badge {{ $typeBadges[$kindKey] ?? 'badge-light' }}">{{ $count($kindRows) }} {{ \Illuminate\Support\Str::plural($kindKey, $kindRows) }}</span>
                                        @endforeach
                                    @endif
                                </p>

                                <div class="alert alert-success" role="status">
                                    <i class="fa fa-info-circle"></i>
                                    This will
                                    <strong>add {{ $count($outcome['insert']) }}</strong>@if ($outcome['update'] > 0),
                                    <strong>update {{ $count($outcome['update']) }}</strong>@endif @if ($outcome['skip'] > 0)
                                    and <strong>skip {{ $count($outcome['skip']) }}</strong>@endif
                                    {{ Str::plural('record', $outcome['insert']) }}.
                                    @if ($bad > 0) The {{ $count($bad) }} rows with errors are not included. @endif
                                </div>
                            @endif

                            <div class="d-flex justify-content-end mt-3">
                                <button type="button" class="btn btn-outline-secondary mr-2" wire:click="another"
                                        wire:confirm="Discard this check and choose a different file? Nothing has been saved.">
                                    Choose a different file
                                </button>
                                @if ($ready > 0)
                                    <button type="button" class="btn btn-success" wire:click="start" wire:loading.attr="disabled" wire:target="start">
                                        <i class="fa fa-upload"></i>
                                        Upload {{ $count($sendCount) }} {{ Str::plural('row', $sendCount) }}
                                    </button>
                                @endif
                            </div>
                        @endif

                        {{-- ============================== SAVING / FAILED ============================== --}}
                        @if (in_array($stage, ['saving', 'failed'], true) && $meta)
                            <h5 class="mb-3">{{ $stage === 'failed' ? 'Saving stopped' : 'Saving your rows' }}</h5>

                            <div class="progress" style="height: 1.6rem;" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Rows saved">
                                <div class="progress-bar {{ $stage === 'failed' ? 'bg-danger' : 'bg-success progress-bar-striped progress-bar-animated' }}"
                                     style="width: {{ max($percent, 2) }}%">{{ $percent }}%</div>
                            </div>
                            <p class="mt-2 mb-1" role="status">
                                {{ $count($processed) }} of {{ $count($meta['ok']) }} rows handled
                                &middot; {{ $count($tally['inserted']) }} added, {{ $count($tally['updated']) }} updated, {{ $count($tally['skipped']) }} skipped
                            </p>

                            @if ($stage === 'saving')
                                <p class="text-muted small mb-0">Please keep this page open until it finishes.</p>

                                <div x-show="lost" style="display: none;" class="alert alert-warning mt-3 mb-0" role="alert">
                                    <strong>The connection to the server was interrupted.</strong>
                                    Rows already saved stay saved.
                                    <button type="button" class="btn btn-warning btn-sm ml-2" x-on:click="drive()">Continue saving</button>
                                </div>
                            @else
                                <div class="mt-3">
                                    <button type="button" class="btn btn-warning" wire:click="resume">
                                        <i class="fa fa-redo"></i> Resume from where it stopped
                                    </button>
                                </div>
                            @endif
                        @endif

                        {{-- ============================== DONE ============================== --}}
                        @if ($stage === 'done' && $meta)
                            @php $bad = (int) $meta['bad']; @endphp

                            <div class="text-center py-3">
                                <i class="fa fa-check-circle fa-3x text-success mb-2"></i>
                                <h4>Upload complete</h4>
                                <p class="mb-1">
                                    <strong>{{ $count($tally['inserted']) }}</strong> added,
                                    <strong>{{ $count($tally['updated']) }}</strong> updated,
                                    <strong>{{ $count($tally['skipped']) }}</strong> skipped as duplicates.
                                </p>
                            </div>

                            @if ($bad > 0)
                                <div class="alert alert-warning" role="alert">
                                    <strong>{{ $count($bad) }} {{ Str::plural('row', $bad) }} had errors and {{ $bad === 1 ? 'was' : 'were' }} not uploaded.</strong>
                                    Download {{ $bad === 1 ? 'it' : 'them' }}, fix the highlighted cells and upload that file.
                                    <div class="mt-2">
                                        <a href="{{ route('submission.upload.errors', $token) }}" class="btn btn-warning">
                                            <i class="fa fa-download"></i> Download rows with errors (.xlsx)
                                        </a>
                                    </div>
                                </div>
                            @endif

                            <div class="d-flex justify-content-center">
                                <button type="button" class="btn btn-outline-secondary mr-2" wire:click="another">Upload another file</button>
                                <a href="{{ $backUrl }}" class="btn btn-success">View submissions</a>
                            </div>
                        @endif

                </div>
            </div>
        </div>
    </div>
</div>
