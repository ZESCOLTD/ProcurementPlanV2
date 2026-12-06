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
                        :classification="['Group' => $codeGroup, 'Subgroup' => $codeSubGroup, 'Class' => $codeClass]">
        <x-slot:actions>
            <button type="button" class="btn btn-outline-secondary mr-2 mb-2"
                    wire:click="download" wire:loading.attr="disabled" wire:target="download">
                <i class="fas fa-file-export mr-1" wire:loading.remove wire:target="download" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="download">Export Excel</span>
                <span wire:loading wire:target="download">Exporting…</span>
            </button>

            <div class="dropdown mr-2 mb-2">
                <button type="button" class="btn btn-outline-secondary dropdown-toggle" id="article-import-menu"
                        data-toggle="dropdown" aria-expanded="false">
                    Import Excel
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="article-import-menu">
                    <a class="dropdown-item" href="{{ route('submission.article.upload.show') }}">Upload articles</a>
                    <a class="dropdown-item" href="{{ route('submission.account.upload.show') }}">Upload accounts</a>
                </div>
            </div>

            <a class="btn btn-success mb-2" href="{{ route('submission.article.create') }}">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add article
            </a>
        </x-slot:actions>
    </x-submission-index>

        @if(false)
            <div class="card">

                <div class="card-header d-flex justify-content-between align-items-center">
                    @if (session()->has('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->has('importFile'))
                        <div class="alert alert-danger">
                            {{ $errors->first('importFile') }}
                        </div>
                    @endif

                </div>


                @if($batchId)
                    <div wire:poll.1500ms="updateImportProgress"></div>
                @endif

                <div class="card-body p-0">

                    {{-- validation error  --}}
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <strong>Whoops!</strong> There were some problems with your input.<br><br>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session()->has('failures'))

                        <table class="table table-danger">
                            <tr>
                                <th>Row</th>
                                <th>Attribute</th>
                                <th>Errors</th>
                                <th>Value</th>
                            </tr>

                            @foreach (session()->get('failures') as $validation)
                                <tr>
                                    <td>{{ $validation->row() }}</td>
                                    <td>{{ $validation->attribute() }}</td>
                                    <td>
                                        <ul>
                                            @foreach ($validation->errors() as $e)
                                                <li>{{ $e }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>
                                        {{ $validation->values()[$validation->attribute()] }}
                                    </td>
                                </tr>
                            @endforeach
                        </table>

                    @endif

                    @if (!empty($importFailures))
                        <table class="table table-danger">
                            <tr>
                                <th>Row</th>
                                <th>Attribute</th>
                                <th>Errors</th>
                                <th>Value</th>
                            </tr>

                            @foreach ($importFailures as $validation)
                                <tr>
                                    <td>{{ $validation['row_number'] }}</td>
                                    <td>{{ $validation['attribute'] }}</td>
                                    <td>
                                        <ul>
                                            @foreach (($validation['errors'] ?? []) as $e)
                                                <li>{{ $e }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>
                                        {{ ($validation['values'][$validation['attribute']] ?? '') }}
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    @endif


                    <form id="form" action="{{ route('submission.article.upload.import') }}"
                          method="POST"
                          enctype="multipart/form-data"
                          data-parsley-validate="">
                        @csrf

                        <div class="card-body">

                            <p class="text-bold">To ensure a successfully upload;</p>
                            <ul>
                                <li>Please download the template</li>
                                <li>Fill in the template</li>
                                <li>Upload the filled template</li>
                            </ul>

                            <div class="row">

                                <div class="col-md-6">
                                    <a href="{{asset('files/ProcurementPlan-Template.xlsx')}}" class="btn btn-outline-success  float-left">Download Template</a>
                                </div>

                            </div>

                            <br/>
                            <br/>

                            <div class="row">

                                <div class="col-md-12">

                                    <div class="form-group">
                                        <label>File</label>
                                        <input type="file" class="form-control"
                                               id="file"
                                               name="file"
                                               placeholder="Please select file"

                                               data-parsley-required="true"
                                               data-parsley-required-message="You must upload file"
                                        >
                                    </div>

                                </div>

                            </div>


                        </div>

                        <div class="modal-footer">

                            <p id="message" style="display: none">Depending on the number of entries, this might take a while,please wait....</p>

                            <a href="{{ route('submission.article.index') }}" class="btn btn-outline-secondary">Cancel</a>

                            <button type="submit" class="btn btn-outline-success">Submit</button>

                        </div>
                    </form>

                </div>

                <div class="card-header d-flex justify-content-between align-items-center">

                    <form wire:submit.prevent="import" enctype="multipart/form-data">
                        @csrf
                        <input type="file" wire:model="importFile" class="@error('import_file') is-invalid @enderror">

                        <div wire:loading>
                            Loading, please wait...
                        </div>

                        <button wire:loading.remove class="btn btn-outline-secondary">Import</button>
                        @error('import_file')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </form>

                </div>

                <div class="card-body">
                    @if($importing && !$importFinished)
                        <div wire:poll="updateImportProgress">Importing...please wait.</div>
                    @endif

                    @if($importFinished)
                        Finished importing.
                    @endif
                </div>

            </div>
        @endif
</div>
