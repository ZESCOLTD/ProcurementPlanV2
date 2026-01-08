<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('batch_id', 64)->nullable()->index();
            $table->string('type', 50)->nullable()->index(); // e.g. submission_articles
            $table->string('original_name')->nullable();
            $table->string('disk')->default('local');
            $table->string('path'); // stored file path
            $table->string('status')->default('queued'); // queued|running|completed|failed
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('success_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->json('errors')->nullable(); // store failures + exceptions summary
            $table->text('exception')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
    }
};
