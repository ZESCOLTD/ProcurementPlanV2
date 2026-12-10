@props([
    'kind' => 'article',
    'submission',
    'fundsSources' => [],
    'buCcEditable' => false,
    'budgetCalculated' => false,
    'duplicateOf' => null,
    'priceMap' => null,
])

@php
    $attrs = $submission->getAttributes();
    // Raw values: reading a blank date through the cast would return "now".
    $raw = fn ($key) => \Illuminate\Support\Arr::get($attrs, $key);
    $human = function ($key) use ($raw) {
        $value = $raw($key);
        if (blank($value)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value)->format('l, j F Y');
        } catch (\Throwable $e) {
            return null;
        }
    };
    $money = fn ($value) => is_numeric($value) ? number_format((float) $value, 2) : '0.00';

    $quantity = $raw('quantity');
    $unitCost = $raw('unit_cost');
    $calculated = is_numeric($quantity) && is_numeric($unitCost) ? round($quantity * $unitCost, 2) : null;
    $budget = $raw('budget_amount');
    $budgetDiffers = !$budgetCalculated && $calculated !== null && is_numeric($budget) && abs($calculated - (float) $budget) > 0.005;

    $listRoute = 'submission.' . $kind . '.index';
    $isNew = !$submission->exists;
    $fundingSource = $raw('funding_source');
    $fundingNames = collect($fundsSources)->map(fn ($f) => is_object($f) ? $f->name : $f)->filter()->values();

    $invalid = fn ($field) => $errors->has($field) ? ' is-invalid' : '';
    $duration = $raw('contract_duration');
@endphp

<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div>
            <h4 class="mb-0">
                {{ $isNew ? 'New' : 'Edit' }} {{ $kind }} submission
                @if (!$isNew)
                    <small class="text-muted">#{{ $submission->getKey() }}</small>
                @endif
            </h4>
            <small class="text-muted">
                Budget year {{ filled($submission->budget_year) ? $submission->budget_year : $submission->annual_tag }} &middot; version {{ filled($submission->budget_version) ? $submission->budget_version : $submission->version }}
            </small>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route($listRoute) }}">
            <i class="fa fa-arrow-left"></i> Back to list
        </a>
    </div>

    @if ($message = Session::get('message'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ $message }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Please fix the following before saving:</strong>
            <ul class="mb-0 mt-1 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            @if ($duplicateOf)
                <a class="btn btn-sm btn-outline-danger mt-2" href="{{ route('submission.' . $kind . '.edit', $duplicateOf) }}">
                    Open the existing record #{{ $duplicateOf }}
                </a>
            @endif
        </div>
    @endif

    <form wire:submit="submit" novalidate>
        <div class="row">
            <div class="col-lg-8">

                {{-- Item --}}
                <div class="card card-outline card-success">
                    <div class="card-header"><h5 class="card-title mb-0">{{ ucfirst($kind) }}</h5></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="procurement_description">Procurement activity description</label>
                            <textarea id="procurement_description"
                                      wire:model.blur="submission.procurement_description"
                                      class="form-control{{ $invalid('submission.procurement_description') }}"
                                      rows="3" maxlength="900"></textarea>
                            @error('submission.procurement_description')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                        </div>

                        {{ $itemFields ?? '' }}
                    </div>
                </div>

                {{-- Cost & funding --}}
                <div class="card card-outline card-success">
                    <div class="card-header"><h5 class="card-title mb-0">Cost &amp; funding</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="quantity">Quantity</label>
                                    <input id="quantity" type="number" min="1" step="1" inputmode="numeric"
                                           wire:model.live.debounce.400ms="submission.quantity"
                                           class="form-control{{ $invalid('submission.quantity') }}">
                                    @error('submission.quantity')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="unit_cost">Unit cost</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">ZMW</span></div>
                                        <input id="unit_cost" type="number" min="0" step="0.01" inputmode="decimal"
                                               wire:model.live.debounce.400ms="submission.unit_cost"
                                               class="form-control{{ $invalid('submission.unit_cost') }}">
                                    </div>
                                    @error('submission.unit_cost')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    @if (is_numeric($priceMap))
                                        <small class="text-muted">
                                            Catalogue price: ZMW {{ $money($priceMap) }}
                                            @if ((float) $unitCost !== (float) $priceMap)
                                                &middot; <a href="#" wire:click.prevent="useCatalogPrice">use it</a>
                                            @endif
                                        </small>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="budget_amount">Budget amount</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">ZMW</span></div>
                                        <input id="budget_amount" type="number" min="0" step="0.01" inputmode="decimal"
                                               wire:model.blur="submission.budget_amount"
                                               @if ($budgetCalculated) readonly @endif
                                               class="form-control{{ $invalid('submission.budget_amount') }}">
                                    </div>
                                    @error('submission.budget_amount')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    @if ($budgetCalculated)
                                        <small class="text-muted">Calculated as quantity &times; unit cost.</small>
                                    @elseif ($budgetDiffers)
                                        <small class="text-warning">
                                            Quantity &times; unit cost is ZMW {{ $money($calculated) }}
                                            &middot; <a href="#" wire:click.prevent="applyCalculatedBudget">use calculated amount</a>
                                        </small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="funding_source">Source of funds</label>
                                    <select id="funding_source" wire:model="submission.funding_source"
                                            class="form-control{{ $invalid('submission.funding_source') }}">
                                        <option value="">Select a source of funds</option>
                                        @if (filled($fundingSource) && !$fundingNames->contains($fundingSource))
                                            <option value="{{ $fundingSource }}">{{ $fundingSource }} (current)</option>
                                        @endif
                                        @foreach ($fundingNames as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                    @error('submission.funding_source')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Schedule --}}
                <div class="card card-outline card-success">
                    <div class="card-header"><h5 class="card-title mb-0">Schedule</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tender_advertised_at">Tender advertised</label>
                                    <input id="tender_advertised_at" type="date"
                                           wire:model.live="submission.tender_advertised_at"
                                           class="form-control{{ $invalid('submission.tender_advertised_at') }}">
                                    @if ($human('tender_advertised_at'))
                                        <small class="text-muted">{{ $human('tender_advertised_at') }}</small>
                                    @endif
                                    @error('submission.tender_advertised_at')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="contract_execution_at">Contract execution</label>
                                    <input id="contract_execution_at" type="date"
                                           wire:model.live="submission.contract_execution_at"
                                           class="form-control{{ $invalid('submission.contract_execution_at') }}">
                                    @if ($human('contract_execution_at'))
                                        <small class="text-muted">{{ $human('contract_execution_at') }}</small>
                                    @endif
                                    @error('submission.contract_execution_at')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="contract_completion_at">Contract completion</label>
                                    <input id="contract_completion_at" type="date"
                                           @if (filled($raw('contract_execution_at'))) min="{{ \Illuminate\Support\Str::of($raw('contract_execution_at'))->substr(0, 10) }}" @endif
                                           wire:model.live="submission.contract_completion_at"
                                           class="form-control{{ $invalid('submission.contract_completion_at') }}">
                                    @if ($human('contract_completion_at'))
                                        <small class="text-muted">{{ $human('contract_completion_at') }}</small>
                                    @endif
                                    @error('submission.contract_completion_at')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label for="contract_duration">Contract duration (days)</label>
                                    <input id="contract_duration" type="number" min="0" step="1"
                                           wire:model.blur="submission.contract_duration"
                                           class="form-control{{ $invalid('submission.contract_duration') }}">
                                    <small class="text-muted">Filled in from the execution and completion dates.</small>
                                    @error('submission.contract_duration')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Business unit --}}
                <div class="card card-outline card-success">
                    <div class="card-header"><h5 class="card-title mb-0">Business unit &amp; cost centre</h5></div>
                    <div class="card-body">
                        @unless ($buCcEditable)
                            <p class="text-muted small">These are fixed for an article submission.</p>
                        @endunless
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="bu_code">BU code</label>
                                    <input id="bu_code" type="text" inputmode="numeric"
                                           wire:model.blur="submission.bu_code"
                                           @unless ($buCcEditable) readonly @endunless
                                           class="form-control{{ $invalid('submission.bu_code') }}">
                                    @error('submission.bu_code')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>BU name</label>
                                    <input type="text" class="form-control" value="{{ $submission->bu_name }}" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label for="cc_code">CC code</label>
                                    <input id="cc_code" type="text" inputmode="numeric"
                                           wire:model.blur="submission.cc_code"
                                           @unless ($buCcEditable) readonly @endunless
                                           class="form-control{{ $invalid('submission.cc_code') }}">
                                    @error('submission.cc_code')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group mb-0">
                                    <label>CC name</label>
                                    <input type="text" class="form-control" value="{{ $submission->cc_name }}" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Summary & actions --}}
            <div class="col-lg-4">
                <div class="card card-success" style="position: sticky; top: 70px;">
                    <div class="card-header"><h5 class="card-title mb-0">Summary</h5></div>
                    <div class="card-body">
                        <div class="text-muted small text-uppercase">Budget amount</div>
                        <div class="h3 mb-1">ZMW {{ $money($budget) }}</div>
                        <div class="text-muted small mb-3">
                            {{ is_numeric($quantity) ? number_format((float) $quantity) : 0 }}
                            &times; ZMW {{ $money($unitCost) }}
                            @if ($calculated !== null)
                                = ZMW {{ $money($calculated) }}
                            @endif
                        </div>

                        <dl class="mb-0 small">
                            <dt>Duration</dt>
                            <dd>{{ is_numeric($duration) && (int) $duration > 0 ? (int) $duration . ' days' : 'Not set' }}</dd>
                            <dt>Source of funds</dt>
                            <dd>{{ filled($fundingSource) ? $fundingSource : 'Not set' }}</dd>
                            @if (!$isNew)
                                <dt>Created</dt>
                                <dd>
                                    {{ $submission->created_by_name ?: 'Unknown' }}
                                    @if ($submission->created_at)
                                        <br><span class="text-muted">{{ $submission->created_at->format('j M Y H:i') }}</span>
                                    @endif
                                </dd>
                                @if ($submission->updated_by_name)
                                    <dt>Last updated</dt>
                                    <dd>
                                        {{ $submission->updated_by_name }}
                                        @if ($submission->updated_at)
                                            <br><span class="text-muted">{{ $submission->updated_at->format('j M Y H:i') }}</span>
                                        @endif
                                    </dd>
                                @endif
                            @endif
                        </dl>
                    </div>
                    <div class="card-footer">
                        @error('save')
                            <div class="alert alert-danger py-2 small">{{ $message }}</div>
                        @enderror

                        <button type="submit" class="btn btn-success btn-block" wire:loading.attr="disabled" wire:target="submit">
                            <span wire:loading.remove wire:target="submit"><i class="fa fa-save"></i> {{ $isNew ? 'Create' : 'Save changes' }}</span>
                            <span wire:loading wire:target="submit"><i class="fa fa-spinner fa-spin"></i> Saving...</span>
                        </button>
                        <a href="{{ route($listRoute) }}" class="btn btn-outline-secondary btn-block">Cancel</a>

                        @if (!$isNew)
                            <button type="button" class="btn btn-outline-danger btn-block mt-3"
                                    wire:click="delete"
                                    wire:confirm="Delete this {{ $kind }} submission? It will be removed from the list."
                                    wire:loading.attr="disabled" wire:target="delete">
                                <i class="fa fa-trash"></i> Delete
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
