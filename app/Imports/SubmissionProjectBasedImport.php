<?php

namespace App\Imports;

/**
 * Project based upload. Identical to the account based upload (same columns, same checks),
 * except that rows are keyed on a PROJECT CODE instead of an ACCOUNT CODE.
 *
 * model() only stores what the base class maps for the code column, so the account_code
 * column of these rows stays empty and they never show up on the account list.
 */
class SubmissionProjectBasedImport extends SubmissionAccountBasedImport
{
    protected function codeColumn(): string
    {
        return 'project_code';
    }

    protected function codeLabel(): string
    {
        return 'Project Code';
    }
}
