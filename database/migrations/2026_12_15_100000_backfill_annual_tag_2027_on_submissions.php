<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off backfill: rows submitted for the 2027 plan (budget_year 2027) in 2026 were saved with the
 * calendar year as annual_tag (2026). Set their annual_tag to 2027 so it matches the plan.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('submissions', 'budget_year')) {
            return;
        }

        DB::table('submissions')
            ->where('annual_tag', '2026')
            ->where('budget_year', '2027')
            ->update(['annual_tag' => '2027']);
    }

    public function down(): void
    {
        // Not reversible: the original rows cannot be told apart from rows that already had 2027.
    }
};
