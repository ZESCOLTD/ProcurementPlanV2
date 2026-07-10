<div class="row">
    <div class="col-md-12">

        @if ($message = Session::get('message'))
            <div class="alert alert-success alert-block">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <p>{{ $message }}</p>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body pb-2">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div class="mb-3 mb-md-0">
                        <h5 class="mb-1 font-weight-bold">Corporate Submission Classes</h5>
                        <p class="text-muted mb-0">
                            Review class-level procurement submissions by group, subgroup, quantity, and budget.
                        </p>
                    </div>

                    <div class="d-flex flex-wrap">
                        <a class="btn btn-outline-success mr-2 mb-2"
                           wire:click="download">
                            <span class="btn-label">
                                <i class="fa fa-file-export"></i>
                            </span>
                            Excel Download

                            <span wire:loading
                                  wire:target="download">
                                <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                            </span>
                        </a>

                        @if($codeGroup)
                            <a class="btn btn-outline-secondary mb-2"
                               href="{{ route('submission.corporate.group.codeGroup.sub-group.index', [$codeGroup]) }}">
                                <i class="fa fa-backward"></i> Back
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-info">
                        <i class="fas fa-layer-group"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Classes Found</span>
                        <span class="info-box-number">{{ number_format($summary['classes'] ?? 0) }}</span>
                        <small class="text-muted">{{ number_format($summary['subgroups'] ?? 0) }} subgroups</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-cubes"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Quantity</span>
                        <span class="info-box-number">{{ number_format($summary['quantity'] ?? 0) }}</span>
                        <small class="text-muted">Across filtered classes</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-warning">
                        <i class="fas fa-wallet"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Budget Amount</span>
                        <span class="info-box-number">ZMW {{ number_format($summary['budget'] ?? 0, 2) }}</span>
                        <small class="text-muted">{{ number_format($summary['annual_tags'] ?? 0) }} annual tag(s)</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-secondary">
                        <i class="fas fa-filter"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Current Scope</span>
                        <span class="info-box-number">
                            {{ $codeSubGroup ? 'Subgroup '.$codeSubGroup : ($codeGroup ? 'Group '.$codeGroup : 'All Groups') }}
                        </span>
                        <small class="text-muted">{{ number_format($summary['groups'] ?? 0) }} group(s) in view</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <div class="row align-items-end">
                    <div class="col-lg-3 col-md-6">
                        <label class="text-muted text-uppercase small mb-1">Group Description</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="groupDescription"
                                   type="search"
                                   class="form-control"
                                   placeholder="Filter by group">
                            <div class="input-group-append">
                                <span wire:loading
                                      wire:target="groupDescription"
                                      class="input-group-text">
                                    <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                                </span>
                                <span wire:loading.remove
                                      wire:target="groupDescription"
                                      class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 mt-3 mt-md-0">
                        <label class="text-muted text-uppercase small mb-1">Subgroup Description</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="subGroupDescription"
                                   type="search"
                                   class="form-control"
                                   placeholder="Filter by subgroup">
                            <div class="input-group-append">
                                <span wire:loading
                                      wire:target="subGroupDescription"
                                      class="input-group-text">
                                    <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                                </span>
                                <span wire:loading.remove
                                      wire:target="subGroupDescription"
                                      class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 mt-3 mt-lg-0">
                        <label class="text-muted text-uppercase small mb-1">Class Description</label>
                        <div class="input-group">
                            <input wire:model.live.debounce.500ms="classDescription"
                                   type="search"
                                   class="form-control"
                                   placeholder="Filter by class">
                            <div class="input-group-append">
                                <span wire:loading
                                      wire:target="classDescription"
                                      class="input-group-text">
                                    <i class="fas fa-1x fa-sync-alt fa-spin"></i>
                                </span>
                                <span wire:loading.remove
                                      wire:target="classDescription"
                                      class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6 mt-3 mt-lg-0">
                        <div class="text-md-right text-muted">
                            Showing {{ $dataset->firstItem() ?? 0 }} to {{ $dataset->lastItem() ?? 0 }}
                            of {{ number_format($dataset->total()) }} class record(s)
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body table-responsive p-0" style="height: 70vh;">
                <table class="table table-head-fixed table-hover table-striped table-bordered mb-0">
                    <thead>
                    <tr class="text-nowrap text-uppercase">
                        <th>annual tag</th>
                        <th>group code</th>
                        <th>group description</th>
                        <th>subgroup code</th>
                        <th>subgroup description</th>
                        <th>class code</th>
                        <th>class description</th>
                        <th class="text-right">quantity</th>
                        <th>currency</th>
                        <th class="text-right">budget amount</th>
                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($dataset as $item)
                        <tr class="text-left">
                            <td>
                                <span class="font-weight-bold">{{ $item->annual_tag ?? '----' }}</span>
                                <span class="text-muted">({{ $item->version ?? '----' }})</span>
                            </td>

                            <td>{{ $item->code_group ?? '----' }}</td>
                            <td>{{ $item->code_group_description ?? '----' }}</td>

                            <td>{{ $item->code_subgroup ?? '----' }}</td>
                            <td>{{ $item->code_sub_group_description ?? '----' }}</td>

                            <td>
                                <span class="badge badge-light border">{{ $item->code_class ?? '----' }}</span>
                            </td>
                            <td class="text-left">
                                <a class="font-weight-bold"
                                   href="{{ route('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', [$item->code_group, $item->code_subgroup, $item->code_class]) }}">
                                    {{ $item->code_class_description ?? '----' }}
                                </a>
                            </td>

                            <td class="text-right">{{ is_numeric($item->quantity) ? number_format($item->quantity) : '----' }}</td>
                            <td>{{ $item->currency ?? 'ZMW' }}</td>
                            <td class="text-right">
                                {{ is_numeric($item->budget_amount) ? number_format($item->budget_amount, 2) : '----' }}
                            </td>

                            <td class="text-center">
                                <div class="btn-group">
                                    <button type="button"
                                            class="btn btn-outline-success btn-sm dropdown-toggle"
                                            data-toggle="dropdown">
                                        Action <span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item"
                                           href="{{ route('submission.corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.index', [$item->code_group, $item->code_subgroup, $item->code_class]) }}">
                                            <i class="fas fa-list-ul mr-2"></i> View Articles
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="text-center text-muted py-5">
                                <i class="fas fa-search d-block mb-2"></i>
                                <strong>No class records found</strong>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if($dataset instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div class="card-footer bg-white">
                    {{ $dataset->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
