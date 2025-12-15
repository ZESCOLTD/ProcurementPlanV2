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
                        <span class="info-box-icon bg-info"><i class="far fa-folder"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Total Amount </span>
                            <span class="info-box-number">{{ number_format($datasetCount->sum('budget_amount'))}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-success"><i class="far fa-thumbs-up"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Scheduled Amount</span>
                            <span class="info-box-number">{{ number_format($datasetCountArticle)}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->

            </div>
        </div>

        <div class="col-md-12">
            <div class="row">

                <!-- /.col -->
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-success"><i class="far fa-money-bill"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Scheduled Amount</span>
                            <span class="info-box-text">Group</span>
                            <span class="info-box-number">{{ number_format($datasetCountGroup)}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->

                <!-- /.col -->
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-success"><i class="far fa-money-bill"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Scheduled Amount</span>
                            <span class="info-box-text">Sub Group</span>
                            <span class="info-box-number">{{ number_format($datasetCountSubGroup)}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->

                <!-- /.col -->
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-success"><i class="far fa-money-bill"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Scheduled Amount</span>
                            <span class="info-box-text">Class</span>
                            <span class="info-box-number">{{ number_format($datasetCountClass)}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->

                <!-- /.col -->
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-success"><i class="far fa-money-bill"></i></span>

                        <div class="info-box-content">
                            <span class="info-box-text">Scheduled Amount</span>
                            <span class="info-box-text">Articles</span>
                            <span class="info-box-number">{{ number_format($datasetCountArticle)}}</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <!-- /.col -->

            </div>
        </div>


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
                        <label>Group Description</label>
                        <div class="input-group">
                            <input wire:model.debounce.500ms="searchTerm"
                                   type="search"
                                   class="form-control"
                                   placeholder="Search by Group Description"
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


                        <th>quantity</th>
                        <th>currency</th>
                        <th>budget amount</th>

                        <th>schedule level</th>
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
                            <td>
                                {{$item->annual_tag ?? "----" }}
                                ({{$item->version ?? "----" }})
                            </td>
                            <td>{{$item->code_group ?? "----" }}</td>
                            <td>{{$item->code_group_description ?? "----" }}</td>


                            <td>{{$item->quantity ?? "----" }}</td>
                            <td>{{$item->currency ?? "ZMW" }}</td>
                            <td>{{number_format($item->budget_amount,2) ?? "----" }}</td>

                            <td>{{$item->schedule_level ?? "----" }}</td>
                            <td>
                                {{ $item->procurementMethod->name ?? "----"}}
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

                                        <a class="dropdown-item" href="{{route('schedule.group.edit',[$item])}}">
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
