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
        Schema::create('reform_assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reform_scoring_question_id')->constrained()->cascadeOnDelete();
            $table->string('answer')->default('not_assessed');
            $table->decimal('score_awarded', 5, 2)->default(0);
            $table->text('comments')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reform_assessment_answers');
    }
};
