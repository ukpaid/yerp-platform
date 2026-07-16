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
        Schema::table('reform_assessment_evidence', function (Blueprint $table) {
          $table->foreignId('evidence_type_id')
              ->nullable()
              ->after('id')
              ->constrained()
              ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reform_assessment_evidence', function (Blueprint $table) {
            $table->dropConstrainedForeignId('evidence_type_id');
        });
    }
};
