{{-- Section tabs and the plan chooser shared by the aggregation overview and list pages.
     Needs: $sections, $plans, $plan, $planLabel, $currentPlan --}}
<ul class="nav nav-pills mb-3 flex-wrap" aria-label="Aggregation sections">
    @foreach ($sections as $section)
        <li class="nav-item mr-1 mb-1">
            <a class="nav-link py-1 px-3 {{ $section['active'] ? 'active bg-success' : 'border text-success' }}"
               href="{{ $section['url'] }}" @if ($section['active']) aria-current="page" @endif>
                @if ($section['key'] === 'dashboard')
                    <i class="fas fa-chart-pie mr-1" aria-hidden="true"></i>
                @endif
                {{ $section['label'] }}
            </a>
        </li>
    @endforeach
</ul>

<div class="d-flex flex-wrap align-items-center mb-3">
    <div class="form-inline mr-3 mb-1">
        <label class="mr-2 text-muted" for="aggregation-plan-bar">Plan</label>
        <select id="aggregation-plan-bar" class="form-control form-control-sm" wire:model.live="plan">
            <option value="">All plans</option>
            @foreach ($plans as $option)
                <option value="{{ $option['value'] }}">{{ $option['label'] }}{{ $option['value'] === $currentPlan ? ' (selected plan)' : '' }}</option>
            @endforeach
        </select>
    </div>
    @if ($plan !== $currentPlan && $currentPlan !== '')
        <button type="button" class="btn btn-sm btn-link mb-1 px-0" wire:click="useSelectedPlan">
            Back to the selected plan ({{ \App\Support\Aggregation::planLabel($currentPlan) }})
        </button>
    @endif
</div>
