<div class="row">
    <div class="col-md-12">

        @if ($message = Session::get('message'))
            <div class="alert alert-success alert-block">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <p>{{ $message }}</p>
            </div>
        @endif

        <div class="col-md-12">
            <div class="row">
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-none">
                        <span class="info-box-icon bg-info"><i class="fas fa-money-bill"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Total Amount </span>
                            <span class="info-box-number">{{ number_format($datasetStats->sum('budget_amount'))}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-success"><i class="fas fa-calculator"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Number of items</span>
                            <span class="info-box-number">{{ number_format($datasetStats->count())}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->

            </div>
        </div>

        @if(Auth::user()->man_no == 76285 )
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

                            @foreach ($importFailures as $v)
                                <tr>
                                    <td>{{ $v['row'] }}</td>
                                    <td>{{ $v['attribute'] }}</td>
                                    <td>
                                        <ul>
                                            @foreach ($v['errors'] as $e)
                                                <li>{{ $e }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>{{ $v['value'] }}</td>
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

                            {{--                                        <div class="row">--}}

                            {{--                                            <div class="col-md-6">--}}

                            {{--                                                <div class="form-group">--}}
                            {{--                                                    <label>Asset Category(If CAPEX)</label>--}}
                            {{--                                                    <input type="text" class="form-control"--}}
                            {{--                                                           name="assert_category"--}}
                            {{--                                                           placeholder="If CAPEX, please enter assert category"--}}

                            {{--                                                           data-parsley-required-message="You must enter assert category"--}}
                            {{--                                                           data-parsley-pattern="/^[a-zA-Z0-9.,:;/()-\s]*$/"--}}
                            {{--                                                           data-parsley-pattern-message="No special characters please"--}}
                            {{--                                                           data-parsley-minlength="3"--}}
                            {{--                                                           data-parsley-minlength-message="assert category is too short"--}}
                            {{--                                                           data-parsley-maxlength="150"--}}
                            {{--                                                           data-parsley-maxlength-message="assert category is too long"--}}
                            {{--                                                    >--}}
                            {{--                                                </div>--}}

                            {{--                                            </div>--}}

                            {{--                                            <div class="col-md-6">--}}

                            {{--                                                <div class="form-group">--}}
                            {{--                                                    <label>CAPEX Budget ID</label>--}}
                            {{--                                                    <input type="text" class="form-control"--}}
                            {{--                                                           name="capex_budget_id"--}}
                            {{--                                                           placeholder="Please enter Budget ID for CAPEX"--}}

                            {{--                                                           data-parsley-required-message="You must enter CAPEX Budget ID"--}}
                            {{--                                                           data-parsley-pattern="/^[a-zA-Z0-9.,:;/()-\s]*$/"--}}
                            {{--                                                           data-parsley-pattern-message="No special characters please"--}}
                            {{--                                                           data-parsley-minlength="3"--}}
                            {{--                                                           data-parsley-minlength-message="CAPEX Budget ID is too short"--}}
                            {{--                                                           data-parsley-maxlength="50"--}}
                            {{--                                                           data-parsley-maxlength-message="CAPEX Budget ID is too long"--}}
                            {{--                                                    >--}}
                            {{--                                                </div>--}}

                            {{--                                            </div>--}}

                            {{--                                        </div>--}}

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

        <div class="card">
            <!-- /.card-header -->
            <div class="card-body">

                {{--                <div class="float-left">--}}
                {{--                    <a class="btn btn-outline-success"--}}
                {{--                       wire:click="download"--}}
                {{--                    >--}}
                {{--                    <span class="btn-label">--}}
                {{--                        <i class="fa fa-file-export"></i>--}}
                {{--                    </span> Excel Download--}}

                {{--                        <span--}}
                {{--                            wire:loading--}}
                {{--                            wire:target="download"--}}
                {{--                        >--}}
                {{--                        <i class="fas fa-1x fa-sync-alt fa-spin"></i>--}}
                {{--                    </span>--}}
                {{--                    </a>--}}
                {{--                </div>--}}


{{--                <div class="input-group-prepend float-right">--}}
{{--                    <button type="button"--}}
{{--                            class="btn btn-outline-success dropdown-toggle"--}}
{{--                            data-toggle="dropdown">Add <span class="caret"></span>--}}
{{--                    </button>--}}
{{--                    <div class="dropdown-menu">--}}
{{--                        <a class="dropdown-item" href="{{ route('submission.article.upload.show') }}">Article Excel Upload</a>--}}
{{--                        <a class="dropdown-item" href="{{ route('submission.account.upload.show') }}">Account Excel Upload</a>--}}
{{--                        <a class="dropdown-item" href="{{ route('submission.article.create') }}">Add Article Item</a>--}}

{{--                    </div>--}}
{{--                </div>--}}

            </div>
            <!-- /.card-body -->

        </div>
        <!-- /.card -->


        <div class="card">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-3">
                        <label>Article</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="searchTerm"
                                   type="search"
                                   class="form-control"
                                   placeholder="Search by Article"
                            >
                            <div class="input-group-append">
                               <span wire:loading
                                     wire:target="searchTerm"
                                     class="input-group-text">
                                   <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                               </span>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-3">

                        <label>Business Unit</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="searchTermBusinessUnit"
                                   type="search"
                                   class="form-control"
                            >
                            <div class="input-group-append">
                               <span wire:loading
                                     wire:target="searchTermBusinessUnit"
                                     class="input-group-text">
                                   <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                               </span>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-3">

                        <label>Cost Unit</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="searchTermCostUnit"
                                   type="search"
                                   class="form-control"
                            >
                            <div class="input-group-append">
                               <span wire:loading
                                     wire:target="searchTermCostUnit"
                                     class="input-group-text">
                                   <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                               </span>
                            </div>
                        </div>

                    </div>
                </div>


            </div>

            <div class="card-body table-responsive p-0" style="height: 80vh;">
                <table class="table table-head-fixed table-hover table-striped table-bordered">
                    <thead>
                    <tr class="text-nowrap text-uppercase">
                        <th>annual tag</th>
                        <th>bu code</th>
                        <th>bu name</th>
                        <th>cc code</th>
                        <th>cc name</th>

                        <th>group code</th>
                        <th>group description</th>

                        <th>subgroup code</th>
                        <th>subgroup description</th>

                        <th>class code</th>
                        <th>class description</th>

                        <th>article code</th>
                        <th>article description</th>
                        <th>procurement description</th>

                        <th>quantity</th>
                        <th>unit cost</th>
                        <th>budget amount</th>

                        <th>tender advertised at</th>
                        <th>contract execution at</th>
                        <th>contract completion at</th>
                        <th>contract duration</th>

                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($dataset as $item)
                        <tr class="text-left">
                            <td>
                                {{$item->annual_tag ?? "----" }}
                                ({{$item->version ?? "----" }})
                            </td>
                            <td>{{$item->bu_code ?? "----" }}</td>
                            <td>{{$item->bu_name ?? "----" }}</td>
                            <td>{{$item->cc_code ?? "----" }}</td>
                            <td>{{$item->cc_name ?? "----" }}</td>

                            <td>{{$item->code_group ?? "----" }}</td>
                            <td>{{$item->code_group_description ?? "----" }}</td>

                            <td>{{$item->code_subgroup ?? "----" }}</td>
                            <td>{{$item->code_sub_group_description ?? "----" }}</td>

                            <td>{{$item->code_class ?? "----" }}</td>
                            <td>{{$item->code_class_description ?? "----" }}</td>

                            <td>{{$item->article_code ?? "----" }}</td>
                            <td>
                                {{$item->article_description ?? "----" }}
                            </td>
                            <td>
                                {{$item->procurement_description ?? "----" }}
                            </td>

                            <td>{{$item->quantity ?? "----" }}</td>
                            <td class="text-nowrap"> ZMW {{number_format($item->unit_cost,2) ?? "----" }}</td>
                            <td class="text-nowrap"> ZMW{{number_format($item->budget_amount,2) ?? "----" }}</td>

                            <td class="text-nowrap">{{!is_null($item->tender_advertised_at) ?  date("d M Y", strtotime($item->tender_advertised_at)) : " "}}</td>
                            <td class="text-nowrap">{{!is_null($item->contract_execution_at) ?  date("d M Y", strtotime($item->contract_execution_at)) : " "}}</td>
                            <td class="text-nowrap">{{!is_null($item->contract_completion_at) ?  date("d M Y", strtotime($item->contract_completion_at)) : " "}}</td>
                            <td>{{$item->contract_duration ?? "----" }}</td>

{{--                            <td class="text-center">--}}
{{--                                <div class="input-group-prepend">--}}
{{--                                    <button type="button"--}}
{{--                                            class="btn btn-outline-success dropdown-toggle"--}}
{{--                                            data-toggle="dropdown">Action <span class="caret"></span>--}}
{{--                                    </button>--}}
{{--                                    <div class="dropdown-menu">--}}

{{--                                        <a class="dropdown-item"--}}
{{--                                           href="{{route('submission.article.edit',$item)}}">--}}
{{--                                            Edit--}}
{{--                                        </a>--}}
{{--                                    </div>--}}
{{--                                </div>--}}
{{--                            </td>--}}
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="text-center text-red"><strong>No data found</strong></td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <!-- /.card-body -->

            @if($dataset instanceof \Illuminate\Pagination\LengthAwarePaginator )
                <div class="card-footer">
                    {{ $dataset->links() }}
                </div>
            @endif
        </div>
        <!-- /.card -->
    </div>
</div>
