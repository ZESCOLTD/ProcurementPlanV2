{{--
    Shared Excel upload UI for the Procurement Plan imports.

    Expects:
      $title      string   Page heading
      $action     string   POST url
      $template   string   Template download url
      $backUrl    string   Back / cancel url
      $columns    array    [ 'Column heading' => 'Hint', ... ]
--}}
@php
    $maxMb = \App\Support\ExcelUploadGuard::MAX_KB / 1024;
    $failures = collect(session('failures', []));
    $failedRows = $failures->map(fn ($f) => $f->row())->unique()->count();
    $maxShown = 200;
@endphp

<div class="row">
    <div class="col-lg-10 col-xl-8">

        @if ($message = session('message'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa fa-check-circle"></i> {{ $message }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <a class="btn btn-outline-success float-right" href="{{ $backUrl }}">
                    <i class="fa fa-backward"></i> Back
                </a>
                <h4 class="title mb-0">{{ $title }}</h4>
            </div>

            <div class="card-body">

                {{-- File-level problems (wrong type, missing columns, corrupt file...) --}}
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <strong><i class="fa fa-exclamation-triangle"></i> The file could not be imported.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <hr>
                        <small>Nothing was saved. Fix the problem and upload the file again.</small>
                    </div>
                @endif

                {{-- Row-level problems --}}
                @if ($failures->isNotEmpty())
                    <div class="alert alert-danger" role="alert">
                        <strong><i class="fa fa-exclamation-triangle"></i>
                            {{ $failures->count() }} {{ \Illuminate\Support\Str::plural('problem', $failures->count()) }}
                            found in {{ $failedRows }} {{ \Illuminate\Support\Str::plural('row', $failedRows) }}.
                        </strong>
                        <div>Nothing was saved. Correct the rows below in your Excel file, then upload it again.
                            Row numbers match the row numbers in Excel.</div>
                    </div>

                    <div class="table-responsive mb-3" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-sm table-bordered table-striped mb-0">
                            <thead class="thead-light" style="position: sticky; top: 0;">
                            <tr>
                                <th style="width: 70px;">Excel row</th>
                                <th style="width: 200px;">Column</th>
                                <th>What is wrong</th>
                                <th style="width: 180px;">Value in file</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($failures->sortBy(fn ($f) => $f->row())->take($maxShown) as $failure)
                                @php
                                    $value = $failure->values()[$failure->attribute()] ?? '';
                                    $value = is_scalar($value) || $value === null ? (string) $value : json_encode($value);
                                @endphp
                                <tr>
                                    <td class="text-nowrap font-weight-bold">{{ $failure->row() }}</td>
                                    <td>{{ \Illuminate\Support\Str::headline($failure->attribute()) }}</td>
                                    <td>
                                        @foreach ($failure->errors() as $e)
                                            <div>{{ $e }}</div>
                                        @endforeach
                                    </td>
                                    <td class="text-break">
                                        @if ($value === '')
                                            <em class="text-muted">(empty)</em>
                                        @else
                                            {{ \Illuminate\Support\Str::limit($value, 60) }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($failures->count() > $maxShown)
                        <p class="text-muted">Showing the first {{ $maxShown }} of {{ $failures->count() }} problems.
                            Fix these and upload again to see the rest.</p>
                    @endif
                @endif

                {{-- Instructions --}}
                <h5 class="mb-3">How to upload</h5>
                <ol class="pl-3">
                    <li>Download the template below. <strong>Always use the latest template.</strong></li>
                    <li>Fill in your data from row 2 downwards. Do not rename, move or delete the header row.</li>
                    <li>Save the file as an <strong>Excel Workbook (.xlsx)</strong> with no password. Set the access rights (sensitivity) to <strong>ZESCO Confidential External</strong>.</li>
                    <li>Choose the file and click <strong>Upload</strong>.</li>
                </ol>

                <a href="{{ $template }}" class="btn btn-outline-success mb-3">
                    <i class="fa fa-download"></i> Download Template
                </a>

                <details class="mb-4">
                    <summary class="text-bold" style="cursor: pointer;">Required columns and formats</summary>
                    <table class="table table-sm mt-2">
                        <tbody>
                        @foreach ($columns as $heading => $hint)
                            <tr>
                                <td class="text-nowrap font-weight-bold" style="width: 230px;">{{ $heading }}</td>
                                <td>{{ $hint }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <p class="text-muted small mb-0">
                        Dates: use <code>DD/MM/YYYY</code> (e.g. 01/01{{ '/' . now()->format('Y') }}) or
                        <code>D Month YYYY</code> (e.g. 1 January {{ now()->format('Y') }}).
                    </p>
                </details>

                {{-- Upload form --}}
                <form id="upload-form" action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate>
                    @csrf

                    <label for="file" id="dropzone" class="d-block text-center p-4 mb-2"
                           style="border: 2px dashed #adb5bd; border-radius: .5rem; cursor: pointer;">
                        <i class="fa fa-file-excel fa-2x text-success d-block mb-2"></i>
                        <span id="dropzone-text">Click to choose a file, or drag and drop it here</span><br>
                        <small class="text-muted">.xlsx only, up to {{ $maxMb }} MB</small>
                        <input type="file" id="file" name="file" accept=".xlsx" class="d-none">
                    </label>

                    <div id="file-info" class="alert alert-secondary py-2 d-none">
                        <i class="fa fa-file-excel text-success"></i>
                        <strong id="file-name"></strong>
                        <span id="file-size" class="text-muted"></span>
                        <button type="button" id="file-clear" class="btn btn-link btn-sm p-0 ml-2">Remove</button>
                    </div>
                    <div id="file-error" class="alert alert-danger py-2 d-none" role="alert"></div>

                    <div id="busy" class="alert alert-info d-none" role="status">
                        <i class="fa fa-spinner fa-spin"></i>
                        Uploading and checking your file. Large files can take a few minutes.
                        <strong>Please do not close or refresh this page.</strong>
                    </div>

                    <div class="d-flex justify-content-end mt-3">
                        <a href="{{ $backUrl }}" class="btn btn-outline-secondary mr-2">Cancel</a>
                        <button type="submit" id="submit-btn" class="btn btn-success" disabled>
                            <i class="fa fa-upload"></i> Upload
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

@push('custom-scripts')
    <script>
        (function () {
            var MAX_BYTES = {{ \App\Support\ExcelUploadGuard::MAX_KB }} * 1024;
            var form = document.getElementById('upload-form');
            var input = document.getElementById('file');
            var dropzone = document.getElementById('dropzone');
            var info = document.getElementById('file-info');
            var errorBox = document.getElementById('file-error');
            var submitBtn = document.getElementById('submit-btn');
            var busy = document.getElementById('busy');

            function humanSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / 1048576).toFixed(1) + ' MB';
            }

            function problemWith(file) {
                if (!/\.xlsx$/i.test(file.name)) {
                    return 'Only Excel Workbook (.xlsx) files are accepted. In Excel use File > Save As > Excel Workbook (*.xlsx).';
                }
                if (file.size === 0) {
                    return 'This file is empty (0 KB). Please check it and choose another file.';
                }
                if (file.size > MAX_BYTES) {
                    return 'This file is ' + humanSize(file.size) + '. The maximum is {{ $maxMb }} MB. Please split it into smaller files.';
                }
                return null;
            }

            function reset() {
                input.value = '';
                info.classList.add('d-none');
                errorBox.classList.add('d-none');
                submitBtn.disabled = true;
            }

            function handle(file) {
                errorBox.classList.add('d-none');
                info.classList.add('d-none');
                submitBtn.disabled = true;
                if (!file) return;

                var problem = problemWith(file);
                if (problem) {
                    input.value = '';
                    errorBox.textContent = problem;
                    errorBox.classList.remove('d-none');
                    return;
                }

                document.getElementById('file-name').textContent = file.name;
                document.getElementById('file-size').textContent = '(' + humanSize(file.size) + ')';
                info.classList.remove('d-none');
                submitBtn.disabled = false;
            }

            input.addEventListener('change', function () { handle(input.files[0]); });
            document.getElementById('file-clear').addEventListener('click', reset);

            ['dragenter', 'dragover'].forEach(function (evt) {
                dropzone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropzone.style.background = '#f1f8f4';
                });
            });
            ['dragleave', 'drop'].forEach(function (evt) {
                dropzone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropzone.style.background = '';
                });
            });
            dropzone.addEventListener('drop', function (e) {
                if (e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    handle(input.files[0]);
                }
            });

            form.addEventListener('submit', function (e) {
                if (form.classList.contains('submitted') || !input.files.length) {
                    e.preventDefault();
                    return;
                }
                form.classList.add('submitted'); // blocks double submit
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Uploading...';
                busy.classList.remove('d-none');
            });

            // Back/forward cache can restore the page in its "submitted" state
            window.addEventListener('pageshow', function (e) {
                if (e.persisted) {
                    form.classList.remove('submitted');
                    busy.classList.add('d-none');
                    submitBtn.innerHTML = '<i class="fa fa-upload"></i> Upload';
                    handle(input.files[0]);
                }
            });
        })();
    </script>
@endpush
