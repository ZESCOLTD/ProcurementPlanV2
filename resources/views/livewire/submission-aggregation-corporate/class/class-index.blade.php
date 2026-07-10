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
                                <button type="button"
                                        class="btn btn-link font-weight-bold p-0 text-left"
                                        wire:click="showArticles(@js($item->code_group), @js($item->code_subgroup), @js($item->code_class), @js($item->code_class_description))">
                                    {{ $item->code_class_description ?? '----' }}
                                </button>
                            </td>

                            <td class="text-right">{{ is_numeric($item->quantity) ? number_format($item->quantity) : '----' }}</td>
                            <td>{{ $item->currency ?? 'ZMW' }}</td>
                            <td class="text-right">
                                {{ is_numeric($item->budget_amount) ? number_format($item->budget_amount, 2) : '----' }}
                            </td>

                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-outline-success btn-sm"
                                        wire:click="showArticles(@js($item->code_group), @js($item->code_subgroup), @js($item->code_class), @js($item->code_class_description))"
                                        wire:loading.attr="disabled"
                                        wire:target="showArticles">
                                    <i class="fas fa-list-ul mr-1"></i>
                                    View Articles
                                    <span wire:loading
                                          wire:target="showArticles">
                                        <i class="fas fa-1x fa-sync-alt fa-spin ml-1"></i>
                                    </span>
                                </button>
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

        <div wire:ignore.self
             class="modal fade"
             id="classArticlesModal"
             tabindex="-1"
             role="dialog"
             aria-labelledby="classArticlesModalLabel"
             aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="classArticlesModalLabel">
                                Articles for Class {{ $selectedClass['code_class'] ?? '----' }}
                            </h5>
                            <small class="text-muted">
                                {{ $selectedClass['code_class_description'] ?? 'No class selected' }}
                            </small>
                        </div>
                        <button type="button"
                                class="close"
                                data-dismiss="modal"
                                aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body p-0">
                        <div class="px-3 pt-3">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="border rounded p-2 h-100">
                                        <span class="text-muted text-uppercase small d-block">Articles</span>
                                        <strong>{{ number_format($selectedClassArticleSummary['articles'] ?? 0) }}</strong>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="border rounded p-2 h-100">
                                        <span class="text-muted text-uppercase small d-block">Total Quantity</span>
                                        <strong>{{ number_format($selectedClassArticleSummary['quantity'] ?? 0) }}</strong>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="border rounded p-2 h-100">
                                        <span class="text-muted text-uppercase small d-block">Budget Amount</span>
                                        <strong>ZMW {{ number_format($selectedClassArticleSummary['budget'] ?? 0, 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 60vh;">
                            <table class="table table-head-fixed table-hover table-striped table-bordered mb-0">
                                <thead>
                                <tr class="text-nowrap text-uppercase">
                                    <th>annual tag</th>
                                    <th>article code</th>
                                    <th>article description</th>
                                    <th>unit</th>
                                    <th class="text-right">quantity</th>
                                    <th>currency</th>
                                    <th class="text-right">budget amount</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($selectedClassArticles as $article)
                                    <tr>
                                        <td>
                                            <span class="font-weight-bold">{{ $article['annual_tag'] ?? '----' }}</span>
                                            <span class="text-muted">({{ $article['version'] ?? '----' }})</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-light border">{{ $article['article_code'] ?? '----' }}</span>
                                        </td>
                                        <td class="font-weight-bold">{{ $article['article_description'] ?? '----' }}</td>
                                        <td>{{ $article['unit_of_measure'] ?? '----' }}</td>
                                        <td class="text-right">
                                            {{ is_numeric($article['quantity'] ?? null) ? number_format($article['quantity']) : '----' }}
                                        </td>
                                        <td>ZMW</td>
                                        <td class="text-right">
                                            {{ is_numeric($article['budget_amount'] ?? null) ? number_format($article['budget_amount'], 2) : '----' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="100%" class="text-center text-muted py-5">
                                            <i class="fas fa-search d-block mb-2"></i>
                                            <strong>No article records found for this class</strong>
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-dismiss="modal">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @script
        <script>
            $wire.on('show-class-articles-modal', function () {
                $('#classArticlesModal').modal('show');
            });
        </script>
        @endscript
    </div>
</div>
