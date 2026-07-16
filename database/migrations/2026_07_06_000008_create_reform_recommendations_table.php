<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('reform_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_id')->constrained()->cascadeOnDelete();
            $table->longText('recommendation');
            $table->string('priority')->default('medium');
            $table->string('responsible_institution')->nullable();
            $table->date('target_date')->nullable();
            $table->string('status')->default('open');
            $table->timestamps();
            $table->index(['reform_id', 'priority']);
            $table->index(['status', 'target_date']);
        });
    }

    public function down(): void { Schema::dropIfExists('reform_recommendations'); }

};
