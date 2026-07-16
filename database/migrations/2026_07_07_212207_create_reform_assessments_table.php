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
        Schema::create('reform_assessments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('reform_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('assessment_framework_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('assessment_name');
            $table->string('assessment_period')->nullable(); // Q1 2027, July 2027, Annual 2027
            $table->string('status')->default('draft'); // draft, submitted, under_review, verified, published

            $table->decimal('overall_score', 5, 2)->default(0);
            $table->decimal('legal_score', 5, 2)->default(0);
            $table->decimal('administrative_score', 5, 2)->default(0);
            $table->decimal('communication_score', 5, 2)->default(0);
            $table->decimal('operational_score', 5, 2)->default(0);
            $table->decimal('transparency_score', 5, 2)->default(0);

            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('assessed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['reform_id', 'status']);
            $table->index(['assessment_period', 'published_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reform_assessments');
    }
};
