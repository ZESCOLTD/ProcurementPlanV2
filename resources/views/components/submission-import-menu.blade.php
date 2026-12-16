@props(['kind'])

<div class="dropdown mr-2 mb-2">
    <button type="button" class="btn btn-outline-secondary dropdown-toggle" id="{{ $kind }}-import-menu"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-file-import mr-1" aria-hidden="true"></i> Import Excel
    </button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $kind }}-import-menu">
        <a class="dropdown-item" href="{{ route('submission.upload.show') }}">Upload a filled template</a>
        <a class="dropdown-item" href="{{ route('submission.upload.template') }}">
            <i class="fas fa-download fa-fw mr-1" aria-hidden="true"></i> Download blank template (.xlsx)
        </a>
    </div>
</div>
