<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fund_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        \App\Models\FundSource::create(["name"=>"ZESCO Funded"]);
        \App\Models\FundSource::create(["name"=>"Loan Funded"]);
        \App\Models\FundSource::create(["name"=>"GRZ Financed"]);
        \App\Models\FundSource::create(["name"=>"Contractor Financed"]);
        \App\Models\FundSource::create(["name"=>"Grant"]);
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_sources');
    }
};
