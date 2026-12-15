<?php

namespace App\Http\Livewire\Submission\Concerns;

use App\Models\BudgetSystem\OrganogramMappingView;
use App\Models\FundSource;
use App\Models\Submission;
use App\Support\BudgetStamp;
use App\Support\Directorates;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Throwable;

/**
 * Shared create / edit behaviour for the article and account submission forms.
 *
 * Only the fields listed in rules() are ever written to the database: the client can
 * change any public model attribute in Livewire, so the record is rebuilt server-side
 * from the validated data, and the audit / derived fields are always set here.
 */
trait EditsSubmission
{
    public Submission $submission;

    /** @var string[] */
    public array $fundsSources = [];

    /** Identity of the record as it was loaded, used to detect a changed BU / CC / code. */
    public array $original = [];

    /** Id of an existing record that blocks a new / changed one (duplicate). */
    public ?int $duplicateOf = null;

    // ---------------------------------------------------------------- per form settings

    /** article_code | account_code */
    abstract protected function codeColumn(): string;

    /** article | account */
    abstract protected function kind(): string;

    protected function allowsBuCcEdit(): bool
    {
        return false;
    }

    protected function budgetIsCalculated(): bool
    {
        return false;
    }

    protected function budgetMin(): int
    {
        return 0;
    }

    /** Rules for the item specific fields (article code / account code). */
    protected function itemRules(): array
    {
        return [];
    }

    /** Attributes that are derived on the server and must never be taken from the client. */
    protected function derivedFields(): array
    {
        return [];
    }

    /** Hook to fill derived fields. Return false after adding an error to stop the save. */
    protected function beforeSave(Submission $model, array $data): bool
    {
        return true;
    }

    // ---------------------------------------------------------------- lifecycle

    protected function initialiseSubmission(Submission $submission): void
    {
        // A record of the other kind (e.g. an article opened on the account form) is not editable here.
        abort_if($submission->exists && blank($submission->{$this->codeColumn()}), 404);

        $this->submission = $submission;

        if (!$submission->exists) {
            $this->submission->annual_tag = BudgetStamp::annualTag();
            $this->submission->version = 1;
            $this->submission->bu_code = Auth::user()->bu_code ?? null;
            $this->submission->cc_code = Auth::user()->cc_code ?? null;
        }

        $this->submission->bu_name = $this->unitName('bu_code', 'bu_description', $this->submission->bu_code);
        $this->submission->cc_name = $this->unitName('cc_code', 'cc_description', $this->submission->cc_code);

        $this->original = [
            'bu_code' => (string)$this->submission->bu_code,
            'cc_code' => (string)$this->submission->cc_code,
            'code' => (string)$this->submission->{$this->codeColumn()},
        ];

        $this->fundsSources = FundSource::query()->orderBy('name')->pluck('name')->all();
    }

    // ---------------------------------------------------------------- validation

    public function rules()
    {
        $unitRule = fn(string $column, string $label) => function ($attribute, $value, $fail) use ($column, $label) {
            if (filled($value) && !OrganogramMappingView::where($column, trim((string)$value))->exists()) {
                $fail("{$label} {$value} was not found. Check the code and try again.");
            }
        };

        $buCc = $this->allowsBuCcEdit()
            ? [
                'submission.bu_code' => ['required', 'numeric', $unitRule('bu_code', 'Business unit')],
                'submission.cc_code' => ['required', 'numeric', $unitRule('cc_code', 'Cost centre')],
            ]
            : [
                'submission.bu_code' => ['required', 'numeric'],
                'submission.cc_code' => ['required', 'numeric'],
            ];

        return array_merge([
            'submission.procurement_description' => ['required', 'string', 'min:3', 'max:900'],
            'submission.funding_source' => ['required', 'string', 'max:191'],
            'submission.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'submission.unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'submission.budget_amount' => ['required', 'numeric', 'min:' . $this->budgetMin(), 'max:999999999999'],
            'submission.tender_advertised_at' => ['required', 'date'],
            'submission.contract_execution_at' => ['required', 'date'],
            'submission.contract_completion_at' => ['required', 'date', 'after_or_equal:submission.contract_execution_at'],
            'submission.contract_duration' => ['nullable', 'integer', 'min:0', 'max:36500'],
        ], $buCc, $this->itemRules());
    }

    protected function validationAttributes()
    {
        return [
            'submission.procurement_description' => 'procurement description',
            'submission.funding_source' => 'source of funds',
            'submission.quantity' => 'quantity',
            'submission.unit_cost' => 'unit cost',
            'submission.budget_amount' => 'budget amount',
            'submission.tender_advertised_at' => 'tender advertised date',
            'submission.contract_execution_at' => 'contract execution date',
            'submission.contract_completion_at' => 'contract completion date',
            'submission.contract_duration' => 'contract duration',
            'submission.bu_code' => 'business unit code',
            'submission.cc_code' => 'cost centre code',
            'submission.article_code' => 'article',
            'submission.article_description' => 'article',
            'submission.account_code' => 'account code',
            'submission.project_code' => 'project code',
        ];
    }

    protected function messages()
    {
        return [
            'submission.contract_completion_at.after_or_equal' => 'The contract completion date cannot be before the contract execution date.',
            'submission.quantity.integer' => 'The quantity must be a whole number.',
            'submission.article_description.required' => 'Choose an article from the catalogue.',
            'submission.article_code.required' => 'Choose an article from the catalogue.',
        ];
    }

    // ---------------------------------------------------------------- live updates

    public function updatedSubmissionQuantity(): void
    {
        $this->recalculateBudget();
    }

    public function updatedSubmissionUnitCost(): void
    {
        $this->recalculateBudget();
    }

    protected function recalculateBudget(): void
    {
        if ($this->budgetIsCalculated()) {
            $this->submission->budget_amount = $this->calculatedBudget();
        }
    }

    /** Quantity x unit cost, or null when either is missing or not a number. */
    public function calculatedBudget(): ?float
    {
        $quantity = $this->rawAttribute('quantity');
        $unitCost = $this->rawAttribute('unit_cost');

        return is_numeric($quantity) && is_numeric($unitCost) ? round($quantity * $unitCost, 2) : null;
    }

    public function applyCalculatedBudget(): void
    {
        $this->submission->budget_amount = $this->calculatedBudget();
    }

    public function updatedSubmissionContractExecutionAt(): void
    {
        $this->refreshDuration();
    }

    public function updatedSubmissionContractCompletionAt(): void
    {
        $this->refreshDuration();
    }

    protected function refreshDuration(): void
    {
        $start = $this->parseDate($this->rawAttribute('contract_execution_at'));
        $end = $this->parseDate($this->rawAttribute('contract_completion_at'));

        $this->submission->contract_duration = ($start && $end && $end->gte($start))
            ? (int)$start->diffInDays($end)
            : 0;
    }

    public function updatedSubmissionBuCode(): void
    {
        if ($this->allowsBuCcEdit()) {
            $this->submission->bu_name = $this->unitName('bu_code', 'bu_description', $this->submission->bu_code);
        }
    }

    public function updatedSubmissionCcCode(): void
    {
        if ($this->allowsBuCcEdit()) {
            $this->submission->cc_name = $this->unitName('cc_code', 'cc_description', $this->submission->cc_code);
        }
    }

    // ---------------------------------------------------------------- save / delete

    public function submit()
    {
        $this->duplicateOf = null;

        // Eloquent reads an empty date as "now", which would pass the 'required' rule and quietly
        // save today's date, so blank dates are rejected from the raw values first.
        $blankDates = [];
        foreach (['tender_advertised_at', 'contract_execution_at', 'contract_completion_at'] as $field) {
            if (blank($this->rawAttribute($field))) {
                $blankDates[$field] = 'The ' . str_replace('_', ' ', preg_replace('/_at$/', '', $field)) . ' date is required.';
            }
        }

        try {
            $validated = $this->validate();
        } finally {
            // Runs after validate() has filled the error bag (also when it throws), so these are added on top.
            foreach ($blankDates as $field => $message) {
                $this->addError("submission.{$field}", $message);
            }
        }

        if ($blankDates) {
            return;
        }

        $data = (array)data_get($validated, 'submission', []);
        $data = Arr::except($data, $this->derivedFields());

        $code = trim((string)($data[$this->codeColumn()] ?? ''));
        $data[$this->codeColumn()] = $code;

        // The column is NOT NULL (default 0): an empty box means "not calculated", i.e. 0 days.
        $data['contract_duration'] = (int)($data['contract_duration'] ?? 0);

        if (!$this->allowsBuCcEdit()) {
            // Read-only on this form: never trust the value that came back from the browser.
            $data['bu_code'] = $this->original['bu_code'];
            $data['cc_code'] = $this->original['cc_code'];
        }

        if ($this->isDuplicate($data, $code)) {
            return;
        }

        $model = $this->submission->exists
            ? Submission::findOrFail($this->submission->getKey())
            : new Submission();

        $model->fill($data);
        $model->bu_name = $this->unitName('bu_code', 'bu_description', $model->bu_code);
        $model->cc_name = $this->unitName('cc_code', 'cc_description', $model->cc_code);
        $model->directorate = Directorates::forUnit($model->bu_code, $model->cc_code) ?? $model->directorate;

        if (!$this->beforeSave($model, $data)) {
            return;
        }

        $this->stampAudit($model);

        try {
            $model->save();
        } catch (Throwable $e) {
            $ref = strtoupper(Str::random(8));

            Log::error("Submission save failed [{$ref}]", [
                'kind' => $this->kind(),
                'id' => $this->submission->getKey(),
                'user' => Auth::id(),
                'exception' => $e,
            ]);

            $this->addError('save', "The {$this->kind()} could not be saved and nothing was changed. Reference: {$ref}. Please try again, and if it keeps failing send this reference to the system administrator.");

            return;
        }

        return Redirect::route('submission.' . $this->kind() . '.index')
            ->with('message', ucfirst($this->kind()) . " {$code} was saved.");
    }

    public function delete()
    {
        abort_unless($this->submission->exists, 404);

        $model = Submission::findOrFail($this->submission->getKey());
        $code = $model->{$this->codeColumn()};

        $model->delete();

        Log::info('Submission deleted', [
            'kind' => $this->kind(),
            'id' => $model->getKey(),
            'code' => $code,
            'user' => Auth::user()->man_no ?? Auth::id(),
        ]);

        return Redirect::route('submission.' . $this->kind() . '.index')
            ->with('message', ucfirst($this->kind()) . " {$code} was deleted.");
    }

    // ---------------------------------------------------------------- helpers

    private function isDuplicate(array $data, string $code): bool
    {
        $identityChanged = !$this->submission->exists
            || (string)$data['bu_code'] !== $this->original['bu_code']
            || (string)$data['cc_code'] !== $this->original['cc_code']
            || $code !== $this->original['code'];

        // Imports can legitimately hold several rows for one BU / CC / code, so an untouched
        // identity is never re-checked: otherwise those records could not be edited at all.
        if (!$identityChanged) {
            return false;
        }

        $existing = Submission::query()
            ->where('bu_code', $data['bu_code'])
            ->where('cc_code', $data['cc_code'])
            ->where($this->codeColumn(), $code)
            ->when($this->submission->exists, fn($query) => $query->whereKeyNot($this->submission->getKey()))
            ->first();

        if (!$existing) {
            return false;
        }

        $this->duplicateOf = (int)$existing->getKey();
        $this->addError('duplicate', "A {$this->kind()} record for {$code} already exists for this business unit and cost centre.");

        return true;
    }

    private function stampAudit(Submission $model): void
    {
        $user = Auth::user();

        $prefix = 'created';

        if ($model->exists) {
            $prefix = 'updated';
        } else {
            // The annual tag set on the selected plan (Budget year page), not the calendar year.
            $model->annual_tag = BudgetStamp::annualTag();
            $model->version = 1;

            // Remember which plan was selected when this item was entered (no-op before the migration)
            foreach (BudgetStamp::current() as $column => $value) {
                $model->{$column} = $value;
            }
        }

        $model->{$prefix . '_by_man_no'} = $user->man_no ?? null;
        $model->{$prefix . '_by_name'} = $user->name ?? null;
        $model->{$prefix . '_by_bu_code'} = $user->bu_code ?? null;
        $model->{$prefix . '_by_bu_name'} = $user->bu_name ?? null;
        $model->{$prefix . '_by_cc_code'} = $user->cc_code ?? null;
        $model->{$prefix . '_by_cc_name'} = $user->cc_name ?? null;
        $model->{$prefix . '_by_directorate'} = $user->directorate ?? null;
        $model->{$prefix . '_by_functional_section'} = $user->functional_section ?? null;
    }

    private function unitName(string $codeColumn, string $nameColumn, $code): ?string
    {
        if (blank($code)) {
            return null;
        }

        return OrganogramMappingView::where($codeColumn, trim((string)$code))->value($nameColumn);
    }

    /** Attribute value exactly as held, bypassing the date casts (which turn '' into today). */
    protected function rawAttribute(string $key)
    {
        return Arr::get($this->submission->getAttributes(), $key);
    }

    private function parseDate($value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
