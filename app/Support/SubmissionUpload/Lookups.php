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
     * Saved records for the year that use any of these codes.
     *
     * @param  string[]  $codes
     * @return array<int, array{id: int, bu_code: string, cc_code: string, code: string, budget: float}>
     */
    public function existing(string $codeColumn, string $year, array $codes): array;
}
