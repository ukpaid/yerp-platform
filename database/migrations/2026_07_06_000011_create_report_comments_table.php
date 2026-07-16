<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('report_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('comment');
            $table->string('action')->nullable();
            $table->timestamps();
            $table->index(['citizen_report_id', 'action']);
        });
    }

    public function down(): void { Schema::dropIfExists('report_comments'); }

};
