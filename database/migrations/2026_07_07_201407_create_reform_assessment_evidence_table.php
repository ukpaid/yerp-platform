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
        Schema::create('reform_assessment_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_assessment_answer_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('evidence_type')->nullable();
            $table->string('source_url')->nullable();
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('verified')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reform_assessment_evidence');
    }
};
