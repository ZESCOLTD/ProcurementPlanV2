<?php

namespace App\Support\SubmissionUpload;

use App\Models\BudgetSystem\ArticleCombined;
use App\Models\Submission;
use App\Support\BudgetStamp;
use Illuminate\Support\Facades\DB;

class DbLookups implements Lookups
{
    /** Oracle refuses more than 1000 values in one IN list. */
    private const CHUNK = 500;

    public function articles(array $codes): array
    {
        $found = [];

        foreach ($this->chunks($codes) as $chunk) {
            $rows = ArticleCombined::query()
                ->whereIn('code_article', $chunk)
                ->get([
                    'code_article', 'description',
                    'code_group', 'code_group_description',
                    'code_subgroup', 'code_sub_group_description',
                    'code_class', 'code_class_description',
                    'price_map', 'unit_of_measure',
                ]);

            foreach ($rows as $row) {
                $row = array_change_key_case($row->getAttributes());
                $found[trim((string)$row['code_article'])] ??= $row;
            }
        }

        return $found;
    }

    public function businessUnits(array $codes): array
    {
        return $this->units('bu_code', 'bu_description', $codes);
    }

    public function costCentres(array $codes): array
    {
        return $this->units('cc_code', 'cc_description', $codes);
    }

    public function existing(string $codeColumn, string $year, array $codes, array $plan = []): array
    {
        $found = [];
        $planYear = trim((string)($plan['budget_year'] ?? ''));

        foreach ($this->chunks($codes) as $chunk) {
            $query = Submission::query()->whereIn($codeColumn, $chunk);

            if ($planYear !== '') {
                // Same reading of "the plan of a row" as every list and total in the system
                BudgetStamp::wherePlan($query, $planYear . '|' . trim((string)($plan['budget_version'] ?? '')));
            } else {
                $query->where('annual_tag', $year);
            }

            $rows = $query->get(['id', 'bu_code', 'cc_code', $codeColumn, 'budget_amount']);

            foreach ($rows as $row) {
                $found[] = [
                    'id' => (int)$row->getAttribute('id'),
                    'bu_code' => trim((string)$row->getAttribute('bu_code')),
                    'cc_code' => trim((string)$row->getAttribute('cc_code')),
                    'code' => trim((string)$row->getAttribute($codeColumn)),
                    'budget' => (float)$row->getAttribute('budget_amount'),
                ];
            }
        }

        return $found;
    }

    private function units(string $codeColumn, string $nameColumn, array $codes): array
    {
        $found = [];

        foreach ($this->chunks($codes) as $chunk) {
            $rows = DB::connection('budget_system')->table('organogram_mapping_view')
                ->select($codeColumn, $nameColumn)
                ->distinct()
                ->whereIn($codeColumn, $chunk)
                ->get();

            foreach ($rows as $row) {
                $row = array_change_key_case((array)$row);
                $found[trim((string)$row[$codeColumn])] ??= isset($row[$nameColumn]) ? trim((string)$row[$nameColumn]) : null;
            }
        }

        return $found;
    }

    /** @return array<int, string[]> */
    private function chunks(array $codes): array
    {
        $codes = array_values(array_unique(array_map('strval', $codes)));

        return array_chunk($codes, self::CHUNK);
    }
}
