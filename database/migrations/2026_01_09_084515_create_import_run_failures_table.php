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

            $table->unsignedInteger('row_number')->index();
            $table->string('attribute', 900)->nullable()->index();
            $table->string('errors', 900)->nullable()->index();
            $table->string('values', 900)->nullable()->index();

            $table->string('kind', 20)->default('validation')->index(); // validation|business|runtime

            $table->longText('message');          // raw message
            $table->longText('display_message');  // formatted for UI
//            $table->longText('values')->nullable(); // JSON string for the whole row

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
