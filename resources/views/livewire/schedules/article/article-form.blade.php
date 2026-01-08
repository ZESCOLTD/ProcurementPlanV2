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


    <div class="card">

        <div class="card-body table-responsive p-0">
            <table class="table table-head-fixed table-hover table-striped table-bordered">
                <thead>
                <tr class="text-nowrap text-uppercase">
                    <th>annual tag</th>

                    <th>article code</th>
                    <th>article description</th>
                    <th>quantity</th>

                    <th>unit cost</th>
                    <th>budget amount</th>


                </tr>
                </thead>
                <tbody>
                @forelse(App\Models\ScheduleArticle::where("id",$procurementSchedule->id)->get() as $item)
                    <tr class="text-left">
                        <td>{{$item->annual_tag ?? "----" }}</td>

                        {{--                            <td>{{$item->code_group ?? "----" }}</td>--}}
                        {{--                            <td >{{$item->code_group_description ?? "----" }}</td>--}}
                        {{--                            <td >{{$item->code_subgroup ?? "----" }}</td>--}}
                        {{--                            <td >{{$item->code_sub_group_description ?? "----" }}</td>--}}
                        {{--                            <td >{{$item->code_class ?? "----" }}</td>--}}
                        {{--                            <td >{{$item->code_class_description ?? "----" }}</td>--}}
                        <td>{{$item->article_code ?? "----" }}</td>
                        <td>{{$item->article_description ?? "----" }}
                            {{--                                <a href="{{route('procurementPlan.code-group.code-subgroup.code-class.code-article.item.index',[$item->code_group,$item->code_subgroup,$item->code_class,$item->article_code])}}">--}}
                            {{--                                    {{$item->article_description ?? "----" }}--}}
                            {{--                                </a>--}}
                        </td>
                        <td>{{$item->quantity ?? "----" }}</td>
                        {{--                            <td class="text-left">{{$item->currency ?? "----" }}</td>--}}
                        <td>{{number_format($item->articleCombined->price_map ?? 0,2) ?? "----" }}</td>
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
        <!-- /.card-body -->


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
                                        <label>Procurement Method</label>
                                        <select
                                            wire:model="procurementSchedule.procurement_method"
                                            class="form-control"
                                        >
                                            <option value="" selected hidden></option>
                                            @foreach($procurementMethods as $item)
                                                <option value="{{$item->id}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>

                                        @error('procurementSchedule.procurement_method')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>

                                </div>


                            </div>

                            <div class="row">

                                <div class="col-md-6">

                                    <div class="form-group">
                                        <label>Funds Source</label>
                                        <select
                                            wire:model="procurementSchedule.funds_source"
                                            class="form-control"
                                            id="quarter"
                                            name="quarter"
                                        >
                                            <option value="" selected hidden></option>
                                            @foreach($fundsSources as $item)
                                                <option value="{{$item->name}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>

                                        @error('procurementSchedule.funds_source')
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
                                            wire:model.live.debounce="procurementSchedule.advertising"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                        />

                                        <span>{{!is_null($procurementSchedule->advertising) ? date("l jS F Y", strtotime($procurementSchedule->advertising)): ""}}</span>
                                        @error('procurementSchedule.advertising')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Quarter</label>
                                        <input
                                            wire:model.live.debounce="procurementSchedule.quarter"
                                            type="text"
                                            class="form-control"
                                            readonly
                                        />

                                        @error('procurementSchedule.quarter')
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
                                            wire:model.live.debounce="procurementSchedule.tender_close_open"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->tender_close_open) ? date("l jS F Y", strtotime($procurementSchedule->tender_close_open)): ""}}</span>
                                        @error('procurementSchedule.tender_close_open')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tender Evaluation</label>
                                        <input
                                            wire:model.live.debounce="procurementSchedule.tender_evaluation"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->tender_evaluation) ? date("l jS F Y", strtotime($procurementSchedule->tender_evaluation)): ""}}</span>
                                        @error('procurementSchedule.tender_evaluation')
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
                                            wire:model.live.debounce="procurementSchedule.committee_approval"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->committee_approval) ? date("l jS F Y", strtotime($procurementSchedule->committee_approval)): ""}}</span>
                                        @error('procurementSchedule.committee_approval')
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
                                            wire:model.live.debounce="procurementSchedule.award_notification"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->award_notification) ? date("l jS F Y", strtotime($procurementSchedule->award_notification)): ""}}</span>
                                        @error('procurementSchedule.award_notification')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">

                                        <label>Internal Legal Review</label>
                                        <input
                                            wire:model.live.debounce="procurementSchedule.contract_clearance_min"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->contract_clearance_min) ? date("l jS F Y", strtotime($procurementSchedule->contract_clearance_min)): ""}}</span>
                                        @error('procurementSchedule.contract_clearance_min')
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
                                            wire:model.live.debounce="procurementSchedule.contract_clearance_attorney"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->contract_clearance_attorney) ? date("l jS F Y", strtotime($procurementSchedule->contract_clearance_attorney)): ""}}</span>
                                        @error('procurementSchedule.contract_clearance_auditor')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Signing</label>
                                        <input
                                            wire:model.live.debounce="procurementSchedule.contract_signing"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->contract_signing) ? date("l jS F Y", strtotime($procurementSchedule->contract_signing)): ""}}</span>
                                        @error('procurementSchedule.contract_signing')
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
                                            wire:model.live.debounce="procurementSchedule.contract_execution"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($procurementSchedule->advertising)->toDateString()}}"
                                        />

                                        <span>{{!is_null($procurementSchedule->contract_execution) ? date("l jS F Y", strtotime($procurementSchedule->contract_execution)): ""}}</span>
                                        @error('procurementSchedule.contract_execution')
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
                                            wire:model.live.debounce="procurementSchedule.contract_duration"
                                            type="number"
                                            step="1"
                                            class="form-control"
                                            min="0"
                                        />

                                        @error('procurementSchedule.contract_duration')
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
                                            wire:model.live.debounce="procurementSchedule.project_completion"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($procurementSchedule->project_completion)->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($procurementSchedule->project_completion) ? date("l jS F Y", strtotime($procurementSchedule->project_completion)): ""}}</span>
                                        @error('procurementSchedule.project_completion')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>


                        </div>

                        <div class="modal-footer">
                            <a href="{{ route('schedule.article.index') }}"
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
