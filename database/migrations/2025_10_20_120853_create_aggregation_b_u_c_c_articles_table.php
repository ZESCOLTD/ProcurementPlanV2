<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        DB::statement("
        CREATE OR REPLACE VIEW aggregation_bu_cc_articles
        AS
        (
        SELECT
            annual_tag,
            bu_code,
            bu_name,
            cc_code,
            cc_name,

            article_code,
            article_description,
            unit_of_measure,

            code_class,
            code_class_description,

            code_subgroup,
            code_sub_group_description,

            code_group,
            code_group_description,

            SUM(quantity) AS quantity,
            SUM(budget_amount) AS budget_amount

            FROM
                aggregation_corporate_items
            GROUP BY
                annual_tag,
                bu_code,
                bu_name,
                cc_code,
                cc_name,

                article_code,
                article_description,
                unit_of_measure,

                code_class,
                code_class_description,

                code_subgroup,
                code_sub_group_description,

                code_group,
                code_group_description

              ORDER BY
                    article_code,
                    code_class,
                    code_subgroup,
                    code_group
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('aggregation_bu_cc_articles');
    }
};
