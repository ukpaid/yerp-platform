<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('reform_timelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_id')->constrained()->cascadeOnDelete();
            $table->string('milestone_title');
            $table->longText('milestone_description')->nullable();
            $table->date('milestone_date')->nullable();
            $table->string('milestone_status')->default('pending');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['reform_id', 'sort_order']);
            $table->index(['milestone_status', 'milestone_date']);
        });
    }

    public function down(): void { Schema::dropIfExists('reform_timelines'); }

};
