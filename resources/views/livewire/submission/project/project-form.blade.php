<x-submission-form
    kind="project"
    :submission="$submission"
    :funds-sources="$fundsSources"
    :bu-cc-editable="true"
    :budget-calculated="true"
    :duplicate-of="$duplicateOf"
>
    <x-slot:itemFields>
        <div class="form-group mb-0">
            <label for="project_code">Project code</label>
            <input id="project_code" type="text" maxlength="191" autocomplete="off"
                   wire:model.blur="submission.project_code"
                   class="form-control{{ $errors->has('submission.project_code') ? ' is-invalid' : '' }}">
            @error('submission.project_code')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </x-slot:itemFields>
</x-submission-form>
