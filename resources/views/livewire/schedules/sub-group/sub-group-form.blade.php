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
                       href="{{ route('schedule.sub-group.index') }}"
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
                    <th>quantity</th>
                    <th>currency</th>
                    <th>budget amount</th>

                </tr>
                </thead>
                <tbody>
                @forelse(App\Models\ScheduleSubGroup::where("id",$procurementSchedule->id)->get() as $item)
                    <tr>
                        <td class="text-left">{{$item->annual_tag ?? "----" }}</td>
                        <td class="text-left">{{$item->code_group ?? "----" }}</td>
                        <td class="text-left">{{$item->code_group_description ?? "----" }}</td>
                        <td class="text-left">{{$item->code_subgroup ?? "----" }}</td>
                        <td class="text-left">{{$item->code_sub_group_description ?? "----" }}</td>
                        <td class="text-left">{{$item->quantity ?? "----" }}</td>
                        <td class="text-left">{{$item->currency ?? "ZMW" }}</td>
                        <td class="text-left">{{number_format($item->budget_amount,2) ?? "----" }}</td>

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
            <h3 class="card-title">Procurement Schedule Details</h3>

        </div>

        <div class="card-body table-responsive p-0" >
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
                    <th>created by </th>
                    <th>edited by </th>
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

                                    <a class="dropdown-item" href="{{route('schedule.sub-group.edit',[$item])}}">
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




    <div class="row">

        <div class="col-md-6">
            <div class="card">

                <div class="card-header">
                    <h5>Planned</h5>
                </div>

                <div class="card-body p-0">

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

                    <form wire:submit.prevent="submit" enctype="multipart/form-data">
                        @csrf

                        <div class="card-body">

                            <div class="row">

                                <div class="col-md-6">

                                    <div class="form-group">
                                        <label>Funds Source</label>
                                        <select
                                            wire:model="procurementScheduleItem.funds_source"
                                            class="form-control"
                                            id="quarter"
                                            name="quarter"
                                        >
                                            <option value="" selected hidden></option>
                                            @foreach($fundsSources as $item)
                                                <option value="{{$item->name}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>

                                        @error('procurementScheduleItem.funds_source')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>

                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Budget Amount</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">ZMW</span>
                                            </div>
                                            <input
                                                wire:model.live="procurementScheduleItem.budget_amount"
                                                type="number"
                                                class="form-control"
                                                min="1"

                                            />

                                        </div>

                                        <span>ZMW {{!is_null($procurementScheduleItem->budget_amount) ? number_format( (int) $procurementScheduleItem->budget_amount,2): 0}}</span>
                                        @error('procurementScheduleItem.budget_amount')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>


                            </div>

                            <div class="row">

                                <div class="col-md-6">

                                    <div class="form-group">
                                        <label>Procurement Method</label>
                                        <select
                                            wire:model="procurementScheduleItem.procurement_method"
                                            class="form-control"
                                        >
                                            <option value="" selected hidden></option>
                                            {{--                                            <option value="SB">SB</option>--}}
                                            {{--                                            <option value="OIB">OIB</option>--}}
                                            {{--                                            <option value="NCB">NCB</option>--}}
                                            @foreach($procurementMethods as $item)
                                                <option value="{{$item->id}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>

                                        @error('procurementScheduleItem.procurement_method')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>

                                </div>


                            </div>



                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Advertising Date</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.advertising"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                        />

                                        <span>{{!is_null($procurementScheduleItem->advertising) ? date("l jS F Y", strtotime($procurementScheduleItem->advertising)): ""}}</span>
                                        @error('procurementScheduleItem.advertising')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Quarter</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.quarter"
                                            type="text"
                                            class="form-control"
                                            readonly
                                        />

                                        @error('procurementScheduleItem.quarter')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tender Close/Open</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.tender_close_open"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->tender_close_open) ? date("l jS F Y", strtotime($procurementScheduleItem->tender_close_open)): ""}}</span>
                                        @error('procurementScheduleItem.tender_close_open')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tender Evaluation</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.tender_evaluation"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->tender_evaluation) ? date("l jS F Y", strtotime($procurementScheduleItem->tender_evaluation)): ""}}</span>
                                        @error('procurementScheduleItem.tender_evaluation')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Committee Approval</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.committee_approval"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->committee_approval) ? date("l jS F Y", strtotime($procurementScheduleItem->committee_approval)): ""}}</span>
                                        @error('procurementScheduleItem.committee_approval')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>


                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Award Notification</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.award_notification"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->award_notification) ? date("l jS F Y", strtotime($procurementScheduleItem->award_notification)): ""}}</span>
                                        @error('procurementScheduleItem.award_notification')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">

                                        <label>Internal Legal Review</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.contract_clearance_min"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_clearance_min) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_clearance_min)): ""}}</span>
                                        @error('procurementScheduleItem.contract_clearance_min')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>


                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Clearance AG</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.contract_clearance_attorney"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_clearance_attorney) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_clearance_attorney)): ""}}</span>
                                        @error('procurementScheduleItem.contract_clearance_auditor')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Signing</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.contract_signing"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_signing) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_signing)): ""}}</span>
                                        @error('procurementScheduleItem.contract_signing')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Execution</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.contract_execution"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($procurementScheduleItem->advertising)->toDateString()}}"
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_execution) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_execution)): ""}}</span>
                                        @error('procurementScheduleItem.contract_execution')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Duration (days)</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.contract_duration"
                                            type="number"
                                            step="1"
                                            class="form-control"
                                            min="0"
                                        />

                                        @error('procurementScheduleItem.contract_duration')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>


                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Completion</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.project_completion"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($procurementScheduleItem->project_completion)->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->project_completion) ? date("l jS F Y", strtotime($procurementScheduleItem->project_completion)): ""}}</span>
                                        @error('procurementScheduleItem.project_completion')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>


                        </div>

                        <div class="modal-footer">
                            <a href="{{ route('schedule.sub-group.index') }}"
                               class="btn btn-outline-secondary">
                                Cancel
                            </a>

                            <div wire:loading>
                                Loading, please wait...
                            </div>
                            <button wire:loading.remove type="submit" class="btn btn-outline-success">Submit</button>

                        </div>
                    </form>


                    <!-- /.tab-content -->
                </div><!-- /.card-body -->
            </div>
            <!-- /.nav-tabs-custom -->
        </div>


    </div>

</div><!-- /.container-fluid -->
@push('custom-scripts')
    <script>
        $(document).ready(function () {
            $('#select2').select2({
                theme: 'bootstrap4',
                placeholder: '--Please select--',
                allowClear: true,
            });
            $('#select2').on('change', function (e) {
                @this.
                set('position', $(this).val());
            });
        });
    </script>
@endpush
