<?php

namespace App\Support\SubmissionUpload;

/**
 * Reference data the checks need. Every method takes many codes at once, so a file of
 * thousands of rows costs a handful of queries instead of several per row.
 */
interface Lookups
{
    /**
     * Catalogue details for article codes that exist.
     *
     * @param  string[]  $codes
     * @return array<string, array> code => [description, code_group, ... price_map, unit_of_measure]
     */
    public function articles(array $codes): array;

    /**
     * @param  string[]  $codes
     * @return array<string, string|null> business unit code => name, for the codes that exist
     */
    public function businessUnits(array $codes): array;

    /**
     * @param  string[]  $codes
     * @return array<string, string|null> cost centre code => name, for the codes that exist
     */
    public function costCentres(array $codes): array;

    /**
     * Saved records of the plan that use any of these codes. The plan is the budget year and version the
     * upload is for; when there is none (plan columns not in the database yet) the annual tag is used.
     *
     * @param  string[]  $codes
     * @param  array{budget_year?: string, budget_version?: ?string}  $plan
     * @return array<int, array{id: int, bu_code: string, cc_code: string, code: string, budget: float}>
     */
    public function existing(string $codeColumn, string $year, array $codes, array $plan = []): array;
}
