<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        DB::statement("
        CREATE OR REPLACE VIEW aggregation_directorate_articles
        AS
        (
        SELECT
            annual_tag,
            version,
            directorate,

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
                version,
                directorate,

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
        Schema::dropIfExists('aggregation_directorate_articles');
    }
};
