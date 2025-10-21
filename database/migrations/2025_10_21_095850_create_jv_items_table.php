<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jv_items', function (Blueprint $table) {
            $table->id()->autoIncrement();
            $table->integer('budget_transaction_id')->nullable();
            $table->integer('annual_tag')->index()->nullable();
            $table->integer('version')->index()->nullable();

            $table->string('unit_name')->nullable();
            $table->string('bu_code')->nullable();
            $table->string('bu_name')->nullable();
            $table->string('cc_code')->nullable();
            $table->string('cc_name')->nullable();
            $table->string('directorate')->nullable();

            $table->string('currency')->nullable();
            $table->decimal('budget_amount',20,2)->default(0);


            $table->string('reporting_line_category_id')->nullable();
            $table->string('reporting_line_category')->nullable();
            $table->string('reporting_line_id')->nullable();
            $table->string('reporting_line')->nullable();
            $table->string('account_id')->nullable();
            $table->string('account_code')->nullable();
            $table->string('account_name')->nullable();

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
            $table->decimal('total',20,2)->default(0);

            $table->string('created_by_name')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jv_items');
    }
};
