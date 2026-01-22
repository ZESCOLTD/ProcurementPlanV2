<div>

    <div class="row">
        <div class="col-md-12">

            @if ($message = Session::get('message'))
                <div class="alert alert-success alert-block">
                    <button type="button" class="close" data-dismiss="alert">×</button>
                    <p>{{ $message }}</p>
                </div>
            @endif

            <div class="card">
                <div class="card-header">

                    <a class="btn btn-outline-success float-right"
                       href="{{ route('schedule.article.index') }}"
                    >
                        <i class="fa fa-backward"></i> Back
                    </a>

                </div>

            </div>
            <!-- /.card -->
        </div>
    </div>


    <div class="col-md-12">
        <div class="row">
            <div class="col-md-3 col-sm-6 col-12">
                <div class="info-box shadow-none">
                    <span class="info-box-icon bg-info"><i class="fas fa-money-bill"></i></span>

                    <div class="info-box-content">
                        <span class="info-box-text">Total Amount </span>
                        <span class="info-box-number">{{ number_format($procurementSchedule->budget_amount) }}</span>
                    </div>
                    <!-- /.info-box-content -->
                </div>
                <!-- /.info-box -->
            </div>
            <!-- /.col -->
            <div class="col-md-3 col-sm-6 col-12">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-danger"><i class="fas fa-calculator"></i></span>

                    <div class="info-box-content">
                        <span class="info-box-text">Used</span>
                        <span class="info-box-number">{{ number_format($procurementScheduleItemSum)}}</span>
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
                        <span class="info-box-text">Remaining</span>
                        <span class="info-box-number">{{ number_format($procurementSchedule->budget_amount- $procurementScheduleItemSum)}}</span>
                    </div>
                    <!-- /.info-box-content -->
                </div>
                <!-- /.info-box -->
            </div>
            <!-- /.col -->

        </div>
    </div>


    <div class="card">

        <div class="card-body table-responsive p-0">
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

                </tr>
                </thead>
                <tbody>
                @forelse(App\Models\ScheduleArticle::where("id",$procurementSchedule->id)->get() as $item)
                    <tr class="text-left">
                        <td>{{$item->annual_tag ?? "----" }}</td>
                        <td>{{$item->code_group ?? "----" }}</td>
                        <td>{{$item->code_group_description ?? "----" }}</td>
                        <td>{{$item->code_subgroup ?? "----" }}</td>
                        <td>{{$item->code_sub_group_description ?? "----" }}</td>
                        <td>{{$item->code_class ?? "----" }}</td>
                        <td>{{$item->code_class_description ?? "----" }}</td>
                        <td>{{$item->article_code ?? "----" }}</td>
                        <td>{{$item->article_description ?? "----" }}
                        <td>{{$item->quantity ?? "----" }}</td>
                        <td>{{$item->currency ?? "ZMW" }}</td>
                        <td>{{number_format($item->budget_amount,2) ?? "----" }}</td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="100%" class="text-center text-red"><strong>No data found</strong></td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

    </div>

    <div class="card">

        <div class="card-header">
            <h3 class="card-title text-bold">Procurement Schedule Details</h3>

            <a class="btn btn-outline-success float-right"
               href="{{ route('schedule.article.create',$procurementSchedule) }}">
                <span class="btn-label"> <i class="fa fa-plus"></i> </span>
                Add
            </a>
        </div>


        <div class="card-body table-responsive p-0" style="height: 80vh;">
            <table class="table table-head-fixed table-hover table-striped table-bordered">
                <thead>
                <tr class="text-nowrap text-uppercase">

                    <th>budget estimate amount</th>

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
                    <th>created by</th>
                    <th>edited by</th>
                    <th class="text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($dataset as $item)
                    <tr class="text-left">


                        <td>
                            {{$item->currency ?? "ZMW" }}
                            {{number_format($item->budget_amount,2) ?? "----" }}
                        </td>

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
                            {{ $item->created_by_man_no ?? ""}}
                            {{ $item->created_by_name ?? ""}}
                            {{ $item->created_by_position ?? ""}}
                        </td>
                        <td>
                            {{ $item->updated_by_man_no ?? ""}}
                            {{ $item->updated_by_name ?? ""}}
                            {{ $item->updated_by_position ?? ""}}
                        </td>

                        <td class="text-center">
                            <div class="input-group-prepend">
                                <button type="button"
                                        class="btn btn-outline-success dropdown-toggle"
                                        data-toggle="dropdown">Action <span class="caret"></span>
                                </button>
                                <div class="dropdown-menu">

                                    <a class="dropdown-item" href="{{route('schedule.article.edit',[$procurementSchedule,$item])}}">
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

    </div>


</div><!-- /.container-fluid -->

