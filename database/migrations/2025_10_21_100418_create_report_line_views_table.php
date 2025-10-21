<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        DB::statement("
        CREATE OR REPLACE VIEW report_line_view
        AS
        (
        SELECT
               annual_tag,
               version,
               reporting_line_category_id,
               reporting_line_category,
               reporting_line_id,
               reporting_line,
               SUM(JANUARY)   AS JANUARY,
               SUM(FEBRUARY)  AS FEBRUARY,
               SUM(MARCH)     AS MARCH,
               SUM(APRIL)     AS APRIL,
               SUM(MAY)       AS MAY,
               SUM(JUNE)      AS JUNE,
               SUM(JULY)      AS JULY,
               SUM(AUGUST)    AS AUGUST,
               SUM(SEPTEMBER) AS SEPTEMBER,
               SUM(OCTOBER)   AS OCTOBER,
               SUM(NOVEMBER)  AS NOVEMBER,
               SUM(DECEMBER)  AS DECEMBER,
                 SUM(budget_amount) AS budget_amount
        FROM
            jv_items
        GROUP BY
               annual_tag,
               version,
               reporting_line_category_id,
               reporting_line_category,
               reporting_line_id,
               reporting_line

        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('report_line_view');
    }
};
