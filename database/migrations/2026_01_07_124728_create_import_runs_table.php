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
            $table->string('batch_id', 64)->nullable()->index();// if you use Bus::batch
            $table->string('type', 50)->index();

            // File
            $table->string('disk', 20)->default('local');
            $table->string('path', 255);
            $table->string('original_name', 255)->nullable();

            // Status + timestamps
            $table->string('status', 30)->index(); // queued|running|completed|completed_with_errors|failed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            // Counters
            $table->unsignedInteger('total_rows')->nullable();
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('success_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);

            // Errors (Oracle: json() becomes CLOB; keep it)
            $table->longText('errors_summary')->nullable();     // <-- change json() to longText() for Oracle safety
            $table->longText('exception')->nullable();

            // Audit
            $table->unsignedBigInteger('created_by')->nullable()->index();

            $table->timestamps();
            $table->softDeletes(); // <-- add this ONLY if you query deleted_at

            $table->index(['batch_id', 'type']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
    }
};
