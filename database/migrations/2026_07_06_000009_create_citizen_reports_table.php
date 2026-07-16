<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('citizen_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('reform_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lga_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category');
            $table->string('severity')->default('medium');
            $table->string('status')->default('received');
            $table->string('verification_status')->default('pending_review');
            $table->string('reporter_name')->nullable();
            $table->string('reporter_phone')->nullable();
            $table->string('reporter_email')->nullable();
            $table->boolean('anonymous')->default(false);
            $table->string('ward')->nullable();
            $table->string('polling_unit')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->longText('description');
            $table->date('incident_date')->nullable();
            $table->time('incident_time')->nullable();
            $table->unsignedInteger('people_affected')->nullable();
            $table->boolean('has_witnesses')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['category', 'status']);
            $table->index(['verification_status', 'severity']);
            $table->index(['state_id', 'lga_id']);
            $table->index(['incident_date', 'created_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('citizen_reports'); }

};
