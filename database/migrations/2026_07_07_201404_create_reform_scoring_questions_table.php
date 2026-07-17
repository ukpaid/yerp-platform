<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reform_scoring_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_scoring_section_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->unsignedTinyInteger('max_score');
            $table->text('guidance')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reform_scoring_questions');
    }
};
