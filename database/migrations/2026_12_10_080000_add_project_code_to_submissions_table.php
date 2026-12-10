<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project based submissions: a submission row carries either an article code,
 * an account code or (new) a project code.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('submissions', 'project_code')) {
            return;
        }

        Schema::table('submissions', function (Blueprint $table) {
            $table->string('project_code')->nullable()->index();
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('submissions', 'project_code')) {
            return;
        }

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('project_code');
        });
    }
};
