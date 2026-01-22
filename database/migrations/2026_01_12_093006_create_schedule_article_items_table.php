<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('schedule_article_items', function (Blueprint $table) {
            $table->id();

            $table->integer('schedule_article_id')->index();
            $table->string('rn')->nullable();

            $table->integer('expense_type_id')->nullable();

            $table->string('procurement_description')->nullable();
            $table->string('schedule_level')->nullable();

            $table->string('article_code')->index();
            $table->string('article_description')->nullable();
            $table->string('unit_of_measure')->nullable();

            $table->string('code_class')->index();
            $table->string('code_class_description');

            $table->string('code_subgroup')->index();
            $table->string('code_sub_group_description');

            $table->string('code_group')->index();
            $table->string('code_group_description');

            $table->decimal('quantity',20,2)->default(0);
            $table->string('currency')->nullable();
            $table->decimal('unit_cost',20,2)->default(0);
            $table->decimal('budget_amount',20,2)->default(0);
            $table->decimal('budget_amount_actual',20,2)->nullable()->default(0);

            $table->string('procurement_method')->nullable();
            $table->string('quarter')->nullable();
            $table->string('funds_source')->nullable();
            $table->date('advertising')->nullable();
            $table->date('tender_close_open')->nullable();
            $table->date('tender_evaluation')->nullable();
            $table->date('committee_approval')->nullable();
            $table->date('contract_clearance_min')->nullable();
            $table->date('award_notification')->nullable();
            $table->date('contract_clearance_attorney')->nullable();
            $table->date('contract_signing')->nullable();
            $table->integer('contract_duration')->nullable();
            $table->date('contract_execution')->nullable();
            $table->date('project_completion')->nullable();

            $table->string('procurement_method_actual')->nullable();
            $table->string('quarter_actual')->nullable();
            $table->string('funds_source_actual')->nullable();
            $table->date('advertising_actual')->nullable();
            $table->date('tender_close_open_actual')->nullable();
            $table->date('tender_evaluation_actual')->nullable();
            $table->date('committee_approval_actual')->nullable();
            $table->date('contract_clearance_min_actual')->nullable();
            $table->date('award_notification_actual')->nullable();
            $table->date('contract_clearance_attorney_actual')->nullable();
            $table->date('contract_signing_actual')->nullable();
            $table->integer('contract_duration_actual')->nullable();
            $table->date('contract_execution_actual')->nullable();
            $table->date('project_completion_actual')->nullable();

            $table->string('tender_number')->nullable();

            $table->string('unit_name')->nullable();
            $table->string('bu_code')->nullable();
            $table->string('bu_name')->nullable();
            $table->string('cc_code')->nullable();
            $table->string('cc_name')->nullable();
            $table->string('directorate')->nullable();

            $table->string('created_by_man_no')->nullable();
            $table->string('created_by_name')->nullable();
            $table->string('created_by_position')->nullable();
            $table->string('created_by_email')->nullable();
            $table->string('created_by_bu_code')->nullable();
            $table->string('created_by_cc_code')->nullable();

            $table->string('updated_by_man_no')->nullable();
            $table->string('updated_by_name')->nullable();
            $table->string('updated_by_position')->nullable();
            $table->string('updated_by_email')->nullable();
            $table->string('updated_by_bu_code')->nullable();
            $table->string('updated_by_cc_code')->nullable();


            $table->string('approved_by_man_no')->nullable();
            $table->string('approved_by_name')->nullable();
            $table->string('approved_by_position')->nullable();
            $table->string('approval_comment', 600)->nullable();
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default("pending");
            $table->timestamp('approval_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_article_items');
    }
};
