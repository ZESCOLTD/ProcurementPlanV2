<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        DB::statement("
        CREATE OR REPLACE VIEW submission_aggregation_corporate_articles
        AS
        (
        SELECT
            annual_tag,
            version,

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
                submissions
            WHERE
                ARTICLE_CODE IS NOT NULL
            GROUP BY
                annual_tag,
                version,

                article_code,
                article_description,
                unit_of_measure,

                code_class,
                code_class_description,

                code_subgroup,
                code_sub_group_description,

                code_group,
                code_group_description

        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_aggregation_corporate_articles');
    }
};
