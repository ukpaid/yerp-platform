<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('reform_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->date('update_date')->nullable();
            $table->string('status')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('source_url')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['reform_id', 'update_date']);
            $table->index(['status', 'score']);
        });
    }

    public function down(): void { Schema::dropIfExists('reform_updates'); }

};
