<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new  class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("
        CREATE OR REPLACE VIEW aggregation_corporate_groups
        AS
        (
        SELECT
            annual_tag,
            version,

            code_group,
            code_group_description,

            SUM(quantity) AS quantity,
            SUM(budget_amount) AS budget_amount

            FROM
                aggregation_corporate_items
            GROUP BY
                annual_tag,
                version,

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
        Schema::dropIfExists('aggregation_corporate_groups');
//        DB::statement("DROP VIEW aggregation_corporate_groups");
    }
};
