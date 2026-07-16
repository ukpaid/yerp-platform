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
        Schema::table('reform_assessment_answers', function (Blueprint $table) {
          $table->foreignId('assessment_scale_id')
              ->nullable()
              ->after('reform_scoring_question_id')
              ->constrained()
              ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reform_assessment_answers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assessment_scale_id');
        });
    }
};
