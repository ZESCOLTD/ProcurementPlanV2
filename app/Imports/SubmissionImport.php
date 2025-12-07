<?php

namespace App\Imports;

use App\Models\BudgetSystem\ArticleCombined;
use App\Models\FundSource;
use App\Models\Submission;
use Carbon\Carbon;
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


    use Importable,SkipsErrors,SkipsFailures;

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

        return new Submission([
            'annual_tag' => now()->format('Y'),
            'version' => 1,
            'procurement_description' => isset($row['procurement_description']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['procurement_description'])))) ?? null: null,
//            'expense_type_id' => $foundExpenseType->id ?? null,
//            'asset_category' => isset($row['asset_category']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['asset_category'])))) ?? null: null,
//            'asset_segment' => isset($row['asset_segment']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['asset_segment'])))) ?? null: null,
//            'capex_budget_id' => isset($row['capex_budget_id']) ? str_replace('"', '``', str_replace("'", "`", trim($row['capex_budget_id']))) ?? null: null,

//            'project_status' => isset($row['asset_category']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['project_status'])))) ?? null: null,
//            'project_code' => isset($row['asset_category']) ? str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['project_code'])))) ?? null: null,

            'article_code' => trim($row['article_code']),
            'article_description' => trim($row['article_code']) != null ? $foundArticle->description ?? null : null,

            'funds_source_id' => $foundFundSource->id ?? null,

            'january' => (double) trim($row['january']) ?? 00,
            'february' => (double) trim($row['february']) ?? 00,
            'march' => (double) trim($row['march']) ?? 00,
            'april' => (double) trim($row['april']) ?? 00,
            'may' => (double) trim($row['may']) ?? 00,
            'june' => (double) trim($row['june']) ?? 00,
            'july' => (double) trim($row['july']) ?? 00,
            'august' => (double) trim($row['august']) ?? 00,
            'september' => (double) trim($row['september']) ?? 00,
            'october' => (double) trim($row['october']) ?? 00,
            'november' => (double) trim($row['november']) ?? 00,
            'december' => (double) trim($row['december']) ?? 00,

            'budget_amount' => (double) trim($row['total_amount']) ?? 00,
            //'floatation_date' =>  $this->transformDate($row['floatation_date']) ?? null,
            'floatation_date' =>  trim($row['floatation_date']),
            'duration'=> (int) trim($row['duration']) ?? null,

            'bu_code' => Auth::user()->bu_code,
            'cc_code' => Auth::user()->cc_code,
            'directorate' => Auth::user()->directorate,
            'location' =>  str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['location'] ?? Auth::user()->location))))  ,
            'functional_section' => str_replace('"', '``', str_replace("'", "`", trim(strtoupper($row['functional_section'] ?? Auth::user()->functional_section)))) ,

            'created_by_man_no' =>Auth::user()->man_no,
            'created_by_name' =>Auth::user()->name,
        ]);
    }

    public function prepareForValidation($data, $index)
    {

        if(isset($data['procurement_description'])){
            $data['procurement_description'] = trim($data['procurement_description']);
        }

        if(isset($data['asset_category'])){
            $data['asset_category'] = trim($data['asset_category']);
        }

        if(isset($data['asset_segment'])){
            $data['asset_segment'] = trim($data['asset_segment']);
        }

        if(isset($data['capex_budget_id'])){
            $data['capex_budget_id'] = trim($data['capex_budget_id']);
        }

        if(isset($data['project_status'])){
            $data['project_status'] = trim($data['project_status']);
        }

        if(isset($data['project_code'])){
            $data['project_code'] = trim($data['project_code']);
        }


        if(isset($data['article_code'])){
            $data['article_code'] = trim($data['article_code']);
        }

        if(isset($data['source_of_funds'])){
            $data['source_of_funds'] = trim($data['source_of_funds']);
        }


        if(isset($data['floatation_date'])){

            $value = trim($data['floatation_date']);

            try {
                $data['floatation_date'] =  Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value));
            } catch (\ErrorException $e) {
                //throw ValidationException::withMessages(['floatation_date' => 'The Floatation Date must be a date']);

                $converted_date = date('Y-m-d',strtotime($value));
                $default_date_1 = date('Y-m-d',strtotime('1900-01-01'));
                $default_date_2 = date('Y-m-d',strtotime('1970-01-01'));

                if($converted_date == $default_date_1) {
                    $data['floatation_date'] = false;
                }elseif($converted_date == $default_date_2){
                    $data['floatation_date'] = false;
                }else{
                    $data['floatation_date'] = $converted_date;
                }


                //$data['floatation_date']= false;
            }

//            $floatation_date = Carbon::createFromFormat('Y-m-d', $data['floatation_date']);
//            $default_date = Carbon::createFromFormat('Y-m-d', '1900-01-01');
//
//            $result = $floatation_date->eq($default_date);
//
//            if($result){
//                throw ValidationException::withMessages(['floatation_date' => 'This value must be a date']);
//            }

        }




        return $data;
    }

    public function rules(): array
    {
        // TODO: Implement rules() method.
        return [
            '*.procurement_description' => ['required','string'],
//            '*.procurement_description' => ['required','string','unique:procurement_plans,procurement_description'],
            '*.article_code' => ['nullable','string','exists:oracle_phris.articles_view,code_article'],
            '*.expense_type' => ['required','string','exists:expense_types,name'],
            '*.source_of_funds' => ['required','string','exists:fund_source,name'],
            '*.asset_category' => ['nullable','string'],
            '*.asset_segment' => ['nullable','string'],
            '*.capex_budget_id' => ['nullable','string'],
            '*.project_status' => ['nullable','string'],
            '*.project_code' => ['nullable','string'],
            '*.location' => ['nullable','string'],
            '*.functional_section' => ['nullable','string'],
            '*.january' => ['nullable','numeric'],
            '*.february' => ['nullable','numeric'],
            '*.march' => ['nullable','numeric'],
            '*.april' => ['nullable','numeric'],
            '*.may' => ['nullable','numeric'],
            '*.june' => ['nullable','numeric'],
            '*.july' => ['nullable','numeric'],
            '*.august' => ['nullable','numeric'],
            '*.september' => ['nullable','numeric'],
            '*.october' => ['nullable','numeric'],
            '*.november' => ['nullable','numeric'],
            '*.december' => ['nullable','numeric'],
            '*.total_amount' => ['required','numeric'],
            '*.floatation_date' => 'required|date',
            '*.duration' => ['required','numeric'],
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
            'article_code.string' => 'The Article Code is invalid.',
            'article_code.exists' => 'The Article Code does not exist.',

            'expense_type.required' => 'The Expense Type is required.',
            'expense_type.string' => 'The Expense Type must be alphanumeric.',
            'expense_type.exists' => 'The Expense Type must be either OPEX or CAPEX.',

            'source_of_funds.required' => 'The Source of Funds is required.',
            'source_of_funds.string' => 'The Source of Funds must be alphanumeric.',
            'source_of_funds.exists' => 'The Source of Funds must be either ZESCO or LOAN.',

            'asset_category.required' => 'The Asset Category is required.',
            'asset_category.string' => 'The Asset Category must be alphanumeric.',

            'total_amount.required' => 'The Budget Amount is required.',
            'total_amount.numeric' => 'The Budget Amount must be numeric.',

            'floatation_date.required' => 'The Floatation Date is required.',
            'floatation_date.date' => 'The Floatation Date must be a date. The format is: Day Month Year e.g. 10 February 2022',
            //'floatation_date.date_format' => 'The Floatation Date does not match the format Day Month Year i.e 4 April 2004.',

            'duration.required' => 'The Duration is required.',
            'duration.numeric' => 'The Duration must be numeric.',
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
