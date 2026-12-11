@props(['options', 'id' => 'list-sort', 'label' => 'Sort by'])

{{-- The "sort by" box of a list page. Attach wire:model.live="sort" to it. --}}
<label class="mb-1" for="{{ $id }}">{{ $label }}</label>
<select id="{{ $id }}" {{ $attributes->merge(['class' => 'form-control']) }}>
    @foreach ($options as $value => $text)
        <option value="{{ $value }}">{{ $text }}</option>
    @endforeach
</select>
