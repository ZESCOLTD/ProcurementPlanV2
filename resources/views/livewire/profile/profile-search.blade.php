<div class="position-relative" style="max-width:420px">
    <div class="input-group input-group-sm">
        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span></div>
        <input type="search" class="form-control" wire:model.live.debounce.300ms="term" autocomplete="off"
               placeholder="Find a colleague by staff number or name">
        <div class="input-group-append" wire:loading wire:target="term">
            <span class="input-group-text bg-white"><span class="spinner-border spinner-border-sm text-success"></span></span>
        </div>
    </div>

    @if ($term !== '')
        <div class="list-group shadow position-absolute w-100" style="z-index:1050; top:100%">
            @if ($tooShort)
                <div class="list-group-item small text-muted py-2">Type at least 2 characters.</div>
            @else
                @forelse ($results as $person)
                    <a class="list-group-item list-group-item-action py-2" wire:key="find-{{ $person['man_no'] }}"
                       href="{{ route('profile.show', $person['man_no']) }}">
                        <div class="d-flex justify-content-between">
                            <b>{{ $person['name'] }}</b>
                            <span class="text-muted small">{{ $person['man_no'] }}</span>
                        </div>
                        @if ($person['job_title'] !== '' || $person['unit'] !== '')
                            <div class="small text-muted text-truncate">{{ collect([$person['job_title'], $person['unit']])->filter()->implode(' · ') }}</div>
                        @endif
                    </a>
                @empty
                    <div class="list-group-item small text-muted py-2">No one found for &ldquo;{{ $term }}&rdquo;.</div>
                @endforelse
            @endif
        </div>
    @endif
</div>
