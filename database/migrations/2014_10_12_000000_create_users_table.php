<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id()->autoIncrement();

            $table->string('man_no')->nullable()->unique();
            $table->string('nrc')->nullable()->unique();
            $table->string('username')->nullable();
            $table->string('name')->nullable();

            $table->date('dob')->nullable();
            $table->string('sex',10)->nullable();

            $table->string('mobile_no')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();


            $table->string('bu_code')->nullable();
            $table->string('bu_name')->nullable();
            $table->string('cc_code')->nullable();
            $table->string('cc_name')->nullable();

            $table->string('directorate')->nullable();
            $table->string('division')->nullable();
            $table->string('location_code')->nullable();
            $table->string('location')->nullable();
            $table->string('function_section_code')->nullable();
            $table->string('functional_section')->nullable();
            $table->string('station')->nullable();
            $table->string('position')->nullable();
            $table->string('job_code')->nullable();
            $table->string('job_title')->nullable();
            $table->string('grade')->nullable();


            $table->string('group_type')->nullable();
            $table->string('con_st_code')->nullable();
            $table->string('contract_type')->nullable();
            $table->date('con_wef_date')->nullable();
            $table->date('con_wet_date')->nullable();

            $table->boolean('is_banned')->default(false);
            $table->timestamp('banned_until')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
