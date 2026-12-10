<x-submission-form
    kind="account"
    :submission="$submission"
    :funds-sources="$fundsSources"
    :bu-cc-editable="true"
    :budget-calculated="true"
    :duplicate-of="$duplicateOf"
>
    <x-slot:itemFields>
        <div class="form-group mb-0">
            <label for="account_code">Account code</label>
            <input id="account_code" type="text" maxlength="191" autocomplete="off"
                   wire:model.blur="submission.account_code"
                   class="form-control{{ $errors->has('submission.account_code') ? ' is-invalid' : '' }}">
            @error('submission.account_code')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </x-slot:itemFields>
</x-submission-form>
