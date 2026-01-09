<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
        CREATE OR REPLACE VIEW accounts
        AS
        (
SELECT
  RLC.NAME AS REPORTING_LINE_CATEGORY,
  RL.NAME AS REPORTING_LINE_NAME,
  ACC.CODE AS ACCOUNT_CODE,
  ACC.NAME AS ACCOUNT_NAME
FROM
  ACCOUNTS ACC
  JOIN REPORTING_LINE RL ON RL.ID = ACC.REPORTING_LINE_ID
  JOIN REPORT_LINE_CATEGORY RLC ON RLC.ID = RL.REPORT_LINE_CATEGORY_ID


        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
