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
            $table->string('attribute', 100)->nullable()->index();

            $table->longText('errors');   // JSON array
            $table->longText('values');   // JSON object (entire row)

            $table->string('kind', 20)->default('validation')->index();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['import_run_id', 'row_number']);
        });


    }

    public function down(): void
    {
        Schema::dropIfExists('import_run_failures');
    }
};
