<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        DB::statement("
        CREATE OR REPLACE VIEW aggregation_directorate_items
        AS
        (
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

            (january +
            february +
            march +
            april +
            may +
            june +
            july +
            august +
            september +
            october +
            november +
            december) as quantity,

           (january +
            february +
            march +
            april +
            may +
            june +
            july +
            august +
            september +
            october +
            november +
            december) * COALESCE(price_map, 0) as budget_amount,

            unit_name,
            bu_code,
            bu_name,
            cc_code,
            cc_name,
            directorate

            FROM
                budget_system_transactions
            WHERE
                ARTICLE_CODE IS NOT NULL
        )

        ");
    }

    public function down(): void
    {
//        Schema::dropIfExists('aggregation_directorate_items');
        DB::statement("DROP VIEW aggregation_directorate_items");
    }
};
