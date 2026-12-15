<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The annual tag of a plan: what uploads, forms and downloads write into (and read from)
 * submissions.annual_tag for that plan. It is picked on the Budget year page instead of being taken
 * from the clock. Existing plans start with their year, which is what they were used as.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('budgets', 'annual_tag')) {
            Schema::table('budgets', function (Blueprint $table) {
                $table->string('annual_tag', 20)->nullable();
            });
        }

        // Row by row so it works on every database (a few rows only).
        foreach (DB::table('budgets')->whereNull('annual_tag')->whereNotNull('year')->get(['id', 'year']) as $budget) {
            DB::table('budgets')->where('id', $budget->id)->update(['annual_tag' => (string)$budget->year]);
        }

        Cache::forget('budgets_has_annual_tag');
    }

    public function down(): void
    {
        if (Schema::hasColumn('budgets', 'annual_tag')) {
            Schema::table('budgets', function (Blueprint $table) {
                $table->dropColumn('annual_tag');
            });
        }

        Cache::forget('budgets_has_annual_tag');
    }
};
