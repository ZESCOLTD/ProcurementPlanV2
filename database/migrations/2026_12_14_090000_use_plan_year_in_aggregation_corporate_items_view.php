<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The corporate, BU/CC and directorate aggregation views all read from
 * aggregation_corporate_items. Its annual_tag / version columns now carry the
 * plan year / plan version (submissions.budget_year / budget_version), falling
 * back to the calendar year / version the row was saved with.
 */
return new class extends Migration {
    public function up(): void
    {
        $planned = Schema::hasColumn('submissions', 'budget_year')
            && Schema::hasColumn('submissions', 'budget_version');

        $this->define($planned);
    }

    public function down(): void
    {
        $this->define(false);
    }

    private function define(bool $planned): void
    {
        $year = $planned ? 'COALESCE(budget_year, annual_tag) AS annual_tag' : 'annual_tag';
        $version = $planned ? 'COALESCE(budget_version, version) AS version' : 'version';

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS aggregation_corporate_items');
            $create = 'CREATE VIEW';
        } else {
            $create = 'CREATE OR REPLACE VIEW';
        }

        DB::statement("
        $create aggregation_corporate_items
        AS
        SELECT
            $year,
            $version,

            code_group,
            code_group_description,

            code_subgroup,
            code_sub_group_description,

            code_class,
            code_class_description,

            article_code,
            article_description,

            unit_cost as price_map,
            unit_of_measure,

            currency,

            quantity,

            budget_amount,

            unit_name,
            bu_code,
            bu_name,
            cc_code,
            cc_name,
            directorate

            FROM
                submissions
            WHERE
                ARTICLE_CODE IS NOT NULL

        ");
    }
};
