<?php

namespace App\Imports;

use App\Models\BudgetSystem\ArticleCombined;
use App\Models\BudgetSystem\OrganogramMappingView;
use App\Models\FundSource;
use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class SubmissionImport implements ToModel,
    WithHeadingRow,
    //SkipsOnError,//skips row with error then move to the next row to insert
    //SkipsOnFailure,
    WithValidation,
    WithBatchInserts,
    WithChunkReading,
    WithCalculatedFormulas
{


    use Importable, SkipsErrors, SkipsFailures;

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {

        $foundArticle = ArticleCombined::
        //select('code_article', 'description')
        //->whereRaw("LOWER(code_article) LIKE '%{$row['article_code']}%'")
        when(trim($row['article_code']), function ($query, $value) {
            return $query->where('code_article', trim($value));
        })
            //->where('code_article', $row['ARTICLE CODE'])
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

        return Submission::updateOrCreate(
            [
                'annual_tag' => now()->format('Y'),
                'version' => 1,
                'bu_code' => trim($row['bu_code']),
                'cc_code' => trim($row['cc_code']),

                'article_code' => trim($row['article_code']),
                'budget_amount' => (double)trim($row['budget_amount']),
            ],
            [
                'annual_tag' => now()->format('Y'),
                'version' => 1,
                'procurement_description' => isset($row['procurement_description']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['procurement_description'])))) ?? null : null,
//            'expense_type_id' => $foundExpenseType->id ?? null,
//            'asset_category' => isset($row['asset_category']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['asset_category'])))) ?? null: null,
//            'asset_segment' => isset($row['asset_segment']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['asset_segment'])))) ?? null: null,
//            'capex_budget_id' => isset($row['capex_budget_id']) ? str_replace('"', '``', str_replace("'", "`", trim($row['capex_budget_id']))) ?? null: null,

//            'project_status' => isset($row['asset_category']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['project_status'])))) ?? null: null,
//            'project_code' => isset($row['asset_category']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['project_code'])))) ?? null: null,

                'article_code' => trim($row['article_code']),
                'article_description' => trim($row['article_code']) != null ? $foundArticle->description ?? null : null,
                'code_group' => trim($foundArticle->code_group ?? null),
                'code_group_description' => trim($foundArticle->code_group_description ?? null),
                'code_subgroup' => trim($foundArticle->code_subgroup ?? null),
                'code_sub_group_description' => trim($foundArticle->code_sub_group_description ?? null),
                'code_class' => trim($foundArticle->code_class ?? null),
                'code_class_description' => trim($foundArticle->code_class_description ?? null),

                'price_map' => trim($foundArticle->price_map ?? 0),
                'unit_of_measure' => trim($foundArticle->unit_of_measure ?? null),

                'funding_source' => $foundFundSource->name ?? null,

                'quantity' => (int)trim($row['quantity']),
                'unit_cost' => (double)trim($row['unit_cost']),
                'budget_amount' => (double)trim($row['budget_amount']),
                //'floatation_date' =>  $this->transformDate($row['floatation_date']) ?? null,
                'tender_advertised_at' => trim($row['tender_advertised_at']),
                'contract_execution_at' => trim($row['contract_execution_at']),
                'contract_duration' => (int)trim($row['duration']),
                'contract_completion_at' => trim($row['contract_completion_at']),

                'bu_code' => trim($row['bu_code']),
                'bu_name' => OrganogramMappingView::where('bu_code', trim($row['bu_code']))->value('bu_description') ?? null,
                'cc_code' => trim($row['cc_code']),
                'cc_name' => OrganogramMappingView::where('cc_code', trim($row['cc_code']))->value('cc_description') ?? null,
                'directorate' => Auth::user()->directorate,
                'location' => str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['location'] ?? Auth::user()->location)))),
                'functional_section' => str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['functional_section'] ?? Auth::user()->functional_section)))),

                'created_by_man_no' => Auth::user()->man_no,
                'created_by_name' => Auth::user()->name,
                'created_by_bu_code' => Auth::user()->bu_code,
                'created_by_bu_name' => Auth::user()->bu_name,
                'created_by_cc_code' => Auth::user()->cc_code,
                'created_by_cc_name' => Auth::user()->cc_name,
                'created_by_directorate' => Auth::user()->directorate,
                'created_by_functional_section' => Auth::user()->functional_section,
                'user_department' => trim($row['user_department']),
            ]);
    }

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
            $data['budget_amount'] = trim($data['budget_amount']);
        }

        if (isset($data['duration'])) {
            $data['duration'] = trim($data['duration']);
        }

        if (isset($data['user_department'])) {
            $data['user_department'] = trim($data['user_department']);
        }

        if (isset($data['tender_advertised_at'])) {

            $value = trim($data['tender_advertised_at']);



            try {
//                $data['tender_advertised_at'] = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value));
                $date = Carbon::parse($value);
            } catch (\ErrorException $e) {
                //throw ValidationException::withMessages(['floatation_date' => 'The Floatation Date must be a date']);

                $converted_date = date('Y-m-d', strtotime($value));
                $default_date_1 = date('Y-m-d', strtotime('1900-01-01'));
                $default_date_2 = date('Y-m-d', strtotime('1970-01-01'));

                if ($converted_date == $default_date_1) {
                    $data['tender_advertised_at'] = false;
                } elseif ($converted_date == $default_date_2) {
                    $data['tender_advertised_at'] = false;
                } else {
                    $data['tender_advertised_at'] = $converted_date;
                }
            }


        }

        if (isset($data['contract_execution_at'])) {

            $value = trim($data['contract_execution_at']);

            try {
                $data['contract_execution_at'] = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value));
            } catch (\ErrorException $e) {
                //throw ValidationException::withMessages(['floatation_date' => 'The Floatation Date must be a date']);

                $converted_date = date('Y-m-d', strtotime($value));
                $default_date_1 = date('Y-m-d', strtotime('1900-01-01'));
                $default_date_2 = date('Y-m-d', strtotime('1970-01-01'));

                if ($converted_date == $default_date_1) {
                    $data['contract_execution_at'] = false;
                } elseif ($converted_date == $default_date_2) {
                    $data['contract_execution_at'] = false;
                } else {
                    $data['contract_execution_at'] = $converted_date;
                }
            }


        }

        if (isset($data['contract_completion_at'])) {

            $value = trim($data['contract_completion_at']);

            try {
                $data['contract_completion_at'] = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value));
            } catch (\ErrorException $e) {
                //throw ValidationException::withMessages(['floatation_date' => 'The Floatation Date must be a date']);

                $converted_date = date('Y-m-d', strtotime($value));
                $default_date_1 = date('Y-m-d', strtotime('1900-01-01'));
                $default_date_2 = date('Y-m-d', strtotime('1970-01-01'));

                if ($converted_date == $default_date_1) {
                    $data['contract_completion_at'] = false;
                } elseif ($converted_date == $default_date_2) {
                    $data['contract_completion_at'] = false;
                } else {
                    $data['contract_completion_at'] = $converted_date;
                }
            }


        }


        return $data;
    }

    public function rules(): array
    {
        // TODO: Implement rules() method.
        return [
            '*.procurement_description' => ['required', 'string'],
//            '*.procurement_description' => ['required','string','unique:procurement_plans,procurement_description'],
            '*.article_code' => ['required', 'string', 'exists:oracle_phris.articles_view,code_article'],
//            '*.source_of_funds' => ['required','string','exists:fund_source,name'],
            '*.source_of_funds' => ['required', 'string'],
            '*.location' => ['nullable', 'string'],
            '*.functional_section' => ['nullable', 'string'],
            '*.quantity' => ['required', 'numeric'],
            '*.unit_cost' => ['required', 'numeric'],
            '*.budget_amount' => ['required', 'numeric'],
            '*.tender_advertised_at' => ['required', 'date'],
            '*.contract_execution_at' => ['required', 'date',],
            '*.contract_completion_at' => ['required', 'date',],
            '*.duration' => ['required', 'numeric'],
            '*.bu_code' => ['required', 'numeric', 'exists:budget_system.organogram_mapping_view,bu_code'],
            '*.bu_name' => ['nullable', 'string',],
            '*.cc_code' => ['required', 'numeric', 'exists:budget_system.organogram_mapping_view,cc_code'],
            '*.cc_name' => ['nullable', 'string'],
            '*.user_department' => ['nullable', 'string'],
//                Rule::unique('users')->ignore($user->id)->where(function ($query) {
//                    $query->where('account_id', 1);
//                })]

        ];
    }

    public function customValidationMessages()
    {
        return [
            'procurement_description.required' => 'The Procurement Description is required.',
            'procurement_description.string' => 'The Procurement Description must be alphanumeric.',
            'procurement_description.unique' => 'The Procurement Description has already been taken.',
            'article_code.required' => 'The Article Code is required.',
            'article_code.string' => 'The Article Code is invalid.',
            'article_code.exists' => 'The Article Code does not exist.',


            'source_of_funds.required' => 'The Source of Funds is required.',
            'source_of_funds.string' => 'The Source of Funds must be alphanumeric.',
            'source_of_funds.exists' => 'The Source of Funds must be either ZESCO or LOAN.',


            'budget_amount.required' => 'The Budget Amount is required.',
            'budget_amount.numeric' => 'The Budget Amount must be numeric.',

            'tender_advertised_at.required' => 'The tender advertised Date is required.',
            'tender_advertised_at.date' => 'The tender advertised Date must be a date. The format is: Day Month Year e.g. 10 Feb 2022',
            //'floatation_date.date_format' => 'The Floatation Date does not match the format Day Month Year i.e 4 April 2004.',

            'contract_execution_at.required' => 'The contract execution Date is required.',
            'contract_execution_at.date' => 'The contract execution Date must be a date. The format is: Day Month Year e.g. 10 Feb 2022',

            'contract_completion_at.required' => 'The contract completion Date is required.',
            'contract_completion_at.date' => 'The contract completion Date must be a date. The format is: Day Month Year e.g. 10 Feb 2022',

            'duration.required' => 'The Contract Duration is required.',
            'duration.numeric' => 'The Contract Duration must be numeric.',
        ];
    }

    public function batchSize(): int
    {
        return 500;
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function transformDate($value, $format = 'Y-m-d')
    {
        try {
            return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value));
        } catch (\ErrorException $e) {
            throw ValidationException::withMessages(['floatation_date' => 'The Floatation Date must be a date. The date format is Day Month Year ie 10 February 2022']);
        }
    }
}
