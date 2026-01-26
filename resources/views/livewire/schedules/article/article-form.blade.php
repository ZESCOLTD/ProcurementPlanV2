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
                       href="{{ route('schedule.article.show', $procurementSchedule) }}"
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


    <div class="row">

        <div class="col-md-6">
            <div class="card">

                <div class="card-header text-bold text-lg">
                    Planned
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
{{--                                            min="{{now()->toDateString()}}"--}}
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
                            <a href="{{ route('schedule.article.show', $procurementSchedule) }}"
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

        <div class="col-md-6">
            <div class="card">

                <div class="card-header text-bold text-lg">
                    Actual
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
                                            wire:model="procurementScheduleItem.funds_source_actual"
                                            class="form-control"
                                            id="quarter"
                                            name="quarter"
                                        >
                                            <option value="" selected hidden></option>
                                            @foreach($fundsSources as $item)
                                                <option value="{{$item->name}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>

                                        @error('procurementScheduleItem.funds_source_actual')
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
                                                wire:model.live="procurementScheduleItem.budget_amount_actual"
                                                type="number"
                                                class="form-control"
                                                min="1"

                                            />

                                        </div>

                                        <span>ZMW {{!is_null($procurementScheduleItem->budget_amount_actual) ? number_format( (int) $procurementScheduleItem->budget_amount_actual,2): 0}}</span>
                                        @error('procurementScheduleItem.budget_amount_actual')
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
                                            wire:model="procurementScheduleItem.procurement_method_actual"
                                            class="form-control"
                                        >
                                            <option value="" selected hidden></option>
                                            @foreach($procurementMethods as $item)
                                                <option value="{{$item->id}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>

                                        @error('procurementScheduleItem.procurement_method_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.advertising_actual"
                                            type="date"
                                            class="form-control"
{{--                                            min="{{now()->toDateString()}}"--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->advertising_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->advertising_actual)): ""}}</span>
                                        @error('procurementScheduleItem.advertising_actual')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Quarter</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.quarter_actual"
                                            type="text"
                                            class="form-control"
                                            readonly
                                        />

                                        @error('procurementScheduleItem.quarter_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.tender_close_open_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->tender_close_open_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->tender_close_open_actual)): ""}}</span>
                                        @error('procurementScheduleItem.tender_close_open_actual')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tender Evaluation</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.tender_evaluation_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->tender_evaluation_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->tender_evaluation_actual)): ""}}</span>
                                        @error('procurementScheduleItem.tender_evaluation_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.committee_approval_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->committee_approval_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->committee_approval_actual)): ""}}</span>
                                        @error('procurementScheduleItem.committee_approval_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.award_notification_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->award_notification_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->award_notification_actual)): ""}}</span>
                                        @error('procurementScheduleItem.award_notification_actual')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">

                                        <label>Internal Legal Review</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.contract_clearance_min_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_clearance_min_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_clearance_min_actual)): ""}}</span>
                                        @error('procurementScheduleItem.contract_clearance_min_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.contract_clearance_attorney_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_clearance_attorney_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_clearance_attorney_actual)): ""}}</span>
                                        @error('procurementScheduleItem.contract_clearance_attorney_actual')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Signing</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.contract_signing_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_signing_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_signing_actual)): ""}}</span>
                                        @error('procurementScheduleItem.contract_signing_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.contract_execution_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($procurementScheduleItem->advertising)->toDateString()}}"
                                        />

                                        <span>{{!is_null($procurementScheduleItem->contract_execution_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->contract_execution_actual)): ""}}</span>
                                        @error('procurementScheduleItem.contract_execution_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.contract_duration_actual"
                                            type="number"
                                            step="1"
                                            class="form-control"
                                            min="0"
                                        />

                                        @error('procurementScheduleItem.contract_duration_actual')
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
                                            wire:model.live.debounce="procurementScheduleItem.project_completion_actual"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($procurementScheduleItem->project_completion_actual)->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementScheduleItem->project_completion_actual) ? date("l jS F Y", strtotime($procurementScheduleItem->project_completion_actual)): ""}}</span>
                                        @error('procurementScheduleItem.project_completion')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tender Number</label>
                                        <input
                                            wire:model.live.debounce="procurementScheduleItem.tender_number"
                                            type="text"
                                            class="form-control"

                                        />

                                        @error('procurementScheduleItem.tender_number')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>


                        </div>

                        <div class="modal-footer">
                            <a href="{{ route('schedule.article.show', $procurementSchedule) }}"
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
