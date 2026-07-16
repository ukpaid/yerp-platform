<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('reforms', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->nullable();
            $table->string('status')->default('monitoring');
            $table->string('priority')->default('medium');
            $table->unsignedTinyInteger('overall_score')->default(0);
            $table->string('summary')->nullable();
            $table->longText('overview')->nullable();
            $table->longText('what_changed')->nullable();
            $table->longText('why_it_matters')->nullable();
            $table->longText('youth_impact')->nullable();
            $table->longText('yerp_position')->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['published', 'featured']);
            $table->index(['category', 'status']);
            $table->index(['priority', 'overall_score']);
        });
    }

    public function down(): void { Schema::dropIfExists('reforms'); }

};
