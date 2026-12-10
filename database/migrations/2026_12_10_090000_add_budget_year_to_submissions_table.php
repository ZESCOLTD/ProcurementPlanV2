<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Remember which budget year and plan version was selected when an item was submitted.
 *
 * `annual_tag` is the calendar year the item was saved in (it has always been set from the clock),
 * so it cannot tell which plan an upload was meant for. These two columns hold the plan that was
 * selected on the Budget year page at the time. Existing rows are left empty on purpose: nobody
 * knows which plan they were meant for, and readers fall back to `annual_tag` for them.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('submissions', 'budget_year')) {
            Schema::table('submissions', function (Blueprint $table) {
                $table->string('budget_year')->nullable()->index();
            });
        }

        if (!Schema::hasColumn('submissions', 'budget_version')) {
            Schema::table('submissions', function (Blueprint $table) {
                $table->string('budget_version')->nullable();
            });
        }

        Cache::forget('submissions_has_budget_year');
    }

    public function down(): void
    {
        foreach (['budget_version', 'budget_year'] as $column) {
            if (Schema::hasColumn('submissions', $column)) {
                Schema::table('submissions', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        Cache::forget('submissions_has_budget_year');
    }
};
