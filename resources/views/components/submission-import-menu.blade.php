@props(['kind'])

@php
    $kinds = ['article' => 'Articles', 'account' => 'Accounts', 'project' => 'Projects'];
    // Current list first, so the most likely choice is at the top.
    $ordered = [$kind => $kinds[$kind]] + $kinds;
@endphp

<div class="dropdown mr-2 mb-2">
    <button type="button" class="btn btn-outline-secondary dropdown-toggle" id="{{ $kind }}-import-menu"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-file-import mr-1" aria-hidden="true"></i> Import Excel
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $kind }}-import-menu">
        <h6 class="dropdown-header">Upload a filled template</h6>
        @foreach ($ordered as $key => $label)
            <a class="dropdown-item" href="{{ route('submission.' . $key . '.upload.show') }}">{{ $label }}</a>
        @endforeach
        <div class="dropdown-divider"></div>
        <h6 class="dropdown-header">Download a blank template</h6>
        @foreach ($ordered as $key => $label)
            <a class="dropdown-item" href="{{ route('submission.' . $key . '.upload.template') }}">
                <i class="fas fa-download fa-fw mr-1" aria-hidden="true"></i> {{ \Illuminate\Support\Str::singular($label) }} template (.xlsx)
            </a>
        @endforeach
    </div>
</div>
