<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('electoral_cycles', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();

            $table->string('cycle_type')->default('general');

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->text('description')->nullable();

            $table->boolean('active')->default(true);
            $table->boolean('published')->default(false);

            $table->timestamps();

            $table->index('cycle_type');
            $table->index(['active', 'published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('electoral_cycles');
    }
};
