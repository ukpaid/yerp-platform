<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('scorecard_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('snapshot_date')->unique();
            $table->unsignedTinyInteger('overall_score')->default(0);
            $table->unsignedTinyInteger('legal_framework_score')->default(0);
            $table->unsignedTinyInteger('administrative_readiness_score')->default(0);
            $table->unsignedTinyInteger('public_communication_score')->default(0);
            $table->unsignedTinyInteger('operational_evidence_score')->default(0);
            $table->unsignedTinyInteger('transparency_score')->default(0);
            $table->unsignedInteger('citizen_reports_count')->default(0);
            $table->unsignedInteger('verified_reports_count')->default(0);
            $table->longText('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('scorecard_snapshots'); }

};
