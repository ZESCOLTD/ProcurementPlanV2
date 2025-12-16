<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('account_codes', function (Blueprint $table) {
            $table->id();
            $table->integer('reporting_line_category_id')->nullable();
            $table->string('reporting_line_category')->nullable();
            $table->integer('reporting_line_id')->nullable();
            $table->string('reporting_line')->nullable();
            $table->integer('account_id')->nullable();
            $table->string('account_code')->nullable();
            $table->string('account_name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_codes');
    }
};
