<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->integer('budget_id')->nullable();
            $table->string('name')->nullable();
            $table->integer('year')->nullable();
            $table->integer('version')->nullable();


            $table->timestamps();
            $table->softDeletes();
        });

        \App\Models\Budget::create(['name' => "Zesco Corporate Budget", 'year' => "2024", "version" => 1]);
        \App\Models\Budget::create(['name' => "Zesco Corporate Budget", 'year' => "2025", "version" => 1]);
        \App\Models\Budget::create(['name' => "Zesco Corporate Budget", 'year' => "2026", "version" => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
