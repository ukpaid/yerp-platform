<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('electoral_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('electoral_cycle_id')
                ->nullable()
                ->constrained('electoral_cycles')
                ->nullOnDelete();

            $table->foreignId('parent_event_id')
                ->nullable()
                ->constrained('electoral_events')
                ->nullOnDelete();

            $table->string('name');
            $table->string('slug')->unique();

            $table->string('event_type');

            $table->date('election_date')->nullable();

            $table->date('observation_start_date')->nullable();
            $table->date('observation_end_date')->nullable();

            $table->string('status')->default('planned');

            $table->text('description')->nullable();
            $table->string('source_url')->nullable();

            $table->boolean('published')->default(false);

            $table->timestamps();

            $table->index('event_type');
            $table->index('election_date');
            $table->index('status');
            $table->index(['electoral_cycle_id', 'published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('electoral_events');
    }
};
