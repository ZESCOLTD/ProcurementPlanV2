<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("
        CREATE OR REPLACE VIEW procurement_plan_group_view
        AS
        (
        SELECT
            annual_tag,

            code_group,
            code_group_description,

            SUM(quantity) AS quantity,
            SUM(budget_amount) AS budget_amount

            FROM
                procurement_plan_items
            GROUP BY
                annual_tag,

                code_group,
                code_group_description

        )");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("DROP VIEW procurement_plan_group_view");
    }
};
