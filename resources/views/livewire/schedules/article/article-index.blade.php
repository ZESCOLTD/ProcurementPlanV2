<div class="row">
    <div class="col-md-12">

        @if ($message = Session::get('message'))
            <div class="alert alert-success alert-block">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <p>{{ $message }}</p>
            </div>
        @endif


        <div class="card">
            <!-- /.card-header -->
            <div class="card-body">

                <div class="float-left">
                    <a class="btn btn-outline-success"
                       wire:click="download"
                    >
                    <span class="btn-label">
                        <i class="fa fa-file-export"></i>
                    </span> Excel Download

                        <span
                            wire:loading
                            wire:target="download"
                        >
                        <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                    </span>
                    </a>
                </div>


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
                            <input wire:model.debounce.500ms="searchTerm"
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

                        <label>Group</label>
                        <div class="input-group">
                            <select wire:model.live="searchTermGroup"
                                    class="form-control"
                            >
                                <option value="" selected></option>
                                @foreach($groups as $item)
                                    <option value="{{$item->code_group}}">{{$item->code_group}} {{$item->code_group_description}}</option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                            <span wire:loading
                                  wire:target="searchTermGroup"
                                  class="input-group-text">
                                <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                            </span>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-3">

                        <label>Sub Group</label>
                        <div class="input-group">
                            <select wire:model.live="searchTermSubGroup"
                                    class="form-control"
                            >
                                <option value="" selected></option>
                                @foreach($subgroups as $item)
                                    <option value="{{$item->code_subgroup}}">{{$item->code_subgroup}} {{$item->code_sub_group_description}}</option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                            <span wire:loading
                                  wire:target="searchTermSubGroup"
                                  class="input-group-text">
                                <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                            </span>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-3">

                        <label>Class</label>
                        <div class="input-group">
                            <select wire:model.live="searchTermClass"
                                    class="form-control"
                            >
                                <option value="" selected></option>
                                @foreach($classes as $item)
                                    <option value="{{$item->code_class}}">{{$item->code_class}} {{$item->code_class_description}}</option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                            <span wire:loading
                                  wire:target="searchTermClass"
                                  class="input-group-text">
                                <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                            </span>
                            </div>
                        </div>

                    </div>
                </div>


                <div class="row">
                    <div class="col-md-3">

                        <label>Is Refined</label>
                        <div class="input-group">
                            <select wire:model.live="searchTermRefined"
                                    class="form-control"
                            >
                                <option value="" selected>All</option>
                                <option value="No">Non refined</option>


                            </select>
                            <div class="input-group-append">
                            <span wire:loading
                                  wire:target="searchTermRefined"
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
                        <th>group code</th>
                        <th>group description</th>
                        <th>subgroup code</th>
                        <th>subgroup description</th>
                        <th>class code</th>
                        <th>class description</th>
                        <th>article code</th>
                        <th>article description</th>

                        <th>quantity</th>
                        <th>currency</th>
                        <th>budget amount</th>

                        <th>procurement method</th>
                        <th>quarter</th>
                        <th>advertising</th>
                        <th>tender close/open</th>
                        <th>tender evaluation</th>
                        <th>committee approval</th>
                        <th>min. contract clearance</th>
                        <th>award notification</th>
                        <th>Attorney contract clearance</th>
                        <th>contract signing</th>
                        <th>contract execution</th>
                        <th>contract duration (days)</th>
                        <th>contract completion</th>
                        <th>edited by name</th>
                        <th>edited by position</th>
                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($dataset as $item)
                        <tr class="text-left">
                            <td >
                                {{$item->annual_tag ?? "----" }}
                                <br/>
                                {{$item->version ?? "----" }}
                            </td>
                            <td >{{$item->code_group ?? "----" }}</td>
                            <td >{{$item->code_group_description ?? "----" }}</td>
                            <td >{{$item->code_subgroup ?? "----" }}</td>
                            <td >{{$item->code_sub_group_description ?? "----" }}</td>
                            <td >{{$item->code_class ?? "----" }}</td>
                            <td >{{$item->code_class_description ?? "----" }}</td>
                            <td >{{$item->article_code ?? "----" }}</td>
                            <td >{{$item->article_description ?? "----" }}</td>

                            <td >{{$item->quantity ?? "----" }}</td>
                            <td >{{$item->currency ?? "ZMW" }}</td>
                            <td >{{number_format($item->budget_amount,2) ?? "----" }}</td>


                            <td>
                                {{--                                {{ $item->procurement_method ?? "----"}}--}}
                                {{ $item->procurementMethod->name ?? "----"}}
                                <br/>
                                {{ $item->procurement_method_actual ?? "----"}}
                            </td>
                            <td>
                                {{ $item->quarter . ' QTR' ?? "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->advertising) ? date("d M Y", strtotime($item->advertising)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->tender_close_open) ? date("d M Y", strtotime($item->tender_close_open)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->tender_evaluation) ? date("d M Y", strtotime($item->tender_evaluation)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->committee_approval) ? date("d M Y", strtotime($item->committee_approval)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->contract_clearance_min) ? date("d M Y", strtotime($item->contract_clearance_min)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->award_notification) ? date("d M Y", strtotime($item->award_notification)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->contract_clearance_attorney) ? date("d M Y", strtotime($item->contract_clearance_attorney)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->contract_signing) ? date("d M Y", strtotime($item->contract_signing)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->contract_execution) ? date("d M Y", strtotime($item->contract_execution)) : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->contract_duration) ? $item->contract_duration : "----"}}
                            </td>
                            <td>
                                {{ !is_null($item->project_completion) ? date("d M Y", strtotime($item->project_completion)) : "----"}}
                            </td>
                            <td>
                                {{ $item->updated_by_man_no ?? "----"}}
                                {{ $item->updated_by_name ?? "----"}}
                            </td>
                            <td>{{ $item->updated_by_position ?? "----"}}</td>

                            <td class="text-center">
                                <div class="input-group-prepend">
                                    <button type="button"
                                            class="btn btn-outline-success dropdown-toggle"
                                            data-toggle="dropdown">Action <span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu">

                                        <a class="dropdown-item" href="{{route('schedule.article.edit',$item)}}">
                                            Edit
                                        </a>

                                    </div>
                                </div>
                            </td>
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
