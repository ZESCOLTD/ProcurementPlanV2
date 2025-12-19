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
                       href="{{ route('submission.article.index') }}"
                    >
                        <i class="fa fa-backward"></i> Back
                    </a>

                </div>

            </div>
            <!-- /.card -->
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
                                        <label class="text-capitalize">procurement activity description</label>
                                        <textarea
                                            wire:model="submission.procurement_description"
                                            class="form-control"
                                            style="color: black;resize: none;"
                                            rows="2"
                                        ></textarea>

                                        @error('submission.procurement_description')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">

                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>Article Code/Description</label>

                                        <div wire:ignore>
                                            <select class="form-control"
                                                    id="sel_man_no"
                                            >
                                            </select>
                                        </div>


                                    </div>
                                </div>

                            </div>


                            <div class="card elevation-3">

                                <div class="card-body">

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="text-capitalize">article description</label>
                                                <textarea
                                                    wire:model="submission.article_description"
                                                    class="form-control"
                                                    style="color: black;resize: none;"
                                                    rows="2"
                                                    readonly
                                                ></textarea>

                                                @error('submission.article_description')
                                                <span class="error text-red">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Price MAP</label>
                                                <div class="input-group">
                                                    <input
                                                        wire:model="submission.price_map"
                                                        type="text"
                                                        class="form-control"
                                                        readonly
                                                    />
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">ZMW</span>
                                                    </div>
                                                </div>

                                                @error('submission.price_map')
                                                <span class="error text-red">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Unit of Measure</label>

                                                <input
                                                    wire:model="submission.unit_of_measure"
                                                    type="text"
                                                    class="form-control"
                                                    readonly
                                                />


                                                @error('submission.unit_of_measure')
                                                <span class="error text-red">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>

                                    </div>

                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Quantity</label>
                                        <input
                                            wire:model.live="submission.quantity"
                                            type="number"
                                            class="form-control"
                                            min="1"
                                        />

                                        @error('submission.quantity')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Unit Cost</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">ZMW</span>
                                            </div>
                                            <input
                                                wire:model.live="submission.unit_cost"
                                                type="number"
                                                class="form-control"
                                                min="1"
                                                step="0.01"
                                            />

                                        </div>

                                        <span>ZMW {{!is_null($submission->unit_cost) ? number_format((double) $submission->unit_cost,2): 0}}</span>
                                        @error('submission.unit_cost')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Budget Amount</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">ZMW</span>
                                            </div>
                                            <input
                                                wire:model="submission.budget_amount"
                                                type="number"
                                                class="form-control"
                                                min="1"
                                            />

                                        </div>

                                        <span>ZMW {{!is_null($submission->budget_amount) ? number_format($submission->budget_amount,2): 0}}</span>
                                        @error('submission.budget_amount')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>BU Code</label>
                                        <input
                                            wire:model.live="submission.bu_code"
                                            type="text"
                                            class="form-control"
                                            readonly
                                        />


                                        @error('submission.bu_code')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>BU Name</label>
                                        <input
                                            wire:model="submission.bu_name"
                                            type="text"
                                            class="form-control"
                                            readonly

                                        />


                                        @error('submission.bu_name')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>CC Code</label>
                                        <input
                                            wire:model.live="submission.cc_code"
                                            type="text"
                                            class="form-control"
                                            readonly
                                        />


                                        @error('submission.cc_code')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>CC Name</label>
                                        <input
                                            wire:model="submission.cc_name"
                                            type="text"
                                            class="form-control"
                                            readonly

                                        />


                                        @error('submission.cc_name')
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
                                            wire:model="submission.funding_source"
                                            class="form-control"
                                            id="quarter"
                                            name="quarter"
                                        >
                                            <option value="" selected hidden></option>
                                            @foreach($fundsSources as $item)
                                                <option value="{{$item->name}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>

                                        @error('submission.funds_source')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>

                                </div>


                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tender Advertised</label>
                                        <input
                                            wire:model="submission.tender_advertised_at"
                                            type="date"
                                            class="form-control"
                                            min="{{now()->toDateString()}}"
                                        />

                                        <span>{{!is_null($submission->tender_advertised_at) ? date("l jS F Y", strtotime($submission->tender_advertised_at)): ""}}</span>
                                        @error('submission.tender_advertised_at')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                {{--                                <div class="col-md-6">--}}
                                {{--                                    <div class="form-group">--}}
                                {{--                                        <label>Quarter</label>--}}
                                {{--                                        <input--}}
                                {{--                                            wire:model="procurementSchedule.quarter"--}}
                                {{--                                            type="text"--}}
                                {{--                                            class="form-control"--}}
                                {{--                                            readonly--}}
                                {{--                                        />--}}

                                {{--                                        @error('procurementSchedule.quarter')--}}
                                {{--                                        <span class="error text-red">{{ $message }}</span>--}}
                                {{--                                        @enderror--}}
                                {{--                                    </div>--}}
                                {{--                                </div>--}}

                            </div>

                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contract Execution</label>
                                        <input
                                            wire:model.live="submission.contract_execution_at"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($submission->contract_execution_at)->toDateString()}}"
                                        />

                                        <span>{{!is_null($submission->contract_execution_at) ? date("l jS F Y", strtotime($submission->contract_execution_at)): ""}}</span>
                                        @error('submission.contract_execution_at')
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
                                            wire:model.live="submission.contract_completion_at"
                                            type="date"
                                            class="form-control"
                                            min="{{\Carbon\Carbon::parse($submission->contract_execution_at)->toDateString()}}"
                                            {{--                                            readonly--}}
                                        />

                                        <span>{{!is_null($submission->contract_completion_at) ? date("l jS F Y", strtotime($submission->contract_completion_at)): ""}}</span>
                                        @error('submission.contract_completion_at')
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
                                            wire:model="submission.contract_duration"
                                            type="number"
                                            step="1"
                                            class="form-control"
                                            min="0"
                                        />

                                        @error('submission.contract_duration')
                                        <span class="error text-red">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                            </div>


                        </div>

                        <div class="modal-footer">

                            @error('duplicate') <span class="error text-danger">{{ $message }}</span> @enderror
                            <br/>

                            <a href="{{ route('submission.article.index') }}"
                               class="btn btn-outline-secondary">
                                Cancel
                            </a>

                            <div wire:loading>
                                Loading, please wait...
                            </div>
                            @if($submission->exists)
                                <button wire:loading.remove
                                        wire:click="delete"
                                        type="submit" class="btn btn-outline-danger">
                                    Delete
                                </button>
                            @endif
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
    <script type="text/javascript">

        var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');

        document.addEventListener("DOMContentLoaded", () => {
            let el = $('#sel_man_no');


            // Initialize Select2
            function initSelect() {
                el.select2({
                    theme: 'bootstrap4',
                    placeholder: '{{ __("Select your option") }}',
                    allowClear: true,
                    ajax: {
                        url: "{{ route('getArticleCodes') }}",
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return {
                                _token: CSRF_TOKEN,
                                search: params.term || "", // search term
                                page: params.page || 1
                            };
                        },
                        complete: function (response) {
                            console.log(response);

                        }
                    },
                    cache: true,
                });
            }


            // Initialize the select2 when Livewire is loaded
            Livewire.hook('message.processed', (message, component) => {
                initSelect();

            });


            // Change event for select2 to update Livewire model
            el.on('change', function (e) {
                @this.
                set('selectedArticleCode', el.select2("val"));
            });


            // Initialize Select2 on load
            initSelect();

        });
    </script>
@endpush
