<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('procurement_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('pre_qualification')->default(0);
            $table->integer('pre_evaluation')->default(0);
            $table->integer('pre_zpc')->default(0);
            $table->integer('pre_financier_no_objection')->default(0);
            $table->integer('floatation')->default(0);
            $table->integer('evaluation')->default(0);
            $table->integer('zpc')->default(0);
            $table->integer('financier_no_objection')->default(0);
            $table->integer('notify_best_bidder')->default(0);
            $table->integer('legal_review')->default(0);
            $table->integer('ag_clearance')->default(0);
            $table->integer('contract_finalization')->default(0);
            $table->integer('contract_signature')->default(0);
            $table->integer('total_duration')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_methods');
    }
};
