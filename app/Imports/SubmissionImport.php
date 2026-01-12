<?php

namespace App\Imports;

use App\Models\BudgetSystem\ArticleCombined;
use App\Models\BudgetSystem\OrganogramMappingView;
use App\Models\FundSource;
use App\Models\ImportRun;
use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Events\AfterChunk;

class SubmissionImport implements
    ToModel,
    WithHeadingRow,
    //SkipsOnError,//skips row with error then move to the next row to insert
    //SkipsOnFailure,
    WithValidation,
    WithBatchInserts,
    WithChunkReading,
    WithCalculatedFormulas,
    WithEvents
{


    use Importable, SkipsErrors, SkipsFailures;

    // track what this chunk did
    public int $successRows = 0;
    private int $chunkAttempted = 0;
    private int $chunkSucceeded = 0;
    private readonly int $importRunId;
    private readonly int $headingRowOffset; // 1 if headings are row 1

    public function __construct()
    {
        $this->headingRowOffset = 1;
    }

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $this->successRows++;
        $this->chunkAttempted++;

        // NOTE: this increments on "model created", not necessarily "inserted"
        // but in practice it's a good proxy for success rows.
        $this->chunkSucceeded++;

        $foundArticle = ArticleCombined::
        //->whereRaw("LOWER(code_article) LIKE '%{$row['article_code']}%'")
        when(trim($row['article_code']), function ($query, $value) {
            return $query->where('code_article', trim($value));
        })
            ->first();

//        $expense = trim($row['expense_type']);
//        $foundExpenseType = ExpenseType::select('id', 'name')
//            ->whereRaw("LOWER(name) LIKE LOWER('%{$expense}%')")
//            //->where('name', $row['EXPENSE TYPE'])
//            ->first();

        $funds = trim($row['source_of_funds']);
        $foundFundSource = FundSource::select('id', 'name')
            ->whereRaw("LOWER(name) LIKE LOWER('%{$funds}%')")
            //->where('name',$row['SOURCE OF FUNDS'])
            ->first();


        return new Submission(
//            [
////                'annual_tag' => now()->format('Y'),
////                'version' => 1,
//                'bu_code' => $this->trimText($row['bu_code']),
//                'cc_code' => $this->trimText($row['cc_code']),
//
//                'article_code' => $this->trimText($row['article_code']),
//                'budget_amount' => (double)trim($row['budget_amount']),
//            ],
            [
                'annual_tag' => now()->format('Y'),
                'version' => 1,
                'procurement_description' => $this->sanitizeText($row['procurement_description']),

                'article_code' => $this->sanitizeText($row['article_code']),
                'article_description' => $this->trimText($row['article_code']) != null ? $this->sanitizeText(strtoupper($foundArticle->description)) : null,
                'code_group' => $this->trimText($foundArticle->code_group ?? null),
                'code_group_description' => $this->sanitizeText($foundArticle->code_group_description ?? null),
                'code_subgroup' => $this->trimText($foundArticle->code_subgroup ?? null),
                'code_sub_group_description' => $this->sanitizeText($foundArticle->code_sub_group_description ?? null),
                'code_class' => $this->trimText($foundArticle->code_class ?? null),
                'code_class_description' => $this->sanitizeText($foundArticle->code_class_description ?? null),

                'price_map' => trim($foundArticle->price_map ?? 0),
                'unit_of_measure' => trim($foundArticle->unit_of_measure ?? null),

                'funding_source' => $this->trimText($row['source_of_funds']),

                'quantity' => (int)$this->trimText($row['quantity']),
                'unit_cost' => (double)$this->trimText($row['unit_cost']),
                'budget_amount' => number_format((float)$this->trimText($row['budget_amount']), 2, '.', ''),

                'tender_advertised_at' => $this->trimText($row['tender_advertised_at']),
                'contract_execution_at' => $this->trimText($row['contract_execution_at']),
                'contract_duration' => (int)$this->trimText($row['duration']),
                'contract_completion_at' => $this->trimText($row['contract_completion_at']),

                'bu_code' => $this->trimText($row['bu_code']),
                'bu_name' => OrganogramMappingView::where('bu_code', trim($row['bu_code']))->value('bu_description') ?? null,
                'cc_code' => $this->trimText($row['cc_code']),
                'cc_name' => OrganogramMappingView::where('cc_code', trim($row['cc_code']))->value('cc_description') ?? null,
                'user_department' => $this->sanitizeText($row['user_department']),

                'created_by_man_no' => Auth::user()->man_no ?? null,
                'created_by_name' => Auth::user()->name ?? null,
                'created_by_bu_code' => Auth::user()->bu_code ?? null,
                'created_by_bu_name' => Auth::user()->bu_name ?? null,
                'created_by_cc_code' => Auth::user()->cc_code ?? null,
                'created_by_cc_name' => Auth::user()->cc_name ?? null,
                'created_by_directorate' => Auth::user()->directorate ?? null,
                'created_by_functional_section' => Auth::user()->functional_section ?? null,
            ]);
    }


    /**
     * We store normalized rows here so the closure rule can see the full composite values.
     */
    protected array $rows = [];

    public function prepareForValidation($data, $index)
    {

        if (isset($data['procurement_description'])) {
            $data['procurement_description'] = trim($data['procurement_description']);
        }

        if (isset($data['capex_budget_id'])) {
            $data['capex_budget_id'] = trim($data['capex_budget_id']);
        }

        if (isset($data['article_code'])) {
            $data['article_code'] = trim($data['article_code']);
        }

        if (isset($data['source_of_funds'])) {
            $data['source_of_funds'] = trim($data['source_of_funds']);
        }

        if (isset($data['quantity'])) {
            $data['quantity'] = trim($data['quantity']);
        }

        if (isset($data['budget_amount'])) {
//            $data['budget_amount'] = trim($data['budget_amount']);
            $data['budget_amount'] = number_format((float)trim($data['budget_amount']), 2, '.', '');
        }

        if (isset($data['duration'])) {
            $data['duration'] = trim($data['duration']);
        }

        if (isset($data['user_department'])) {
            $data['user_department'] = trim($data['user_department']);
        }


        if (isset($data['tender_advertised_at'])) {
            $value = trim($data['tender_advertised_at']);

            // Check if the value is numeric (Excel serial date)
            if (is_numeric($value)) {
                $parsed = Carbon::createFromFormat('Y-m-d', Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value))->format('Y-m-d'));
            } else {
                $parsed = $this->parseStrictDate($value);
            }


            // keep false so Laravel validator can catch it
            $data['tender_advertised_at'] = $parsed ?? false;
        }

        if (isset($data['contract_execution_at'])) {
            $value = trim($data['contract_execution_at']);

            // Check if the value is numeric (Excel serial date)
            if (is_numeric($value)) {
                $parsed = Carbon::createFromFormat('Y-m-d', Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value))->format('Y-m-d'));
            } else {
                $parsed = $this->parseStrictDate($value);
            }


            // keep false so Laravel validator can catch it
            $data['contract_execution_at'] = $parsed ?? false;
        }


        if (isset($data['contract_completion_at'])) {
            $value = trim($data['contract_completion_at']);

            // Check if the value is numeric (Excel serial date)
            if (is_numeric($value)) {
                $parsed = Carbon::createFromFormat('Y-m-d', Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value))->format('Y-m-d'));
            } else {
                $parsed = $this->parseStrictDate($value);
            }


            // keep false so Laravel validator can catch it
            $data['contract_completion_at'] = $parsed ?? false;
        }

        $row = [
            'bu_code' => $this->trimText($data['bu_code'] ?? ''),
            'cc_code' => $this->trimText($data['cc_code'] ?? ''),
            'article_code' => $this->trimText($data['article_code'] ?? ''),
            'budget_amount' => (double)$this->trimText($data['budget_amount'] ?? 0),
        ];

        $this->rows[(int)$index] = $row;

        // Return normalized data so validation + model() see consistent values
        return array_merge($data, $row);


//        return $data;
    }

    public function rules(): array
    {
        // TODO: Implement rules() method.
        return [
            '*.procurement_description' => ['required', 'string'],
//            '*.procurement_description' => ['required','string','unique:procurement_plans,procurement_description'],
            '*.article_code' => ['required', 'string', 'exists:oracle_phris.articles_view,code_article',
                function ($attribute, $value, $fail) {
                    // $attribute looks like "3.article_code"
                    $index = (int)explode('.', $attribute)[0];

                    // We can't access all rows here directly, BUT we can still query DB
                    // using values from the current row IF we store them during prepareForValidation.
                    $row = $this->rows[$index] ?? null;

                    if (!$row) {
                        return; // can't validate this row
                    }

                    $exists = DB::table('submissions')
                        ->where('bu_code', $row['bu_code'])
                        ->where('cc_code', $row['cc_code'])
                        ->where('article_code', $row['article_code'])
                        ->where('budget_amount', $row['budget_amount'])
                        ->exists();

                    if ($exists) {
                        $fail('Duplicate entry detected for BU, CC, Article Code and Budget Amount.');
                    }
                }
            ],
//            '*.source_of_funds' => ['required','string','exists:fund_source,name'],
            '*.source_of_funds' => ['required', 'string'],
//            '*.location' => ['nullable', 'string'],
//            '*.functional_section' => ['nullable', 'string'],
            '*.quantity' => ['required', 'numeric'],
            '*.unit_cost' => ['required', 'numeric'],
            '*.budget_amount' => ['required', 'numeric', 'min:1'],
            '*.tender_advertised_at' => ['required', 'date:Y-m-d',],
            '*.contract_execution_at' => ['required', 'date',],
            '*.contract_completion_at' => ['required', 'date',],
            '*.duration' => ['required', 'numeric'],
            '*.bu_code' => ['required', 'numeric', 'exists:budget_system.organogram_mapping_view,bu_code'],
//            '*.bu_name' => ['nullable', 'string',],
            '*.cc_code' => ['required', 'numeric', 'exists:budget_system.organogram_mapping_view,cc_code'],
//            '*.cc_name' => ['nullable', 'string'],
            '*.user_department' => ['nullable', 'string'],
//                Rule::unique('users')->ignore($user->id)->where(function ($query) {
//                    $query->where('account_id', 1);
//                })]

        ];
    }


    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {

            $seen = [];

            foreach ($this->rows as $index => $row) {
                $key = implode('|', [
                    $this->trimText($row['bu_code']),
                    $this->trimText($row['cc_code']),
                    $this->trimText($row['article_code']),
                    (double)$this->trimText($row['budget_amount']),
                ]);

//                if (isset($seen[$key])) {
//                    $validator->errors()->add(
//                        "{$index}.article_code",
//                        "Duplicate entry found within the uploaded file."
//                    );
//                }

                $seen[$key] = true;
            }
        });
    }


    public function customValidationMessages()
    {
        return [
            'procurement_description.required' => 'The Procurement Description is required.',
            'procurement_description.string' => 'The Procurement Description must be alphanumeric.',
            'procurement_description.unique' => 'The Procurement Description has already been taken.',
            'bu_code.required' => 'The BU Code is required.',
            'cc_code.required' => 'The CC Code is required.',
            'article_code.required' => 'The Article Code is required.',
            'article_code.string' => 'The Article Code is invalid.',
            'article_code.exists' => 'The Article Code does not exist.',

            'source_of_funds.required' => 'The Source of Funds is required.',
            'source_of_funds.string' => 'The Source of Funds must be alphanumeric.',
            'source_of_funds.exists' => 'The Source of Funds must be either ZESCO or LOAN.',

            'budget_amount.required' => 'The Budget Amount is required.',
            'budget_amount.numeric' => 'The Budget Amount must be numeric.',

            'tender_advertised_at.required' => 'The Tender Advertised Date is required.',
            'tender_advertised_at.date' => 'The Tender Advertised Date must be a date. Date must be in format DD/MM/YYYY or D Month YYYY (e.g. 01/01/2026 or 1 January 2026)',
            //'floatation_date.date_format' => 'The Floatation Date does not match the format Day Month Year i.e 4 April 2004.',

            'contract_execution_at.required' => 'The Contract Execution Date is required.',
            'contract_execution_at.date' => 'The Contract Execution Date must be a date. Date must be in format DD/MM/YYYY or D Month YYYY (e.g. 01/01/2026 or 1 January 2026)',

            'contract_completion_at.required' => 'The Contract Completion Date is required.',
            'contract_completion_at.date' => 'The Contract Completion Date must be a date. Date must be in format DD/MM/YYYY or D Month YYYY (e.g. 01/01/2026 or 1 January 2026)',

            'duration.required' => 'The Contract Duration is required.',
            'duration.numeric' => 'The Contract Duration must be numeric.',
        ];
    }

    private function parseStrictDate(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        $value = trim($value);


        $formats = [
            'd/m/Y',     // 01/01/2026
            'j F Y',     // 1 January 2026
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);

            if ($date !== false) {
                $errors = \DateTime::getLastErrors();

                // Ensure strict match (no partial parsing)
                if ($errors['warning_count'] === 0 && $errors['error_count'] === 0) {
                    return $date->format('Y-m-d'); // normalize
                }
            }
        }

        return null; // invalid date
    }

    private function trimText($value): ?string
    {
        if ($value === null) return null;
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    private function sanitizeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = strtoupper(trim($value));

        return str_replace(
            ["'", "`", "/", "\\", '"'],
            ["`", "", "", "", "``", ""],
            $value
        );
    }

    public function batchSize(): int
    {
        return 500;
    }

    public function chunkSize(): int
    {
        return 500;
    }


    public function registerEvents(): array
    {
        return [
            AfterChunk::class => function (AfterChunk $event) {
                // AfterChunk fires after each chunk is processed
                ImportRun::where('id', $this->importRunId)->update([
                    'processed_rows' => DB::raw('processed_rows + ' . (int)$this->chunkAttempted),
                    'success_rows' => DB::raw('success_rows + ' . (int)$this->chunkSucceeded),
                ]);

                $this->chunkAttempted = 0;
                $this->chunkSucceeded = 0;
            },
        ];
    }


    /**
     * Called by Laravel Excel after each chunk is read.
     * This hook is the key for progress updates.
     */
    public function onChunkComplete(): void
    {
        // Persist progress deltas
        ImportRun::where('id', $this->importRunId)->update([
            'processed_rows' => DB::raw('processed_rows + ' . (int)$this->chunkAttempted),
            'success_rows' => DB::raw('success_rows + ' . (int)$this->chunkSucceeded),
        ]);

        // reset chunk counters
        $this->chunkAttempted = 0;
        $this->chunkSucceeded = 0;
    }

}
