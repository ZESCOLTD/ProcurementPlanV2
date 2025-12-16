<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('budget_system_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('annual_tag')->index();
            $table->string('version')->index()->default(1);

            $table->integer('opex_budget_id')->index()->nullable();
            $table->integer('capex_budget_id')->index()->nullable();

            $table->string('project_status')->nullable();
            $table->string('project_code')->nullable();

            $table->string('reporting_line_category_id')->nullable();
            $table->string('reporting_line_category')->nullable();
            $table->string('reporting_line_id')->nullable();
            $table->string('reporting_line')->nullable();
            $table->string('account_id')->nullable();
            $table->string('account_code')->nullable();
            $table->string('account_name')->nullable();

            $table->integer('quantity')->default(1);
            $table->string('article_code')->nullable();
            $table->string('article_description',1000)->nullable();

            $table->string('code_group')->nullable();
            $table->string('code_group_description')->nullable();

            $table->string('code_subgroup')->nullable();
            $table->string('code_sub_group_description')->nullable();

            $table->string('code_class')->nullable();
            $table->string('code_class_description')->nullable();

            $table->decimal('price_map',14,2)->default(0)->nullable();
            $table->string('unit_of_measure')->nullable();

            $table->string('funding_source')->nullable();
            $table->string('currency')->nullable();
            $table->decimal('budget_amount',20,2)->default(0);

            $table->decimal('january',20,2)->default(0);
            $table->decimal('february',20,2)->default(0);
            $table->decimal('march',20,2)->default(0);
            $table->decimal('april',20,2)->default(0);
            $table->decimal('may',20,2)->default(0);
            $table->decimal('june',20,2)->default(0);
            $table->decimal('july',20,2)->default(0);
            $table->decimal('august',20,2)->default(0);
            $table->decimal('september',20,2)->default(0);
            $table->decimal('october',20,2)->default(0);
            $table->decimal('november',20,2)->default(0);
            $table->decimal('december',20,2)->default(0);

            $table->string('unit_name')->nullable();
            $table->string('bu_code')->nullable();
            $table->string('bu_name')->nullable();
            $table->string('cc_code')->nullable();
            $table->string('cc_name')->nullable();
            $table->string('directorate')->nullable();
            $table->string('directorateOrganoGram')->nullable();
            $table->string('location')->nullable();
            $table->string('functional_section')->nullable();

            $table->string('created_by_man_no')->nullable();
            $table->string('created_by_name')->nullable();

            $table->string('updated_by_mano_no')->nullable();
            $table->string('updated_by_name')->nullable();

            $table->string('reviewed_by_man_no')->nullable();
            $table->string('reviewed_by_name')->nullable();
            $table->date('reviewed_date')->nullable();

            $table->string('approved_by_man_no')->nullable();
            $table->string('approved_by_name')->nullable();
            $table->date('approved_date')->nullable();


            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_system_transactions');
    }
};
