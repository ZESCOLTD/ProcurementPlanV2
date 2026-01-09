<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_run_failures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('import_run_id')
                ->constrained('import_runs')
                ->cascadeOnDelete();

            // Excel row number (DO NOT call it ROW)
            $table->unsignedInteger('row_number')->index();

            // Field and messages
            $table->string('attribute', 100)->nullable()->index();

            // Store arrays/objects as JSON strings (Oracle-safe)
            $table->longText('errors');          // JSON array: ["msg1","msg2"]
            $table->longText('values')->nullable(); // JSON object: {"col":"val",...}

            // If you want to categorize
            $table->string('kind', 20)->default('validation')->index(); // validation|runtime

            $table->timestamps();
            $table->softDeletes();

            // Query pattern: import_run_id + row_number sorting
            $table->index(['import_run_id', 'row_number']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('import_run_failures');
    }
};
