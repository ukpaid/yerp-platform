<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('reform_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reform_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('document_type')->nullable();
            $table->string('file_path')->nullable();
            $table->string('source_url')->nullable();
            $table->date('published_date')->nullable();
            $table->boolean('public')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['reform_id', 'public']);
            $table->index(['document_type', 'published_date']);
        });
    }

    public function down(): void { Schema::dropIfExists('reform_documents'); }

};
