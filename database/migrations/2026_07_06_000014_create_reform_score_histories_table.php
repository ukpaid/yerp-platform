<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('reform_score_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->string('status')->nullable();
            $table->date('snapshot_date');
            $table->longText('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['reform_id', 'snapshot_date']);
        });
    }

    public function down(): void { Schema::dropIfExists('reform_score_histories'); }

};
