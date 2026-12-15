<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two fixes to the aggregation views:
 *
 *  1. aggregation_corporate_items (the source of every aggregation level) counted submissions that
 *     had been deleted. It now leaves them out, so the aggregation pages agree with the submissions.
 *  2. The item level of the directorate and business unit / cost unit views read the old
 *     budget_system_transactions table, which is empty, so those Items pages showed nothing. They
 *     now read aggregation_corporate_items like every other level.
 */
return new class extends Migration {
    public function up(): void
    {
        $this->defineCorporateItems(true);
        $this->defineItemView('aggregation_directorate_items');
        $this->defineItemView('aggregation_bu_cc_items');
    }

    public function down(): void
    {
        $this->defineCorporateItems(false);
    }

    private function create(string $view): string
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("DROP VIEW IF EXISTS {$view}");

            return 'CREATE VIEW';
        }

        return 'CREATE OR REPLACE VIEW';
    }

    private function defineCorporateItems(bool $withoutDeleted): void
    {
        $planned = Schema::hasColumn('submissions', 'budget_year')
            && Schema::hasColumn('submissions', 'budget_version');

        $year = $planned ? 'COALESCE(budget_year, annual_tag) AS annual_tag' : 'annual_tag';
        $version = $planned ? 'COALESCE(budget_version, version) AS version' : 'version';
        $deleted = $withoutDeleted ? 'AND deleted_at IS NULL' : '';
        $create = $this->create('aggregation_corporate_items');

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
                $deleted
        ");
    }

    private function defineItemView(string $view): void
    {
        $create = $this->create($view);

        DB::statement("
        $create $view
        AS
        SELECT
            annual_tag,
            version,

            code_group,
            code_group_description,

            code_subgroup,
            code_sub_group_description,

            code_class,
            code_class_description,

            article_code,
            article_description,

            price_map,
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
                aggregation_corporate_items
        ");
    }
};
