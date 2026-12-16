<div class="row">
    <div class="col-md-12">

        @if ($message = Session::get('message'))
            <div class="alert alert-success alert-block">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <p>{{ $message }}</p>
            </div>
        @endif

        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
            <h2 class="h4 font-weight-bold mb-2">Corporate aggregation: account codes</h2>
            <button type="button" class="btn btn-outline-success mb-2"
                    wire:click="download" wire:loading.attr="disabled" wire:target="download">
                <i class="fas fa-file-export mr-1" wire:loading.remove wire:target="download" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="download">Download Excel</span>
                <span wire:loading wire:target="download"><i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i>Downloading…</span>
            </button>
        </div>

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




        <div class="card">
            <div class="card-header">
                <div class="row">
                    <div class="col-md-3">
                        <label>AccountCode</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="searchTerm"
                                   type="search"
                                   class="form-control" autocomplete="off"
                                   placeholder="e.g. 5100, 5200"
                            >
                            <div class="input-group-append">
                                <span wire:loading
                                      wire:target="searchTerm"
                                      class="input-group-text">
                                    <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                                </span>
                            </div>
                        </div>
                        @if (($filterCounts['searchTerm'] ?? 0) > 1)
                            <small class="text-success">{{ number_format($filterCounts['searchTerm']) }} values</small>
                        @endif

                    </div>

                    <div class="col-md-3">

                        <label>Business Unit (code or name)</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="searchTermBusinessUnit"
                                   type="search"
                                   class="form-control" autocomplete="off"
                                   placeholder="e.g. 1409100, 1501400"
                            >
                            <div class="input-group-append">
                                <span wire:loading
                                      wire:target="searchTermBusinessUnit"
                                      class="input-group-text">
                                    <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                                </span>
                            </div>
                        </div>
                        @if (($filterCounts['searchTermBusinessUnit'] ?? 0) > 1)
                            <small class="text-success">{{ number_format($filterCounts['searchTermBusinessUnit']) }} values</small>
                        @endif

                    </div>

                    <div class="col-md-3">

                        <label>Cost Unit (code or name)</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="searchTermCostUnit"
                                   type="search"
                                   class="form-control" autocomplete="off"
                                   placeholder="e.g. 1409101, 1501402"
                            >
                            <div class="input-group-append">
                                <span wire:loading
                                      wire:target="searchTermCostUnit"
                                      class="input-group-text">
                                    <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                                </span>
                            </div>
                        </div>
                        @if (($filterCounts['searchTermCostUnit'] ?? 0) > 1)
                            <small class="text-success">{{ number_format($filterCounts['searchTermCostUnit']) }} values</small>
                        @endif

                    </div>

                    <div class="col-md-3">
                        <x-sort-select :options="$sortOptions" id="account-code-sort" wire:model.live="sort" />
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters"
                                @disabled(!$hasFilters)>Clear filters</button>
                    </div>
                </div>

                <div class="small text-muted mt-2">
                    Type one value, or several separated by commas or spaces. Paste a column from Excel to filter by many.
                    End a value with <code>*</code> to match the start (e.g. <code>51*</code>).
                    The Excel download holds everything these filters match, not just this page.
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


                        <th>account code</th>
                        {{--                        <th>article description</th>--}}
                        <th>procurement description</th>

                        <th>quantity</th>
                        <th>unit cost</th>
                        <th>budget amount</th>

                        <th>tender advertised at</th>
                        <th>contract execution at</th>
                        <th>contract completion at</th>
                        <th>contract duration</th>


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



                            <td>{{$item->account_code ?? "----" }}</td>
                            {{--                            <td>{{$item->article_description ?? "----" }} </td>--}}
                            <td>{{$item->procurement_description ?? "----" }}</td>

                            <td>{{$item->quantity ?? "----" }}</td>
                            <td class="text-nowrap"> ZMW {{number_format($item->unit_cost,2) ?? "----" }}</td>
                            <td class="text-nowrap"> ZMW{{number_format($item->budget_amount,2) ?? "----" }}</td>

                            <td class="text-nowrap">{{!is_null($item->tender_advertised_at) ?  date("d M Y", strtotime($item->tender_advertised_at)) : " "}}</td>
                            <td class="text-nowrap">{{!is_null($item->contract_execution_at) ?  date("d M Y", strtotime($item->contract_execution_at)) : " "}}</td>
                            <td class="text-nowrap">{{!is_null($item->contract_completion_at) ?  date("d M Y", strtotime($item->contract_completion_at)) : " "}}</td>
                            <td>{{$item->contract_duration ?? "----" }}</td>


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
