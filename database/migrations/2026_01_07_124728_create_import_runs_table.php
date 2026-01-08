<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();

            // Identity
            $table->string('batch_id', 64)->nullable()->index();
            $table->string('type', 50)->index();

            // File
            $table->string('disk', 20)->default('local');
            $table->string('path', 255);
            $table->string('original_name', 255)->nullable();

            // Status
            $table->string('status', 30)->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            // Counters
            $table->integer('total_rows')->nullable();
            $table->integer('processed_rows')->default(0);
            $table->integer('success_rows')->default(0);
            $table->integer('failed_rows')->default(0);

            // Errors
            $table->json('errors')->nullable();        // use CLOB on Oracle
            $table->text('exception')->nullable();     // CLOB

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
    }
};
