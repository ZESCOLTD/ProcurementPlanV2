<x-submission-form
    kind="article"
    :submission="$submission"
    :funds-sources="$fundsSources"
    :bu-cc-editable="false"
    :budget-calculated="false"
    :duplicate-of="$duplicateOf"
    :price-map="$submission->price_map"
>
    <x-slot:itemFields>
        <div class="form-group">
            <label for="article_search">Article (search by code or description)</label>

            {{-- wire:ignore: select2 owns this element; it is pre-seeded with the current article --}}
            <div wire:ignore>
                <select id="article_search" class="form-control" style="width: 100%;">
                    @if (filled($submission->article_code))
                        <option value="{{ $submission->article_code }}" selected>
                            {{ $submission->article_code }} : {{ $submission->article_description }}
                        </option>
                    @endif
                </select>
            </div>

            @error('selectedArticleCode')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
            @error('submission.article_code')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
            @error('submission.article_description')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>

        @if (filled($submission->article_code))
            <div class="callout callout-success mb-0">
                <h6 class="mb-1">{{ $submission->article_code }}</h6>
                <p class="mb-2">{{ $submission->article_description }}</p>
                <dl class="row small mb-0">
                    <dt class="col-sm-4">Group</dt>
                    <dd class="col-sm-8">{{ $submission->code_group ?: '-' }} {{ $submission->code_group_description }}</dd>
                    <dt class="col-sm-4">Sub-group</dt>
                    <dd class="col-sm-8">{{ $submission->code_subgroup ?: '-' }} {{ $submission->code_sub_group_description }}</dd>
                    <dt class="col-sm-4">Class</dt>
                    <dd class="col-sm-8">{{ $submission->code_class ?: '-' }} {{ $submission->code_class_description }}</dd>
                    <dt class="col-sm-4">Unit of measure</dt>
                    <dd class="col-sm-8">{{ $submission->unit_of_measure ?: '-' }}</dd>
                </dl>
            </div>
        @else
            <p class="text-muted small mb-0">Choose an article to see its classification and catalogue price.</p>
        @endif
    </x-slot:itemFields>
</x-submission-form>

@push('custom-scripts')
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', () => {
            const el = $('#article_search');
            const csrf = $('meta[name="csrf-token"]').attr('content');
            const componentId = el.closest('[wire\\:id]').attr('wire:id');

            el.select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: '{{ __("Type an article code or description") }}',
                allowClear: true,
                minimumInputLength: 2,
                ajax: {
                    url: "{{ route('getArticleCodes') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {_token: csrf, search: params.term || '', page: params.page || 1};
                    },
                    cache: true,
                },
            });

            el.on('change', function () {
                Livewire.find(componentId).set('selectedArticleCode', el.val() || null);
            });
        });
    </script>
@endpush
