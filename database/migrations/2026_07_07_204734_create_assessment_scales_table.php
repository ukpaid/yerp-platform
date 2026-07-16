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
        Schema::create('assessment_scales', function (Blueprint $table) {
            $table->id();
            $table->string('label'); // Yes, Partial, No
            $table->string('value')->unique(); // yes, partial, no
            $table->unsignedTinyInteger('percentage'); // 100, 50, 0
            $table->boolean('excluded')->default(false); // for N/A
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_scales');
    }
};
